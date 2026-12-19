# GIAI ĐOẠN 4 — TÀI LIỆU 2: DATABASE ERD & SCHEMA DESIGN — ASTRA

> **Trạng thái:** Đã xác nhận & Nghiệm thu (Laravel Eloquent Migrations + PostgreSQL 16 + `pgvector`)  
> **Hệ quản trị CSDL:** PostgreSQL 16+ (kèm extension `pgcrypto` và `pgvector`)  
> **Quy ước chung:** Khóa chính dùng `UUID` (`UUIDv7` sinh từ ứng dụng để tối ưu B-Tree index); mọi mốc thời gian lưu `TIMESTAMPTZ` (UTC); hỗ trợ xóa mềm `deleted_at` cho dữ liệu nghiệp vụ quan trọng.  
> **Ngày lập:** 19/12/2026  

---

## 1. Biểu đồ Thực thể – Quan hệ Tổng thể (Database ERD)

```mermaid
erDiagram
    users ||--o{ oauth_accounts : has
    users ||--o{ refresh_tokens : issues
    users ||--o| birth_profiles : owns
    users ||--o{ readings : creates
    users ||--o{ journal_entries : writes
    users ||--o{ ai_conversations : starts
    users ||--o{ notifications : receives
    users ||--o{ audit_logs : triggers

    readings ||--o{ reading_citations : cites
    readings ||--o{ journal_entries : attaches
    readings ||--o{ ai_conversations : grounds

    kb_entries ||--o{ kb_entry_versions : versions
    kb_entry_versions ||--o{ reading_citations : referenced_by

    ai_conversations ||--o{ ai_messages : contains
    users ||--o{ ai_usage_logs : records

    users ||--o| reader_profiles : becomes_p15
    reader_profiles ||--o{ reader_services : offers_p15
    reader_profiles ||--o{ reader_availability : defines_p15
    reader_profiles ||--o{ bookings : serves_p15
    users ||--o{ bookings : books_p15
    reader_services ||--o{ bookings : selected_in_p15
    bookings ||--o| booking_context_grants : grants_p15
    bookings ||--o{ booking_messages : exchanges_p15
    bookings ||--o| booking_reviews : reviewed_by_p15

    users ||--o{ subscriptions : subscribes_later
    plans ||--o{ subscriptions : defines_later
    users ||--o| credit_wallets : holds_later
    users ||--o{ payment_orders : pays_later
    payment_orders ||--o{ payment_webhook_events : logs_later
    bookings ||--o| escrow_ledger : escrows_later
    reader_profiles ||--o{ payout_requests : withdraws_later
```

---

## 2. Đặc tả Chi tiết Các Bảng (Database Schema)

### Nhóm A: Authentication, User & Unified Birth Profile `[MVP 1.0]`

#### 1. `users`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `UUID` | `PK` | Định danh người dùng (UUIDv7) |
| `email` | `VARCHAR(255)` | `UNIQUE, NOT NULL` | Email đăng nhập (chuẩn hóa lowercase) |
| `password_hash` | `TEXT` | `NULL` | Hash `Argon2id` (NULL nếu chỉ đăng nhập Google OAuth) |
| `role` | `VARCHAR(24)` | `NOT NULL, DEFAULT 'USER'` | `USER`, `READER`, `SME_REVIEWER`, `SUPER_ADMIN` |
| `status` | `VARCHAR(20)` | `NOT NULL, DEFAULT 'ACTIVE'` | `PENDING_VERIFY`, `ACTIVE`, `SUSPENDED`, `DELETED` |
| `preferred_locale` | `VARCHAR(5)` | `NOT NULL, DEFAULT 'vi'` | `vi` \| `en` |
| `preferred_theme` | `VARCHAR(10)` | `NOT NULL, DEFAULT 'dark'` | `dark` \| `light` |
| `explanation_level` | `VARCHAR(20)` | `NOT NULL, DEFAULT 'intermediate'` | `beginner` \| `intermediate` \| `advanced` |
| `disclaimer_accepted_at` | `TIMESTAMPTZ` | `NULL` | Thời điểm xác nhận nguyên tắc chiêm nghiệm |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMPTZ` | `NOT NULL / NOT NULL / NULL` | Dấu thời gian vòng đời |

#### 2. `oauth_accounts` & `refresh_tokens`
- **`oauth_accounts`:** `id (PK)`, `user_id (FK -> users.id ON DELETE CASCADE)`, `provider ('google')`, `provider_account_id`, `created_at`. Ràng buộc `UNIQUE(provider, provider_account_id)`.
- **`refresh_tokens`:** `id (PK)`, `user_id (FK -> users.id ON DELETE CASCADE)`, `token_hash (TEXT, UNIQUE)`, `family_id (UUID)` *(phát hiện token reuse attack)*, `user_agent`, `ip_hash`, `expires_at (TIMESTAMPTZ)`, `revoked_at (TIMESTAMPTZ NULL)`.

#### 3. `birth_profiles` (Unified Birth Profile)
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `UUID` | `PK` | Định danh hồ sơ bản mệnh |
| `user_id` | `UUID` | `FK -> users.id, UNIQUE, NOT NULL` | Hồ sơ chính của người dùng (MVP: 1-1) |
| `full_name_enc` | `TEXT` | `NOT NULL` | Họ tên đầy đủ (mã hóa AES-256-GCM ở tầng app) |
| `normalized_name` | `VARCHAR(255)` | `NOT NULL` | Tên không dấu viết hoa (dùng cho Numerology Pythagoras) |
| `birth_date` | `DATE` | `NOT NULL` | Ngày sinh Dương lịch |
| `birth_time` | `TIME` | `NULL` | Giờ sinh 24h (NULL khi `birth_time_unknown = true`) |
| `birth_time_unknown` | `BOOLEAN` | `NOT NULL, DEFAULT false` | Cờ BR-03: không tự giả định giờ sinh |
| `birth_place_label` | `VARCHAR(255)` | `NOT NULL` | Tên địa điểm sinh |
| `birth_lat` / `birth_lng` | `NUMERIC(9,6)` | `NOT NULL` | Tọa độ địa lý cho Ephemeris |
| `birth_timezone` | `VARCHAR(64)` | `NOT NULL, DEFAULT 'Asia/Ho_Chi_Minh'` | Múi giờ IANA chuẩn |
| `gender` | `VARCHAR(16)` | `NOT NULL` | `male` \| `female` \| `other` (phục vụ Tử vi Âm Dương) |
| `cached_pillars_json` | `JSONB` | `NULL` | Cache nhanh 5 trụ cột cho Dashboard (tự invalidate khi sửa hồ sơ) |
| `updated_at` | `TIMESTAMPTZ` | `NOT NULL` | Thời điểm cập nhật gần nhất |

---

### Nhóm B: Knowledge Base & SME Workflow `[MVP 1.0]`

#### 4. `kb_entries`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `UUID` | `PK` | Định danh mục tri thức |
| `canonical_code` | `VARCHAR(64)` | `UNIQUE, NOT NULL` | Mã chuẩn xác định (VD: `TAROT_RWS_17`, `NUM_LP_7`, `TUVI_THIEN_PHU_MIEU`) |
| `system_type` | `VARCHAR(24)` | `NOT NULL` | `TAROT`, `HOROSCOPE`, `ASTROLOGY`, `NUMEROLOGY`, `TUVI` |
| `school` | `VARCHAR(64)` | `NOT NULL` | VD: `rider_waite_smith`, `pythagoras`, `tropical_whole_sign`, `tuvi_nam_phai` |
| `published_version_id` | `UUID` | `NULL, FK -> kb_entry_versions.id` | Con trỏ tới phiên bản đang `PUBLISHED` duy nhất |
| `created_at` / `updated_at` | `TIMESTAMPTZ` | `NOT NULL` | Dấu thời gian |

#### 5. `kb_entry_versions`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `UUID` | `PK` | Định danh phiên bản |
| `kb_entry_id` | `UUID` | `FK -> kb_entries.id, NOT NULL` | Tham chiếu mục tri thức cha |
| `version_number` | `INTEGER` | `NOT NULL` | Tăng dần theo `kb_entry_id` (`UNIQUE(kb_entry_id, version_number)`) |
| `status` | `VARCHAR(20)` | `NOT NULL, DEFAULT 'DRAFT'` | `DRAFT` \| `IN_REVIEW` \| `PUBLISHED` \| `ARCHIVED` |
| `title_i18n` | `JSONB` | `NOT NULL` | `{"vi": "...", "en": "..."}` |
| `summary_i18n` | `JSONB` | `NOT NULL` | Tóm tắt ngắn gọn song ngữ |
| `content_i18n` | `JSONB` | `NOT NULL` | Nội dung chi tiết có cấu trúc (từ khóa, xuôi/ngược, khía cạnh) |
| `embedding` | `VECTOR(768)` | `NULL` | Vector nhúng ngữ nghĩa (`pgvector` HNSW index) phục vụ RAG |
| `author_id` | `UUID` | `FK -> users.id, NOT NULL` | Biên tập viên tạo bản nháp |
| `reviewer_id` | `UUID` | `FK -> users.id, NULL` | SME Reviewer phê duyệt (BR-06) |
| `review_note` | `TEXT` | `NULL` | Ghi chú thẩm định của SME |
| `published_at` | `TIMESTAMPTZ` | `NULL` | Thời điểm xuất bản |

- **Indexes:** `CREATE INDEX idx_kb_system_code ON kb_entries(system_type, canonical_code);`, `CREATE INDEX idx_kb_versions_status ON kb_entry_versions(kb_entry_id, status);`, `CREATE INDEX idx_kb_embedding_hnsw ON kb_entry_versions USING hnsw (embedding vector_cosine_ops);`.

---

### Nhóm C: Readings (Immutable Snapshots), Citations, Journal & AI Companion `[MVP 1.0]`

#### 6. `readings`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `UUID` | `PK` | Định danh phiên đọc |
| `user_id` | `UUID` | `FK -> users.id, NOT NULL` | Chủ sở hữu phiên đọc |
| `reading_type` | `VARCHAR(24)` | `NOT NULL` | `TAROT`, `HOROSCOPE`, `ASTROLOGY`, `NUMEROLOGY`, `TUVI`, `UNIFIED` |
| `theme` | `VARCHAR(32)` | `NULL` | `self`, `career`, `love`, `decision`, `general` |
| `user_question_enc` | `TEXT` | `NULL` | Câu hỏi riêng tư của User (mã hóa) |
| `included_systems` | `TEXT[]` | `NOT NULL` | Mảng hệ thống tham gia (VD: `{'TAROT','ASTROLOGY','NUMEROLOGY','TUVI'}`) |
| `locale` | `VARCHAR(5)` | `NOT NULL` | Ngôn ngữ lúc tạo (`vi` \| `en`) |
| `profile_snapshot_json` | `JSONB` | `NOT NULL` | Bản sao bất biến hồ sơ sinh tại thời điểm đọc |
| `computed_facts_json` | `JSONB` | `NOT NULL` | Kết quả Deterministic Engine (bài rút, tọa độ sao, 5 số, 12 cung) |
| `ai_response_json` | `JSONB` | `NULL` | Kết quả diễn giải AI (4 khối chuẩn với Unified Reading) |
| `ai_status` | `VARCHAR(20)` | `NOT NULL` | `COMPLETED`, `DEGRADED`, `GUARDRAIL_BLOCKED`, `NOT_REQUESTED` |
| `prompt_version` | `VARCHAR(32)` | `NULL` | Phiên bản prompt AI đã dùng để truy vết chất lượng |
| `created_at` | `TIMESTAMPTZ` | `NOT NULL` | Thời điểm tạo |

- **Index:** `CREATE INDEX idx_readings_user_created ON readings(user_id, created_at DESC);`.

#### 7. `reading_citations` & `journal_entries`
- **`reading_citations`:** `id (PK)`, `reading_id (FK -> readings.id ON DELETE CASCADE)`, `kb_entry_version_id (FK -> kb_entry_versions.id)`, `system_type`, `display_label`.
- **`journal_entries`:** `id (PK)`, `user_id (FK -> users.id)`, `reading_id (FK -> readings.id NULL)`, `note_enc (TEXT, NOT NULL — mã hóa)`, `mood_tag (VARCHAR(32) NULL)`, `created_at`, `updated_at`.

#### 8. `ai_conversations`, `ai_messages` & `ai_usage_logs`
- **`ai_conversations`:** `id (PK)`, `user_id (FK -> users.id)`, `reading_id (FK -> readings.id NULL)` *(gắn ngữ cảnh phiên đọc)*, `title`, `locale`, `created_at`, `updated_at`.
- **`ai_messages`:** `id (PK)`, `conversation_id (FK -> ai_conversations.id ON DELETE CASCADE)`, `sender_role ('USER' | 'AI' | 'GUARDRAIL')`, `content_enc (TEXT, NOT NULL)`, `citations_json (JSONB NULL)`, `created_at`.
- **`ai_usage_logs`:** `id (PK)`, `user_id (FK -> users.id)`, `feature ('UNIFIED' | 'SINGLE' | 'COMPANION')`, `model_name`, `input_tokens (INT)`, `output_tokens (INT)`, `latency_ms (INT)`, `status`, `created_at`. *(Phục vụ giám sát chi phí token ở giai đoạn miễn phí và đối soát sau này).*

---

### Nhóm D: Human Expert Marketplace & Booking `[Phase 1.5]`

#### 9. `reader_profiles`, `reader_services` & `reader_availability`
- **`reader_profiles`:** `id (PK)`, `user_id (FK -> users.id, UNIQUE)`, `display_name`, `bio_i18n (JSONB)`, `specialties (TEXT[])`, `languages (TEXT[])`, `years_experience (SMALLINT)`, `verification_status ('PENDING' | 'APPROVED' | 'SUSPENDED')`, `ethics_signed_at (TIMESTAMPTZ)`, `rating_avg (NUMERIC(3,2))`, `review_count (INT)`, `commission_rate (NUMERIC(4,2) DEFAULT 0.20)`.
- **`reader_services`:** `id (PK)`, `reader_id (FK -> reader_profiles.id)`, `title_i18n (JSONB)`, `session_mode ('IN_APP_CHAT' | 'ASYNC_REPORT' | 'EXTERNAL_MEETING')`, `duration_minutes (INT)`, `price_amount (BIGINT DEFAULT 0)` *(0 ở giai đoạn miễn phí)*, `currency (VARCHAR(3) DEFAULT 'VND')`, `is_active (BOOLEAN)`.
- **`reader_availability`:** `id (PK)`, `reader_id (FK -> reader_profiles.id)`, `day_of_week (SMALLINT 0..6)`, `start_time (TIME)`, `end_time (TIME)`, `timezone (VARCHAR(64))`.

#### 10. `bookings`, `booking_context_grants`, `booking_messages` & `booking_reviews`
- **`bookings`:**
  - `id (PK)`, `user_id (FK -> users.id)`, `reader_id (FK -> reader_profiles.id)`, `service_id (FK -> reader_services.id)`.
  - `scheduled_start (TIMESTAMPTZ)`, `scheduled_end (TIMESTAMPTZ)`, `session_mode`, `meeting_url (TEXT NULL)`.
  - `status ('SLOT_LOCKED' | 'CONFIRMED' | 'IN_PROGRESS' | 'COMPLETED' | 'CANCELLED' | 'NO_SHOW' | 'DISPUTED')`.
  - `price_amount (BIGINT DEFAULT 0)`, `is_free_tier (BOOLEAN DEFAULT true)`, `user_question_enc (TEXT)`, `cancellation_reason (TEXT NULL)`, `completed_at (TIMESTAMPTZ NULL)`.
  - **Ràng buộc chống đặt trùng slot:** `EXCLUDE USING gist` hoặc `UNIQUE(reader_id, scheduled_start) WHERE status IN ('SLOT_LOCKED','CONFIRMED','IN_PROGRESS')`.
- **`booking_context_grants` (Context Handoff — BR-09):**
  - `id (PK)`, `booking_id (FK -> bookings.id, UNIQUE)`, `user_id (FK)`, `reader_id (FK)`, `reading_id (FK -> readings.id NULL)`, `include_birth_summary (BOOLEAN NOT NULL DEFAULT false)`, `snapshot_payload_json (JSONB NOT NULL)`, `consented_at (TIMESTAMPTZ NOT NULL)`, `expires_at (TIMESTAMPTZ NOT NULL)` *(tự động = `completed_at + 7 days`)*, `revoked_at (TIMESTAMPTZ NULL)`.
- **`booking_messages`:** `id (PK)`, `booking_id (FK)`, `sender_user_id (FK)`, `body_enc (TEXT)`, `created_at`.
- **`booking_reviews`:** `id (PK)`, `booking_id (FK, UNIQUE)`, `user_id (FK)`, `reader_id (FK)`, `rating (SMALLINT CHECK 1..5)`, `comment (TEXT)`, `created_at`.

---

### Nhóm E: Billing, Escrow & Payouts `[Monetization-Ready — Feature Flagged]`

Các bảng dưới đây được định nghĩa sẵn trong schema để đảm bảo tương thích dài hạn, chỉ kích hoạt logic giao dịch khi `BILLING_ENABLED=true`:
- **`plans`:** `id (PK)`, `code`, `name_i18n (JSONB)`, `billing_cycle ('MONTHLY' | 'YEARLY' | 'CREDIT_PACK')`, `price_vnd (BIGINT)`, `price_usd_cents (INT)`, `quotas_json (JSONB)`, `is_active`.
- **`subscriptions`:** `id (PK)`, `user_id (FK)`, `plan_id (FK)`, `status ('ACTIVE' | 'PAST_DUE' | 'CANCELLED' | 'EXPIRED')`, `current_period_start`, `current_period_end`, `auto_renew (BOOLEAN)`.
- **`credit_wallets`:** `user_id (PK, FK -> users.id)`, `balance (INT NOT NULL DEFAULT 0 CHECK (balance >= 0))`, `updated_at`.
- **`payment_orders`:** `id (PK)`, `user_id (FK)`, `order_type ('SUBSCRIPTION' | 'CREDIT_PACK' | 'BOOKING')`, `reference_id (UUID)`, `idempotency_key (VARCHAR(128) UNIQUE)`, `provider ('VNPAY' | 'MOMO' | 'VIETQR' | 'STRIPE')`, `provider_tx_id (VARCHAR(128) NULL)`, `amount (BIGINT)`, `currency (VARCHAR(3))`, `status ('PENDING' | 'PAID' | 'FAILED' | 'EXPIRED' | 'REFUNDED')`, `created_at`, `paid_at`.
- **`payment_webhook_events`:** `id (PK)`, `provider`, `provider_event_id`, `payload_json (JSONB)`, `processed_at (TIMESTAMPTZ)`. Ràng buộc `UNIQUE(provider, provider_event_id)` (BR-08).
- **`escrow_ledger`:** `id (PK)`, `booking_id (FK, UNIQUE)`, `payment_order_id (FK)`, `gross_amount (BIGINT)`, `commission_rate (NUMERIC(4,2))`, `platform_fee (BIGINT)`, `reader_net_amount (BIGINT)`, `status ('HELD' | 'RELEASED' | 'REFUNDED' | 'DISPUTED')`, `release_eligible_at (TIMESTAMPTZ)`, `released_at (TIMESTAMPTZ NULL)`.
- **`payout_requests`:** `id (PK)`, `reader_id (FK)`, `amount (BIGINT)`, `bank_info_enc (TEXT)`, `status ('PENDING' | 'APPROVED' | 'PAID' | 'REJECTED')`, `reviewed_by (FK -> users.id NULL)`, `created_at`, `processed_at`.

---

### Nhóm F: Notifications & Audit Logs `[MVP 1.0]`

- **`notifications`:** `id (PK)`, `user_id (FK)`, `channel ('IN_APP' | 'EMAIL')`, `event_type`, `title_i18n (JSONB)`, `body_i18n (JSONB)`, `is_read (BOOLEAN DEFAULT false)`, `sent_at`, `created_at`.
- **`audit_logs`:** `id (PK)`, `actor_user_id (FK NULL)`, `action (VARCHAR(64))` *(VD: `KB_PUBLISHED`, `USER_SUSPENDED`, `READER_APPROVED`, `CONTEXT_GRANTED`)*, `target_type`, `target_id (UUID)`, `metadata_json (JSONB)`, `ip_hash`, `created_at`. *(Chỉ chèn — Append-only).*
