<?php

namespace App\Services;

use App\Models\CrmAutomation;
use App\Models\CrmSuppression;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CrmAutomationService
{
    /**
     * Trigger an active CRM automation for a user (safe, idempotent, respects suppressions & cooldowns).
     */
    public function trigger(string $triggerType, User $user, array $context = []): bool
    {
        $email = strtolower(trim((string) $user->email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Respect suppression/unsubscribe list
        if (CrmSuppression::where('email', $email)->exists()) {
            return false;
        }

        $automation = CrmAutomation::where('trigger_type', $triggerType)
            ->where('is_active', true)
            ->first();

        if (!$automation) {
            return false;
        }

        // Prevent duplicate sends: once-ever for onboarding/first_edit, 24h cooldown for low_credits/renewal
        $recentQuery = DB::table('crm_automation_logs')
            ->where('automation_id', $automation->id)
            ->where('recipient_email', $email)
            ->where('status', 'success');

        if (in_array($triggerType, ['low_credits', 'renewal_reminder'], true)) {
            $recentQuery->where('created_at', '>=', now()->subHours(24));
        }
        if ($recentQuery->exists()) {
            return false;
        }

        // Apply dynamic SMTP settings if configured in SystemSetting (otherwise uses .env Gmail SMTP)
        $this->configureMailer();

        [$subject, $html] = $this->buildEmailContent($triggerType, $user, $email, $context);

        try {
            Mail::html($html, function ($message) use ($email, $subject) {
                $message->to($email)->subject($subject);
            });

            DB::table('crm_automation_logs')->insert([
                'automation_id' => $automation->id,
                'recipient_email' => $email,
                'trigger_event' => $triggerType,
                'action_taken' => 'email_sent',
                'status' => 'success',
                'details' => json_encode(['subject' => $subject]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        } catch (\Throwable $e) {
            DB::table('crm_automation_logs')->insert([
                'automation_id' => $automation->id,
                'recipient_email' => $email,
                'trigger_event' => $triggerType,
                'action_taken' => 'email_failed',
                'status' => 'failed',
                'details' => json_encode(['error' => mb_substr($e->getMessage(), 0, 250)]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return false;
        }
    }

    protected function configureMailer(): void
    {
        $host = trim((string) SystemSetting::get('mail_host', ''));
        if ($host !== '') {
            Config::set('mail.default', 'smtp');
            Config::set('mail.mailers.smtp.host', $host);
            Config::set('mail.mailers.smtp.port', (int) SystemSetting::get('mail_port', 587));
            Config::set('mail.mailers.smtp.username', SystemSetting::get('mail_username'));
            Config::set('mail.mailers.smtp.password', SystemSetting::get('mail_password'));
            $enc = trim((string) SystemSetting::get('mail_encryption', 'tls'));
            Config::set('mail.mailers.smtp.encryption', $enc !== 'none' ? ($enc ?: 'tls') : null);
        }
        $fromAddr = trim((string) SystemSetting::get('mail_from_address', ''));
        if ($fromAddr !== '') {
            Config::set('mail.from.address', $fromAddr);
        }
        $fromName = trim((string) SystemSetting::get('mail_from_name', ''));
        if ($fromName !== '') {
            Config::set('mail.from.name', $fromName);
        }
    }

    protected function buildEmailContent(string $triggerType, User $user, string $email, array $context): array
    {
        $name = e($user->name ?: 'Creator');
        $studioUrl = url('/studio');
        $unsubUrl = url('/api/unsubscribe?email=' . urlencode($email));
        $credits = $context['credits'] ?? $user->creditBalance();

        if ($triggerType === 'user_registered') {
            $subject = 'Welcome to Vedit AI Video Studio!';
            $headline = "Welcome to Vedit, {$name}!";
            $body = "Your Vedit Studio account is ready with <strong>{$credits} free credits</strong>. Upload your clips, pick an AI editing style, and let Vedit cut silences, reframe to 9:16, and export in minutes.";
            $cta = 'Open Vedit Studio';
        } elseif ($triggerType === 'first_edit') {
            $subject = 'Your first AI video edit is underway!';
            $headline = "Nice work on your first edit, {$name}!";
            $body = 'You just launched your first AI-powered edit in Vedit Studio. You can fine-tune individual clips on the timeline, add captions, or export straight to MP4 anytime.';
            $cta = 'Continue Editing';
        } elseif ($triggerType === 'low_credits') {
            $subject = 'Your Vedit credit balance is running low';
            $headline = "You have {$credits} credit(s) remaining";
            $body = "Hi {$name}, your Vedit Studio balance is down to <strong>{$credits} credit(s)</strong>. Top up anytime with Paystack or earn free credits in the Vedit mobile app so your next edit never has to wait.";
            $cta = 'Top Up Credits';
        } else {
            $subject = 'Vedit Studio Update';
            $headline = "Hello {$name}";
            $body = 'Thank you for creating with Vedit AI Video Studio.';
            $cta = 'Open Vedit Studio';
        }

        $html = <<<HTML
<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background:#0b0b12;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#f3f4f6;">
  <div style="max-width:580px;margin:32px auto;background:#131320;border:1px solid #26263d;border-radius:14px;overflow:hidden;">
    <div style="padding:24px;background:#0f0f1a;border-bottom:1px solid #26263d;text-align:center;">
      <strong style="font-size:20px;color:#a855f7;">✂️ VEDIT STUDIO</strong>
    </div>
    <div style="padding:28px;">
      <h2 style="margin:0 0 12px;color:#ffffff;font-size:20px;">{$headline}</h2>
      <p style="margin:0 0 24px;color:#cbd5e1;font-size:15px;line-height:1.6;">{$body}</p>
      <div style="text-align:center;">
        <a href="{$studioUrl}" style="display:inline-block;background:#9333ea;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:10px;">{$cta}</a>
      </div>
    </div>
    <div style="padding:18px 24px;background:#0f0f1a;border-top:1px solid #26263d;text-align:center;font-size:12px;color:#64748b;">
      <p style="margin:0 0 6px;">&copy; 2026 Vedit AI Studio</p>
      <a href="{$unsubUrl}" style="color:#a855f7;text-decoration:none;">Unsubscribe from automated emails</a>
    </div>
  </div>
</body>
</html>
HTML;

        return [$subject, $html];
    }
}
