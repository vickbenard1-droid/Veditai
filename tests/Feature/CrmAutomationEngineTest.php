<?php

namespace Tests\Feature;

use App\Models\CrmAutomation;
use App\Models\CrmSuppression;
use App\Models\User;
use App\Services\CrmAutomationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrmAutomationEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('mail.default', 'array');
    }

    public function test_welcome_automation_fires_on_register_and_never_double_sends(): void
    {
        $auto = CrmAutomation::create([
            'name' => 'New User Welcome',
            'trigger_type' => 'user_registered',
            'is_active' => true,
            'is_routine' => true,
        ]);

        $res = $this->postJson('/api/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@vedit.test',
            'password' => 'Password123!',
        ]);
        $res->assertStatus(201);

        $this->assertEquals(1, DB::table('crm_automation_logs')
            ->where('automation_id', $auto->id)
            ->where('recipient_email', 'ada@vedit.test')
            ->where('status', 'success')
            ->count());

        // Calling trigger again must NOT send a second welcome email
        $user = User::where('email', 'ada@vedit.test')->first();
        $this->assertFalse(app(CrmAutomationService::class)->trigger('user_registered', $user));
    }

    public function test_suppressed_or_inactive_automation_does_not_send(): void
    {
        $auto = CrmAutomation::create([
            'name' => 'Low Credit Alert',
            'trigger_type' => 'low_credits',
            'is_active' => true,
            'is_routine' => true,
        ]);

        $user = User::factory()->create(['email' => 'blocked@vedit.test']);
        CrmSuppression::create(['email' => 'blocked@vedit.test', 'reason' => 'unsubscribe']);

        $this->assertFalse(app(CrmAutomationService::class)->trigger('low_credits', $user, ['credits' => 1]));

        // Inactive automation also does not send
        $user2 = User::factory()->create(['email' => 'active@vedit.test']);
        $auto->update(['is_active' => false]);
        $this->assertFalse(app(CrmAutomationService::class)->trigger('low_credits', $user2, ['credits' => 0]));
    }

    public function test_low_credits_sends_and_enforces_24h_cooldown(): void
    {
        $auto = CrmAutomation::create([
            'name' => 'Low Credit Alert',
            'trigger_type' => 'low_credits',
            'is_active' => true,
            'is_routine' => true,
        ]);

        $user = User::factory()->create(['email' => 'creator@vedit.test']);
        $svc = app(CrmAutomationService::class);

        $this->assertTrue($svc->trigger('low_credits', $user, ['credits' => 1]));
        // Second trigger within 24 hours is skipped
        $this->assertFalse($svc->trigger('low_credits', $user, ['credits' => 0]));

        $this->assertEquals(1, DB::table('crm_automation_logs')
            ->where('automation_id', $auto->id)
            ->where('recipient_email', 'creator@vedit.test')
            ->where('status', 'success')
            ->count());
    }
}
