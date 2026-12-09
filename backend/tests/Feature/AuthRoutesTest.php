<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Smoke tests that Dev A's auth endpoints still work after the Sprint 0
 * route split, config rename and schema changes.
 */
class AuthRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_login_validates_its_input(): void
    {
        $this->postJson('/api/auth/login')->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_issues_an_otp_and_reads_the_pegay_config(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJson(['otp_required' => true, 'resend_in' => 60])
            ->assertJsonMissingPath('token');
    }

    public function test_a_valid_otp_returns_a_token_and_the_user_with_verification_fields(): void
    {
        $user = User::factory()->charity()->create();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])->assertOk();

        $code = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $token = $this->postJson('/api/auth/otp/verify', ['email' => $user->email, 'code' => $code])
            ->assertOk()
            ->assertJsonPath('user.role', 'charity')
            ->assertJsonPath('user.verification_status', 'verified')
            ->assertJsonPath('user.is_verified', true)
            ->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.email', $user->email);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_starter_kit_routes_are_gone(): void
    {
        $this->post('/forgot-password')->assertNotFound();
        $this->getJson('/api/user')->assertNotFound();
    }
}
