# GIAI ĐOẠN 8 — TÀI LIỆU 2: PRODUCTION DEPLOYMENT, USER/ADMIN DOCS, OPERATIONS RUNBOOK & POST-LAUNCH ROADMAP — ASTRA

> **Trạng thái:** Hoàn thiện bàn giao dự án ASTRA (8/8 Giai đoạn)  
> **Ngày lập:** 19/12/2026  

---

## 1. Production Deployment & CI/CD

### 1.1. Tệp cấu hình triển khai đã chuẩn bị
- **CI/CD Pipeline:** [.github/workflows/ci-cd.yml](file:///e:/laragon/www/ASTRA/.github/workflows/ci-cd.yml) — Tự động chạy Migration + 40 bài test PHPUnit trên PostgreSQL 16 + kiểm tra cú pháp JS trên mọi PR/Push, và build Docker image trên nhánh `main`.
- **Production Container Stack:** [docker-compose.prod.yml](file:///e:/laragon/www/ASTRA/docker-compose.prod.yml) & [Dockerfile](file:///e:/laragon/www/ASTRA/Dockerfile) (`nginx` + `app` PHP-FPM 8.3 + `worker` Laravel Queue + `postgres` pgvector/pg16 + `redis` 7).
- **Domain & SSL (TLS 1.3):** [deploy/nginx/astra.conf](file:///e:/laragon/www/ASTRA/deploy/nginx/astra.conf) (ép chuyển hướng HTTP → HTTPS, HSTS, TLS 1.2/1.3, gzip, bảo vệ tệp ẩn).
- **Backup tự động:** [deploy/scripts/backup-postgres.sh](file:///e:/laragon/www/ASTRA/deploy/scripts/backup-postgres.sh) (dump nén `gzip -9`, kiểm tra toàn vẹn `gzip -t`, tự dọn bản sao quá 14 ngày).

### 1.2. Quy trình Go-Live Production
1. Trỏ DNS bản ghi `A / AAAA` của domain (VD: `astra.vn`) về IP máy chủ Cloud (khuyến nghị bật Cloudflare Proxy + WAF).
2. Cấp chứng chỉ SSL (Let's Encrypt Certbot hoặc Cloudflare Origin Certificate) đặt vào `./deploy/certs/fullchain.pem` và `privkey.pem`.
3. Tạo `.env.production` từ [.env.example](file:///e:/laragon/www/ASTRA/.env.example): đặt `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `DB_CONNECTION=pgsql`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `GEMINI_API_KEY`, `VNPAY_WEBHOOK_SECRET`.
4. Khởi chạy stack và migrate:
   ```bash
   docker compose -f docker-compose.prod.yml up -d --build
   docker exec astra_app php artisan migrate --force
   docker exec astra_app php artisan db:seed --class=RbacSeeder --force
   docker exec astra_app php artisan config:cache && docker exec astra_app php artisan route:cache
   ```
5. Cấu hình Cron backup hàng ngày lúc 02:00 UTC: `0 2 * * * /opt/astra/deploy/scripts/backup-postgres.sh >> /var/log/astra-backup.log 2>&1`.

---

## 2. User Documentation (Hướng dẫn Sử dụng cho Người dùng cuối)

1. **Đăng ký & Thiết lập Hồ sơ Bản mệnh (Unified Birth Profile):**
   - Truy cập `/register`, nhập thông tin và xác nhận nguyên tắc chiêm nghiệm của ASTRA.
   - Vào **User Profile (`/profile`)**, nhập Họ tên đầy đủ, Ngày sinh Dương lịch, Giờ sinh (nếu không nhớ chính xác, tick **"Tôi không nhớ giờ sinh"** — ASTRA sẽ tự động ẩn Cung Mọc và lá số 12 cung Tử vi để không tính sai dữ liệu), Nơi sinh và Giới tính.
   - Chuyển đổi giao diện **Light / Dark** và ngôn ngữ **VI / EN** ngay trên thanh trên cùng.
2. **Khám phá 5 Hệ thống Huyền học Độc lập:**
   - **Tarot:** Chọn kiểu trải bài (1, 3 hoặc 5 lá), bật/tắt bài ngược, nhập câu hỏi và rút bài.
   - **Zodiac & Horoscope:** Xem bản tin ngày/tuần/tháng/năm và kiểm tra độ tương hợp giữa 2 cung.
   - **Astrology:** Xem Natal Chart (10 hành tinh, Cung Mọc, 12 Nhà Whole Sign, 5 góc chiếu chính) và Transits hiện tại.
   - **Numerology:** Xem 7 chỉ số Pythagoras (Đường Đời, Ngày Sinh, Linh Hồn, Biểu Đạt, Sứ Mệnh, Năm/Tháng Cá Nhân) kèm công thức tính minh bạch.
   - **Tử vi phương Đông:** Xem lá số 12 cung, 14 Chính Tinh, Tứ Hóa, Đại Hạn, Tiểu Hạn và Lưu Niên theo lịch Việt Nam UTC+7.
3. **Unified Reading & AI Companion:**
   - Chọn **2–5 hệ thống** trong **Unified Reading** để nhận báo cáo tổng hợp gồm **Điểm tương đồng**, **Điểm khác biệt/mâu thuẫn minh bạch** và **Nguồn trích dẫn** cho từng nhận định.
   - Mở **AI Companion** để trao đổi sâu hơn gắn trực tiếp với phiên đọc hoặc Hồ sơ Bản mệnh.
4. **Đặt lịch Reader / Chuyên gia & Nhật ký:**
   - Tìm Reader theo chuyên môn/ngôn ngữ/đánh giá, chọn khung giờ trống và chủ động tick **Context Handoff** nếu muốn chia sẻ bản tóm tắt hồ sơ (tự thu hồi sau 7 ngày).
   - Lưu cảm nhận cá nhân vào **Nhật ký chiêm nghiệm (Journal)** (được mã hóa riêng tư).

---

## 3. Admin Documentation (Hướng dẫn Quản trị Hệ thống)

- **Phân quyền RBAC:**
  - `SUPER_ADMIN`: Toàn quyền quản lý Người dùng (khóa/mở khóa, đổi vai trò), quản trị Knowledge Base, xem toàn bộ `AuditLog` bất biến.
  - `SME_REVIEWER`: Truy cập Admin Dashboard để kiểm duyệt và phê duyệt (`IN_REVIEW → PUBLISHED`) các bản ghi tri thức huyền học; không được thay đổi trạng thái/vai trò người dùng.
- **Quy trình duyệt Knowledge Base (BR-06):**
  1. Kiểm tra tính chuẩn xác học thuật và văn phong chiêm nghiệm (không mê tín, không phán định mệnh tuyệt đối) của bản ghi `IN_REVIEW`.
  2. Bấm **SME Approve** → bản ghi cũ tự động chuyển `ARCHIVED`, bản mới chuyển `PUBLISHED` và đồng bộ ngay vào RAG của AI Companion; thao tác được ghi nhận vĩnh viễn trong `audit_logs`.
- **Quản lý Tài khoản Vi phạm:** Khi khóa tài khoản (`SUSPENDED`), toàn bộ Sanctum API token của tài khoản đó lập tức bị thu hồi và không thể đăng nhập lại.

---

## 4. Operations Runbook (Sổ tay Vận hành & Xử lý Sự cố)

| Kịch bản sự cố | Dấu hiệu / Cảnh báo | Quy trình xử lý nhanh |
| :--- | :--- | :--- |
| **1. Google Gemini API quá tải / lỗi mạng** | `ai_usage_logs.status = FALLBACK` tăng đột biến; cảnh báo latency > 4s. | Hệ thống tự động kích hoạt **Grounded Fallback** (vẫn trả kết quả tính toán + diễn giải chuẩn hóa từ KB, không gián đoạn người dùng). Kiểm tra quota Gemini Console; nếu cần chuyển provider dự phòng qua `AppServiceProvider` + `.env`. |
| **2. Webhook thanh toán chậm / gửi trùng** | Đơn `payment_orders` ở trạng thái `PENDING` quá 10 phút. | Nhờ cơ chế **Idempotency (`payment_webhook_events`)**, có thể an toàn kích hoạt gửi lại webhook từ trang quản trị VNPay/Stripe mà không lo cộng trùng. |
| **3. Cao điểm lưu lượng (Tết Nguyên Đán / Đầu năm)** | CPU container `app` > 75%, lượt xem Tử vi/Horoscope tăng 5–10×. | Tăng số replica container `app` & `worker` (stateless scaling); xác minh Redis cache cho Horoscope/Zodiac đang hoạt động (`HIT ratio > 85%`). |
| **4. Khôi phục sự cố CSDL (Restore Drill)** | Lỗi hỏng dữ liệu nghiêm trọng. | Giải nén bản backup mới nhất từ `/var/backups/astra/astra_*.sql.gz` và nạp vào PostgreSQL: `gunzip -c backup.sql.gz \| docker exec -i astra_pg_prod psql -U astra -d astra`. Thực hiện diễn tập restore trên Staging định kỳ mỗi quý. |
| **5. Cảnh báo chi phí AI (Budget Cap)** | Tổng `input_tokens + output_tokens` trong `ai_usage_logs` vượt ngưỡng ngày. | Siết `throttle` trên nhóm route `/api/v1/ai` và `/api/v1/unified`, đồng thời chuyển `GEMINI_MODEL` sang biến thể nhẹ hơn (`gemini-2.5-flash`). |

---

## 5. Post-Launch Roadmap (Kế hoạch Bảo trì & Phát triển sau Ra mắt)

- **Tháng 1–2 (Ổn định MVP 1.0 & Nạp sâu Knowledge Base):**
  - Theo dõi Uptime (mục tiêu ≥ 99.5%), tinh chỉnh Prompt AI dựa trên phản hồi thực tế, bổ sung đầy đủ bảng Miếu/Vượng/Đắc/Hãm & phụ tinh Tử vi cùng SME.
  - Bật Google OAuth2 (`Laravel Socialite`) & gửi email thực tế qua Resend/SES.
- **Tháng 3–4 (Mở rộng Marketplace Phase 1.5):**
  - Tuyển chọn đợt 1 từ 10–20 Reader uy tín (Tarot, Tử vi, Chiêm tinh, Thần số học), vận hành đặt lịch miễn phí thu thập đánh giá & tối ưu tỷ lệ chuyển đổi từ Unified Reading → Reader.
- **Tháng 5–6+ (Thương mại hóa Phase 2.0 & Đào sâu Học thuật):**
  - Bật Feature Flag `BILLING_ENABLED=true`: kích hoạt Subscription/Credit Packs và thanh toán Booking thật (VNPay/MoMo/VietQR/Stripe + Escrow + hoa hồng 15%–25%).
  - Đào sâu từng hệ thống: Synastry (tương hợp 2 bản đồ sao), Solar Return, Đại vận/Lưu niên chi tiết, trải bài Celtic Cross (10 lá), gọi Audio/Video trực tiếp trong app và xuất báo cáo PDF.

---

## 6. Báo cáo Nghiệm thu Tổng thể Dự án ASTRA (8/8 Giai đoạn)

| Giai đoạn | Hạng mục bàn giao chính | Trạng thái |
| :-: | :--- | :---: |
| **GĐ 1** | Nghiên cứu thị trường, Personas, Vision, Positioning, BMC, SWOT, Giả định ([docs/01-research-and-ideation.md](file:///e:/laragon/www/ASTRA/docs/01-research-and-ideation.md)) | **Hoàn thành & Đã duyệt** |
| **GĐ 2** | PRD, SRS (13 modules), MoSCoW, Business Rules, NFRs, Use Case & User Flows ([docs/02-requirements/](file:///e:/laragon/www/ASTRA/docs/02-requirements/01-prd.md)) | **Hoàn thành & Đã duyệt** |
| **GĐ 3** | Design System (Minimalist Modern Mystic Light/Dark, Inter Sans), Sitemap, Wireframes & Interactive Prototype 13 màn hình ([docs/03-ui-ux/](file:///e:/laragon/www/ASTRA/docs/03-ui-ux/01-design-system.md), [prototype/](file:///e:/laragon/www/ASTRA/prototype/index.html)) | **Hoàn thành & Đã duyệt** |
| **GĐ 4** | System Architecture (Laravel Modular Monolith), ERD, PostgreSQL Schema, API Spec, Security, Deployment & Roadmap ([docs/04-architecture/](file:///e:/laragon/www/ASTRA/docs/04-architecture/01-system-architecture.md)) | **Hoàn thành & Đã duyệt** |
| **GĐ 5** | MVP Core Platform (Auth, RBAC, Unified Birth Profile mã hóa, Journal, Dashboard, Activity History, Admin SME, Frontend tích hợp thực tế) | **Hoàn thành (14/14 PASS)** |
| **GĐ 6** | 5 Hệ thống Huyền học Độc lập (Tarot 78 lá, Zodiac/Horoscope, Astrology Natal/Transits, Numerology Pythagoras, Tử vi Nam Phái UTC+7) | **Hoàn thành (28/28 PASS)** |
| **GĐ 7** | AI Companion (Gemini + RAG + Guardrails), Unified Reading (Tổng hợp minh bạch 2–5 hệ thống), Reader Marketplace + Booking + Payment/Escrow + Reader Dashboard | **Hoàn thành (34/34 PASS)** |
| **GĐ 8** | QA/Security/Performance Testing, Security Headers & Caching, CI/CD, Production Docker/Nginx SSL/Backup, User/Admin Docs, Ops Runbook & Post-Launch Roadmap | **Hoàn thành (40/40 PASS)** |
