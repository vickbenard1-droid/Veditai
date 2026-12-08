<?php

namespace App\Http\Controllers;

use App\Models\EditJob;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AgentController extends Controller
{
    /**
     * Dynamic AI Proxy: forwards editing agent steps to whichever AI provider
     * is currently configured in the Developer Control Centre (Anthropic, OpenAI, or Custom).
     */
    public function step(Request $r)
    {
        $d = $r->validate([
            'job_id' => 'required|integer',
            'system' => 'required|string|max:20000',
            'messages' => 'required|array',
            'tools' => 'array',
        ]);

        $job = EditJob::where('id', $d['job_id'])
            ->where('user_id', $r->user()->id)
            ->where('status', 'open')
            ->first();

        if (!$job) {
            return response()->json(['message' => 'Job not found or already closed'], 404);
        }
        if ($job->steps >= config('vedit.max_steps_per_job')) {
            return response()->json(['message' => 'Step limit reached for this job'], 429);
        }
        $job->increment('steps');

        $provider = SystemSetting::get('ai_provider', config('vedit.ai_provider', 'anthropic'));
        $apiKey = SystemSetting::get('ai_api_key', config('vedit.ai_key'));
        $model = SystemSetting::get('ai_model', config('vedit.ai_model', 'claude-3-5-sonnet-20241022'));
        $endpoint = SystemSetting::get('ai_endpoint', '');
        $timeout = (int) SystemSetting::get('ai_timeout', 120);
        $maxTokens = (int) config('vedit.ai_max_tokens', 4096);
        $systemPrompt = trim((string) config('vedit.base_prompt', '') . "\n\n" . $d['system']);

        if (empty($apiKey)) {
            return response()->json(['message' => 'AI provider API key is not configured.'], 503);
        }

        if ($provider === 'anthropic') {
            return $this->callAnthropic($job, $apiKey, $model, $endpoint, $timeout, $maxTokens, $systemPrompt, $d['messages'], $d['tools'] ?? []);
        }

        return $this->callOpenAiCompatible($job, $provider, $apiKey, $model, $endpoint, $timeout, $maxTokens, $systemPrompt, $d['messages'], $d['tools'] ?? []);
    }

    protected function callAnthropic(
        EditJob $job,
        string $apiKey,
        string $model,
        string $endpoint,
        int $timeout,
        int $maxTokens,
        string $systemPrompt,
        array $messages,
        array $tools
    ) {
        $url = (!empty($endpoint) && str_contains($endpoint, 'anthropic'))
            ? $endpoint
            : 'https://api.anthropic.com/v1/messages';

        $payload = [
            'model' => $model ?: 'claude-3-5-sonnet-20241022',
            'max_tokens' => $maxTokens,
            'system' => $systemPrompt,
            'messages' => $messages,
        ];
        if (!empty($tools)) {
            $payload['tools'] = $tools;
        }

        $res = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout($timeout)->post($url, $payload);

        if ($res->ok()) {
            foreach ((array) $res->json('content', []) as $block) {
                if (($block['type'] ?? '') === 'tool_use' && ($block['name'] ?? '') === 'finish') {
                    $job->update(['agent_finished' => true]);
                    break;
                }
            }
        }

        return response($res->body(), $res->status())->header('Content-Type', 'application/json');
    }

    protected function callOpenAiCompatible(
        EditJob $job,
        string $provider,
        string $apiKey,
        string $model,
        string $endpoint,
        int $timeout,
        int $maxTokens,
        string $systemPrompt,
        array $messages,
        array $tools
    ) {
        if ($provider === 'openai') {
            $url = 'https://api.openai.com/v1/chat/completions';
            if (!empty($endpoint) && str_contains($endpoint, 'openai')) {
                $trimmed = rtrim($endpoint, '/');
                if (str_ends_with($trimmed, '/chat/completions')) {
                    $url = $trimmed;
                } elseif (str_ends_with($trimmed, '/v1')) {
                    $url = $trimmed . '/chat/completions';
                } else {
                    $url = $trimmed . '/v1/chat/completions';
                }
            }
            $resolvedModel = (empty($model) || str_contains(strtolower($model), 'claude')) ? 'gpt-4o-mini' : $model;
        } else {
            if (empty($endpoint)) {
                return response()->json(['message' => 'Custom AI endpoint URL is not configured.'], 503);
            }
            $url = $endpoint;
            $resolvedModel = $model ?: 'gpt-4o-mini';
        }

        // Convert messages (including Anthropic-style tool_use / tool_result blocks) to OpenAI format
        $openAiMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach ($messages as $msg) {
            $role = $msg['role'] ?? 'user';
            $content = $msg['content'] ?? '';

            if (is_string($content)) {
                $openAiMessages[] = ['role' => $role, 'content' => $content];
                continue;
            }

            if (is_array($content)) {
                $textParts = [];
                $toolCalls = [];

                foreach ($content as $block) {
                    if (!is_array($block)) {
                        continue;
                    }
                    $type = $block['type'] ?? '';

                    if ($type === 'text') {
                        $textParts[] = $block['text'] ?? '';
                    } elseif ($type === 'tool_use') {
                        $toolCalls[] = [
                            'id' => $block['id'] ?? ('call_' . uniqid()),
                            'type' => 'function',
                            'function' => [
                                'name' => $block['name'] ?? 'tool',
                                'arguments' => json_encode($block['input'] ?? new \stdClass()),
                            ],
                        ];
                    } elseif ($type === 'tool_result') {
                        $resContent = $block['content'] ?? '';
                        if (is_array($resContent)) {
                            $resContent = json_encode($resContent);
                        }
                        $openAiMessages[] = [
                            'role' => 'tool',
                            'tool_call_id' => $block['tool_use_id'] ?? '',
                            'content' => (string) $resContent,
                        ];
                    }
                }

                if (!empty($toolCalls)) {
                    $openAiMessages[] = [
                        'role' => 'assistant',
                        'content' => empty($textParts) ? null : implode("\n", $textParts),
                        'tool_calls' => $toolCalls,
                    ];
                } elseif (!empty($textParts)) {
                    $openAiMessages[] = [
                        'role' => $role,
                        'content' => implode("\n", $textParts),
                    ];
                }
            }
        }

        $payload = [
            'model' => $resolvedModel,
            'max_tokens' => $maxTokens,
            'messages' => $openAiMessages,
        ];

        if (!empty($tools)) {
            $openAiTools = [];
            foreach ($tools as $tool) {
                $openAiTools[] = [
                    'type' => 'function',
                    'function' => [
                        'name' => $tool['name'] ?? 'tool',
                        'description' => $tool['description'] ?? '',
                        'parameters' => $tool['input_schema'] ?? ['type' => 'object', 'properties' => new \stdClass()],
                    ],
                ];
            }
            $payload['tools'] = $openAiTools;
        }

        $res = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout($timeout)->post($url, $payload);

        if (!$res->ok()) {
            return response($res->body(), $res->status())->header('Content-Type', 'application/json');
        }

        // Normalize OpenAI response into Anthropic-compatible content blocks for Studio & Desktop clients
        $json = $res->json();
        $choice = data_get($json, 'choices.0', []);
        $message = $choice['message'] ?? [];
        $contentBlocks = [];

        if (!empty($message['content'])) {
            $contentBlocks[] = [
                'type' => 'text',
                'text' => $message['content'],
            ];
        }

        foreach ((array) ($message['tool_calls'] ?? []) as $tc) {
            $fnName = data_get($tc, 'function.name', '');
            $rawArgs = data_get($tc, 'function.arguments', '{}');
            $decodedArgs = is_string($rawArgs) ? (json_decode($rawArgs, true) ?? []) : (array) $rawArgs;

            $contentBlocks[] = [
                'type' => 'tool_use',
                'id' => $tc['id'] ?? ('toolu_' . uniqid()),
                'name' => $fnName,
                'input' => $decodedArgs,
            ];

            if ($fnName === 'finish') {
                $job->update(['agent_finished' => true]);
            }
        }

        $finishReason = $choice['finish_reason'] ?? 'stop';
        $stopReason = $finishReason === 'tool_calls' ? 'tool_use' : 'end_turn';

        return response()->json([
            'id' => $json['id'] ?? ('msg_' . uniqid()),
            'type' => 'message',
            'role' => 'assistant',
            'provider' => $provider,
            'model' => $json['model'] ?? $resolvedModel,
            'content' => $contentBlocks,
            'stop_reason' => $stopReason,
            'usage' => $json['usage'] ?? null,
        ]);
    }
}
