# GIAI ĐOẠN 4 — TÀI LIỆU 3: API SPECIFICATION, SECURITY, DEPLOYMENT & ROADMAP — ASTRA

> **Trạng thái:** Đã xác nhận & Nghiệm thu (Chốt stack Laravel/PHP + Gemini API + Docker Cloud)  
> **Liên kết:** [01-system-architecture.md](file:///e:/laragon/www/ASTRA/docs/04-architecture/01-system-architecture.md) | [02-database-design.md](file:///e:/laragon/www/ASTRA/docs/04-architecture/02-database-design.md)  
> **Ngày lập:** 19/12/2026  

---

## 1. API Specification (REST `/api/v1` + SSE Streaming)

### 1.1. Quy chuẩn chung
- **Base URL:** `/api/v1` (OpenAPI 3.1 tự sinh từ Laravel Scramble/Scribe).
- **Headers chuẩn:** `Authorization: Bearer <access_token>`, `Accept-Language: vi | en`, `X-Request-Id` (tracing), `Idempotency-Key` (bắt buộc cho tạo đơn thanh toán/booking).
- **Định dạng phản hồi thống nhất (Envelope):**
  ```json
  // Thành công
  { "success": true, "data": { ... }, "meta": { "requestId": "...", "locale": "vi" } }

  // Lỗi
  { "success": false, "error": { "code": "BIRTH_TIME_REQUIRED", "message": "...", "details": [] }, "meta": { "requestId": "..." } }
  ```
- **Streaming cho AI:** `Content-Type: text/event-stream` (SSE) phát các sự kiện `meta` (computed facts & citations) → `chunk` (văn bản AI) → `done` (readingId & disclaimer) hoặc `guardrail` / `degraded`.

### 1.2. Danh mục Endpoint Cốt lõi

| Module | Method & Endpoint | Quyền | Giai đoạn | Mô tả |
| :--- | :--- | :--- | :---: | :--- |
| **Auth** | `POST /auth/register`, `POST /auth/login`, `POST /auth/google` | Public | MVP | Đăng ký/đăng nhập Email & Google OAuth2 |
| **Auth** | `POST /auth/refresh`, `POST /auth/logout`, `POST /auth/verify-email` | Auth | MVP | Xoay vòng Refresh Token (HttpOnly Cookie) & xác thực |
| **Profile** | `GET /profile/birth`, `PUT /profile/birth` | User | MVP | Đọc/cập nhật Unified Birth Profile (kèm `birth_time_unknown`) |
| **Profile** | `GET /profile/dashboard` | User | MVP | Trả về 5 trụ cột tổng hợp + nhật ký gần nhất |
| **Profile** | `GET /journal`, `POST /journal`, `PATCH /journal/:id` | User | MVP | Quản lý nhật ký chiêm nghiệm gắn phiên đọc |
| **Esoteric (5 hệ)** | `GET /horoscope?sign=&period=` | Public/User | MVP | Horoscope ngày/tuần/tháng (cached từ Redis/KB) |
| **Esoteric (5 hệ)** | `POST /readings/tarot` | User | MVP | Rút bài CSPRNG (1/3 lá) + trích xuất KB + diễn giải AI |
| **Esoteric (5 hệ)** | `GET /readings/astrology`, `GET /readings/numerology`, `GET /readings/tuvi` | User | MVP | Chạy Deterministic Engine theo Birth Profile + căn cứ KB |
| **Unified** | `POST /readings/unified` *(SSE Stream)* | User | MVP | Tổng hợp 2–5 hệ thống → 4 khối chuẩn + `SourceCitationPills` |
| **Unified** | `GET /readings`, `GET /readings/:id` | User | MVP | Xem lịch sử & chi tiết Immutable Snapshot |
| **AI Companion** | `POST /ai/conversations`, `POST /ai/conversations/:id/messages` *(SSE)* | User | MVP | Hội thoại gắn ngữ cảnh hồ sơ/reading + Guardrails |
| **Knowledge** | `GET /knowledge`, `GET /knowledge/:canonicalCode` | Public/User | MVP | Tra cứu thư viện tri thức `PUBLISHED` song ngữ VI/EN |
| **Marketplace** | `GET /readers`, `GET /readers/:id`, `GET /readers/:id/slots` | Public/User | P1.5 | Tìm kiếm, lọc Reader & xem khung giờ trống |
| **Booking** | `POST /bookings/lock-slot`, `POST /bookings`, `PATCH /bookings/:id/cancel` | User | P1.5 | Giữ slot 15 phút, đặt lịch (Context Handoff opt-in), hủy lịch |
| **Booking** | `GET /bookings/:id/context`, `POST /bookings/:id/messages`, `POST /bookings/:id/review` | User/Reader | P1.5 | Xem bản tóm tắt ngữ cảnh (có kiểm tra `expires_at`), chat phiên, đánh giá |
| **Billing** | `GET /plans`, `POST /payments/checkout`, `POST /payments/webhooks/:provider` | User/Webhook | Monetization | Tạo phiên thanh toán & nhận webhook HMAC idempotent |
| **Admin** | `GET/POST/PATCH /admin/kb`, `POST /admin/kb/:id/approve` | SME/Admin | MVP | Quản trị Knowledge Base & phê duyệt SME (BR-06) |
| **Admin** | `GET /admin/metrics`, `PATCH /admin/users/:id/status`, `PATCH /admin/readers/:id/verify` | Admin | MVP/P1.5 | Thống kê, quản trị tài khoản, duyệt Reader & tranh chấp |

---

## 2. Thiết kế Authentication & Authorization

### 2.1. Authentication
- **Password Hashing:** `Argon2id` (Laravel `HASH_DRIVER=argon2id`).
- **Session & Token Strategy (Laravel Sanctum):**
  - Web App (Inertia/SPA): Sử dụng **Stateful Session Cookie (`HttpOnly; Secure; SameSite=Lax`)** kèm bảo vệ CSRF gốc của Laravel — cực kỳ an toàn trước XSS.
  - API / Mobile mở rộng: Hỗ trợ **Sanctum Personal Access Token** thời hạn ngắn + Refresh Token Rotation (lưu hash trong `refresh_tokens`, phát hiện reuse theo `family_id`).
- **Google OAuth2:** Tích hợp bằng **Laravel Socialite** (Authorization Code flow phía Backend).

### 2.2. Authorization (RBAC + Laravel Policies)
1. **Role Middleware / Gates:** Kiểm tra 5 mức quyền: `Guest`, `User`, `Reader`, `SME_Reviewer`, `Super_Admin`.
2. **Ownership / Anti-IDOR Policies:** Mọi truy cập `birth_profiles`, `readings`, `journal_entries`, `ai_conversations`, `bookings` bắt buộc đi qua Laravel Policy ràng buộc `user_id === $user->id` (ngoại trừ `Reader` truy cập `booking_context_grants` khi `reader_id === $reader->id && revoked_at === null && expires_at->isFuture()`).

---

## 3. Chiến lược Bảo mật, Logging, Backup & Monitoring

### 3.1. Security (Bảo mật đa lớp)
- **Transport & Edge:** Bắt buộc HTTPS/TLS 1.3, HSTS, Cloudflare WAF, CSP nghiêm ngặt, CORS chỉ cho phép domain ASTRA.
- **Data Protection (NĐ 13/2023/NĐ-CP & GDPR):**
  - Mã hóa cấp ổ đĩa (Disk Encryption at Rest) ở PostgreSQL + **Application-level Envelope Encryption (`AES-256-GCM`)** cho các trường nhạy cảm (`full_name_enc`, `user_question_enc`, `note_enc`, `content_enc`).
  - Khóa mã hóa lưu trong KMS / Secret Manager, không commit vào Git.
- **AI & Anti-Abuse Security:**
  - Rate Limiting nhiều tầng bằng Redis Sliding Window (IP + User ID) để bảo vệ chi phí LLM ở giai đoạn miễn phí.
  - Tách biệt System Prompt với User Input (delimiter isolation) để giảm rủi ro Prompt Injection; Input/Output Guardrails kiểm duyệt tự động.

### 3.2. Logging & Audit Trail
- **Structured JSON Logging (Pino):** Gắn `requestId`, `userId` (anonymized/UUID), `module`, `latencyMs`, `statusCode`.
- **PII Redaction bắt buộc:** Tự động ẩn email, mật khẩu, ngày giờ sinh, nội dung câu hỏi/nhật ký và token trước khi ghi log.
- **Audit Log (`audit_logs`):** Ghi nhận bất biến mọi hành động nhạy cảm (SME publish KB, Admin khóa user/duyệt Reader, User cấp/thu hồi Context Handoff).

### 3.3. Backup & Disaster Recovery
- **PostgreSQL:** Automated Daily Full Snapshot + **Continuous WAL Archiving (PITR — Point-in-Time Recovery)**; lưu bản sao chéo vùng (Cross-region S3/R2), mã hóa riêng.
- **Mục tiêu phục hồi:** MVP `RPO ≤ 24h, RTO ≤ 4h`; Phase 1.5 `RPO ≤ 15 phút (PITR), RTO ≤ 1h`.
- **Diễn tập khôi phục (Restore Drill):** Kiểm tra restore backup trên môi trường Staging định kỳ mỗi quý.

### 3.4. Monitoring & Alerting
- **Observability Stack:** OpenTelemetry + Prometheus/Grafana (hoặc Grafana Cloud) + Sentry (bắt lỗi Frontend & Backend).
- **Cảnh báo trọng yếu (Alerts):**
  - API 5xx error rate > 1% trong 5 phút.
  - Deterministic Engine p95 > 500ms hoặc AI TTFT > 4s.
  - LLM provider error/timeout rate > 5% (tự kích hoạt Graceful Degradation).
  - Chi phí token AI/ngày vượt ngưỡng ngân sách cảnh báo (Budget Cap Alert — cực kỳ quan trọng khi vận hành miễn phí).
  - Redis/PostgreSQL CPU > 80% hoặc dung lượng đĩa > 75%.

---

## 4. Kiến trúc Triển khai & 3 Môi trường (Dev / Staging / Production)

```mermaid
flowchart LR
    Dev["Development\nLocal Docker Compose\n(PG + Redis + Mock LLM/Pay)"]
    CI["CI/CD Pipeline\n(GitHub Actions)\nLint · Typecheck · Unit/Int Test · Docker Build"]
    Stg["Staging\nCloud Container + Managed PG/Redis\n(Sandbox LLM & Payment · SME UAT)"]
    Prod["Production\nAuto-scaling Containers (2+ replicas)\nManaged PG (Primary + Backup PITR)\nManaged Redis · Cloudflare CDN/WAF"]

    Dev --> CI --> Stg -- "Manual Approval + Migration Gate" --> Prod
```

| Tiêu chí | Development | Staging | Production |
| :--- | :--- | :--- | :--- |
| **Hạ tầng** | **Laragon (PHP 8.3 + Vite)** kết hợp PostgreSQL & Redis cục bộ (hoặc Docker Compose DB) | Docker Container (PHP-FPM/Octane + Nginx + Horizon) + Managed PG/Redis nhỏ | Auto-scaling Docker Containers trên Cloud (≥ 2 replicas) + Managed PostgreSQL (HA/PITR) + Managed Redis |
| **Dữ liệu & AI** | Seed KB mẫu + Mock LLM hoặc API key dev hạn mức thấp | Dữ liệu test giống thật + SME duyệt UAT + Sandbox thanh toán | Dữ liệu thật mã hóa + LLM Production key + Budget Alert |
| **Feature Flags** | Tùy chỉnh tự do theo nhánh | Bật sẵn kiểm thử Phase 1.5 trước release | `MARKETPLACE_ENABLED=false` (MVP), `BILLING_ENABLED=false` (giai đoạn miễn phí) |
| **Xử lý cao điểm (Tết/Đầu năm)** | — | Load test giả lập 5× lưu lượng thường | Horizontal autoscaling stateless API + tăng TTL cache Horoscope/KB trên Redis |

---

## 5. Lộ trình Phát triển Kỹ thuật (Development Roadmap)

| Chặng | Phạm vi kỹ thuật chính | Đầu ra kiểm chứng |
| :--- | :--- | :--- |
| **Sprint 0 — Foundation (Giai đoạn 5)** | Khởi tạo **Laravel 11/12 + Inertia React (TS) + Vite**, cấu trúc `app/Modules/*`, PostgreSQL migrations, Sanctum Auth/RBAC, i18n VI/EN, Light/Dark Design System tokens, Docker & CI pipeline. | App chạy End-to-End trên Laragon & Docker (Login, Profile, Admin shell), pass Pest/PHPStan. |
| **Sprint 1 — Knowledge Base & 5 Deterministic Engines** | Xây dựng `knowledge-base` CMS + luồng duyệt SME; triển khai và unit-test 5 Deterministic Engines (Tarot CSPRNG, Horoscope, Astrology Whole Sign, Numerology Pythagoras, Tử vi Nam Phái UTC+7) kèm xử lý `birth_time_unknown`. | 100% unit test chuẩn xác toán học/lịch âm với bộ test case do SME xác nhận. |
| **Sprint 2 — Unified Reading, AI Companion & Guardrails** | Tích hợp `LLMProviderPort` (SSE streaming), RAG `pgvector`, 4-block Unified Reading, Citation verification, Input/Output Guardrails, Immutable Snapshot History & Journal. | Hoàn thiện toàn bộ luồng cốt lõi **MVP 1.0 (Miễn phí)** trên Staging. |
| **Sprint 3 — Hardening & MVP 1.0 Launch** | Security audit (OWASP, encryption, rate limiting), Performance & Load testing, Monitoring/Alerting, SME nạp xong dữ liệu KB đợt 1 → Go-Live MVP 1.0. | MVP 1.0 vận hành Production ổn định (Uptime ≥ 99.5%). |
| **Sprint 4 — Phase 1.5 (Human Expert Marketplace)** | Bật `MARKETPLACE_ENABLED`: Reader Onboarding/Verification, Directory/Filter, Slot Locking (15m), Booking (In-app Chat / Async / Meet-Zoom — Miễn phí), Context Handoff (7-day auto-revoke), Reviews. | Ra mắt Marketplace Phase 1.5 không gián đoạn người dùng MVP. |
| **Sprint 5 — Phase 2.0 (Monetization & Deepening)** | Bật `BILLING_ENABLED` (VNPay/MoMo/VietQR/Stripe, Subscription/Credits, Escrow & 15–25% Commission); đào sâu từng hệ thống (Synastry/Transits, Đại vận Tử vi, Video Call nội bộ). | Chuyển đổi sang mô hình thương mại hóa bền vững. |

---

## 6. Hạng mục Bàn giao Giai đoạn 4

### 6.1. Danh sách các quyết định kiến trúc đã thống nhất (Locked)
1. **Kiến trúc Modular Monolith với Laravel 11/12 (PHP 8.3+)** (`app/Modules/*`) kết hợp **Inertia.js + React (TypeScript)**, chạy thuận tiện trên **Laragon** ở Development và đóng gói **Docker container** trên Cloud cho Staging/Production.
2. **PostgreSQL 16 + `pgvector`** làm CSDL hợp nhất (ACID + JSONB Immutable Snapshots + Vector RAG) kết hợp **Redis 7 + Laravel Horizon/Queue** (Cache, Rate Limit, Slot Lock, Background Jobs).
3. **AI Gateway (`LLMProviderPort`):** Mặc định **Google Gemini API** (dễ chuyển sang OpenAI/Anthropic qua cấu hình), tách biệt tuyệt đối khỏi Deterministic Engines & Knowledge Base (`PUBLISHED` only), có xác minh Citation IDs và Graceful Degradation.
4. **Feature Flags (`MARKETPLACE_ENABLED`, `BILLING_ENABLED`)** cho phép triển khai MVP 1.0 miễn phí → Phase 1.5 Marketplace miễn phí → Phase 2.0 Thương mại hóa trên cùng một nền tảng kiến trúc.
5. **Bảo mật dữ liệu nhạy cảm:** `Argon2id`, Laravel Sanctum + Policies chống IDOR, mã hóa trường nhạy cảm (`encrypted` casts), PII redaction trong logs, PITR backups.

### 6.2. Trạng thái Giả định kỹ thuật (Đã chốt)

| Mã | Quyết định đã xác nhận | Trạng thái |
| :--- | :--- | :---: |
| **ASM-4.1** | **Tech Stack:** **Laravel (PHP 8.3+) Modular Monolith** + Inertia/React (TS) + PostgreSQL (`pgvector`) + Redis (tương thích Laragon local). | Đã chốt |
| **ASM-4.2** | **Nhà cung cấp AI mặc định:** **Google Gemini API** qua `LLMProviderPort` (dễ đổi OpenAI/Anthropic bằng cấu hình). | Đã chốt |
| **ASM-4.3** | **Triển khai:** **Docker container trên Cloud phổ biến** + Managed PostgreSQL & Redis. | Đã chốt |

### 6.3. Tiêu chí nghiệm thu Giai đoạn 4 (Acceptance Criteria)
- [x] Hoàn thiện đầy đủ 8 đầu ra: Architecture Document, Technology Stack, ERD, Database Schema, API Specification, Security Design, Deployment Architecture, Development Roadmap.
- [x] Tuân thủ định hướng **Modular Monolith** (Laravel/PHP, không chia Microservices sớm).
- [x] Đáp ứng đầy đủ 12 yêu cầu thiết kế kỹ thuật và chưa triển khai code tính năng sản phẩm.
- [x] Đã xác nhận toàn bộ `ASM-4.1` → `ASM-4.3`.

### 6.4. Đề xuất đầu vào cho Giai đoạn 5
- Bộ tài liệu Giai đoạn 4 đã duyệt (`docs/04-architecture/`).
- Xác nhận của bạn về Tech Stack (`ASM-4.1` — đặc biệt xác nhận có dùng **Next.js + NestJS + PostgreSQL** hay ưu tiên stack khác như **Laravel**).
- Yêu cầu cụ thể của **Giai đoạn 5** theo roadmap của bạn.
