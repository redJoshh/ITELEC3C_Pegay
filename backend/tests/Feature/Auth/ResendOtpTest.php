<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * A3: POST /api/auth/otp/resend.
 */
class ResendOtpTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/auth/otp/resend';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->freezeSecond();
    }

    public function test_resending_within_the_cooldown_is_refused_with_the_wait_time(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])->assertOk();

        $this->travel(20)->seconds();

        $this->postJson(self::URL, ['email' => $user->email])
            ->assertTooManyRequests()
            ->assertJsonPath('retry_after', 40);

        Mail::assertSentCount(1);
    }

    public function test_a_new_code_replaces_the_previous_one(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $oldCode = Mail::sent(OtpCodeMail::class)->last()->code;

        $this->travel(61)->seconds();

        $this->postJson(self::URL, ['email' => $user->email])->assertOk();
        $newCode = Mail::sent(OtpCodeMail::class)->last()->code;

        Mail::assertSentCount(2);
        $this->assertSame(1, $user->otps()->count());

        if ($oldCode !== $newCode) {
            $this->postJson('/api/auth/otp/verify', ['email' => $user->email, 'code' => $oldCode])->assertUnprocessable();
        }

        $this->postJson('/api/auth/otp/verify', ['email' => $user->email, 'code' => $newCode])->assertOk();
    }

    public function test_an_unknown_email_gets_the_same_answer_and_no_mail(): void
    {
        $this->postJson(self::URL, ['email' => 'nobody@pegay.test'])
            ->assertOk()
            ->assertJsonPath('message', 'If the account exists, a new code has been sent.');

        Mail::assertNothingSent();
    }

    public function test_a_deactivated_account_gets_no_new_code(): void
    {
        $user = User::factory()->deactivated()->create();

        $this->postJson(self::URL, ['email' => $user->email])->assertOk();

        Mail::assertNothingSent();
    }
}
