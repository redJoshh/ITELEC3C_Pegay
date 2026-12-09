<?php

namespace Tests\Feature\Admin;

use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A5: GET /api/admin/users, approve, reject and the document download.
 */
class VerificationQueueTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/users';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function actingAsAdmin(): void
    {
        Sanctum::actingAs($this->admin);
    }

    public function test_it_lists_non_admin_users_with_pagination_and_stat_cards(): void
    {
        User::factory()->count(2)->create();
        User::factory()->pending()->create();
        User::factory()->rejected()->create();
        User::factory()->deactivated()->create();
        User::factory()->vendor()->pending()->create();
        $this->actingAsAdmin();

        $this->getJson(self::URL.'?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [['user_id', 'role', 'verification_status', 'is_active', 'documents' => ['id', 'permit']]],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'stats'],
            ])
            ->assertJsonPath('meta.total', 6)
            ->assertJsonPath('meta.stats', [
                'total' => 6,
                'verified' => 3,
                'pending' => 2,
                'rejected' => 1,
                'deactivated' => 1,
            ]);
    }

    public function test_it_filters_by_role_and_the_stats_follow_the_role(): void
    {
        $vendor = User::factory()->vendor()->pending()->create();
        User::factory()->vendor()->create();
        User::factory()->charity()->create();
        User::factory()->create();
        $this->actingAsAdmin();

        $this->getJson(self::URL.'?role=vendor&status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $vendor->id)
            ->assertJsonPath('data.0.vendor.vendor_name', $vendor->vendorProfile->vendor_name)
            ->assertJsonPath('meta.stats.total', 2)
            ->assertJsonPath('meta.stats.pending', 1);
    }

    public function test_it_filters_by_active_state(): void
    {
        $deactivated = User::factory()->deactivated()->create();
        User::factory()->create();
        $this->actingAsAdmin();

        $this->getJson(self::URL.'?status=deactivated')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $deactivated->id);

        $this->getJson(self::URL.'?status=active')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_search_matches_name_email_and_organization_name(): void
    {
        $byName = User::factory()->create(['full_name' => 'Lauryan Amigo']);
        $byEmail = User::factory()->create(['email' => 'unique-mailbox@pegay.test']);
        $vendor = User::factory()->vendor()->create();
        $vendor->vendorProfile->update(['vendor_name' => 'Green Leaf Bakery']);
        $charity = User::factory()->charity()->create();
        $charity->charityProfile->update(['charity_name' => 'Bayanihan Care Network']);
        $this->actingAsAdmin();

        $this->getJson(self::URL.'?search=Lauryan')->assertJsonCount(1, 'data')->assertJsonPath('data.0.user_id', $byName->id);
        $this->getJson(self::URL.'?search=unique-mailbox')->assertJsonCount(1, 'data')->assertJsonPath('data.0.user_id', $byEmail->id);
        $this->getJson(self::URL.'?search=Green Leaf')->assertJsonCount(1, 'data')->assertJsonPath('data.0.user_id', $vendor->id);
        $this->getJson(self::URL.'?search=Bayanihan')->assertJsonCount(1, 'data')->assertJsonPath('data.0.user_id', $charity->id);
    }

    public function test_admins_are_never_listed(): void
    {
        User::factory()->admin()->create();
        $this->actingAsAdmin();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.stats.total', 0);
    }

    public function test_it_validates_the_filters(): void
    {
        $this->actingAsAdmin();

        $this->getJson(self::URL.'?role=admin&status=whatever&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role', 'status', 'per_page']);
    }

    public function test_an_admin_approves_and_rejects_an_account(): void
    {
        $vendor = User::factory()->vendor()->pending()->create();
        $this->actingAsAdmin();

        $this->postJson(self::URL."/{$vendor->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'verified')
            ->assertJsonPath('data.is_verified', true);
        $this->assertSame(VerificationStatus::Verified, $vendor->fresh()->verification_status);

        $this->postJson(self::URL."/{$vendor->id}/reject")
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'rejected');
        $this->assertSame(VerificationStatus::Rejected, $vendor->fresh()->verification_status);
    }

    public function test_admin_accounts_cannot_be_approved_or_rejected(): void
    {
        $otherAdmin = User::factory()->admin()->create();
        $this->actingAsAdmin();

        $this->postJson(self::URL."/{$otherAdmin->id}/reject")->assertUnprocessable();

        $this->assertSame(VerificationStatus::Verified, $otherAdmin->fresh()->verification_status);
    }

    public function test_an_admin_can_view_the_uploaded_id_and_permit(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('verifications/ids/id.jpg', 'id-bytes');
        Storage::disk('local')->put('verifications/permits/permit.pdf', 'permit-bytes');

        $vendor = User::factory()->vendor()->pending()->create(['picture_with_id' => 'verifications/ids/id.jpg']);
        $vendor->vendorProfile->update(['permit_path' => 'verifications/permits/permit.pdf']);
        $this->actingAsAdmin();

        $this->getJson(self::URL.'?role=vendor')
            ->assertJsonPath('data.0.documents.id', route('admin.users.documents.show', ['user' => $vendor->id, 'type' => 'id']))
            ->assertJsonPath('data.0.documents.permit', route('admin.users.documents.show', ['user' => $vendor->id, 'type' => 'permit']));

        $this->assertSame('id-bytes', $this->get(self::URL."/{$vendor->id}/documents/id")->assertOk()->streamedContent());
        $this->assertSame('permit-bytes', $this->get(self::URL."/{$vendor->id}/documents/permit")->assertOk()->streamedContent());
    }

    public function test_a_missing_document_returns_404(): void
    {
        Storage::fake('local');
        $recipient = User::factory()->create(['picture_with_id' => 'verifications/ids/gone.jpg']);
        $this->actingAsAdmin();

        $this->getJson(self::URL."/{$recipient->id}/documents/id")->assertNotFound();
        $this->getJson(self::URL."/{$recipient->id}/documents/permit")->assertNotFound();
        $this->getJson(self::URL."/{$recipient->id}/documents/passport")->assertNotFound();
    }

    public function test_other_roles_get_403_and_guests_get_401(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('verifications/ids/id.jpg', 'id-bytes');
        $target = User::factory()->pending()->create(['picture_with_id' => 'verifications/ids/id.jpg']);

        $this->getJson(self::URL)->assertUnauthorized();
        $this->getJson(self::URL."/{$target->id}/documents/id")->assertUnauthorized();

        foreach ([User::factory()->vendor()->create(), User::factory()->charity()->create(), User::factory()->create()] as $user) {
            Sanctum::actingAs($user);

            $this->getJson(self::URL)->assertForbidden();
            $this->postJson(self::URL."/{$target->id}/approve")->assertForbidden();
            $this->postJson(self::URL."/{$target->id}/reject")->assertForbidden();
            $this->getJson(self::URL."/{$target->id}/documents/id")->assertForbidden();
        }

        $this->assertSame(VerificationStatus::Pending, $target->fresh()->verification_status);
    }
}
