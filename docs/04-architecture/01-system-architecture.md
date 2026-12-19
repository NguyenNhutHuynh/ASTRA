# GIAI ĐOẠN 4 — TÀI LIỆU 1: SYSTEM ARCHITECTURE & TECHNOLOGY STACK — ASTRA

> **Trạng thái:** Đã xác nhận & Nghiệm thu (Stack đã chốt: Laravel/PHP Modular Monolith + Gemini API + Docker Cloud)  
> **Đầu vào:** Giai đoạn 2 ([PRD](file:///e:/laragon/www/ASTRA/docs/02-requirements/01-prd.md), [SRS](file:///e:/laragon/www/ASTRA/docs/02-requirements/02-srs.md)) & Giai đoạn 3 ([Design System](file:///e:/laragon/www/ASTRA/docs/03-ui-ux/01-design-system.md))  
> **Ngày lập:** 19/12/2026  

---

## 1. Technology Stack đã chốt & Giải thích Lựa chọn

Kiến trúc áp dụng **Modular Monolith với Laravel (PHP 8.3+)** — tương thích hoàn hảo với môi trường **Laragon** khi phát triển cục bộ và đóng gói gọn bằng **Docker container** khi triển khai Staging/Production trên Cloud.

| Tầng hệ thống | Công nghệ đã chốt | Lý do lựa chọn |
| :--- | :--- | :--- |
| **Backend (Modular Monolith)** | **Laravel 11/12 (PHP 8.3+)** tổ chức theo cấu trúc `app/Modules/<ModuleName>/` | Hệ sinh thái hoàn chỉnh (Auth, Queue, Cache, Validation, Localization, Encryption, Testing); chạy mượt trên Laragon local và đóng gói Docker chuẩn cho Production; phân tách module rõ bằng Service Contracts & Domain Events. |
| **Frontend Web App** | **Inertia.js + React (TypeScript) + Vite** + CSS Design Tokens (Light/Dark) | Kết nối liền mạch với Laravel (không phức tạp CORS khi dev trên Laragon, hỗ trợ Inertia SSR cho SEO Landing/Horoscope/Library), vẫn giữ API `/api/v1` cho SSE streaming & tích hợp mở rộng. |
| **Cơ sở dữ liệu chính** | **PostgreSQL 16+ (kèm `pgvector`)** + **Laravel Eloquent ORM & Migrations** | Chuẩn ACID cho Booking/Billing/Audit; `JSONB` lưu snapshot lá số & chứng cứ đọc; tích hợp `pgvector` cho tìm kiếm ngữ nghĩa Knowledge Base mà không cần thêm Vector DB riêng. |
| **Cache, Rate Limit & Queue** | **Redis 7+ & Laravel Horizon / Queue / Scheduler** | Cache Horoscope ngày & Knowledge Library; `RateLimiter` bảo vệ chi phí AI ở giai đoạn miễn phí; `Cache::lock()` giữ slot Booking 15 phút (P1.5); Queue xử lý email, nhắc lịch & tự thu hồi Context Handoff sau 7 ngày. |
| **Auth & RBAC** | **Laravel Sanctum** + **Laravel Socialite** (Google OAuth2) + **Laravel Policies / Gates** | Hỗ trợ SPA HttpOnly Cookie an toàn + API token, mã hóa mật khẩu `Argon2id` có sẵn trong Laravel, phân quyền chuẩn 5 mức (`Guest`, `User`, `Reader`, `SME_Reviewer`, `Super_Admin`). |
| **Deterministic Engines** | Module PHP thuần trong `app/Modules/EsotericEngine/`: `random_int()` CSPRNG (Tarot), Bộ lịch Âm Việt Nam UTC+7 & An sao Nam Phái (Tử vi), Pure PHP Pythagoras (Numerology), Ephemeris Tropical Whole Sign (Astrology) | **100% tính toán xác định, < 500ms, không phụ thuộc AI** (BR-01); dễ unit-test bằng **Pest PHP / PHPUnit**. |
| **AI Gateway** | Interface `LLMProviderPort` — mặc định **Google Gemini API** (dễ đổi sang OpenAI/Anthropic qua `.env`) | Tránh phụ thuộc cứng 1 nhà cung cấp; hỗ trợ Structured Outputs (JSON Schema) và SSE Streaming qua `Symfony\Component\HttpFoundation\StreamedResponse`. |
| **Object Storage & Email** | **Laravel Filesystem (Cloudflare R2 / AWS S3)** + **Laravel Mail (Resend / SES)** | Lưu avatar Reader, xuất báo cáo JSON/PDF; gửi email xác thực & nhắc lịch ổn định qua Queue. |
| **Cổng thanh toán (Sẵn sàng bật sau)** | Interface `PaymentGatewayPort`: **VNPay / MoMo / VietQR** (Nội địa) + **Stripe** (Quốc tế) | Thiết kế sẵn Adapter & bảng dữ liệu, tắt bằng Feature Flag (`BILLING_ENABLED=false`) ở giai đoạn miễn phí ban đầu. |
| **Chất lượng mã nguồn** | **Pest PHP**, **Larastan (PHPStan)**, **Laravel Pint**, **Scramble/Scribe (OpenAPI)** | Đảm bảo kiểm thử tự động cho 5 Deterministic Engines, chuẩn code PSR-12 và tự động sinh tài liệu API. |

---

## 2. Kiến trúc Hệ thống Tổng thể (System Architecture — Modular Monolith)

```mermaid
flowchart TB
    Client["Web Browser (Desktop / Tablet / Mobile)\nLight & Dark Mode · VI / EN"]
    CDN["Edge CDN / WAF / TLS 1.3\n(Cloudflare)"]
    Web["Inertia + React (TS) Web UI\n(Vite · Light/Dark · VI/EN · SSE)"]

    subgraph Monolith["ASTRA Backend — Modular Monolith (Laravel 11/12 · PHP 8.3+)"]
        direction TB
        GW["HTTP / API Layer\n(Sanctum Auth · Policies · RateLimiter · i18n · FormRequests)"]

        subgraph CoreModules["Domain Modules — app/Modules/* (MVP 1.0)"]
            M_Auth["Auth & RBAC Module"]
            M_Profile["Birth Profile & Journal Module"]
            M_KB["Knowledge Base & SME Module"]
            M_Engine["Deterministic Esoteric Engine\n(Tarot · Horoscope · Astrology · Numerology · Tử vi)"]
            M_Unified["Unified Reading & History Module"]
            M_AI["AI Orchestrator & Guardrails Module"]
            M_Admin["Admin & Audit Module"]
            M_Notif["Notification Module"]
        end

        subgraph PhaseModules["Extensible Modules (Feature-Flagged)"]
            M_Mkt["Reader Marketplace & Booking\n(Phase 1.5)"]
            M_Bill["Billing, Escrow & Payments\n(Monetization Phase)"]
        end

        GW --> CoreModules
        GW --> PhaseModules
    end

    Worker["Laravel Horizon / Queue Worker\nEmail · Reminders · Context Expiry · Daily Cache"]

    PG[("PostgreSQL 16 + pgvector\nACID + JSONB Snapshots + KB Vectors")]
    Redis[("Redis 7\nCache · Rate Limit · Slot Lock · Queue")]
    S3[("Object Storage\nR2 / S3")]
    LLM["External LLM API\n(Gemini / Fallback)"]
    Pay["Payment Gateways\n(VNPay · MoMo · Stripe)\n[Feature Flagged]"]

    Client --> CDN --> Web
    Web -- "REST JSON / SSE Stream" --> GW
    CoreModules --> PG
    CoreModules --> Redis
    PhaseModules --> PG
    PhaseModules --> Redis
    M_AI --> LLM
    M_Bill -. "When BILLING_ENABLED=true" .-> Pay
    Monolith --> S3
    Worker --> PG
    Worker --> Redis
```

### Nguyên tắc ranh giới trong Modular Monolith
- Mỗi module chỉ giao tiếp với module khác thông qua **Public Service Interface / Domain Events** nội bộ, **không truy vấn chéo trực tiếp vào bảng DB của module khác** nếu không qua service sở hữu.
- Kích hoạt theo giai đoạn bằng **Feature Flags**:
  - `MARKETPLACE_ENABLED`: `false` ở MVP 1.0 → `true` ở Phase 1.5.
  - `BILLING_ENABLED`: `false` ở giai đoạn miễn phí ban đầu → `true` khi thương mại hóa.

---

## 3. Phân chia Module & Trách nhiệm (Module Decomposition)

| Module | Trách nhiệm chính | Dữ liệu sở hữu | Giai đoạn |
| :--- | :--- | :--- | :---: |
| **1. `auth`** | Đăng ký/đăng nhập (Email, Google OAuth2), phát hành/xoay vòng Refresh Token, RBAC (`Guest`, `User`, `Reader`, `SME_Reviewer`, `Super_Admin`), xác thực email & đặt lại mật khẩu. | `users`, `oauth_accounts`, `refresh_tokens` | MVP 1.0 |
| **2. `profile`** | Quản lý **Unified Birth Profile** (mã hóa trường nhạy cảm, xử lý cờ `birth_time_unknown`, chuẩn hóa tên tiếng Việt, tọa độ/múi giờ IANA) và **Journal** cá nhân. | `birth_profiles`, `journal_entries` | MVP 1.0 |
| **3. `knowledge-base`** | Single Source of Truth cho tri thức 5 hệ thống (song ngữ VI/EN), quản lý versioning, luồng duyệt SME (`Draft → In Review → Published → Archived`), tìm kiếm full-text & vector (`pgvector`). | `kb_entries`, `kb_entry_versions` | MVP 1.0 |
| **4. `esoteric-engine`** | **Pure Deterministic Compute Layer** (không gọi LLM): 5 sub-engines (Tarot CSPRNG, Horoscope resolver, Astrology Ephemeris Whole Sign, Numerology Pythagoras, Tử vi Nam Phái UTC+7). | Không lưu trạng thái (Stateless compute) | MVP 1.0 |
| **5. `reading`** | Điều phối các phiên đọc đơn hệ thống & **Unified Reading**, gom dữ liệu tính toán + trích đoạn KB, lưu **Snapshot bất biến (Immutable Snapshot)** và trích dẫn (`reading_citations`). | `readings`, `reading_citations` | MVP 1.0 |
| **6. `ai-orchestrator`** | Quản lý Prompt Templates có phiên bản, Input/Output Guardrails, RAG truy xuất từ `knowledge-base`, gọi LLM (Streaming SSE), theo dõi token & cơ chế fallback an toàn. | `ai_conversations`, `ai_messages`, `ai_usage_logs` | MVP 1.0 |
| **7. `notification`** | Gửi thông báo In-app & Email bất đồng bộ qua BullMQ (xác thực, nhắc lịch hẹn P1.5, cập nhật trạng thái). | `notifications` | MVP 1.0 / P1.5 |
| **8. `admin`** | Quản trị User, phân quyền SME, thống kê hệ thống, cấu hình Guardrails/Rate limits, ghi nhận `audit_logs`, duyệt Reader & tranh chấp (P1.5). | `audit_logs`, cấu hình hệ thống | MVP 1.0 / P1.5 |
| **9. `marketplace`** | Danh mục & bộ lọc Reader, hồ sơ chuyên gia, gói dịch vụ (In-app Chat / Async / Meet-Zoom), lịch trống và đánh giá sau phiên. | `reader_profiles`, `reader_services`, `reader_availability`, `booking_reviews` | Phase 1.5 |
| **10. `booking`** | Khóa slot tạm 15 phút (Redis + DB unique lock), tạo booking, quản lý **Context Handoff Explicit Consent** (tự thu hồi sau 7 ngày), tin nhắn phiên & chính sách hủy lịch. | `bookings`, `booking_context_grants`, `booking_messages` | Phase 1.5 |
| **11. `billing`** | *(Sẵn sàng mở rộng)* Quản lý gói Subscription/Credits, cổng thanh toán VNPay/MoMo/VietQR/Stripe, Webhook Idempotency, Escrow & Payout hoa hồng 15%–25%. | `plans`, `subscriptions`, `credit_wallets`, `payment_orders`, `payment_webhook_events`, `escrow_ledger`, `payout_requests` | Monetization |

---

## 4. Thiết kế AI Integration & Knowledge Retrieval (Chống Bịa Quy tắc — BR-01)

Để tuân thủ tuyệt đối nguyên tắc **"AI không được tự tạo quy tắc huyền học"**, mọi yêu cầu luận giải AI (Đơn hệ thống, Unified Reading, AI Companion) phải đi qua **Pipeline 5 bước bắt buộc**:

```mermaid
sequenceDiagram
    participant U as User (Web)
    participant API as Reading / AI Module
    participant ENG as Deterministic Engine
    participant KB as Knowledge Base (PUBLISHED only)
    participant GRD as Input/Output Guardrails
    participant LLM as LLM Gateway (Streaming)

    U->>API: Yêu cầu Unified Reading / Chat (Question + Systems)
    API->>GRD: 1. Input Guardrail (Kiểm tra y tế, tự hại, đầu tư, prompt injection)
    alt Vi phạm chủ đề rủi ro
        GRD-->>U: Trả về thông điệp từ chối an toàn + nguồn hỗ trợ (Không gọi LLM huyền học)
    else Hợp lệ
        API->>ENG: 2. Tính toán xác định (Lá số, Ephemeris, Pythagoras, Tarot CSPRNG)
        ENG-->>API: Structured Facts JSON (Canonical IDs)
        API->>KB: 3. Truy xuất bản ghi PUBLISHED khớp Canonical IDs + Vector Top-K (VI/EN)
        KB-->>API: Grounded Evidence Bundle (kèm kb_entry_id & version)
        API->>LLM: 4. Gọi LLM với System Prompt khóa chặt Evidence Bundle + Structured Schema
        LLM-->>API: Stream phản hồi (4 khối chuẩn cho Unified Reading)
        API->>GRD: 5. Output Guardrail (Kiểm tra ngôn từ khẳng định tương lai / xác minh citation IDs)
        API-->>U: Stream SSE kèm SourceCitationPills + Disclaimer bắt buộc
    end
```

### Quy chế chống ảo giác (Anti-Hallucination Controls)
1. **Strict Grounding:** System Prompt quy định AI chỉ được diễn giải dựa trên `Evidence Bundle` truyền vào; nếu thiếu dữ liệu (VD: `birth_time_unknown = true`), AI buộc phải nêu rõ giới hạn thay vì đoán.
2. **Citation ID Verification:** Mỗi trích dẫn AI sinh ra phải tham chiếu tới `kb_entry_id` có thật trong `Evidence Bundle`; mọi ID không tồn tại sẽ bị lớp hậu kiểm loại bỏ trước khi lưu.
3. **Graceful Degradation:** Nếu LLM timeout hoặc lỗi 5xx, hệ thống vẫn trả về đầy đủ `Structured Facts` và trích đoạn gốc từ `Knowledge Base`, kèm cờ `ai_status = 'DEGRADED'` để Frontend hiển thị nút *Thử lại*.

---

## 5. Cơ chế Lưu trữ Lịch sử Luận giải (Immutable Snapshot Pattern)

Một vấn đề phổ biến ở các ứng dụng huyền học là khi người dùng sửa ngày/giờ sinh hoặc khi SME cập nhật Knowledge Base, các bài đọc cũ bị sai lệch ngữ cảnh. ASTRA giải quyết bằng **Immutable Snapshot**:
- Mỗi bản ghi trong bảng `readings` lưu trọn vẹn tại thời điểm tạo:
  1. `profile_snapshot_json`: Bản sao thông tin sinh tại lúc xem (kèm cờ `birth_time_unknown`).
  2. `computed_facts_json`: Toàn bộ kết quả tính toán xác định (78 lá đã rút, vị trí hành tinh, 5 số Pythagoras, 12 cung Tử vi).
  3. `ai_response_json`: Nội dung luận giải cấu trúc 4 khối (đối với Unified Reading) hoặc khối diễn giải đơn hệ thống, cùng `prompt_version` và `model_name`.
  4. Bảng liên kết `reading_citations` lưu chính xác `kb_entry_id` + `kb_version_number` đã trích dẫn.
- **Lợi ích:** Lịch sử chiêm nghiệm nhất quán vĩnh viễn theo dòng thời gian, truy vết được 100% căn cứ và phục vụ nguyên vẹn cho **Context Handoff** ở Phase 1.5.

---

## 6. Cơ chế Tích hợp Dịch vụ Thanh toán (Extensible — Tắt ở MVP Miễn phí)

Theo quyết định `ASM-2.2` và `ASM-2.3`, giai đoạn đầu MVP và Phase 1.5 vận hành **miễn phí**, nhưng kiến trúc thanh toán được thiết kế sẵn theo **Adapter Pattern + Webhook Ledger** để bật lên mà không phải đập bỏ hệ thống:

1. **Unified Gateway Interface (`PaymentGatewayPort`):**
   - `createCheckoutSession(order)` → Trả về URL/QR thanh toán.
   - `verifyWebhookSignature(headers, rawBody)` → Xác thực chữ ký HMAC/RSA theo từng cổng.
   - `queryTransactionStatus(providerTxId)` → Dùng cho job đối soát chủ động khi webhook bị trễ.
   - Các adapter dự kiến: `VNPayAdapter`, `MoMoAdapter`, `VietQRAdapter` (nội địa VN) và `StripeAdapter` (thẻ quốc tế).
2. **Idempotency & Chống cộng trùng (BR-08):**
   - Mọi lệnh tạo đơn có `idempotency_key` duy nhất; mọi callback webhook được ghi vào bảng `payment_webhook_events` với khóa duy nhất `(provider, provider_event_id)` trong transaction ACID trước khi kích hoạt Subscription/Credits hoặc chuyển Booking sang `CONFIRMED`.
3. **Escrow & Hoa hồng 15%–25% (cho Marketplace khi thương mại hóa):**
   - Tiền thanh toán Booking đi vào `escrow_ledger` với trạng thái `HELD`.
   - Job định kỳ quét các phiên `COMPLETED` quá 48h không có tranh chấp → tính `platform_fee = amount * commission_rate` (15%–25%) → chuyển trạng thái `RELEASED` và cộng phần còn lại vào số dư khả dụng của Reader.
