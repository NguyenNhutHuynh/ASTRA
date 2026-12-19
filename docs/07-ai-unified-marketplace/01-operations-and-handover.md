# GIAI ĐOẠN 7: AI INTEGRATION, UNIFIED READING & READER MARKETPLACE — TÀI LIỆU VẬN HÀNH & BÀN GIAO

> **Trạng thái:** Chờ nghiệm thu  
> **Kết quả kiểm thử toàn hệ thống (GĐ 5 + 6 + 7):** `34/34 tests PASSED` (`210 assertions`, `3.5s`)  
> **Ngày hoàn tất:** 19/12/2026  

---

## 1. Tổng quan 3 Phần đã triển khai

### Phần A — AI Companion (`app/Modules/AIOrchestrator/`)
- **LLM Gateway (`LLMProviderPort` → `GeminiLLMProvider`):** Tích hợp trực tiếp Google Gemini API (`GEMINI_API_KEY`, `GEMINI_MODEL=gemini-2.5-flash`), dễ chuyển sang OpenAI/Anthropic bằng binding trong `AppServiceProvider`. Khi thiếu API key hoặc nhà cung cấp timeout, hệ thống tự động suy giảm an toàn (**Grounded Fallback**) — không trả màn hình lỗi trắng.
- **Prompt Architecture (`PromptArchitecture.php` — `astra-prompt-v1.0.0`):** Tách bạch tuyệt đối khối `COMPUTED_FACTS` (dữ liệu tính toán xác định từ Giai đoạn 6) với `EVIDENCE_BUNDLE` (trích đoạn RAG) và `REFLECTIVE_INTERPRETATION`.
- **Knowledge Retrieval / RAG (`KnowledgeRetriever.php`):** Chỉ truy xuất các bản ghi `PUBLISHED` (đã duyệt SME) trong bảng `kb_entry_versions` kết hợp 5 kho tri thức JSON phiên bản hóa.
- **Hallucination & Safety Guardrails (`GuardrailService.php`):** Chặn chủ đề rủi ro cao (tự hại, chẩn đoán y tế, cam kết tài chính/cờ bạc) và xác minh mọi mã trích dẫn trả về phải tồn tại trong `EvidenceBundle`.
- **Lưu trữ hội thoại mã hóa:** Bảng `ai_conversations`, `ai_messages` (`content_enc` mã hóa), `ai_usage_logs` (theo dõi token & latency).
- **API:** `GET/POST /api/v1/ai/conversations`, `GET /api/v1/ai/conversations/{id}`, `POST /api/v1/ai/conversations/{id}/messages`.

### Phần B — Unified Reading (`app/Modules/UnifiedReading/`)
- **Thu thập & Chuẩn hóa (`UnifiedNormalizer.php`):** Cho phép chọn từ **2 đến 5 hệ thống** (`TAROT`, `HOROSCOPE`, `ASTROLOGY`, `NUMEROLOGY`, `TUVI`), gọi các Deterministic Engines của Giai đoạn 6 và chuẩn hóa về cấu trúc tín hiệu chung (`primary_theme`, `tempo: EXPANSIVE | CONSOLIDATING`, `canonical_code`, `source_reference`).
- **Tổng hợp minh bạch (`UnifiedSynthesisEngine.php`):**
  - Chỉ ra rõ **Điểm tương đồng (`convergence`)** khi ≥ 2 hệ thống cùng nhấn mạnh một trục chủ đề.
  - Chỉ ra minh bạch **Điểm khác biệt & mâu thuẫn (`divergences_and_nuances`)** khi các hệ thống có nhịp độ đối lập (VD: `EXPANSIVE` vs `CONSOLIDATING`) — **tuyệt đối không ép các hệ thống phải đồng nhất kết luận**.
  - Lưu snapshot bất biến vào bảng `readings` (`reading_type = 'UNIFIED'`) cùng đầy đủ `reading_citations` để xem lại bất cứ lúc nào.
- **API:** `POST /api/v1/unified/readings`, `GET /api/v1/unified/readings`, `GET /api/v1/unified/readings/{reading}`.

### Phần C — Reader Marketplace, Booking, Payment & Reader Dashboard (`app/Modules/Marketplace/` + `app/Modules/Billing/`)
- **Danh bạ & Tìm kiếm/Lọc Reader:** `GET /api/v1/readers` (lọc theo `q`, `specialty`, `language`, `min_rating`, `session_mode`) & `GET /api/v1/readers/{id}` (chỉ hiển thị Reader trạng thái `APPROVED`, có huy hiệu Code of Ethics).
- **Đặt lịch & Context Handoff (`BookingApiController.php`):**
  - Chặn đặt trùng khung giờ (`409 SLOT_CONFLICT`).
  - Hỗ trợ cả **phiên miễn phí `0 đ`** (xác nhận ngay `CONFIRMED` theo `ASM-2.2`) và **phiên trả phí** (`PENDING_PAYMENT` + tạo `payment_orders` checkout).
  - **Context Handoff Explicit Consent (BR-09):** Chỉ tạo `booking_context_grants` khi User chủ động gửi `share_context: true`, tự động hết hạn sau **7 ngày** (`expires_at`).
  - Hỗ trợ Chat trong nền tảng (`GET/POST /api/v1/bookings/{id}/messages`), Link họp ngoài (`EXTERNAL_MEETING` / Voice/Meet), Hủy lịch (`PATCH /cancel` tự thu hồi Context Grant), Hoàn tất phiên (`POST /complete`), và Đánh giá 1–5 sao (`POST /review` tự cập nhật `rating_avg`).
- **Thanh toán & Escrow (`PaymentWebhookController.php` + `SimulatedVNPayAdapter.php`):**
  - Xác thực chữ ký **HMAC-SHA256** (`X-Webhook-Signature`).
  - Xử lý **Idempotent** qua bảng `payment_webhook_events` (BR-08 — không bao giờ cộng trùng đơn).
  - Giữ tiền trong `escrow_ledger` (`HELD` → `RELEASED` khi hoàn tất), tự động tính phí nền tảng theo `commission_rate` (15%–25%, mặc định 20%).
- **Reader Dashboard & Doanh thu (`ReaderDashboardApiController.php`):**
  - `GET /api/v1/reader/dashboard` (tổng đơn, đơn hoàn tất, rating, Gross GMV, phí nền tảng, tiền đang giữ Escrow, số dư khả dụng).
  - `PUT /api/v1/reader/availability` (quản lý lịch làm việc hàng tuần).
  - `POST /api/v1/reader/payouts` (yêu cầu rút tiền có kiểm tra số dư khả dụng & mã hóa thông tin ngân hàng).

---

## 2. Cấu hình Vận hành (`.env`) & Tài khoản Reader Seed sẵn

| Biến môi trường | Mục đích |
| :--- | :--- |
| `AI_PROVIDER=gemini` | Provider mặc định cho `LLMProviderPort` |
| `GEMINI_API_KEY=` | API key Google Gemini (để trống sẽ tự dùng Grounded Fallback) |
| `GEMINI_MODEL=gemini-2.5-flash` | Model Gemini sử dụng |
| `VNPAY_WEBHOOK_SECRET=` | Khóa bí mật xác thực HMAC-SHA256 webhook thanh toán |

**Tài khoản Reader đã seed sẵn (`MarketplaceSeeder`):**
- `lanphuong@astra.local` / `AstraReader@2026` (Tarot, Tử vi, Unified — có gói Miễn phí `0 đ` & gói Chuyên sâu `250,000 đ`)
- `quocbao@astra.local` / `AstraReader@2026` (Astrology, Numerology — gói Async Miễn phí `0 đ`)

---

## 3. Kết quả Kiểm thử Tích hợp (Stage 7)

| Bộ kiểm thử | Phạm vi xác minh | Kết quả |
| :--- | :--- | :---: |
| [AiCompanionTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Stage7/AiCompanionTest.php) | RAG truy xuất KB `PUBLISHED`, tách biệt dữ liệu tính toán & diễn giải, lưu lịch sử mã hóa, Guardrail chặn y tế/cờ bạc | **PASS (2/2)** |
| [UnifiedReadingTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Stage7/UnifiedReadingTest.php) | Tổng hợp đủ 5 hệ thống, phân tích tương đồng & mâu thuẫn minh bạch, trích dẫn nguồn, lưu & xem lại báo cáo, chặn < 2 hệ thống | **PASS (2/2)** |
| [MarketplaceBookingPaymentTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Stage7/MarketplaceBookingPaymentTest.php) | Lọc Reader, đặt lịch trả phí + chặn trùng slot (409), Webhook HMAC + Idempotency replay, Context Handoff (BR-09), Chat, Hoàn tất + giải ngân Escrow (20% hoa hồng), Review 5 sao, Reader Dashboard GMV & yêu cầu Payout | **PASS (2/2)** |
| **Tổng cộng toàn dự án (GĐ 5 + 6 + 7)** | `php artisan test` | **34/34 PASSED (210 assertions)** |

---

## 4. Hạng mục Bàn giao & Điểm cần lưu ý cho Giai đoạn 8

### Tiêu chí nghiệm thu Giai đoạn 7
- [x] Phần A: AI Companion tích hợp `LLMProviderPort` (Gemini + Grounded Fallback), Prompt Architecture, RAG, lưu lịch sử mã hóa, Guardrails chống hallucination & phân biệt dữ liệu tính toán/diễn giải.
- [x] Phần B: Unified Reading chọn 2–5 hệ thống, chuẩn hóa tín hiệu chung, phân tích điểm tương đồng & mâu thuẫn minh bạch (không ép đồng nhất), trích dẫn nguồn & lưu lịch sử.
- [x] Phần C: Reader Marketplace (tìm kiếm/lọc, hồ sơ, đặt lịch, lịch làm việc, chat/meeting link, webhook thanh toán HMAC idempotent, Escrow hoa hồng 20%, đánh giá, Reader Dashboard & Payout).
- [x] Bộ kiểm thử tích hợp pass 100% (`34/34`) và có tài liệu vận hành.
- [ ] Được bạn nghiệm thu trước khi chuyển sang **Giai đoạn 8 (Testing, Optimization, Security & Deployment)**.

### Vấn đề mở cần hoàn thiện ở Giai đoạn 8
1. Cắm `GEMINI_API_KEY` thật & khóa sandbox/production của cổng thanh toán VNPay/MoMo/Stripe vào môi trường Staging/Production.
2. Tích hợp kiểm thử bảo mật tổng thể (Security Audit, Load Test, Backup/Restore Drill) và hoàn thiện quy trình CI/CD + Monitoring cho Go-Live.
