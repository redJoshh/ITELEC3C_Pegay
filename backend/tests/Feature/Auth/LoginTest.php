<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * A1: POST /api/auth/login sends an OTP and never issues a token.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/auth/login';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_correct_credentials_email_a_code_and_return_a_challenge_without_a_token(): void
    {
        $user = User::factory()->create();

        $this->postJson(self::URL, ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJson(['otp_required' => true, 'email' => $user->email, 'resend_in' => 60])
            ->assertJsonMissingPath('token');

        Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail): bool => $mail->hasTo($user->email)
            && preg_match('/^\d{6}$/', $mail->code) === 1);
        $this->assertSame(1, $user->otps()->count());
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_an_unknown_email_and_a_wrong_password_get_the_same_answer(): void
    {
        $user = User::factory()->create();

        $unknownEmail = $this->postJson(self::URL, ['email' => 'nobody@pegay.test', 'password' => 'password'])
            ->assertUnprocessable()
            ->json();

        $wrongPassword = $this->postJson(self::URL, ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->json();

        $this->assertSame($unknownEmail, $wrongPassword);
        Mail::assertNothingSent();
    }

    public function test_a_deactivated_account_is_refused_and_gets_no_code(): void
    {
        $user = User::factory()->deactivated()->create();

        $this->postJson(self::URL, ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated.');

        Mail::assertNothingSent();
    }

    public function test_it_validates_its_input(): void
    {
        $this->postJson(self::URL, ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_it_is_rate_limited_to_five_attempts_a_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(self::URL, ['email' => 'nobody@pegay.test', 'password' => 'x'])->assertUnprocessable();
        }

        $this->postJson(self::URL, ['email' => 'nobody@pegay.test', 'password' => 'x'])->assertTooManyRequests();
    }
}
