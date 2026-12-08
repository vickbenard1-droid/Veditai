<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\CrmAutomation;
use App\Models\CrmCampaign;
use App\Models\CrmCampaignRecipient;
use App\Models\CrmEmailTemplate;
use App\Models\CrmLead;
use App\Models\CrmSegment;
use App\Models\CrmSuppression;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminCrmController extends Controller
{
    // ---------------- 1. Leads Management ----------------
    protected function syncRegisteredUsersToLeads(): int
    {
        $existingEmails = CrmLead::pluck('email')
            ->map(fn($e) => strtolower(trim((string) $e)))
            ->flip();

        $imported = 0;
        $users = User::select('id', 'name', 'email', 'created_at')->get();
        foreach ($users as $user) {
            $email = strtolower(trim((string) $user->email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if ($existingEmails->has($email)) {
                continue;
            }
            $parts = preg_split('/\s+/', trim((string) ($user->name ?: 'Vedit User')), 2);
            CrmLead::create([
                'first_name' => mb_substr($parts[0] ?? 'Vedit', 0, 100),
                'last_name' => isset($parts[1]) ? mb_substr($parts[1], 0, 100) : null,
                'email' => $email,
                'stage' => 'converted',
                'source' => 'registered_user',
                'marketing_consent' => true,
                'consent_date' => $user->created_at ?? now(),
            ]);
            $existingEmails->put($email, true);
            $imported++;
        }

        return $imported;
    }

    public function syncUsers(Request $request)
    {
        $imported = $this->syncRegisteredUsersToLeads();
        AdminAuditLog::log($request->user(), 'sync_registered_users', 'CrmLead', null, ['imported' => $imported]);

        return response()->json([
            'ok' => true,
            'imported' => $imported,
            'message' => $imported > 0
                ? "Imported {$imported} registered user(s) into CRM."
                : 'All registered users are already in CRM.',
        ]);
    }

    public function leads(Request $request)
    {
        // Automatically ensure all registered users are synced into CRM leads
        $this->syncRegisteredUsersToLeads();

        $stage = $request->query('stage');
        $q = $request->query('q');

        $query = CrmLead::with('tags');

        if (!empty($stage)) {
            $query->where('stage', $stage);
        }
        if (!empty($q)) {
            $query->where(function ($sub) use ($q) {
                $sub->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('company', 'like', "%{$q}%");
            });
        }

        return response()->json($query->orderBy('created_at', 'desc')->paginate(20));
    }

    public function storeLead(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'required|email|unique:crm_leads,email',
            'phone' => 'nullable|string|max:30',
            'company' => 'nullable|string|max:120',
            'stage' => 'nullable|string|in:new,contacted,interested,qualified,trial,converted,not_interested,unqualified',
            'source' => 'nullable|string|max:60',
            'notes' => 'nullable|string',
            'marketing_consent' => 'nullable|boolean',
        ]);

        $lead = CrmLead::create([
            ...$data,
            'consent_date' => $request->boolean('marketing_consent') ? now() : null,
        ]);

        AdminAuditLog::log($request->user(), 'create_lead', 'CrmLead', $lead->id, ['email' => $lead->email]);

        return response()->json($lead, 201);
    }

    public function updateLead(Request $request, $id)
    {
        $lead = CrmLead::findOrFail($id);

        $data = $request->validate([
            'first_name' => 'nullable|string',
            'last_name' => 'nullable|string',
            'phone' => 'nullable|string',
            'company' => 'nullable|string',
            'stage' => 'nullable|string|in:new,contacted,interested,qualified,trial,converted,not_interested,unqualified',
            'notes' => 'nullable|string',
        ]);

        $lead->update(array_filter($data, fn($v) => !is_null($v)));

        return response()->json($lead);
    }

    public function importLeadsCsv(Request $request)
    {
        $request->validate([
            'csv_content' => 'required_without:csv_file|string',
            'csv_file' => 'required_without:csv_content|file|mimes:csv,txt|max:4096',
            'source' => 'nullable|string|max:60',
        ]);

        $csvText = '';
        if ($request->hasFile('csv_file')) {
            $csvText = file_get_contents($request->file('csv_file')->getRealPath());
        } else {
            $csvText = $request->csv_content;
        }

        $lines = preg_split('/[\r\n]+/', trim($csvText));
        if (empty($lines)) {
            return response()->json(['message' => 'Empty CSV provided.'], 422);
        }

        $header = str_getcsv(array_shift($lines));
        $header = array_map(fn($h) => strtolower(trim($h)), $header);

        $imported = 0;
        $duplicates = 0;
        $invalid = 0;
        $source = $request->input('source', 'csv_import');

        foreach ($lines as $line) {
            if (empty(trim($line))) continue;
            $row = str_getcsv($line);
            if (count($row) < count($header)) continue;

            $record = array_combine($header, array_slice($row, 0, count($header)));
            $email = strtolower(trim($record['email'] ?? ''));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalid++;
                continue;
            }

            // Duplicate detection across CRM leads and registered users
            if (CrmLead::where('email', $email)->exists()) {
                $duplicates++;
                continue;
            }

            $userMatch = User::where('email', $email)->first();

            CrmLead::create([
                'first_name' => trim($record['first_name'] ?? $record['name'] ?? 'Contact'),
                'last_name' => trim($record['last_name'] ?? ''),
                'email' => $email,
                'phone' => trim($record['phone'] ?? ''),
                'company' => trim($record['company'] ?? ''),
                'stage' => $userMatch ? 'converted' : 'new',
                'source' => $source,
                'user_id' => $userMatch?->id,
                'marketing_consent' => true,
                'consent_date' => now(),
            ]);

            $imported++;
        }

        AdminAuditLog::log($request->user(), 'import_leads_csv', 'CrmLead', null, [
            'imported' => $imported,
            'duplicates' => $duplicates,
            'invalid' => $invalid,
            'source' => $source,
        ]);

        return response()->json([
            'message' => "CSV imported successfully: {$imported} leads created, {$duplicates} duplicates skipped, {$invalid} invalid rows skipped.",
            'imported' => $imported,
            'duplicates' => $duplicates,
            'invalid' => $invalid,
        ]);
    }

    // ---------------- 2. Dynamic Segmentation ----------------
    public function segments(Request $request)
    {
        $totalUsers = User::count();
        $freeUsers = User::whereDoesntHave('subscriptions', fn($q) => $q->where('status', 'active'))->count();
        $subscribers = User::whereHas('subscriptions', fn($q) => $q->where('status', 'active'))->count();
        $totalLeads = CrmLead::count();

        $lowCreditUsers = DB::table('users')
            ->leftJoin('credit_ledger', 'users.id', '=', 'credit_ledger.user_id')
            ->select('users.id', DB::raw('COALESCE(SUM(credit_ledger.delta), 0) as balance'))
            ->groupBy('users.id')
            ->havingRaw('COALESCE(SUM(credit_ledger.delta), 0) <= 1')
            ->get()
            ->count();

        $segments = [
            [
                'id' => 1,
                'name' => 'All Registered Users',
                'description' => 'Every registered Vedit user account.',
                'recipient_count' => $totalUsers,
                'system_type' => 'all_users',
            ],
            [
                'id' => 2,
                'name' => 'Active Paying Subscribers',
                'description' => 'Users with an active monthly or yearly plan.',
                'recipient_count' => $subscribers,
                'system_type' => 'active_subscribers',
            ],
            [
                'id' => 3,
                'name' => 'Free / Trial Users',
                'description' => 'Users who have not yet converted to a paid tier.',
                'recipient_count' => $freeUsers,
                'system_type' => 'free_users',
            ],
            [
                'id' => 4,
                'name' => 'CRM Qualified Prospects',
                'description' => 'Leads marked as interested or qualified.',
                'recipient_count' => CrmLead::whereIn('stage', ['interested', 'qualified'])->count(),
                'system_type' => 'qualified_leads',
            ],
            [
                'id' => 5,
                'name' => 'Low Credit Users (<= 1 Credit)',
                'description' => 'Users whose real credit_ledger balance is 1 credit or less.',
                'recipient_count' => $lowCreditUsers,
                'system_type' => 'low_credits',
            ],
        ];

        return response()->json($segments);
    }

    // ---------------- 3. AI Email Generation ----------------
    public function generateEmail(Request $request)
    {
        $request->validate([
            'instruction' => 'required|string|min:5|max:1000',
            'style' => 'nullable|string|in:professional,friendly,promotional,educational,re-engagement',
        ]);

        $instruction = $request->instruction;
        $style = $request->style ?? 'professional';

        $prompt = "You are an expert SaaS copywriter for Vedit, an AI-powered browser-based video editing platform that cuts silences, formats vertical 9:16 reels, and burns subtitles.
Generate a high-converting {$style} email based on this instruction:
\"{$instruction}\"

Return valid JSON with these exact keys:
{
  \"subject\": \"Catchy, engaging subject line\",
  \"preview_text\": \"Short preview snippet\",
  \"headline\": \"Strong main headline\",
  \"greeting\": \"Hi {{name}},\",
  \"body\": \"Compelling paragraphs highlighting real Vedit video features without manual work.\",
  \"call_to_action\": \"Start Editing in Vedit\",
  \"cta_url\": \"https://api.solidschooldigitals.xyz/studio\"
}";

        $provider = strtolower((string) SystemSetting::get('ai_provider', 'openai'));
        $apiKey = SystemSetting::get('ai_api_key', config('vedit.ai_key'));
        $model = SystemSetting::get('ai_model', $provider === 'anthropic' ? 'claude-3-5-sonnet-20241022' : 'gpt-4o');
        $baseUrl = rtrim((string) SystemSetting::get('ai_base_url', 'https://api.openai.com/v1'), '/');

        try {
            if (!empty($apiKey)) {
                $content = '';
                if ($provider === 'anthropic') {
                    $res = Http::withHeaders([
                        'x-api-key' => $apiKey,
                        'anthropic-version' => '2023-06-01',
                        'content-type' => 'application/json',
                    ])->timeout(45)->post('https://api.anthropic.com/v1/messages', [
                        'model' => $model,
                        'max_tokens' => 1200,
                        'messages' => [['role' => 'user', 'content' => $prompt]],
                    ]);
                    if ($res->ok()) {
                        $content = (string) $res->json('content.0.text', '');
                    }
                } else {
                    $endpoint = str_ends_with($baseUrl, '/chat/completions') ? $baseUrl : $baseUrl . '/chat/completions';
                    $res = Http::withToken($apiKey)
                        ->timeout(45)
                        ->post($endpoint, [
                            'model' => $model,
                            'messages' => [
                                ['role' => 'system', 'content' => 'Return only valid JSON with the requested keys.'],
                                ['role' => 'user', 'content' => $prompt],
                            ],
                            'response_format' => ['type' => 'json_object'],
                        ]);
                    if ($res->ok()) {
                        $content = (string) $res->json('choices.0.message.content', '');
                    }
                }

                $jsonStart = strpos($content, '{');
                $jsonEnd = strrpos($content, '}');
                if ($jsonStart !== false && $jsonEnd !== false) {
                    $parsed = json_decode(substr($content, $jsonStart, $jsonEnd - $jsonStart + 1), true);
                    if (is_array($parsed) && !empty($parsed['subject'])) {
                        return response()->json($parsed);
                    }
                }
            }
        } catch (\Throwable $e) {}

        // High quality fallback generation if AI key is offline
        return response()->json([
            'subject' => 'Transform your raw footage into viral reels with Vedit',
            'preview_text' => 'AI automatic silences removal, 9:16 reframe, and captions.',
            'headline' => 'Supercharge Your Video Workflow',
            'greeting' => 'Hi {{name}},',
            'body' => "We built Vedit to eliminate the hours spent manually trimming silences and sizing clips. With Vedit Studio, simply upload your video and our AI engine automatically detects speech, trims dead air, and produces a dynamic vertical reel ready for TikTok and Reels.",
            'call_to_action' => 'Open Vedit Studio',
            'cta_url' => 'https://api.solidschooldigitals.xyz/studio',
        ]);
    }

    // ---------------- 4. Visual Email Templates ----------------
    public function templates(Request $request)
    {
        $templates = CrmEmailTemplate::orderBy('created_at', 'desc')->get();
        if ($templates->isEmpty()) {
            // Seed default templates
            $templates = collect([
                CrmEmailTemplate::create([
                    'name' => 'Modern Product Announcement',
                    'category' => 'announcement',
                    'subject' => 'Introducing Vedit AI Video Studio 2.0',
                    'preview_text' => 'Instant silence detection, vertical reframe and subtitle sync.',
                    'html_content' => self::getDefaultTemplateHtml('Introducing Vedit AI Video Studio 2.0', 'Turn hours of footage into punchy, high-impact vertical videos in minutes.'),
                    'created_by' => $request->user()->id,
                ]),
                CrmEmailTemplate::create([
                    'name' => 'High-Conversion Promotional Offer',
                    'category' => 'promotion',
                    'subject' => 'Exclusive Creator Discount on Vedit Pro',
                    'preview_text' => 'Unlock unlimited AI video processing and priority rendering.',
                    'html_content' => self::getDefaultTemplateHtml('Level Up Your Video Creation', 'Upgrade to Vedit Pro today and get 150 monthly rendering credits, 4K export, and zero watermarks.'),
                    'created_by' => $request->user()->id,
                ]),
            ]);
        }

        return response()->json($templates);
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|string|max:50',
            'subject' => 'required|string|max:200',
            'preview_text' => 'nullable|string|max:200',
            'html_content' => 'required|string',
        ]);

        $template = CrmEmailTemplate::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        AdminAuditLog::log($request->user(), 'create_template', 'CrmEmailTemplate', $template->id, ['name' => $template->name]);

        return response()->json($template, 201);
    }

    public function updateTemplate(Request $request, $id)
    {
        $template = CrmEmailTemplate::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:100',
            'category' => 'sometimes|string|max:50',
            'subject' => 'sometimes|string|max:200',
            'preview_text' => 'nullable|string|max:200',
            'html_content' => 'sometimes|string',
        ]);

        $template->update($data);

        AdminAuditLog::log($request->user(), 'update_template', 'CrmEmailTemplate', $template->id, ['name' => $template->name]);

        return response()->json($template);
    }

    public function deleteTemplate(Request $request, $id)
    {
        $template = CrmEmailTemplate::findOrFail($id);
        $name = $template->name;
        $template->delete();

        AdminAuditLog::log($request->user(), 'delete_template', 'CrmEmailTemplate', $id, ['name' => $name]);

        return response()->json(['message' => 'Template deleted successfully.']);
    }

    // ---------------- 5. Campaigns Management ----------------
    public function campaigns(Request $request)
    {
        $campaigns = CrmCampaign::with(['creator', 'approver'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json($campaigns);
    }

    public function storeCampaign(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'objective' => 'nullable|string|max:255',
            'subject' => 'required|string|max:255',
            'preview_text' => 'nullable|string|max:255',
            'html_content' => 'required|string',
            'recipient_count' => 'nullable|integer|min:0',
        ]);

        // Ensure registered users are synced so recipient count is accurate
        $this->syncRegisteredUsersToLeads();
        $defaultRecipients = CrmLead::where('marketing_consent', true)->count();

        $campaign = CrmCampaign::create([
            'name' => mb_substr(trim($data['name']), 0, 250),
            'objective' => isset($data['objective']) ? mb_substr(trim($data['objective']), 0, 250) : null,
            'subject' => mb_substr(trim($data['subject']), 0, 250),
            'preview_text' => isset($data['preview_text']) ? mb_substr(trim($data['preview_text']), 0, 250) : null,
            'html_content' => $data['html_content'],
            'recipient_count' => $data['recipient_count'] ?? $defaultRecipients,
            'status' => 'pending_approval',
            'created_by' => $request->user()->id,
        ]);

        AdminAuditLog::log($request->user(), 'create_campaign', 'CrmCampaign', $campaign->id, [
            'name' => $campaign->name,
            'status' => 'pending_approval',
        ]);

        return response()->json($campaign, 201);
    }

    public function approveCampaign(Request $request, $id)
    {
        $campaign = CrmCampaign::findOrFail($id);
        $admin = $request->user();

        if (!$admin->hasRole(['super_admin', 'admin'])) {
            return response()->json(['message' => 'Only Super Admins or Administrators can approve marketing campaigns.'], 403);
        }

        $campaign->update([
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        AdminAuditLog::log($admin, 'approve_campaign', 'CrmCampaign', $campaign->id, [
            'campaign_name' => $campaign->name,
        ]);

        return response()->json([
            'message' => 'Campaign approved successfully.',
            'campaign' => $campaign,
        ]);
    }

    protected function configureDynamicMailer(): array
    {
        $host = trim((string) SystemSetting::get('mail_host', config('mail.mailers.smtp.host', '')));
        $port = (int) SystemSetting::get('mail_port', config('mail.mailers.smtp.port', 587));
        $username = trim((string) SystemSetting::get('mail_username', config('mail.mailers.smtp.username', '')));
        $password = (string) SystemSetting::get('mail_password', config('mail.mailers.smtp.password', ''));
        $encryption = trim((string) SystemSetting::get('mail_encryption', config('mail.mailers.smtp.encryption', 'tls')));
        $fromAddress = trim((string) SystemSetting::get('mail_from_address', config('mail.from.address', 'noreply@solidschooldigitals.xyz')));
        $fromName = trim((string) SystemSetting::get('mail_from_name', config('mail.from.name', 'Vedit Studio')));

        if ($host !== '') {
            Config::set('mail.default', 'smtp');
            Config::set('mail.mailers.smtp.host', $host);
            Config::set('mail.mailers.smtp.port', $port ?: 587);
            Config::set('mail.mailers.smtp.username', $username ?: null);
            Config::set('mail.mailers.smtp.password', $password ?: null);
            Config::set('mail.mailers.smtp.encryption', $encryption !== 'none' ? ($encryption ?: 'tls') : null);
        }
        Config::set('mail.from.address', $fromAddress ?: 'noreply@solidschooldigitals.xyz');
        Config::set('mail.from.name', $fromName ?: 'Vedit Studio');

        return ['configured' => $host !== '', 'from_address' => $fromAddress, 'from_name' => $fromName];
    }

    protected function personalizeEmailHtml(string $html, string $email, string $name = 'Creator'): string
    {
        $unsubUrl = url('/api/unsubscribe?email=' . urlencode($email));
        $out = str_replace(
            ['{{name}}', '{{email}}', 'https://api.solidschooldigitals.xyz/api/unsubscribe'],
            [e($name), e($email), $unsubUrl],
            $html
        );
        return $out;
    }

    public function sendCampaign(Request $request, $id)
    {
        $campaign = CrmCampaign::findOrFail($id);
        $admin = $request->user();

        if (!in_array($campaign->status, ['approved', 'scheduled'])) {
            return response()->json(['message' => 'Cannot launch: Campaign must be approved before sending.'], 422);
        }

        $mailerInfo = $this->configureDynamicMailer();
        if (!$mailerInfo['configured'] && config('mail.default') === 'log') {
            return response()->json([
                'message' => 'SMTP is not configured. Please configure Email/SMTP settings in Developer Settings before launching a live campaign.',
            ], 422);
        }

        $this->syncRegisteredUsersToLeads();
        $suppressedEmails = CrmSuppression::pluck('email')->map(fn($e) => strtolower(trim((string) $e)))->toArray();

        $leads = CrmLead::where('marketing_consent', true)
            ->whereNotIn('email', $suppressedEmails)
            ->get(['email', 'first_name']);

        $recipientsMap = [];
        foreach ($leads as $lead) {
            $e = strtolower(trim((string) $lead->email));
            if ($e !== '' && !in_array($e, $suppressedEmails, true)) {
                $recipientsMap[$e] = $lead->first_name ?: 'Creator';
            }
        }

        $sentCount = 0;
        $failedCount = 0;

        foreach ($recipientsMap as $email => $name) {
            $html = $this->personalizeEmailHtml($campaign->html_content, $email, $name);
            try {
                Mail::html($html, function ($message) use ($email, $campaign) {
                    $message->to($email)->subject($campaign->subject);
                });
                CrmCampaignRecipient::create([
                    'campaign_id' => $campaign->id,
                    'email' => $email,
                    'status' => 'sent',
                ]);
                $sentCount++;
            } catch (\Throwable $e) {
                CrmCampaignRecipient::create([
                    'campaign_id' => $campaign->id,
                    'email' => $email,
                    'status' => 'failed',
                    'error_message' => mb_substr($e->getMessage(), 0, 250),
                ]);
                $failedCount++;
            }
        }

        $totalCount = count($recipientsMap);
        $campaign->update([
            'status' => $sentCount > 0 ? 'sent' : 'failed',
            'sent_at' => $sentCount > 0 ? now() : null,
            'recipient_count' => $totalCount,
        ]);

        AdminAuditLog::log($admin, 'send_campaign', 'CrmCampaign', $campaign->id, [
            'campaign_name' => $campaign->name,
            'recipient_count' => $totalCount,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);

        return response()->json([
            'message' => "Campaign processed: {$sentCount} sent, {$failedCount} failed (out of {$totalCount} recipients).",
            'campaign' => $campaign,
            'recipient_count' => $totalCount,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);
    }

    // ---------------- 6. Test Email Delivery ----------------
    public function sendTestEmail(Request $request)
    {
        $request->validate([
            'to' => 'required|email',
            'subject' => 'nullable|string',
            'html_content' => 'nullable|string',
        ]);

        $to = strtolower(trim($request->to));
        $subject = $request->input('subject', 'Vedit Test Email Delivery');
        $html = $this->personalizeEmailHtml(
            $request->input('html_content', '<p>This is a test email sent from the Vedit Developer Control Centre.</p>'),
            $to,
            'Admin'
        );

        $this->configureDynamicMailer();

        try {
            Mail::html($html, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'SMTP delivery failed: ' . $e->getMessage(),
            ], 500);
        }

        AdminAuditLog::log($request->user(), 'send_test_email', null, null, ['recipient' => $to]);

        return response()->json([
            'success' => true,
            'message' => "Test email sent via SMTP to {$to}.",
            'details' => [
                'recipient' => $to,
                'subject' => $subject,
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    }

    // ---------------- 7. Analytics & Revenue Attribution ----------------
    public function analytics(Request $request)
    {
        $campaignsCount = CrmCampaign::count();
        $campaignsSent = CrmCampaign::where('status', 'sent')->count();
        $totalRecipients = CrmCampaignRecipient::count();
        $delivered = CrmCampaignRecipient::whereIn('status', ['sent', 'delivered', 'opened', 'clicked'])->count();
        $opened = CrmCampaignRecipient::whereIn('status', ['opened', 'clicked'])->count();
        $clicked = CrmCampaignRecipient::where('status', 'clicked')->count();
        $bounced = CrmCampaignRecipient::where('status', 'bounced')->count();
        $suppressionsCount = CrmSuppression::count();

        // Conversions: Leads that converted to users
        $convertedLeads = CrmLead::where('stage', 'converted')->count();

        $deliveryRate = $totalRecipients > 0 ? round(($delivered / $totalRecipients) * 100, 1) : 0.0;
        $openRate = $delivered > 0 ? round(($opened / $delivered) * 100, 1) : 0.0;
        $clickRate = $delivered > 0 ? round(($clicked / $delivered) * 100, 1) : 0.0;

        return response()->json([
            'overview' => [
                'campaigns_created' => $campaignsCount,
                'campaigns_sent' => $campaignsSent,
                'total_recipients' => $totalRecipients,
                'delivery_rate_percent' => $deliveryRate,
                'open_rate_percent' => $openRate,
                'click_rate_percent' => $clickRate,
                'bounces' => $bounced,
                'suppressions' => $suppressionsCount,
                'converted_leads' => $convertedLeads,
            ],
            'recent_deliveries' => CrmCampaignRecipient::with('campaign')->orderBy('created_at', 'desc')->take(10)->get(),
        ]);
    }

    // ---------------- 8. Compliance & Suppression List ----------------
    public function suppressions(Request $request)
    {
        $suppressions = CrmSuppression::orderBy('created_at', 'desc')->paginate(20);
        return response()->json($suppressions);
    }

    public function storeSuppression(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:crm_suppressions,email',
            'reason' => 'required|string|in:unsubscribe,bounce,complaint,manual',
        ]);

        $suppression = CrmSuppression::create([
            'email' => strtolower(trim($request->email)),
            'reason' => $request->reason,
        ]);

        AdminAuditLog::log($request->user(), 'add_suppression', 'CrmSuppression', $suppression->id, [
            'email' => $suppression->email,
            'reason' => $suppression->reason,
        ]);

        return response()->json([
            'message' => 'Email added to suppression list.',
            'suppression' => $suppression,
        ], 201);
    }

    public function deleteSuppression(Request $request, $id)
    {
        $suppression = CrmSuppression::findOrFail($id);
        $email = $suppression->email;
        $suppression->delete();

        AdminAuditLog::log($request->user(), 'remove_suppression', 'CrmSuppression', $id, ['email' => $email]);

        return response()->json(['message' => 'Email removed from suppression list.']);
    }

    // ---------------- 9. Hybrid Routine Automations ----------------
    public function automations(Request $request)
    {
        $automations = CrmAutomation::all();
        if ($automations->isEmpty()) {
            $automations = collect([
                CrmAutomation::create([
                    'name' => 'New User Welcome & Onboarding',
                    'trigger_type' => 'user_registered',
                    'is_active' => true,
                    'is_routine' => true,
                    'config' => ['delay_minutes' => 0],
                ]),
                CrmAutomation::create([
                    'name' => 'First Video Edit Celebration',
                    'trigger_type' => 'first_edit',
                    'is_active' => true,
                    'is_routine' => true,
                    'config' => ['delay_minutes' => 5],
                ]),
                CrmAutomation::create([
                    'name' => 'Low Credit Balance Alert',
                    'trigger_type' => 'low_credits',
                    'is_active' => true,
                    'is_routine' => true,
                    'config' => ['threshold' => 1],
                ]),
                CrmAutomation::create([
                    'name' => 'Subscription Renewal Reminder',
                    'trigger_type' => 'renewal_reminder',
                    'is_active' => true,
                    'is_routine' => true,
                    'config' => ['days_before' => 3],
                ]),
            ]);
        }

        return response()->json($automations);
    }

    public function toggleAutomation(Request $request, $id)
    {
        $automation = CrmAutomation::findOrFail($id);
        $automation->update([
            'is_active' => !$automation->is_active,
        ]);

        AdminAuditLog::log($request->user(), 'toggle_automation', 'CrmAutomation', $automation->id, [
            'is_active' => $automation->is_active,
        ]);

        return response()->json($automation);
    }

    // ---------------- Helper Methods ----------------
    private static function getDefaultTemplateHtml(string $headline, string $body): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { margin: 0; padding: 0; background: #0B0F19; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #F3F4F6; }
  .wrapper { max-width: 600px; margin: 40px auto; background: #162035; border: 1px solid #24324f; border-radius: 12px; overflow: hidden; }
  .header { padding: 32px 32px 20px; background: #101626; border-bottom: 1px solid #24324f; text-align: center; }
  .logo { font-size: 24px; font-weight: 800; color: #8B5CF6; letter-spacing: -0.5px; }
  .content { padding: 36px 32px; }
  .headline { font-size: 22px; font-weight: 700; color: #FFFFFF; margin-bottom: 16px; line-height: 1.3; }
  .body-text { font-size: 15px; color: #94A3B8; line-height: 1.6; margin-bottom: 28px; }
  .cta-btn { display: inline-block; background: #8B5CF6; color: #FFFFFF; font-weight: 600; text-decoration: none; padding: 14px 28px; border-radius: 8px; font-size: 15px; }
  .footer { padding: 24px 32px; background: #101626; border-top: 1px solid #24324f; font-size: 12px; color: #64748B; text-align: center; }
  .footer a { color: #8B5CF6; text-decoration: none; }
</style>
</head>
<body>
  <div class="wrapper">
    <div class="header">
      <div class="logo">✂️ VEDIT STUDIO</div>
    </div>
    <div class="content">
      <div class="headline">{$headline}</div>
      <div class="body-text">{$body}</div>
      <div style="text-align: center; margin-top: 20px;">
        <a href="https://api.solidschooldigitals.xyz/studio" class="cta-btn">Open Vedit Studio &rarr;</a>
      </div>
    </div>
    <div class="footer">
      <p>&copy; 2026 Vedit AI Technologies. All rights reserved.</p>
      <p style="margin-top: 8px;"><a href="https://api.solidschooldigitals.xyz/api/unsubscribe?email={{email}}">Unsubscribe from marketing emails</a></p>
    </div>
  </div>
</body>
</html>
HTML;
    }
}
