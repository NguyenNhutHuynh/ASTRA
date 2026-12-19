<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Profile\Models\JournalEntry;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileDashboardActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_birth_profile_encrypts_name_normalizes_vietnamese_and_respects_unknown_time_br03(): void
    {
        $user = User::create([
            'name' => 'Nguyễn Minh Anh',
            'email' => 'bp@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'USER',
            'status' => 'ACTIVE',
        ]);

        // Save with birth_time_unknown = true -> must nullify birth_time
        $res = $this->actingAs($user, 'sanctum')->putJson('/api/v1/profile/birth', [
            'full_name' => 'Đặng Minh Anh',
            'birth_date' => '1996-08-18',
            'birth_time_unknown' => true,
            'birth_time' => '08:30',
            'birth_place_label' => 'Hà Nội, Việt Nam',
            'gender' => 'female',
        ]);

        $res->assertOk()
            ->assertJsonPath('data.birth_profile.normalized_name', 'DANG MINH ANH')
            ->assertJsonPath('data.birth_profile.birth_time_unknown', true)
            ->assertJsonPath('data.birth_profile.birth_time', null);

        // Verify raw DB column is encrypted (not plaintext)
        $rawFullName = DB::table('birth_profiles')->where('user_id', $user->id)->value('full_name_enc');
        $this->assertNotSame('Đặng Minh Anh', $rawFullName);

        // Dashboard should reflect partial Astrology & Tử vi readiness
        $dash = $this->actingAs($user, 'sanctum')->getJson('/api/v1/dashboard');
        $dash->assertOk()
            ->assertJsonPath('data.birth_profile.birth_time_unknown', true)
            ->assertJsonPath('data.systems_readiness.3.mode', 'PARTIAL_NO_TIME')
            ->assertJsonPath('data.systems_readiness.4.mode', 'BASIC_YEAR_ONLY');
    }

    public function test_journal_crud_enforces_anti_idor_and_records_activity(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'USER',
            'status' => 'ACTIVE',
        ]);
        $other = User::create([
            'name' => 'Other',
            'email' => 'other@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'USER',
            'status' => 'ACTIVE',
        ]);

        $created = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/journal', [
            'title' => 'Ghi chú chiêm nghiệm',
            'note' => 'Nội dung riêng tư của chủ sở hữu.',
            'system_tag' => 'TAROT',
        ]);
        $created->assertStatus(201);
        $journalId = $created->json('data.entry.id');

        // Anti-IDOR: another user cannot update or delete owner's journal
        $this->actingAs($other, 'sanctum')
            ->patchJson("/api/v1/journal/{$journalId}", ['title' => 'Hacked'])
            ->assertStatus(403);

        $this->actingAs($other, 'sanctum')
            ->deleteJson("/api/v1/journal/{$journalId}")
            ->assertStatus(403);

        // Owner can filter activity history by JOURNAL
        $activity = $this->actingAs($owner, 'sanctum')->getJson('/api/v1/activity?category=JOURNAL');
        $activity->assertOk()
            ->assertJsonPath('data.items.0.action', 'JOURNAL_CREATED');

        $this->assertNotNull(JournalEntry::find($journalId));
    }
}
