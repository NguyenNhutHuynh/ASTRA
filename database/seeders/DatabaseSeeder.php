<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\ActivityHistory\Models\ActivityLog;
use App\Modules\Admin\Models\KbEntry;
use App\Modules\Admin\Models\KbEntryVersion;
use App\Modules\Profile\Models\BirthProfile;
use App\Modules\Profile\Models\JournalEntry;
use App\Modules\Shared\Support\VietnameseNameNormalizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            MarketplaceSeeder::class,
        ]);

        $admin = User::updateOrCreate(
            ['email' => 'admin@astra.local'],
            [
                'name' => 'ASTRA Super Admin',
                'password' => Hash::make('AstraAdmin@2026'),
                'role' => 'SUPER_ADMIN',
                'status' => 'ACTIVE',
                'preferred_locale' => 'vi',
                'preferred_theme' => 'dark',
                'explanation_level' => 'advanced',
                'email_verified_at' => now(),
                'disclaimer_accepted_at' => now(),
            ]
        );

        $sme = User::updateOrCreate(
            ['email' => 'sme@astra.local'],
            [
                'name' => 'SME Trần Minh',
                'password' => Hash::make('AstraSme@2026'),
                'role' => 'SME_REVIEWER',
                'status' => 'ACTIVE',
                'preferred_locale' => 'vi',
                'preferred_theme' => 'dark',
                'explanation_level' => 'advanced',
                'email_verified_at' => now(),
                'disclaimer_accepted_at' => now(),
            ]
        );

        $demoUser = User::updateOrCreate(
            ['email' => 'minhanh@astra.local'],
            [
                'name' => 'Nguyễn Minh Anh',
                'password' => Hash::make('AstraUser@2026'),
                'role' => 'USER',
                'status' => 'ACTIVE',
                'preferred_locale' => 'vi',
                'preferred_theme' => 'dark',
                'explanation_level' => 'intermediate',
                'email_verified_at' => now(),
                'disclaimer_accepted_at' => now(),
            ]
        );

        BirthProfile::updateOrCreate(
            ['user_id' => $demoUser->id],
            [
                'full_name_enc' => 'Nguyễn Minh Anh',
                'normalized_name' => VietnameseNameNormalizer::normalize('Nguyễn Minh Anh'),
                'birth_date' => '1996-08-18',
                'birth_time' => '08:30:00',
                'birth_time_unknown' => false,
                'birth_place_label' => 'TP. Hồ Chí Minh, Việt Nam',
                'birth_lat' => 10.823099,
                'birth_lng' => 106.629664,
                'birth_timezone' => 'Asia/Ho_Chi_Minh',
                'gender' => 'female',
            ]
        );

        if ($demoUser->journalEntries()->count() === 0) {
            JournalEntry::create([
                'user_id' => $demoUser->id,
                'title' => 'Chiêm nghiệm định hướng sự nghiệp Q1',
                'note_enc' => 'Ghi chú khởi tạo: Cần rà soát lại năng lực cốt lõi trước khi nhận vai trò quản lý mới.',
                'mood_tag' => 'calm',
                'system_tag' => 'UNIFIED',
            ]);
        }

        if ($demoUser->activityLogs()->count() === 0) {
            ActivityLog::create([
                'user_id' => $demoUser->id,
                'category' => 'PROFILE',
                'action' => 'BIRTH_PROFILE_UPDATED',
                'summary_i18n' => [
                    'vi' => 'Đã thiết lập Hồ sơ Bản mệnh thống nhất (5 hệ thống sẵn sàng)',
                    'en' => 'Initialized Unified Birth Profile (5 systems ready)',
                ],
                'metadata_json' => ['birth_time_unknown' => false],
                'created_at' => now()->subMinutes(15),
            ]);
        }

        // Seed starter Knowledge Base entries for SME workflow (no hardcoded UI arrays)
        $kbSeeds = [
            [
                'code' => 'KB-TAROT-017',
                'system' => 'TAROT',
                'school' => 'Rider-Waite-Smith',
                'status' => 'PUBLISHED',
                'title' => ['vi' => 'XVII — The Star (Ngôi Sao)', 'en' => 'XVII — The Star'],
                'summary' => ['vi' => 'Hy vọng, tầm nhìn dài hạn và sự sáng rõ nội tâm.', 'en' => 'Hope, long-term vision, and inner clarity.'],
            ],
            [
                'code' => 'KB-NUM-007',
                'system' => 'NUMEROLOGY',
                'school' => 'Pythagoras',
                'status' => 'PUBLISHED',
                'title' => ['vi' => 'Số Đường Đời 7 — Người Chiêm Nghiệm', 'en' => 'Life Path 7 — The Seeker'],
                'summary' => ['vi' => 'Tư duy phân tích sâu sắc, đề cao sự minh bạch và chiều sâu học thuật.', 'en' => 'Analytical depth, grounded inquiry, and clarity.'],
            ],
            [
                'code' => 'KB-TUVI-004',
                'system' => 'TUVI',
                'school' => 'Nam Phái (UTC+7)',
                'status' => 'IN_REVIEW',
                'title' => ['vi' => 'Thiên Phủ (Miếu) tại cung Quan Lộc', 'en' => 'Tian Fu (Bright) in Career Palace'],
                'summary' => ['vi' => 'Năng lực quản trị có hệ thống và phát triển bền vững.', 'en' => 'Structured stewardship and steady career foundation.'],
            ],
            [
                'code' => 'KB-ASTRO-010',
                'system' => 'ASTROLOGY',
                'school' => 'Tropical Whole Sign',
                'status' => 'IN_REVIEW',
                'title' => ['vi' => 'Mặt Trời Sư Tử · Nhà 10', 'en' => 'Sun in Leo · 10th House'],
                'summary' => ['vi' => 'Động lực dẫn dắt bằng sự chân thành và dấu ấn sáng tạo.', 'en' => 'Authentic leadership and creative visibility.'],
            ],
        ];

        foreach ($kbSeeds as $item) {
            $entry = KbEntry::firstOrCreate(
                ['canonical_code' => $item['code']],
                ['system_type' => $item['system'], 'school' => $item['school']]
            );

            if ($entry->versions()->count() === 0) {
                $version = KbEntryVersion::create([
                    'kb_entry_id' => $entry->id,
                    'version_number' => 1,
                    'status' => $item['status'],
                    'title_i18n' => $item['title'],
                    'summary_i18n' => $item['summary'],
                    'content_i18n' => $item['summary'],
                    'author_id' => $admin->id,
                    'reviewer_id' => $item['status'] === 'PUBLISHED' ? $sme->id : null,
                    'published_at' => $item['status'] === 'PUBLISHED' ? now() : null,
                ]);

                if ($item['status'] === 'PUBLISHED') {
                    $entry->update(['published_version_id' => $version->id]);
                }
            }
        }
    }
}
