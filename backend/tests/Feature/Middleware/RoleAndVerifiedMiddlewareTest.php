<?php

namespace Tests\Feature\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The shared `role:` and `verified` middleware used by both developers' route files.
 */
class RoleAndVerifiedMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:sanctum', 'role:vendor'])->get('/api/_test/vendor-only', fn () => ['ok' => true]);
        Route::middleware(['api', 'auth:sanctum', 'role:charity,recipient'])->get('/api/_test/claimers', fn () => ['ok' => true]);
        Route::middleware(['api', 'auth:sanctum', 'verified'])->get('/api/_test/verified', fn () => ['ok' => true]);
    }

    public function test_role_allows_a_user_with_the_role(): void
    {
        Sanctum::actingAs(User::factory()->vendor()->create());

        $this->getJson('/api/_test/vendor-only')->assertOk();
    }

    public function test_role_allows_any_of_several_roles(): void
    {
        Sanctum::actingAs(User::factory()->charity()->create());
        $this->getJson('/api/_test/claimers')->assertOk();

        Sanctum::actingAs(User::factory()->recipient()->create());
        $this->getJson('/api/_test/claimers')->assertOk();
    }

    public function test_role_forbids_other_roles(): void
    {
        Sanctum::actingAs(User::factory()->recipient()->create());

        $this->getJson('/api/_test/vendor-only')
            ->assertForbidden()
            ->assertJsonPath('message', 'You do not have access to this action.');
    }

    public function test_role_forbids_an_admin_on_a_vendor_route(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/_test/vendor-only')->assertForbidden();
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/_test/vendor-only')->assertUnauthorized();
        $this->getJson('/api/_test/verified')->assertUnauthorized();
    }

    public function test_verified_allows_a_verified_active_user(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/_test/verified')->assertOk();
    }

    public function test_verified_forbids_pending_and_rejected_users(): void
    {
        Sanctum::actingAs(User::factory()->pending()->create());
        $this->getJson('/api/_test/verified')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account must be verified by an admin before you can do this.');

        Sanctum::actingAs(User::factory()->rejected()->create());
        $this->getJson('/api/_test/verified')->assertForbidden();
    }

    public function test_verified_forbids_deactivated_users(): void
    {
        Sanctum::actingAs(User::factory()->deactivated()->create());

        $this->getJson('/api/_test/verified')
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated.');
    }
}
