<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Marketplace\Models\ReaderAvailability;
use App\Modules\Marketplace\Models\ReaderProfile;
use App\Modules\Marketplace\Models\ReaderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        $readerUser1 = User::updateOrCreate(
            ['email' => 'lanphuong@astra.local'],
            [
                'name' => 'Lan Phương',
                'password' => Hash::make('AstraReader@2026'),
                'role' => 'READER',
                'status' => 'ACTIVE',
                'preferred_locale' => 'vi',
                'preferred_theme' => 'dark',
                'explanation_level' => 'advanced',
                'email_verified_at' => now(),
                'disclaimer_accepted_at' => now(),
            ]
        );

        $profile1 = ReaderProfile::updateOrCreate(
            ['user_id' => $readerUser1->id],
            [
                'display_name' => 'Lan Phương',
                'bio_i18n' => [
                    'vi' => 'Chuyên gia Đa hệ thống (Tarot RWS & Tử vi Nam Phái), 6 năm kinh nghiệm đồng hành chiêm nghiệm sự nghiệp và các quyết định lớn.',
                    'en' => 'Multi-system specialist (RWS Tarot & Eastern Zi Wei), 6 years of reflective career and life-choice consultation.',
                ],
                'specialties_json' => ['TAROT', 'TUVI', 'UNIFIED'],
                'languages_json' => ['vi', 'en'],
                'years_experience' => 6,
                'verification_status' => 'APPROVED',
                'ethics_signed_at' => now(),
                'rating_avg' => 4.90,
                'review_count' => 12,
                'commission_rate' => 0.20,
            ]
        );

        if ($profile1->services()->count() === 0) {
            ReaderService::create([
                'reader_id' => $profile1->id,
                'title_i18n' => ['vi' => 'Tư vấn chiêm nghiệm 1-1 (Miễn phí giai đoạn đầu)', 'en' => '1-on-1 Reflective Session (Free Launch Tier)'],
                'session_mode' => 'IN_APP_CHAT',
                'duration_minutes' => 45,
                'price_amount' => 0,
                'currency' => 'VND',
                'is_active' => true,
            ]);
            ReaderService::create([
                'reader_id' => $profile1->id,
                'title_i18n' => ['vi' => 'Phiên chuyên sâu Đa hệ thống (Google Meet / Zoom)', 'en' => 'Deep Multi-System Session (Google Meet / Zoom)'],
                'session_mode' => 'EXTERNAL_MEETING',
                'duration_minutes' => 60,
                'price_amount' => 250000,
                'currency' => 'VND',
                'is_active' => true,
            ]);
        }

        if ($profile1->availability()->count() === 0) {
            foreach ([1, 3, 5, 6] as $dow) {
                ReaderAvailability::create([
                    'reader_id' => $profile1->id,
                    'day_of_week' => $dow,
                    'start_time' => '19:00:00',
                    'end_time' => '22:00:00',
                    'timezone' => 'Asia/Ho_Chi_Minh',
                ]);
            }
        }

        $readerUser2 = User::updateOrCreate(
            ['email' => 'quocbao@astra.local'],
            [
                'name' => 'Trần Quốc Bảo',
                'password' => Hash::make('AstraReader@2026'),
                'role' => 'READER',
                'status' => 'ACTIVE',
                'preferred_locale' => 'vi',
                'preferred_theme' => 'dark',
                'explanation_level' => 'advanced',
                'email_verified_at' => now(),
                'disclaimer_accepted_at' => now(),
            ]
        );

        $profile2 = ReaderProfile::updateOrCreate(
            ['user_id' => $readerUser2->id],
            [
                'display_name' => 'Trần Quốc Bảo',
                'bio_i18n' => [
                    'vi' => 'Chuyên gia Chiêm tinh học phương Tây & Thần số học Pythagoras, tập trung vào định hướng năng lực và báo cáo bất đồng bộ.',
                    'en' => 'Western Astrology & Pythagorean Numerology specialist focused on strengths alignment and async reports.',
                ],
                'specialties_json' => ['ASTROLOGY', 'NUMEROLOGY'],
                'languages_json' => ['vi', 'en'],
                'years_experience' => 4,
                'verification_status' => 'APPROVED',
                'ethics_signed_at' => now(),
                'rating_avg' => 4.80,
                'review_count' => 8,
                'commission_rate' => 0.20,
            ]
        );

        if ($profile2->services()->count() === 0) {
            ReaderService::create([
                'reader_id' => $profile2->id,
                'title_i18n' => ['vi' => 'Báo cáo bất đồng bộ (Async Reading)', 'en' => 'Async Written Reading'],
                'session_mode' => 'ASYNC_REPORT',
                'duration_minutes' => 45,
                'price_amount' => 0,
                'currency' => 'VND',
                'is_active' => true,
            ]);
        }
    }
}
