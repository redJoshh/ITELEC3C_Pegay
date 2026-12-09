<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * A2: POST /api/auth/otp/verify, GET /api/me and POST /api/auth/logout.
 */
class VerifyOtpTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/auth/otp/verify';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->freezeSecond();
    }

    /**
     * Logs in and returns the plain code from the email that was sent.
     */
    private function requestCode(User $user): string
    {
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])->assertOk();

        return Mail::sent(OtpCodeMail::class)->last()->code;
    }

    public function test_a_valid_code_returns_a_token_and_the_user_with_their_role(): void
    {
        $user = User::factory()->vendor()->create();
        $code = $this->requestCode($user);

        $this->postJson(self::URL, ['email' => $user->email, 'code' => $code])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['user_id', 'role', 'verification_status']])
            ->assertJsonPath('user.role', 'vendor');

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_the_code_is_stored_hashed_not_in_plain_text(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        $stored = $user->otps()->value('code');

        $this->assertNotSame($code, $stored);
        $this->assertTrue(Hash::check($code, $stored));
    }

    public function test_a_code_works_only_once(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        $this->postJson(self::URL, ['email' => $user->email, 'code' => $code])->assertOk();

        $this->postJson(self::URL, ['email' => $user->email, 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_an_expired_code_is_refused(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        $this->travel(5)->minutes();
        $this->travel(1)->seconds();

        $this->postJson(self::URL, ['email' => $user->email, 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_five_wrong_attempts_invalidate_the_code(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(self::URL, ['email' => $user->email, 'code' => '000000'])->assertUnprocessable();
        }

        $this->postJson(self::URL, ['email' => $user->email, 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_deactivated_account_cannot_verify_a_code(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        $user->is_active = false;
        $user->save();

        $this->postJson(self::URL, ['email' => $user->email, 'code' => $code])->assertUnprocessable();
    }

    public function test_the_code_must_be_six_digits(): void
    {
        $this->postJson(self::URL, ['email' => 'someone@pegay.test', 'code' => '12ab'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $this->postJson(self::URL, ['email' => $user->email, 'code' => $this->requestCode($user)])->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.user_id', $user->id);
        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }
}
