<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class AdminSettingController extends Controller
{
    // ---------------- AI Engine Configuration ----------------
    public function getAiConfig()
    {
        $provider = SystemSetting::get('ai_provider', config('vedit.ai_provider', 'anthropic'));
        $model = SystemSetting::get('ai_model', config('vedit.ai_model', 'claude-3-5-sonnet-20241022'));
        $endpoint = SystemSetting::get('ai_endpoint', 'https://api.anthropic.com/v1/messages');
        $timeout = (int) SystemSetting::get('ai_timeout', 120);
        $rawKey = SystemSetting::get('ai_api_key', config('vedit.ai_key'));

        $maskedKey = '';
        if (!empty($rawKey)) {
            $len = strlen($rawKey);
            $maskedKey = substr($rawKey, 0, 7) . '••••••••' . substr($rawKey, max(0, $len - 4));
        }

        return response()->json([
            'provider' => $provider,
            'model' => $model,
            'endpoint' => $endpoint,
            'timeout' => $timeout,
            'masked_key' => $maskedKey,
            'is_configured' => !empty($rawKey),
        ]);
    }

    public function updateAiConfig(Request $request)
    {
        $this->authorizeAdmin($request, ['super_admin']);

        $request->validate([
            'provider' => 'required|string|in:anthropic,openai,custom',
            'model' => 'required|string',
            'endpoint' => 'nullable|url',
            'timeout' => 'nullable|integer|min:10|max:300',
            'api_key' => 'nullable|string',
        ]);

        SystemSetting::set('ai', 'ai_provider', $request->provider);
        SystemSetting::set('ai', 'ai_model', $request->model);
        if ($request->filled('endpoint')) {
            SystemSetting::set('ai', 'ai_endpoint', $request->endpoint);
        }
        if ($request->filled('timeout')) {
            SystemSetting::set('ai', 'ai_timeout', $request->timeout);
        }
        if ($request->filled('api_key') && !str_contains($request->api_key, '••••')) {
            SystemSetting::set('ai', 'ai_api_key', $request->api_key, true);
        }

        AdminAuditLog::log($request->user(), 'update_ai_config', 'SystemSetting', null, [
            'provider' => $request->provider,
            'model' => $request->model,
        ]);

        return response()->json(['message' => 'AI engine configuration saved securely.']);
    }

    public function testAiConnection(Request $request)
    {
        $this->authorizeAdmin($request, ['super_admin', 'admin']);

        $provider = SystemSetting::get('ai_provider', 'anthropic');
        $key = SystemSetting::get('ai_api_key', config('vedit.ai_key'));
        $model = SystemSetting::get('ai_model', config('vedit.ai_model', 'claude-3-5-sonnet-20241022'));
        $endpoint = SystemSetting::get('ai_endpoint', '');

        if (empty($key)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'No API key configured.'], 400);
        }

        $start = microtime(true);

        try {
            if ($provider === 'anthropic') {
                $url = (!empty($endpoint) && str_contains($endpoint, 'anthropic')) ? $endpoint : 'https://api.anthropic.com/v1/messages';
                $res = Http::withHeaders([
                    'x-api-key' => $key,
                    'anthropic-version' => '2023-06-01',
                    'content-type' => 'application/json',
                ])->timeout(15)->post($url, [
                    'model' => $model,
                    'max_tokens' => 10,
                    'messages' => [['role' => 'user', 'content' => 'Reply with OK']],
                ]);

                $latencyMs = (int) round((microtime(true) - $start) * 1000);

                if ($res->ok()) {
                    $reply = trim((string) data_get($res->json(), 'content.0.text', 'OK'));
                    return response()->json([
                        'success' => true,
                        'status' => 'success',
                        'latency_ms' => $latencyMs,
                        'response' => $reply,
                        'message' => "Anthropic connection successful ({$latencyMs}ms).",
                    ]);
                }

                $errMsg = data_get($res->json(), 'error.message') ?: $res->body();
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Anthropic HTTP ' . $res->status() . ': ' . $errMsg,
                ], 400);
            }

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
                $openaiModel = (empty($model) || str_contains(strtolower($model), 'claude')) ? 'gpt-4o-mini' : $model;

                $res = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $key,
                    'Content-Type' => 'application/json',
                ])->timeout(15)->post($url, [
                    'model' => $openaiModel,
                    'max_tokens' => 10,
                    'messages' => [['role' => 'user', 'content' => 'Reply with OK']],
                ]);

                $latencyMs = (int) round((microtime(true) - $start) * 1000);

                if ($res->ok()) {
                    $reply = trim((string) data_get($res->json(), 'choices.0.message.content', 'OK'));
                    return response()->json([
                        'success' => true,
                        'status' => 'success',
                        'latency_ms' => $latencyMs,
                        'response' => $reply,
                        'message' => "OpenAI ({$openaiModel}) connection successful ({$latencyMs}ms).",
                    ]);
                }

                $errMsg = data_get($res->json(), 'error.message') ?: $res->body();
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'OpenAI HTTP ' . $res->status() . ': ' . $errMsg,
                ], 400);
            }

            // Custom OpenAI-compatible adapter
            if (!empty($endpoint)) {
                $res = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $key,
                    'Content-Type' => 'application/json',
                ])->timeout(15)->post($endpoint, [
                    'model' => $model,
                    'max_tokens' => 10,
                    'messages' => [['role' => 'user', 'content' => 'Reply with OK']],
                ]);

                $latencyMs = (int) round((microtime(true) - $start) * 1000);

                if ($res->ok()) {
                    $reply = trim((string) data_get($res->json(), 'choices.0.message.content', 'OK'));
                    return response()->json([
                        'success' => true,
                        'status' => 'success',
                        'latency_ms' => $latencyMs,
                        'response' => $reply,
                        'message' => "Custom AI endpoint verified ({$latencyMs}ms).",
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Custom endpoint HTTP ' . $res->status() . ': ' . $res->body(),
                ], 400);
            }

            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Please configure a custom API endpoint URL before testing.',
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Connection failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ---------------- Paystack Gateway Configuration ----------------
    public function getPaymentConfig()
    {
        $mode = SystemSetting::get('paystack_mode', 'test');
        $publicKey = SystemSetting::get('paystack_public_key', config('vedit.paystack_public_key'));
        $rawSecret = SystemSetting::get('paystack_secret_key', config('vedit.paystack_secret_key'));

        $maskedSecret = '';
        if (!empty($rawSecret)) {
            $len = strlen($rawSecret);
            $maskedSecret = substr($rawSecret, 0, 7) . '••••••••' . substr($rawSecret, max(0, $len - 4));
        }

        return response()->json([
            'mode' => $mode,
            'public_key' => $publicKey,
            'masked_secret' => $maskedSecret,
            'webhook_url' => url('/api/paystack/webhook'),
            'currency' => 'NGN',
            'is_configured' => !empty($rawSecret),
        ]);
    }

    public function updatePaymentConfig(Request $request)
    {
        $this->authorizeAdmin($request, ['super_admin']);

        $request->validate([
            'mode' => 'required|string|in:test,live',
            'public_key' => 'required|string',
            'secret_key' => 'nullable|string',
        ]);

        SystemSetting::set('payment', 'paystack_mode', $request->mode);
        SystemSetting::set('payment', 'paystack_public_key', $request->public_key);

        if ($request->filled('secret_key') && !str_contains($request->secret_key, '••••')) {
            SystemSetting::set('payment', 'paystack_secret_key', $request->secret_key, true);
        }

        AdminAuditLog::log($request->user(), 'update_payment_config', 'SystemSetting', null, [
            'mode' => $request->mode,
        ]);

        return response()->json(['message' => 'Payment gateway settings updated securely.']);
    }

    public function testPaymentConnection(Request $request)
    {
        $this->authorizeAdmin($request, ['super_admin', 'billing_manager']);

        $secretKey = SystemSetting::get('paystack_secret_key', config('vedit.paystack_secret_key'));
        if (empty($secretKey)) {
            return response()->json(['success' => false, 'message' => 'No Paystack secret key configured.'], 400);
        }

        try {
            $res = Http::withHeaders([
                'Authorization' => "Bearer {$secretKey}",
            ])->timeout(10)->get('https://api.paystack.co/balance');

            if ($res->ok()) {
                $mode = SystemSetting::get('paystack_mode', 'test');
                $currency = $res->json('data.0.currency') ?? 'NGN';
                return response()->json([
                    'success' => true,
                    'status' => 'success',
                    'mode' => $mode,
                    'currency' => $currency,
                    'message' => "Paystack API verified. Mode: " . strtoupper($mode) . " · Currency: {$currency}",
                ]);
            }
            return response()->json(['success' => false, 'message' => 'Paystack error: ' . $res->body()], 400);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Paystack check failed: ' . $e->getMessage()], 500);
        }
    }

    // ---------------- Email Service Configuration ----------------
    public function getEmailConfig()
    {
        return response()->json([
            'driver' => SystemSetting::get('mail_driver', 'smtp'),
            'host' => SystemSetting::get('mail_host', config('mail.mailers.smtp.host')),
            'port' => (int) SystemSetting::get('mail_port', config('mail.mailers.smtp.port', 587)),
            'encryption' => SystemSetting::get('mail_encryption', 'tls'),
            'from_address' => SystemSetting::get('mail_from_address', config('mail.from.address', 'noreply@solidschooldigitals.xyz')),
            'from_name' => SystemSetting::get('mail_from_name', 'Vedit'),
            'username' => SystemSetting::get('mail_username', ''),
        ]);
    }

    public function updateEmailConfig(Request $request)
    {
        $this->authorizeAdmin($request, ['super_admin']);

        $request->validate([
            'host' => 'required|string',
            'port' => 'required|integer',
            'encryption' => 'nullable|string|in:tls,ssl',
            'from_address' => 'required|email',
            'from_name' => 'required|string',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
        ]);

        SystemSetting::set('email', 'mail_host', $request->host);
        SystemSetting::set('email', 'mail_port', $request->port);
        SystemSetting::set('email', 'mail_encryption', $request->encryption ?? 'tls');
        SystemSetting::set('email', 'mail_from_address', $request->from_address);
        SystemSetting::set('email', 'mail_from_name', $request->from_name);
        if ($request->filled('username')) {
            SystemSetting::set('email', 'mail_username', $request->username);
        }
        if ($request->filled('password')) {
            SystemSetting::set('email', 'mail_password', $request->password, true);
        }

        AdminAuditLog::log($request->user(), 'update_email_config', 'SystemSetting');

        return response()->json(['message' => 'Email service configuration saved.']);
    }

    private function authorizeAdmin(Request $request, array $roles)
    {
        $admin = $request->user();
        if (!$admin || !$admin->hasRole($roles)) {
            abort(403, 'Unauthorized administrative action.');
        }
    }
}
