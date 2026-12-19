# GIAI ĐOẠN 2 — TÀI LIỆU 3: USE CASE DIAGRAM, USER FLOWS & BÀN GIAO GIAI ĐOẠN 2 — ASTRA

> **Trạng thái:** Đã xác nhận & Nghiệm thu (Sẵn sàng cho Giai đoạn 3: UI/UX Design)  
> **Liên kết:** [01-prd.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/01-prd.md) | [02-srs.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/02-srs.md)  
> **Ngày lập:** 19/12/2026  

---

## 1. Biểu đồ Ca sử dụng Tổng thể (Use Case Diagram)

Biểu đồ dưới đây thể hiện mối quan hệ giữa 4 nhóm vai trò (`Guest`, `User`, `Reader`, `Admin`) và các nhóm ca sử dụng cốt lõi (phân rõ `[MVP]` và `[P1.5]`).

```mermaid
flowchart LR
    Guest(["Guest"])
    User(["User (Free / Paid)"])
    Reader(["Reader (P1.5)"])
    Admin(["Admin / SME Reviewer"])

    subgraph Public["Public & Discovery (MVP)"]
        UC01["Xem Landing & Đổi ngôn ngữ VI/EN"]
        UC02["Xem Horoscope ngày & Rút thử 1 lá Tarot"]
        UC03["Tra cứu Knowledge Library"]
        UC04["Đăng ký / Đăng nhập"]
    end

    subgraph SelfService["AI Self-Service & Core Esoteric (MVP)"]
        UC05["Quản lý Unified Birth Profile & Journal"]
        UC06["Xem 5 Hệ thống (Tarot, Horoscope, Astrology, Numerology, Tử vi)"]
        UC07["Thực hiện Unified Reading (Đa hệ thống)"]
        UC08["Trò chuyện AI Companion"]
        UC09["Mua Subscription / Credit Packs"]
    end

    subgraph Marketplace["Human Expert Marketplace (Phase 1.5)"]
        UC10["Tìm kiếm & Xem hồ sơ Reader"]
        UC11["Đặt lịch, Chọn Context Handoff & Thanh toán Escrow"]
        UC12["Đánh giá & Khiếu nại phiên"]
        UC13["Quản lý Hồ sơ, Dịch vụ & Lịch trống"]
        UC14["Xác nhận, Thực hiện phiên & Rút tiền"]
    end

    subgraph Ops["Admin & Governance"]
        UC15["Quản trị Knowledge Base & Duyệt SME (MVP)"]
        UC16["Quản trị User, Billing & AI Guardrails (MVP)"]
        UC17["Duyệt Reader, Xử lý Tranh chấp & Payout (P1.5)"]
    end

    Guest --> UC01
    Guest --> UC02
    Guest --> UC03
    Guest --> UC04
    Guest --> UC10

    User --> UC03
    User --> UC05
    User --> UC06
    User --> UC07
    User --> UC08
    User --> UC09
    User --> UC10
    User --> UC11
    User --> UC12

    Reader --> UC13
    Reader --> UC14

    Admin --> UC15
    Admin --> UC16
    Admin --> UC17
```

---

## 2. Luồng Người dùng Chi tiết (User Flows)

### 2.1. Flow 1: Onboarding & Thiết lập Unified Birth Profile [MVP]

```mermaid
flowchart TD
    A["Guest vào Landing Page"] --> B["Chọn ngôn ngữ VI / EN"]
    B --> C{"Thử nhanh hay Đăng ký?"}
    C -- "Thử nhanh" --> D["Xem Horoscope / Rút 1 lá Tarot"]
    D --> E["Gợi ý tạo Hồ sơ Bản mệnh 5 hệ thống"]
    C -- "Đăng ký" --> F["Đăng ký Email hoặc Google OAuth"]
    E --> F
    F --> G["Xác nhận Điều khoản & Disclaimer chiêm nghiệm"]
    G --> H["Nhập Họ tên, Ngày sinh, Giới tính, Nơi sinh"]
    H --> I{"Biết chính xác Giờ sinh?"}
    I -- "Có" --> J["Nhập Giờ sinh -> birth_time_unknown = false"]
    I -- "Không nhớ" --> K["Chọn Không nhớ giờ sinh -> birth_time_unknown = true"]
    J --> L["Chọn trình độ: Người mới / Trung cấp / Chuyên sâu"]
    K --> L
    L --> M["Deterministic Engine tính sẵn 5 trụ cột cơ bản"]
    M --> N["Chuyển vào Dashboard cá nhân"]
```

- **Điểm kiểm soát ngoại lệ:**
  - Nếu `birth_time_unknown = true`, Dashboard hiển thị banner nhẹ nhắc người dùng rằng phần Rising/Nhà (Astrology) và lá số 12 cung đầy đủ (Tử vi) đang tạm ẩn để đảm bảo độ chuẩn xác, có thể bổ sung bất cứ lúc nào trong Profile.

---

### 2.2. Flow 2: Luồng Đọc Đơn hệ thống (Tarot / Horoscope / Astrology / Numerology / Tử vi) [MVP]

```mermaid
flowchart TD
    A["User chọn 1 trong 5 Hệ thống trên Dashboard"] --> B{"Hệ thống cần dữ liệu sinh đủ?"}
    B -- "Tử vi / Astrology đầy đủ" --> C{"Hồ sơ có Giờ sinh?"}
    C -- "Không" --> D["Hiển thị phần không phụ thuộc giờ sinh + Gợi ý bổ sung"]
    C -- "Có" --> E["Chạy Deterministic Engine"]
    B -- "Tarot" --> F["Chọn trải bài (1/3 lá), nhập câu hỏi & Rút bài (CSPRNG)"]
    F --> E
    B -- "Horoscope / Numerology" --> E
    E --> G["Truy xuất bản ghi Published từ Knowledge Base"]
    G --> H["Hiển thị Dữ liệu gốc + Căn cứ học thuật"]
    H --> I{"User chọn Diễn giải AI sâu?"}
    I -- "Không" --> J["Lưu vào Lịch sử / Ghi chú Journal"]
    I -- "Có" --> K{"Còn Quota / Credit?"}
    K -- "Không" --> L["Mở modal Nâng cấp Subscription / Mua Credits"]
    K -- "Có" --> M["Gọi AI Layer (có Guardrail & Streaming)"]
    M --> N{"AI thành công?"}
    N -- "Lỗi / Timeout" --> O["Giữ nguyên dữ liệu gốc + Hoàn credit + Thông báo thử lại"]
    N -- "Thành công" --> P["Hiển thị Luận giải AI + Disclaimer + Nút hỏi tiếp AI Companion"]
    P --> J
```

---

### 2.3. Flow 3: Unified Reading — Tổng hợp Đa hệ thống (Luồng cốt lõi) [MVP]

```mermaid
flowchart TD
    A["User mở Unified Reading"] --> B["Chọn Chủ đề (Bản thân / Sự nghiệp / Tình cảm / Quyết định) + Câu hỏi"]
    B --> C["Hệ thống liệt kê các hệ thống khả dụng từ Unified Profile (2-5 hệ thống)"]
    C --> D{"Kèm rút 3 lá Tarot cho câu hỏi này?"}
    D -- "Có" --> E["Rút 3 lá Tarot (CSPRNG) gắn vào phiên"]
    D -- "Không" --> F["Giữ các hệ thống nền hiện có"]
    E --> G["Kiểm tra Quota / Credit & Hiển thị chi phí lượt trước khi chạy"]
    F --> G
    G --> H{"Đủ Quota / Credit?"}
    H -- "Không" --> I["Chuyển sang luồng Mua Gói / Credits"]
    H -- "Có" --> J["Tạm giữ Credit + Gom JSON dữ liệu tính toán & trích đoạn KB"]
    J --> K["Gọi AI Synthesis Layer (Streaming + Guardrail)"]
    K --> L{"Thành công & Hợp lệ Guardrail?"}
    L -- "Vi phạm nội dung nhạy cảm" --> M["Trả lời từ chối an toàn + Hỗ trợ chuyên môn + Hoàn Credit"]
    L -- "Lỗi kỹ thuật" --> N["Thông báo lỗi + Tự động hoàn Credit"]
    L -- "Thành công" --> O["Trừ Credit chính thức & Lưu phiên Unified Reading"]
    O --> P["Hiển thị 4 khối: 1.Giao thoa | 2.Bổ trợ | 3.Căn cứ từng hệ thống | 4.Chiêm nghiệm & Disclaimer"]
    P --> Q{"Hành động tiếp theo?"}
    Q -- "Hỏi sâu thêm" --> R["Mở AI Companion kèm ngữ cảnh phiên này"]
    Q -- "Lưu suy ngẫm" --> S["Viết ghi chú vào Journal"]
    Q -- "Cần chuyên gia 1-1 (P1.5)" --> T["Xem 3 Reader gợi ý phù hợp"]
```

---

### 2.4. Flow 4: Thanh toán Subscription & Credit Packs [MVP]

```mermaid
flowchart TD
    A["User chọn Gói Subscription hoặc Credit Pack"] --> B["Chọn phương thức: VNPay / MoMo / VietQR / Thẻ quốc tế (Stripe)"]
    B --> C["Tạo Order trạng thái PENDING (có Idempotency Key)"]
    C --> D["Chuyển hướng / Hiển thị QR thanh toán"]
    D --> E["Cổng thanh toán gửi Webhook (có chữ ký HMAC)"]
    E --> F{"Xác thực chữ ký & Chưa xử lý trước đó?"}
    F -- "Trùng lặp" --> G["Bỏ qua an toàn (Idempotent 200 OK)"]
    F -- "Hợp lệ & Thành công" --> H["Cập nhật Order PAID -> Kích hoạt gói / Cộng Credits"]
    H --> I["Gửi Email biên lai & In-app Notification"]
    F -- "Thất bại / Hết hạn" --> J["Cập nhật Order FAILED / EXPIRED -> Thông báo thử lại"]
```

---

### 2.5. Flow 5: Đặt lịch Reader, Context Handoff & Escrow [Phase 1.5]

```mermaid
flowchart TD
    A["User chọn Reader & Gói dịch vụ"] --> B["Chọn khung giờ trống (Lock slot 15 phút)"]
    B --> C{"Slot còn khả dụng?"}
    C -- "Đã bị đặt" --> D["Thông báo & Gợi ý khung giờ khác"]
    C -- "Khả dụng" --> E["Nhập câu hỏi trọng tâm"]
    E --> F["Tùy chọn Context Handoff: Tick đồng ý chia sẻ tóm tắt Hồ sơ / Unified Reading?"]
    F --> G["Thanh toán giữ tiền (Escrow)"]
    G --> H{"Thanh toán thành công?"}
    H -- "Thất bại / Hết giờ" --> I["Mở khóa slot & Hủy booking nháp"]
    H -- "Thành công" --> J["Booking CONFIRMED -> Gửi thông báo User & Reader"]
    J --> K["Nhắc lịch tự động trước 24h & 1h"]
    K --> L["Thực hiện phiên tư vấn (Chat / Async Report / Meeting Link)"]
    L --> M["Đánh dấu COMPLETED -> Mở cửa sổ 48h đánh giá / khiếu nại"]
    M --> N{"Có khiếu nại trong 48h?"}
    N -- "Có" --> O["Đóng băng Escrow -> Admin xử lý tranh chấp (Hoàn tiền / Giải ngân)"]
    N -- "Không" --> P["Trừ hoa hồng 15%-25% -> Cộng số dư khả dụng cho Reader"]
    P --> Q["Thu hồi quyền xem Context Handoff sau 7 ngày"]
```

---

### 2.6. Flow 6: Quản trị Tri thức & Duyệt SME (Admin) [MVP]

```mermaid
flowchart TD
    A["Biên tập viên tạo / chỉnh sửa mục tri thức (VI + EN)"] --> B["Lưu trạng thái DRAFT (tạo phiên bản mới)"]
    B --> C["Gửi duyệt -> Chuyển trạng thái IN_REVIEW"]
    C --> D["SME Reviewer kiểm tra tính chuẩn xác học thuật & ngôn từ chiêm nghiệm"]
    D --> E{"Đạt chuẩn?"}
    E -- "Cần sửa" --> F["Ghi chú phản hồi -> Trả về DRAFT"]
    E -- "Đạt" --> G["Phê duyệt -> Chuyển trạng thái PUBLISHED"]
    G --> H["Đồng bộ vào Knowledge Library & Index cho AI Layer"]
```

---

## 3. Hạng mục Bàn giao Giai đoạn 2

### 3.1. Danh sách các quyết định nghiệp vụ đã thống nhất
1. **Phân vai RBAC 4 nhóm:** `Guest`, `User`, `Reader` (Phase 1.5), `Admin` (gồm quyền `SME_Reviewer` và `Super_Admin`).
2. **Phạm vi phân kỳ rõ ràng trên toàn bộ 13 module:**
   - **MVP (1.0):** Auth & Unified Birth Profile, 5 hệ thống ở mức cơ bản (Tarot, Horoscope, Astrology, Numerology, Tử vi), Unified Reading cơ bản, AI Companion, Knowledge Library, Billing (Subscription/Credits — VN + Quốc tế), Notification cơ bản, Admin Dashboard (User, KB CMS + SME Approval, Billing, AI Guardrails).
   - **Phase 1.5:** Reader Marketplace, Booking & Escrow Payment (hoa hồng 15%–25%), Context Handoff có sự đồng ý tường minh, Quản trị Reader/Tranh chấp/Payout.
   - **Post-MVP (2.0+):** Đào sâu từng hệ thống (Transits/Synastry, Tử vi Đại vận/Lưu niên, trải bài 5–10 lá), Audio/Video Call tích hợp, Expert SaaS, khóa học.
3. **Chuẩn hóa kiến trúc nghiệp vụ 3 lớp:** Deterministic Engine & Knowledge Base (Single Source of Truth) → AI Synthesis/Companion Layer (có Guardrails & trích dẫn nguồn) → Human Expert Layer (Phase 1.5).
4. **Chuẩn hóa xử lý ngoại lệ cốt lõi:** Hỗ trợ cờ `birth_time_unknown` (không tự bịa giờ sinh), hoàn credit tự động khi AI lỗi, idempotency webhook thanh toán, khóa slot chống đặt trùng và thu hồi quyền xem dữ liệu sau phiên.

### 3.2. Trạng thái Giả định nghiệp vụ (Đã chốt)

| Mã | Quyết định đã xác nhận | Trạng thái |
| :--- | :--- | :---: |
| **ASM-2.1** | **Trường phái mặc định MVP:** Tarot (Rider-Waite-Smith), Numerology (Pythagoras), Astrology (Tropical + hệ nhà Whole Sign mặc định, hỗ trợ mở rộng Placidus), Tử vi (Nam Phái, lịch Việt Nam UTC+7). | Đã chốt |
| **ASM-2.2** | **Chi phí Booking (Phase 1.5):** **Miễn phí ở giai đoạn đầu** (chưa thu phí/Escrow/hoa hồng ngay); kiến trúc và UI thiết kế sẵn điểm mở rộng để bật tính phí, hoàn tiền và hoa hồng 15%–25% ở giai đoạn sau. Vẫn giữ quy tắc thông báo hủy lịch văn minh và quản lý no-show. | Đã chốt |
| **ASM-2.3** | **Chi phí AI Self-service (MVP):** **Miễn phí cho người dùng ở giai đoạn đầu** (chưa khóa paywall Subscription/Credits trong MVP, chỉ áp dụng Rate Limit chống lạm dụng bot/đốt token); tính năng Subscription/Credits sẽ kích hoạt ở giai đoạn thương mại hóa sau. | Đã chốt |
| **ASM-2.4** | **Hình thức tư vấn Phase 1.5:** Hỗ trợ **Chat trong nền tảng**, **Báo cáo bất đồng bộ (Async Reading)** và **Link họp ngoài (Google Meet/Zoom)** gắn vào Booking; tích hợp Video Call nội bộ ở Phase 2.0. | Đã chốt |
| **ASM-2.5** | **Phạm vi thiết kế UI ở Giai đoạn 3:** Thiết kế UI cho **cả 13 trang/luồng** (gồm cả Marketplace & Booking để đảm bảo trải nghiệm xuyên suốt), gắn nhãn rõ màn hình **MVP 1.0** và **Phase 1.5**. | Đã chốt |

### 3.3. Tiêu chí nghiệm thu Giai đoạn 2 (Acceptance Criteria)
- [x] Xác định đầy đủ 4 vai trò (`Guest`, `User`, `Reader`, `Admin`) và User Journey cho từng vai trò.
- [x] Phân tích chi tiết đầy đủ 13 module theo yêu cầu (Auth & Profile, Tarot, Zodiac/Horoscope, Astrology, Numerology, Tử vi, Unified Reading, AI Companion, Reader Marketplace, Booking & Payment, Knowledge Library, Notification, Admin Dashboard).
- [x] Hoàn thiện đầy đủ 8 đầu ra: PRD, SRS, Functional Requirements, Non-functional Requirements, Use Case Diagram, User Flow, Feature Priority Matrix (MoSCoW), Acceptance Criteria.
- [x] Xác định rõ Business Rules và xử lý ngoại lệ (thiếu giờ sinh, AI lỗi/guardrail, trùng thanh toán, trùng slot booking, tranh chấp).
- [x] Phân tách rõ MVP (1.0 — Miễn phí), Phase 1.5 (Marketplace — Miễn phí ban đầu) và Post-MVP (2.0+ — Thương mại hóa & mở rộng chiều sâu); không viết code và không thiết kế UI chi tiết.
- [x] Đã xác nhận toàn bộ giả định `ASM-2.1` → `ASM-2.5`.

### 3.4. Đề xuất đầu vào cho Giai đoạn 3 (UI/UX Design)
1. Bộ 3 tài liệu Giai đoạn 2 đã phê duyệt:
   - [01-prd.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/01-prd.md)
   - [02-srs.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/02-srs.md)
   - [03-use-cases-and-user-flows.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/03-use-cases-and-user-flows.md)
2. Xác nhận của bạn cho `ASM-2.1` → `ASM-2.5` (đặc biệt `ASM-2.5` về việc thiết kế đầy đủ UI cả phần MVP 1.0 và Phase 1.5).
3. Yêu cầu Giai đoạn 3 (UI/UX Design — phong cách *Modern Mystic*, tối giản, cao cấp, responsive Desktop/Tablet/Mobile, song ngữ VI/EN, kèm Prototype tương tác) mà bạn đã gửi ở lượt trước.
