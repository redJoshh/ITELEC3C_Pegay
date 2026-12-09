<?php

namespace Tests\Feature\Me;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A11: PATCH /api/me.
 */
class UpdateAccountTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/me';

    /** A 1x1 transparent PNG. */
    private const PNG_DATA_URL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_a_user_updates_their_name_email_and_phone(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson(self::URL, [
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan@pegay.test',
            'phone_number' => '+63 917 111 2222',
        ])
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Juan Dela Cruz')
            ->assertJsonPath('data.email', 'juan@pegay.test');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'full_name' => 'Juan Dela Cruz', 'phone_number' => '+63 917 111 2222']);
    }

    public function test_fields_that_are_left_out_stay_unchanged(): void
    {
        $user = User::factory()->create(['full_name' => 'Original Name']);
        Sanctum::actingAs($user);

        $this->patchJson(self::URL, ['phone_number' => '+63 900 000 0000'])->assertOk();

        $this->assertSame('Original Name', $user->fresh()->full_name);
    }

    public function test_the_email_must_not_belong_to_someone_else_but_may_stay_the_same(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson(self::URL, ['email' => $other->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'That email is already used by another account.']);

        $this->patchJson(self::URL, ['email' => $user->email])->assertOk();
    }

    public function test_protected_fields_cannot_be_changed(): void
    {
        $user = User::factory()->pending()->create();
        Sanctum::actingAs($user);

        $this->patchJson(self::URL, [
            'full_name' => 'Sneaky',
            'verification_status' => 'verified',
            'is_active' => false,
            'role_id' => 1,
        ])->assertOk()->assertJsonPath('data.verification_status', 'pending');

        $fresh = $user->fresh();
        $this->assertTrue($fresh->is_active);
        $this->assertSame($user->role_id, $fresh->role_id);
    }

    public function test_an_avatar_data_url_is_saved_on_the_public_disk_and_returned_as_a_url(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $avatarUrl = $this->patchJson(self::URL, ['avatar' => self::PNG_DATA_URL])->assertOk()->json('data.avatar');

        $path = $user->fresh()->avatar;
        $this->assertStringStartsWith('avatars/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame(Storage::disk('public')->url($path), $avatarUrl);

        $this->patchJson(self::URL, ['full_name' => 'Same Avatar', 'avatar' => $avatarUrl])->assertOk();
        $this->assertSame($path, $user->fresh()->avatar);

        $this->patchJson(self::URL, ['avatar' => null])->assertOk()->assertJsonPath('data.avatar', null);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_the_avatar_must_be_an_image_data_url_of_at_most_two_megabytes(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson(self::URL, ['avatar' => 'https://example.com/me.png'])->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->patchJson(self::URL, ['avatar' => 'data:text/html;base64,PGgxPkhpPC9oMT4='])->assertUnprocessable()->assertJsonValidationErrors('avatar');

        $tooBig = 'data:image/png;base64,'.base64_encode(str_repeat('a', 2 * 1024 * 1024 + 1));
        $this->patchJson(self::URL, ['avatar' => $tooBig])->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }

    public function test_guests_get_401(): void
    {
        $this->patchJson(self::URL, ['full_name' => 'Nobody'])->assertUnauthorized();
    }
}
