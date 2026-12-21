<?php

namespace Tests\Feature\Security;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * IAS2 control C-02: security event log. Covers TC-12.
 */
class SecurityLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'Admin',
            'account_status' => 'Active',
            'password' => Hash::make('Correct#Pass1'),
        ], $extra));
    }

    public function test_successful_login_is_recorded(): void
    {
        $admin = $this->admin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'Correct#Pass1', 'role' => 'Admin']);

        $row = SecurityEvent::where('event', 'login_success')->first();
        $this->assertNotNull($row);
        $this->assertSame($admin->id, $row->user_id);
    }

    public function test_failed_logins_and_lockout_are_recorded_without_the_password_or_email(): void
    {
        $admin = $this->admin();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $admin->email, 'password' => 'WrongSecret#'.$i, 'role' => 'Admin']);
        }

        $this->assertGreaterThanOrEqual(3, SecurityEvent::where('event', 'login_failed')->count());
        $this->assertGreaterThanOrEqual(1, SecurityEvent::where('event', 'login_lockout')->count());

        $dump = SecurityEvent::all()->toJson();
        $this->assertStringNotContainsString('WrongSecret', $dump);
        $this->assertStringNotContainsString($admin->email, $dump);
    }

    public function test_a_denied_request_is_recorded(): void
    {
        $founder = User::factory()->create(['role' => 'Startup', 'account_status' => 'Active']);

        $this->actingAs($founder)->get('/admin/admins');

        $this->assertTrue(
            SecurityEvent::where('event', 'access_denied')->orWhere('event', 'logout')->exists()
        );
    }

    public function test_403_on_super_admin_route_is_recorded(): void
    {
        $regularAdmin = $this->admin(['is_super_admin' => false]);

        $this->actingAs($regularAdmin)->get('/admin/security-log')->assertForbidden();

        $this->assertSame(1, SecurityEvent::where('event', 'access_denied')->count());
    }

    public function test_super_admin_can_open_the_log_and_regular_admin_cannot(): void
    {
        $super = $this->admin(['is_super_admin' => true]);
        SecurityEvent::create(['event' => 'login_success', 'created_at' => now()]);

        $this->actingAs($super)->get('/admin/security-log')->assertOk()->assertSee('login_success');

        $this->actingAs($this->admin(['is_super_admin' => false]))->get('/admin/security-log')->assertForbidden();
    }

    public function test_tokens_in_paths_and_sensitive_context_keys_are_not_stored(): void
    {
        \App\Support\SecurityLog::record('probe', ['password' => 'hunter2', 'note' => 'ok', 'api_key' => 'abc']);

        $row = SecurityEvent::where('event', 'probe')->first();
        $this->assertSame(['note' => 'ok'], $row->detail);
        $this->assertSame('/{redacted}', \App\Support\SecurityLog::cleanPath('/'.str_repeat('a', 40)));
    }
}
