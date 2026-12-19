# GIAI ĐOẠN 8 — TÀI LIỆU 1: TEST REPORT, BUG REPORT, SECURITY CHECKLIST & PERFORMANCE REPORT — ASTRA

> **Trạng thái:** Sẵn sàng nghiệm thu Production Readiness  
> **Kết quả kiểm thử tổng thể:** `40/40 tests PASSED` (`231 assertions`, `4.32s`, `0 failures`, `0 errors`)  
> **Ngày lập:** 19/12/2026  

---

## 1. Test Report (Báo cáo Kiểm thử Toàn diện)

| Hạng mục kiểm thử | Phạm vi thực hiện | Bộ kiểm thử / Bằng chứng | Kết quả |
| :--- | :--- | :--- | :---: |
| **1. Functional & Integration Testing** | Auth (Register/Login/Logout/Forgot/Reset), Birth Profile, Journal, Dashboard, Activity History, Admin SME & Users | [AuthFlowTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/AuthFlowTest.php), [ProfileDashboardActivityTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/ProfileDashboardActivityTest.php), [RbacAndAdminTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/RbacAndAdminTest.php) | **PASS (12/12)** |
| **2. Calculation Engine Accuracy** | 78 lá Tarot RWS; 12 cung & biên Ma Kết; Julian Day J2000.0 & Natal Chart + Transits; 7 chỉ số Pythagoras & Master 11/22/33; Âm lịch UTC+7 (Tết 1996/2024) + 14 Chính Tinh + 12 cung + Tứ Hóa + Đại/Tiểu/Lưu hạn | [TarotModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/TarotModuleTest.php), [HoroscopeModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/HoroscopeModuleTest.php), [AstrologyModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/AstrologyModuleTest.php), [NumerologyModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/NumerologyModuleTest.php), [TuViModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/TuViModuleTest.php), [VietnameseNameNormalizerTest.php](file:///e:/laragon/www/ASTRA/tests/Unit/VietnameseNameNormalizerTest.php) | **PASS (16/16)** |
| **3. AI Quality & Unified Reading** | RAG truy xuất KB `PUBLISHED`, tách biệt dữ liệu tính toán & diễn giải, Guardrails chặn y tế/cờ bạc/tự hại, Unified Reading 5 hệ thống thể hiện minh bạch điểm tương đồng & mâu thuẫn | [AiCompanionTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Stage7/AiCompanionTest.php), [UnifiedReadingTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Stage7/UnifiedReadingTest.php) | **PASS (4/4)** |
| **4. Booking, Payment & Marketplace** | Tìm kiếm/lọc Reader, chặn đặt trùng slot (`409`), Webhook HMAC-SHA256 + Idempotency replay, Context Handoff (BR-09), Chat, Hoàn tất + giải ngân Escrow (20% hoa hồng), Review 5 sao, Reader Dashboard & Payout | [MarketplaceBookingPaymentTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Stage7/MarketplaceBookingPaymentTest.php) | **PASS (2/2)** |
| **5. Security, Access Control, Error & Perf Regression** | Security Headers, chặn chữ ký webhook giả (`401`), chống IDOR chéo người dùng (`403`), dữ liệu sai trả `422` không lộ stack trace, benchmark 5 Engine < 500ms, Crisis Guardrail | [SecurityPerformanceRegressionTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Stage8/SecurityPerformanceRegressionTest.php) | **PASS (6/6)** |
| **6. UI/UX, Responsive & JS Syntax** | Light/Dark Mode, VI/EN, Desktop/Tablet/Mobile (Tử vi 4×4 Desktop & Card View có bộ lọc trên Mobile), `node --check` cho toàn bộ JS | [astra.css](file:///e:/laragon/www/ASTRA/public/css/astra.css), [astra-app.js](file:///e:/laragon/www/ASTRA/public/js/astra-app.js), [prototype/](file:///e:/laragon/www/ASTRA/prototype/index.html) | **PASS** |

---

## 2. Bug Report (Nhật ký Lỗi đã Phát hiện & Khắc phục)

| Mã | Mức độ | Mô tả lỗi | Trạng thái | Cách khắc phục |
| :--- | :---: | :--- | :---: | :--- |
| **BUG-01** | Trung bình | Trong kiểm thử đăng nhập/đăng xuất hỗn hợp (Stateful Session + Bearer Token), `AuthApiController::logout()` gặp `TransientToken` nên chưa xóa bản ghi `PersonalAccessToken` tương ứng trong DB. | **Đã khắc phục (Fixed)** | Kiểm tra thêm `$request->bearerToken()` để xóa đích danh `PersonalAccessToken::findToken(...)` thuộc người dùng khi đăng xuất; xác nhận qua `AuthFlowTest`. |
| **BUG-02** | Thấp | Inline PowerShell quote escaping khi chạy script sinh JSON từ terminal Windows. | **Đã khắc phục (Fixed)** | Chuyển sang file script PHP độc lập chuẩn UTF-8 và xác minh 78 lá bài duy nhất qua `TarotModuleTest`. |
| **OPEN-01** | Môi trường (Non-blocking) | PHP Laragon cục bộ chưa bật sẵn `extension=pdo_pgsql`, nên máy dev đang chạy SQLite; CI/CD & Production Docker sử dụng `pgvector/pgvector:pg16` chuẩn. | **Ghi nhận vận hành** | Bật `pdo_pgsql` trong `php.ini` của Laragon hoặc chạy qua `docker compose up -d`. |

**Kết luận lỗi nghiêm trọng (Critical / High):** `0 lỗi tồn đọng`. Toàn bộ luồng nghiệp vụ chính hoạt động ổn định.

---

## 3. Security Checklist (Danh mục Kiểm tra Bảo mật)

- [x] **Authentication:** Mật khẩu hash bằng `Argon2id` (`.env.example`: `HASH_DRIVER=argon2id`); Sanctum Stateful Session Cookie (`HttpOnly`, `SameSite=Lax`) + Bearer Token; thu hồi toàn bộ token sau khi đặt lại mật khẩu hoặc khi Admin khóa tài khoản (`SUSPENDED`).
- [x] **Authorization & Anti-IDOR:** RBAC từ CSDL (`USER`, `READER`, `SME_REVIEWER`, `SUPER_ADMIN`) qua `EnsurePermission`; kiểm tra quyền sở hữu chặt chẽ trên `birth_profiles`, `journal_entries`, `readings`, `ai_conversations`, `bookings`, `booking_context_grants`.
- [x] **Data Privacy & Encryption:** Mã hóa trường nhạy cảm (`full_name_enc`, `note_enc`, `content_enc`, `user_question_enc`, `body_enc`, `bank_info_enc`) ở tầng ứng dụng; IP người dùng được băm SHA-256 trước khi ghi `activity_logs` & `audit_logs`; không ghi PII vào log ứng dụng.
- [x] **Security Headers & Transport:** [SecurityHeadersMiddleware.php](file:///e:/laragon/www/ASTRA/app/Modules/Shared/Middleware/SecurityHeadersMiddleware.php) thiết lập `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, và `HSTS` trên Production HTTPS; Nginx bật TLS 1.2/1.3.
- [x] **Rate Limiting & Anti-Abuse:** Áp dụng `throttle` phân tầng cho Auth (`20/phút`), Unified (`20/phút`), AI Companion (`30/phút`), Public Divination & Webhooks (`60/phút`).
- [x] **Payment & Webhook Security:** Xác thực chữ ký **HMAC-SHA256** (`hash_equals`) + chống xử lý trùng (**Idempotency**) qua bảng `payment_webhook_events` (BR-08).
- [x] **AI Guardrails:** Chặn chủ đề tự hại/y tế/cờ bạc, xác minh Citation IDs chống bịa đặt, kèm Disclaimer chiêm nghiệm bắt buộc (BR-01, BR-02).
- [x] **Error Handling:** Mọi lỗi API trả định dạng JSON thống nhất kèm `X-Request-Id`, tuyệt đối không lộ stack trace (`APP_DEBUG=false` trên Production).

---

## 4. Performance Report (Báo cáo Hiệu năng Thực đo)

Đo trực tiếp trên môi trường PHP 8.3.28 (100 lần lặp/engine sau warm-up):

| Calculation Engine | Độ trễ trung bình đo được | Ngưỡng NFR mục tiêu | Đánh giá |
| :--- | :---: | :---: | :---: |
| **Tarot** (5-card CSPRNG draw từ 78 lá) | `1.133 ms/op` | ≤ 500 ms | **Đạt (vượt trội)** |
| **Zodiac & Horoscope** (Compatibility) | `0.402 ms/op` | ≤ 500 ms | **Đạt (vượt trội)** |
| **Astrology** (Natal Chart: 10 hành tinh + Rising + 12 Nhà + Aspects) | `0.505 ms/op` | ≤ 500 ms | **Đạt (vượt trội)** |
| **Numerology** (Pythagoras 7 chỉ số + chuẩn hóa tên Việt) | `0.381 ms/op` | ≤ 500 ms | **Đạt (vượt trội)** |
| **Tử vi** (Âm lịch UTC+7 + 12 Cung + 14 Chính Tinh + Tứ Hóa + 3 Hạn) | `0.345 ms/op` | ≤ 500 ms | **Đạt (vượt trội)** |
| **Tổng cộng cả 5 Engine chạy tuần tự** | **`2.766 ms`** | **≤ 500 ms** | **Nhanh hơn 180× so với NFR** |

### Các tối ưu hiệu năng đã áp dụng
1. **Cache Response:** `GET /api/v1/divination/zodiac/signs` cache 12 giờ qua Laravel Cache/Redis; dữ liệu JSON KB tải 1 lần vào bộ nhớ trong vòng đời request.
2. **Nginx Static Asset & Gzip:** Bật nén `gzip` cho JSON/CSS/JS và `Cache-Control: public, immutable` (30 ngày) cho tài nguyên tĩnh trong [astra.conf](file:///e:/laragon/www/ASTRA/deploy/nginx/astra.conf).
3. **Stateless Scaling:** Ứng dụng không giữ trạng thái trên file cục bộ (dùng PostgreSQL + Redis + Queue Worker riêng trong [docker-compose.prod.yml](file:///e:/laragon/www/ASTRA/docker-compose.prod.yml)), sẵn sàng tăng số replica vào mùa cao điểm đầu năm/Tết.
