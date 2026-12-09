<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A6: POST /api/admin/users/{user}/deactivate and /activate.
 */
class AccountActivationTest extends TestCase
{
    use RefreshDatabase;

    private function deactivateUrl(User $user): string
    {
        return "/api/admin/users/{$user->id}/deactivate";
    }

    private function activateUrl(User $user): string
    {
        return "/api/admin/users/{$user->id}/activate";
    }

    public function test_an_admin_deactivates_an_account_and_its_tokens_are_revoked(): void
    {
        $vendor = User::factory()->vendor()->create();
        $vendorToken = $vendor->createToken('pegay-spa')->plainTextToken;

        $this->withToken($vendorToken)->getJson('/api/me')->assertOk();
        $this->app['auth']->forgetGuards();

        $adminToken = User::factory()->admin()->create()->createToken('pegay-spa')->plainTextToken;

        $this->withToken($adminToken)->postJson($this->deactivateUrl($vendor))
            ->assertOk()
            ->assertJsonPath('data.user_id', $vendor->id)
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.vendor.vendor_id', $vendor->vendorProfile->id);

        $this->assertFalse($vendor->fresh()->is_active);
        $this->assertSame(0, $vendor->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($vendorToken)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_a_deactivated_user_can_no_longer_log_in(): void
    {
        $recipient = User::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson($this->deactivateUrl($recipient))->assertOk();

        $this->postJson('/api/auth/login', ['email' => $recipient->email, 'password' => 'password'])
            ->assertForbidden();
    }

    public function test_an_admin_reactivates_an_account(): void
    {
        $charity = User::factory()->charity()->deactivated()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson($this->activateUrl($charity))
            ->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.charity.charity_id', $charity->charityProfile->id);

        $this->assertTrue($charity->fresh()->is_active);
    }

    public function test_admin_accounts_cannot_be_deactivated_or_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson($this->deactivateUrl($admin))->assertUnprocessable();
        $this->postJson($this->deactivateUrl($otherAdmin))->assertUnprocessable();
        $this->postJson($this->activateUrl($otherAdmin))->assertUnprocessable();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_other_roles_get_403(): void
    {
        $target = User::factory()->create();

        foreach ([User::factory()->vendor()->create(), User::factory()->charity()->create(), User::factory()->create()] as $user) {
            Sanctum::actingAs($user);

            $this->postJson($this->deactivateUrl($target))->assertForbidden();
            $this->postJson($this->activateUrl($target))->assertForbidden();
        }

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_guests_get_401(): void
    {
        $target = User::factory()->create();

        $this->postJson($this->deactivateUrl($target))->assertUnauthorized();
        $this->postJson($this->activateUrl($target))->assertUnauthorized();
    }

    public function test_an_unknown_user_gets_404(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/admin/users/999999/deactivate')
            ->assertNotFound()
            ->assertJsonPath('message', 'Record not found.');
    }
}
