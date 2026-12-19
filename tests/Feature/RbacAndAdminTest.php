<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Models\KbEntryVersion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_and_standard_user_are_blocked_from_admin_endpoints(): void
    {
        $this->getJson('/api/v1/admin/overview')->assertStatus(401);

        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/overview')
            ->assertStatus(403);
    }

    public function test_sme_reviewer_can_publish_kb_version_but_cannot_manage_users(): void
    {
        $sme = User::where('email', 'sme@astra.local')->firstOrFail();
        $pendingVersion = KbEntryVersion::where('status', 'IN_REVIEW')->firstOrFail();

        // Allowed: approve KB version
        $this->actingAs($sme, 'sanctum')
            ->postJson("/api/v1/admin/kb/{$pendingVersion->id}/approve", ['review_note' => 'Verified'])
            ->assertOk()
            ->assertJsonPath('data.version.status', 'PUBLISHED');

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $sme->id,
            'action' => 'KB_PUBLISHED',
            'target_id' => $pendingVersion->id,
        ]);

        // Forbidden: manage users
        $this->actingAs($sme, 'sanctum')
            ->getJson('/api/v1/admin/users')
            ->assertStatus(403);
    }

    public function test_super_admin_can_suspend_user_and_cannot_self_suspend(): void
    {
        $admin = User::where('email', 'admin@astra.local')->firstOrFail();
        $target = User::where('email', 'minhanh@astra.local')->firstOrFail();

        // Self-suspend blocked
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/users/{$admin->id}", ['status' => 'SUSPENDED'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CANNOT_SELF_SUSPEND');

        // Suspend another user succeeds & records audit log
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/users/{$target->id}", ['status' => 'SUSPENDED'])
            ->assertOk()
            ->assertJsonPath('data.user.status', 'SUSPENDED');

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'USER_UPDATED',
            'target_id' => (string) $target->id,
        ]);
    }
}
