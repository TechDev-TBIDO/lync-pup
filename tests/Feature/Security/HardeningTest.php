<?php

namespace Tests\Feature\Security;

use App\Models\Startup;
use App\Services\VentureExitAiGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * IAS2 control C-03: transport, session and configuration hardening. Covers TC-14.
 */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('Strict-Transport-Security'); // plain http (local dev)
    }

    public function test_hsts_is_sent_over_https(): void
    {
        $response = $this->get('https://localhost/login');

        $response->assertHeader('Strict-Transport-Security');
        $this->assertStringContainsString('max-age=31536000', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }

    public function test_session_cookie_is_secure_by_default_in_production(): void
    {
        $config = file_get_contents(base_path('config/session.php'));

        $this->assertStringContainsString("env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')", $config);
    }

    public function test_env_example_ships_with_debug_off(): void
    {
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', file_get_contents(base_path('.env.example')));
    }

    public function test_gemini_key_is_sent_in_a_header_not_in_the_url(): void
    {
        config(['services.gemini.api_key' => 'TEST-KEY-123']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => []], 200)]);

        $startup = Startup::factory()->create();

        try {
            app(VentureExitAiGenerator::class)->generate($startup);
        } catch (\Throwable $e) {
            // The reply body is irrelevant here; only the outgoing request is inspected.
        }

        Http::assertSent(function (Request $request) {
            return ! str_contains($request->url(), 'key=')
                && ! str_contains($request->url(), 'TEST-KEY-123')
                && $request->hasHeader('x-goog-api-key', 'TEST-KEY-123');
        });
    }
}
