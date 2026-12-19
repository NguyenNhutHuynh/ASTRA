# GIAI ĐOẠN 5: MVP DEVELOPMENT (CORE PLATFORM) — HƯỚNG DẪN CÀI ĐẶT & BÀN GIAO

> **Trạng thái:** Chờ nghiệm thu  
> **Stack thực tế:** Laravel 13.40 (PHP 8.3.28) Modular Monolith (`app/Modules/*`) + Laravel Sanctum 4.3 + Blade/Modular JS + Design System Light/Dark VI/EN  
> **Ngày hoàn tất:** 19/12/2026  

---

## 1. Cấu trúc Source Code Modular Monolith

```text
e:\laragon\www\ASTRA\
├── app/
│   ├── Models/User.php
│   └── Modules/
│       ├── Shared/           # ApiResponse envelope, VietnameseNameNormalizer, RequestIdMiddleware
│       ├── Auth/             # AuthApiController (Register/Login/Logout/Forgot/Reset/Me), EnsurePermission
│       ├── Profile/          # BirthProfile & JournalEntry (encrypted PII), ProfileApiController, JournalApiController
│       ├── Dashboard/        # DashboardApiController (5-system readiness live from DB)
│       ├── ActivityHistory/  # ActivityLog, ActivityLogger (IP hashed), ActivityApiController
│       └── Admin/            # AuditLog, KbEntry, KbEntryVersion, AuditLogger, AdminApiController
├── config/astra.php          # Feature Flags (MARKETPLACE_ENABLED, BILLING_ENABLED), i18n, AI Port config
├── database/
│   ├── migrations/           # Users extension, Roles/Permissions, BirthProfile, Journal, Activity, Audit, KB, Sanctum
│   └── seeders/              # RbacSeeder + DatabaseSeeder (Demo Users + Starter Bilingual KB)
├── public/
│   ├── css/astra.css         # Approved Stage 3 Design System (Light & Dark, Minimalist Modern Mystic)
│   └── js/astra-app.js       # Frontend client integrated with real /api/v1/* endpoints
├── resources/views/astra/    # landing.blade.php, auth.blade.php, app.blade.php
├── routes/
│   ├── api.php               # 22 RESTful /api/v1/* endpoints
│   └── web.php               # Web routes with auth & permission:admin.access guards
├── tests/
│   ├── Unit/                 # VietnameseNameNormalizerTest
│   └── Feature/              # AuthFlowTest, ProfileDashboardActivityTest, RbacAndAdminTest
├── docker-compose.yml        # PostgreSQL 16 (pgvector) + Redis 7
└── Dockerfile                # Production PHP 8.3-FPM Alpine image
```

---

## 2. Hướng dẫn Cài đặt & Chạy Dự án

### Cách 1: Chạy trực tiếp trên Laragon (Windows — Đã sẵn sàng ngay)
1. Mở terminal tại `e:\laragon\www\ASTRA`.
2. Đảm bảo file `.env` và CSDL SQLite đã được migrate & seed:
   ```powershell
   php artisan migrate:fresh --seed
   ```
3. Chạy server phát triển (hoặc mở Virtual Host của Laragon tại `http://astra.test`):
   ```powershell
   php artisan serve
   ```
4. Truy cập trình duyệt tại `http://127.0.0.1:8000` (hoặc `http://astra.test`).

### Cách 2: Chạy kèm PostgreSQL 16 (`pgvector`) & Redis 7 bằng Docker
1. Khởi động hạ tầng DB & Redis:
   ```powershell
   docker compose up -d
   ```
2. Bật `extension=pdo_pgsql` trong `php.ini` của Laragon (hoặc chạy ứng dụng trong container `Dockerfile`), sau đó cập nhật `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=astra
   DB_USERNAME=astra
   DB_PASSWORD=astra_secret
   ```
3. Chạy `php artisan migrate:fresh --seed`.

### Tài khoản Demo đã Seed sẵn (`DatabaseSeeder`)
| Vai trò | Email | Mật khẩu | Quyền chính |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@astra.local` | `AstraAdmin@2026` | Toàn quyền (Dashboard, Profile, Admin Users, SME KB, Audit Logs) |
| **SME Reviewer** | `sme@astra.local` | `AstraSme@2026` | Dashboard, Profile, Admin KB Approve (bị chặn quản lý User) |
| **User (có sẵn Birth Profile)** | `minhanh@astra.local` | `AstraUser@2026` | Dashboard, Birth Profile, Journal, Activity History (bị chặn Admin) |

---

## 3. Kết quả Kiểm thử Tự động (Unit & Integration Tests)

Chạy bằng lệnh:
```powershell
php artisan test
```

**Kết quả ghi nhận:** `14 passed / 14 tests` (`56 assertions`, thời gian chạy `1.25s`, 0 lỗi).

| Bộ kiểm thử | Các Test Case đã xác minh | Kết quả |
| :--- | :--- | :---: |
| `Tests\Unit\VietnameseNameNormalizerTest` | Chuẩn hóa dấu tiếng Việt + `Đ/đ → D`, loại bỏ số/ký tự đặc biệt, xử lý chuỗi rỗng | PASS (2/2) |
| `Tests\Feature\AuthFlowTest` | Đăng ký thành công + ghi `ActivityLog`; Bắt buộc xác nhận Disclaimer (422); Đăng nhập & Đăng xuất thu hồi Sanctum Token; Chặn tài khoản `SUSPENDED` (403); Luồng Quên mật khẩu & Đặt lại mật khẩu thu hồi toàn bộ token cũ | PASS (5/5) |
| `Tests\Feature\ProfileDashboardActivityTest` | Lưu Unified Birth Profile: mã hóa `full_name_enc` trong DB, chuẩn hóa tên Việt, cưỡng chế `birth_time = null` khi `birth_time_unknown = true` (BR-03), Dashboard phản ánh đúng trạng thái 5 hệ thống; Journal CRUD + **chống IDOR** (User khác sửa/xóa trả 403) + lọc `ActivityLog` theo `JOURNAL` | PASS (2/2) |
| `Tests\Feature\RbacAndAdminTest` | Chặn Guest (401) & User thường (403) vào `/api/v1/admin/*`; `SME_REVIEWER` được phê duyệt KB (`IN_REVIEW → PUBLISHED` + ghi `AuditLog`) nhưng bị chặn `/admin/users` (403); `SUPER_ADMIN` khóa user thành công (+ ghi `AuditLog`) và không thể tự khóa mình (422) | PASS (3/3) |
| Baseline Laravel Tests | Health & Application boot | PASS (2/2) |

---

## 4. Hạng mục Bàn giao Giai đoạn 5

### 4.1. Danh sách quyết định đã thống nhất & thực thi
- Giữ nguyên kiến trúc **Modular Monolith** (`app/Modules/*`), API envelope thống nhất `{ success, data/error, meta: { requestId, locale } }`, và xử lý lỗi JSON chuẩn hóa cho mọi mã lỗi (`401/403/404/422/429`).
- Không hardcode dữ liệu nghiệp vụ: Roles, Permissions, Demo Users, Birth Profile, Journal, Activity Logs và Starter Knowledge Base đều được quản lý qua Migrations & Seeders.
- Tích hợp đầy đủ Frontend thực tế (Light/Dark Mode, VI/EN, Client + Server Validation) gọi trực tiếp các endpoint `/api/v1/*`.

### 4.2. Danh sách vấn đề còn tồn tại & Điểm mở rộng cần lưu ý (Open Issues)
1. **Extension `pdo_pgsql` chưa bật trong PHP Laragon cục bộ:** Môi trường local hiện chạy mặc định trên SQLite (`database/database.sqlite`) để hoạt động ngay; toàn bộ migration đã viết tương thích chuẩn PostgreSQL 16 (có sẵn `docker-compose.yml` dùng image `pgvector/pgvector:pg16`). Khi chạy trên PostgreSQL thật cần bật `pdo_pgsql` hoặc chạy trong Docker.
2. **Mạng tới Packagist/npm bị timeout cục bộ:** Các gói Composer (`laravel/framework`, `laravel/sanctum`, `phpunit`, `pint`) được cài từ cache cục bộ; giao diện MVP được triển khai trực tiếp bằng Blade + Modular JS/CSS (dùng đúng Design System đã duyệt ở Giai đoạn 3) để chạy ngay không phụ thuộc bước build npm. Khi môi trường có mạng ổn định có thể nâng cấp sang Vite/Inertia React nếu muốn.
3. **Email đặt lại mật khẩu & Google OAuth2:** Ở môi trường local, link đặt lại mật khẩu được ghi an toàn vào `storage/logs/laravel.log` (chưa cấu hình SMTP/Resend thật); Google OAuth2 (`Laravel Socialite`) cần bổ sung `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` khi triển khai Staging/Production.
4. **Các Deterministic Engines & AI Orchestrator:** Thuộc phạm vi **Giai đoạn 6** (hiện Dashboard hiển thị mức độ sẵn sàng thực tế dựa trên Hồ sơ Bản mệnh trong DB).

### 4.3. Tiêu chí nghiệm thu Giai đoạn 5 (Acceptance Criteria)
- [x] Khởi tạo dự án Laravel Modular Monolith, cấu trúc `app/Modules/*`, `docker-compose.yml` và `Dockerfile`.
- [x] Hoàn thiện Authentication thực tế: Đăng ký, Đăng nhập, Đăng xuất, Quên mật khẩu & Đặt lại mật khẩu.
- [x] Hoàn thiện User Profile (Unified Birth Profile mã hóa + `birth_time_unknown` BR-03 + Journal chống IDOR).
- [x] Hoàn thiện Role & Permission từ CSDL (`USER`, `READER`, `SME_REVIEWER`, `SUPER_ADMIN`).
- [x] Hoàn thiện Dashboard, Hệ thống lịch sử hoạt động (`ActivityLog`), API nền tảng (`/api/v1/*`), Admin cơ bản (Users, SME KB Approve, Audit Logs).
- [x] Thiết lập Structured Logging (`X-Request-Id`, không log PII) & Unified Error Handling.
- [x] Viết & chạy pass 100% Unit Test và Integration Test (`14/14 passed`, `56 assertions`).
- [x] Tích hợp Frontend với Backend thực tế (Validate 2 đầu, Light/Dark, VI/EN).
- [ ] Được bạn nghiệm thu Giai đoạn 5 trước khi chuyển sang Giai đoạn 6.

### 4.4. Đề xuất đầu vào cho Giai đoạn 6
- Nghiệm thu Giai đoạn 5 (mã nguồn nền tảng & bộ test).
- Yêu cầu chi tiết của **Giai đoạn 6** (triển khai 5 Deterministic Esoteric Engines, Knowledge Library, Unified Reading & AI Companion với Google Gemini API `LLMProviderPort`).
