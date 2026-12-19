<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $roles = [
            [
                'code' => 'USER',
                'name_i18n' => json_encode(['vi' => 'Người dùng', 'en' => 'User']),
                'description_i18n' => json_encode(['vi' => 'Người dùng phổ thông sử dụng AI Self-service & Hồ sơ Bản mệnh', 'en' => 'Standard user accessing AI Self-service & Birth Profile']),
            ],
            [
                'code' => 'READER',
                'name_i18n' => json_encode(['vi' => 'Chuyên gia / Reader', 'en' => 'Reader / Expert']),
                'description_i18n' => json_encode(['vi' => 'Chuyên gia huyền học thẩm định (Phase 1.5)', 'en' => 'Verified esoteric expert (Phase 1.5)']),
            ],
            [
                'code' => 'SME_REVIEWER',
                'name_i18n' => json_encode(['vi' => 'Cố vấn kiểm duyệt tri thức (SME)', 'en' => 'SME Knowledge Reviewer']),
                'description_i18n' => json_encode(['vi' => 'Kiểm duyệt và xuất bản tri thức trong Knowledge Base', 'en' => 'Reviews and publishes Knowledge Base entries']),
            ],
            [
                'code' => 'SUPER_ADMIN',
                'name_i18n' => json_encode(['vi' => 'Quản trị viên hệ thống', 'en' => 'Super Administrator']),
                'description_i18n' => json_encode(['vi' => 'Toàn quyền quản trị hệ thống, người dùng, tri thức và audit', 'en' => 'Full administrative access across all modules']),
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['code' => $role['code']],
                array_merge($role, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $permissions = [
            ['code' => 'profile.manage', 'module' => 'profile', 'description_i18n' => json_encode(['vi' => 'Quản lý Hồ sơ Bản mệnh & Nhật ký cá nhân', 'en' => 'Manage own Birth Profile & Journal'])],
            ['code' => 'dashboard.view', 'module' => 'dashboard', 'description_i18n' => json_encode(['vi' => 'Xem Dashboard cá nhân', 'en' => 'View personal Dashboard'])],
            ['code' => 'activity.view', 'module' => 'activity', 'description_i18n' => json_encode(['vi' => 'Xem lịch sử hoạt động cá nhân', 'en' => 'View own activity history'])],
            ['code' => 'admin.access', 'module' => 'admin', 'description_i18n' => json_encode(['vi' => 'Truy cập khu vực Admin Dashboard', 'en' => 'Access Admin Dashboard'])],
            ['code' => 'admin.users.manage', 'module' => 'admin', 'description_i18n' => json_encode(['vi' => 'Quản lý người dùng, vai trò và trạng thái', 'en' => 'Manage users, roles, and account status'])],
            ['code' => 'admin.kb.manage', 'module' => 'knowledge', 'description_i18n' => json_encode(['vi' => 'Tạo/sửa và phê duyệt SME Knowledge Base', 'en' => 'Author and SME-approve Knowledge Base entries'])],
            ['code' => 'admin.audit.view', 'module' => 'admin', 'description_i18n' => json_encode(['vi' => 'Xem nhật ký kiểm toán hệ thống', 'en' => 'View immutable system audit logs'])],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['code' => $perm['code']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $roleIds = DB::table('roles')->pluck('id', 'code');
        $permIds = DB::table('permissions')->pluck('id', 'code');

        $matrix = [
            'USER' => ['profile.manage', 'dashboard.view', 'activity.view'],
            'READER' => ['profile.manage', 'dashboard.view', 'activity.view'],
            'SME_REVIEWER' => ['profile.manage', 'dashboard.view', 'activity.view', 'admin.access', 'admin.kb.manage'],
            'SUPER_ADMIN' => array_keys($permIds->toArray()),
        ];

        foreach ($matrix as $roleCode => $permCodes) {
            foreach ($permCodes as $permCode) {
                DB::table('role_permissions')->updateOrInsert([
                    'role_id' => $roleIds[$roleCode],
                    'permission_id' => $permIds[$permCode],
                ]);
            }
        }
    }
}
