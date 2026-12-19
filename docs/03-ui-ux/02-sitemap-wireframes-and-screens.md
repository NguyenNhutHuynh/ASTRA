# GIAI ĐOẠN 3 — TÀI LIỆU 2: SITEMAP, WIREFRAMES & ĐẶC TẢ 13 MÀN HÌNH — ASTRA

> **Trạng thái:** Chờ nghiệm thu  
> **Liên kết:** [01-design-system.md](file:///e:/laragon/www/ASTRA/docs/03-ui-ux/01-design-system.md) | [Interactive Prototype](file:///e:/laragon/www/ASTRA/prototype/index.html)  
> **Ngày lập:** 19/12/2026  

---

## 1. Sitemap Tổng thể (Information Architecture)

Gắn nhãn rõ phạm vi triển khai theo `ASM-2.5`: **`[MVP 1.0]`** (Miễn phí giai đoạn đầu) và **`[Phase 1.5]`** (Marketplace — Miễn phí ban đầu, bật thanh toán sau).

```mermaid
flowchart TD
    Root["ASTRA Web App (VI / EN)"]

    Root --> Pub["Public Zone [MVP 1.0]"]
    Pub --> L1["/ Landing Page"]
    Pub --> L2["/horoscope Horoscope Công khai"]
    Pub --> L3["/library Knowledge Library"]
    Pub --> L4["/auth Đăng nhập / Đăng ký / Onboarding"]

    Root --> App["User Workspace [MVP 1.0]"]
    App --> U1["/dashboard Tổng quan 5 trụ cột"]
    App --> U2["/tarot Tarot Reading"]
    App --> U3["/horoscope Zodiac & Horoscope cá nhân"]
    App --> U4["/astrology Astrology Chart"]
    App --> U5["/numerology Numerology"]
    App --> U6["/tu-vi Tử vi phương Đông"]
    App --> U7["/unified Unified Reading (Trung tâm tổng hợp)"]
    App --> U8["/ai-companion AI Companion"]
    App --> U9["/profile User Profile, Birth Profile & Journal"]

    Root --> Mkt["Human Expert Marketplace [Phase 1.5]"]
    Mkt --> M1["/readers Danh sách & Hồ sơ Reader"]
    Mkt --> M2["/booking Đặt lịch & Context Handoff"]

    Root --> Adm["Admin & SME Portal [MVP 1.0 / P1.5]"]
    Adm --> A1["/admin Dashboard & Knowledge Base SME CMS [MVP]"]
    Adm --> A2["/admin/guardrails AI Guardrails & Users [MVP]"]
    Adm --> A3["/admin/marketplace Duyệt Reader & Booking [P1.5]"]
```

---

## 2. Trải nghiệm Xuyên suốt (Cross-Module UI Flow — Trọng tâm Unified Reading)

Để hiện thực hóa điểm khác biệt cốt lõi của ASTRA, mọi màn hình đơn hệ thống đều kết nối mượt mà về **Unified Reading** và **AI Companion**:
1. **Từ Dashboard:** Hiển thị thẻ tóm tắt 5 trụ cột (Mặt Trời, Đường Đời, Bản Mệnh Tử vi, Thông điệp ngày, Lối tắt Tarot) + nút CTA nổi bật **"Tổng hợp 5 hệ thống (Unified Reading)"**.
2. **Từ bất kỳ hệ thống đơn lẻ nào** (Tarot / Horoscope / Astrology / Numerology / Tử vi): Luôn có 2 hành động tiếp nối ở cuối phần luận giải:
   - *"Đưa vào Unified Reading"* (mở trang Unified Reading với ngữ cảnh hệ thống vừa xem được chọn sẵn).
   - *"Hỏi sâu hơn cùng AI Companion"* (mở AI Companion kèm chip ngữ cảnh phiên đọc hiện tại).
3. **Từ Unified Reading:** Sau 4 khối kết quả (Giao thoa → Bổ trợ → Căn cứ trích dẫn → Chiêm nghiệm), người dùng có thể:
   - Click từng `SourceCitationPill` để xem nhanh nguồn tri thức chuẩn (Knowledge Library).
   - Chuyển sang **AI Companion** để tiếp tục hỏi đáp theo ngữ cảnh bài tổng hợp.
   - Chuyển sang **Reader Profile → Booking `[Phase 1.5]`** với tùy chọn **Context Handoff** (chia sẻ bản tóm tắt bài Unified Reading cho chuyên gia khi người dùng chủ động tick đồng ý).

---

## 3. Wireframes & Đặc tả 13 Màn hình Chính

### 3.1. Landing Page `[MVP 1.0]`
- **Mục tiêu:** Truyền tải định vị *Modern Mystic — 1 Hồ sơ, 5 Hệ thống Đông Tây, 1 Góc nhìn tổng hợp*, cho phép Guest trải nghiệm tức thì trước khi đăng ký.
- **Bố cục Wireframe (Desktop → Mobile stack 1 cột):**
  ```text
  +-------------------------------------------------------------------+
  | [ASTRA Logo]    5 Hệ thống | Unified | Tri thức   [VI|EN] [Vào App]|
  +-------------------------------------------------------------------+
  |  HERO: "Một hồ sơ. Năm hệ thống Đông – Tây. Một góc nhìn rõ ràng." |
  |  [CTA: Khám phá Unified Reading]   [Thử rút 1 lá Tarot miễn phí]  |
  +-------------------------------------------------------------------+
  |  [Card Tarot] [Card Horoscope] [Card Astrology] [Card Num] [Tử vi]|
  +-------------------------------------------------------------------+
  |  SHOWCASE UNIFIED READING (Minh họa 4 khối: Giao thoa -> Căn cứ)  |
  +-------------------------------------------------------------------+
  |  NGUYÊN TẮC ASTRA: Tri thức chuẩn hóa | Chiêm nghiệm | Hybrid P1.5|
  +-------------------------------------------------------------------+
  ```

### 3.2. Dashboard `[MVP 1.0]`
- **Mục tiêu:** Trung tâm điều phối cá nhân hóa sau khi đăng nhập; hiển thị tổng quan 5 trụ cột từ Unified Birth Profile và lối tắt hành động nhanh.
- **Thành phần chính:**
  - Lời chào cá nhân hóa + Thanh cảnh báo `MissingBirthTimeBanner` (chỉ hiện nếu `birth_time_unknown = true`).
  - **Hero Banner Unified Reading** (CTA trực tiếp vào luồng tổng hợp đa hệ thống).
  - **Lưới 5 Trụ cột (5-System Snapshot):** Cung Mặt Trời & Horoscope hôm nay | Con số Đường Đời | Mệnh Cục Tử vi | Big 3 Chiêm tinh | Rút nhanh 1 lá Tarot ngày.
  - **Lịch sử & Nhật ký gần đây (Recent Reflections)** + **Gợi ý Reader `[Phase 1.5]`**.

### 3.3. Tarot Reading `[MVP 1.0]`
- **Bố cục 2 vùng (Desktop 5/7, Mobile stack):**
  - *Vùng thiết lập:* Chọn trải bài (`1 lá` / `3 lá`), công tắc bật/tắt bài ngược (`Reversed`), ô nhập câu hỏi chiêm nghiệm (tùy chọn), nút **"Xáo & Rút bài"**.
  - *Vùng kết quả:* Hàng lá bài hiển thị mặt trước (xuôi/ngược), thẻ từ khóa gốc từ Knowledge Base, khối luận giải AI theo câu hỏi, `DisclaimerBanner`, nút **"Lưu Nhật ký"** & **"Hỏi tiếp AI Companion"**.

### 3.4. Zodiac / Horoscope `[MVP 1.0]`
- **Thành phần chính:** Thanh chọn nhanh 12 cung (mặc định highlight cung của User), bộ chuyển chu kỳ (`Hôm nay` / `Tuần này` / `Tháng này`), 4 thẻ khía cạnh (Tổng quan, Công việc, Mối quan hệ, Gợi ý chiêm nghiệm), thẻ nguồn tri thức & `DisclaimerBanner`.

### 3.5. Astrology Chart `[MVP 1.0]`
- **Bố cục 2 cột (Desktop 6/6, Mobile stack):**
  - *Trái:* Biểu đồ vòng tròn **Natal Chart SVG** tối giản (12 cung hoàng đạo Tropical Whole Sign, vị trí 7 hành tinh chính & điểm Ascendant nếu có giờ sinh) + nút chuyển thử trạng thái thiếu giờ sinh.
  - *Phải:* Bảng **Big 3** (Sun, Moon, Rising — ẩn/khóa Rising nếu thiếu giờ sinh kèm giải thích), bảng vị trí hành tinh (`Mono Data`: độ/phút/cung/nhà), phần diễn giải AI cơ bản có `SourceCitationPill` và `DisclaimerBanner`.

### 3.6. Numerology `[MVP 1.0]`
- **Thành phần chính:**
  - Thanh hiển thị **Tên đã chuẩn hóa** (VD: `Nguyễn Minh Anh → NGUYEN MINH ANH`) & Ngày sinh để đảm bảo minh bạch phép tính.
  - **Lưới 5 Chỉ số Pythagoras cốt lõi:** Đường Đời (Life Path), Sứ Mệnh (Expression), Linh Hồn (Soul Urge), Nhân Cách (Personality), Năm Cá Nhân (Personal Year).
  - Mỗi thẻ hiển thị **công thức cộng rút gọn** (giữ số Master 11/22/33), từ khóa gốc từ Knowledge Base và phần tổng hợp AI.

### 3.7. Tử vi phương Đông `[MVP 1.0]`
- **Thành phần chính:**
  - Nếu thiếu giờ sinh: Hiển thị `MissingBirthTimeBanner`, khối thông tin **Can Chi năm sinh & Ngũ hành nạp âm** cơ bản + nút bổ sung giờ sinh.
  - Khi đủ giờ sinh: **Lá số 12 Cung (Lưới 4×4 truyền thống — Desktop)** với **Thiên Bàn** ở giữa (Họ tên, Dương lịch, Âm lịch UTC+7, Can Chi, Bản Mệnh, Cục) và 12 ô cung hiển thị 14 Chính Tinh (kèm trạng thái Miếu/Vượng/Đắc/Hãm) và Phụ Tinh cốt lõi.
  - *Mobile responsive:* Chuyển sang chế độ xem danh sách thẻ cung có bộ lọc nhanh (Mệnh – Thân, Quan Lộc, Tài Bạch, Phu Thê) để dễ đọc trên màn hình nhỏ.
  - Phần diễn giải tổng quan cơ bản + `DisclaimerBanner`.

### 3.8. Unified Reading `[MVP 1.0 — Core Differentiator]`
- **Mục tiêu:** Màn hình trọng tâm của ASTRA, nơi người dùng cảm nhận rõ nhất sức mạnh tổng hợp Đông – Tây.
- **Bố cục 2 bước liền mạch:**
  1. **Thanh cấu hình phiên (Session Composer):** Chọn chủ đề (`Bản thân`, `Sự nghiệp`, `Tình cảm`, `Quyết định`), nhập câu hỏi chiêm nghiệm, bật/tắt các hệ thống tham gia (2–5 hệ thống; hiển thị trạng thái sẵn sàng của từng hệ thống), nút **"Tạo góc nhìn tổng hợp"**.
  2. **Bảng kết quả 4 khối bắt buộc:**
     - **Khối 1 — Điểm giao thoa (Convergence):** Các tín hiệu lặp lại giữa nhiều hệ thống.
     - **Khối 2 — Góc nhìn bổ trợ & Khác biệt (Nuances):** Cách cân bằng khi hệ thống Đông và Tây nêu khía cạnh khác nhau.
     - **Khối 3 — Căn cứ minh bạch (Source Citations):** Nhóm `SourceCitationPill` chia theo từng hệ thống, click để xem trích đoạn tri thức gốc.
     - **Khối 4 — Câu hỏi tự chiêm nghiệm & Hành động tiếp theo:** 3 câu hỏi gợi mở + `DisclaimerBanner` + nút **"Hỏi tiếp AI Companion"** và **"Kết nối Reader phù hợp `[Phase 1.5]`"**.

### 3.9. AI Companion `[MVP 1.0]`
- **Bố cục 2 cột (Desktop: Context Rail trái + Khung chat phải; Mobile: Context Chip gọn trên đầu):**
  - *Context Rail:* Hiển thị hồ sơ đang gắn (Unified Profile) và phiên đọc đang tham chiếu (VD: *"Unified Reading: Định hướng sự nghiệp"*), chế độ trình độ (Cơ bản/Chuyên sâu).
  - *Khung hội thoại:* Tin nhắn có nguồn trích dẫn ngắn, gợi ý câu hỏi nhanh (Quick Prompts), minh họa xử lý **Guardrail Alert** (khi hỏi nội dung nhạy cảm/y tế/phán định mệnh) và `DisclaimerBanner` cố định ở chân khung nhập.

### 3.10. Reader Profile `[Phase 1.5 — Miễn phí giai đoạn đầu]`
- **Thành phần chính:** Gắn badge rõ **`[Phase 1.5]`** và **`Miễn phí giai đoạn đầu`**.
- Gồm: Thanh lọc danh sách Reader (Chuyên môn, Ngôn ngữ VI/EN, Đánh giá), thẻ hồ sơ chi tiết Reader (Ảnh đại diện/Avatar tối giản, huy hiệu xác thực ASTRA, cam kết Code of Ethics, tiểu sử, danh mục dịch vụ với 3 hình thức `Chat trong nền tảng` / `Báo cáo bất đồng bộ` / `Google Meet / Zoom`, đánh giá từ người dùng đã hoàn tất phiên) và nút **"Đặt lịch tư vấn"**.

### 3.11. Booking `[Phase 1.5 — Miễn phí giai đoạn đầu]`
- **Bố cục 2 cột (Luồng đặt lịch trái + Tóm tắt booking phải):**
  - Bước 1: Chọn gói dịch vụ & hình thức (`In-app Chat` / `Async Reading` / `Google Meet / Zoom`).
  - Bước 2: Chọn ngày & khung giờ trống (có ghi chú giữ chỗ tạm 15 phút).
  - Bước 3: Nhập câu hỏi trọng tâm + **Khối Context Handoff (Explicit Consent)** — checkbox cho phép User chủ động chọn chia sẻ bản tóm tắt Unified Profile / Unified Reading gần nhất (mặc định tắt hoặc yêu cầu xác nhận rõ, kèm ghi chú tự thu hồi sau 7 ngày).
  - Tóm tắt chi phí: Hiển thị **`0 đ — Miễn phí giai đoạn đầu`** (kèm ghi chú kiến trúc sẵn sàng mở rộng cổng thanh toán/Escrow ở giai đoạn sau) + quy tắc hủy lịch văn minh trước 24h.

### 3.12. User Profile `[MVP 1.0]`
- **Gồm 3 tab rõ ràng:**
  1. **Hồ sơ Bản mệnh (Unified Birth Profile):** Form chỉnh sửa Họ tên, Ngày sinh, Giờ sinh (kèm checkbox `Không nhớ giờ sinh`), Nơi sinh, Giới tính, Mức độ hiểu biết (`Người mới` / `Trung cấp` / `Chuyên sâu`).
  2. **Nhật ký & Lịch sử (Journal & History):** Danh sách các phiên Tarot, Tử vi, Astrology, Numerology, Unified Reading đã lưu kèm ghi chú tự chiêm nghiệm.
  3. **Cài đặt & Riêng tư:** Ngôn ngữ VI/EN, tùy chọn thông báo, quyền riêng tư dữ liệu (không dùng dữ liệu riêng tư để train AI công khai), xuất dữ liệu / xóa tài khoản.

### 3.13. Admin Dashboard `[MVP 1.0 / Phase 1.5]`
- **Gồm 4 khu vực quản trị:**
  1. **Tổng quan (Overview) `[MVP]`:** Chỉ số hệ thống (Người dùng, Phiên Unified Reading, Trạng thái Knowledge Base, Tỷ lệ kích hoạt Guardrail).
  2. **Knowledge Base & SME Workflow `[MVP]`:** Bảng quản lý mục tri thức song ngữ VI/EN theo trạng thái `Draft → In Review → Published`, nút thao tác **"Duyệt SME (Publish)"** có ghi nhận lịch sử phiên bản.
  3. **AI Guardrails & Users `[MVP]`:** Quản lý danh sách từ khóa/chủ đề chặn (y tế, tự hại, mê tín), mẫu Disclaimer VI/EN và quản lý tài khoản người dùng.
  4. **Marketplace Ops `[Phase 1.5]`:** Danh sách hồ sơ Reader chờ duyệt (`Pending Verification`), quản lý Booking & theo dõi báo cáo vi phạm Code of Ethics.

---

## 4. Đặc tả 4 Trạng thái Chuẩn hóa (Loading, Empty, Error, Success)

Mọi màn hình trong Prototype đều hỗ trợ kiểm thử trực tiếp 4 trạng thái thông qua **State Switcher Bar**:
1. **Loading State:** Dùng Skeleton shimmer nhẹ (tôn trọng `prefers-reduced-motion`) mô phỏng đúng khung bố cục đích để tránh giật layout (CLS = 0); riêng AI/Unified hiển thị tiến trình từng bước minh bạch (*"Đang tổng hợp dữ liệu từ 5 hệ thống → Đối chiếu Knowledge Base → Diễn giải chiêm nghiệm..."*).
2. **Empty State:** Minh họa icon tối giản + giải thích ngắn lý do trống + 1 nút CTA rõ ràng (VD: *"Chưa có phiên Unified Reading nào → Bắt đầu phiên đầu tiên"*, *"Chưa có ghi chú nhật ký"*).
3. **Error State:** Không bao giờ hiển thị màn hình trắng; nêu rõ lỗi bằng ngôn ngữ dễ hiểu, đảm bảo **giữ nguyên dữ liệu gốc** (Graceful Degradation khi AI lỗi) và cung cấp nút **"Thử lại"**.
4. **Success State:** Banner xác nhận gọn với màu `--status-success` (VD: *"Đã lưu Hồ sơ Bản mệnh & cập nhật 5 hệ thống"*, *"Đặt lịch thành công — Lịch hẹn đã được giữ và gửi xác nhận qua email"*, *"Đã duyệt SME & xuất bản bản ghi tri thức"*).

---

## 5. Hạng mục Bàn giao Giai đoạn 3

### 5.1. Danh sách các quyết định thiết kế đã thống nhất
1. **Phong cách chủ đạo:** **Modern Mystic** — nền tối sâu Obsidian (`#0B0E17`), chữ Ivory ấm (`#F4EFE6`), điểm nhấn vàng ánh kim (`#D4AF6A`) & Indigo (`#7C8CFF`), kết hợp Serif (`Cormorant Garamond`) + Sans (`Plus Jakarta Sans`) + Mono (`JetBrains Mono`).
2. **Responsive Mobile-first:** Desktop (Sidebar cố định), Tablet (Drawer), Mobile (Header gọn + Bottom Navigation 5 mục chính); Lá số Tử vi 4×4 tự chuyển sang thẻ cung dễ đọc trên Mobile.
3. **Đầy đủ 13 màn hình & 4 trạng thái:** Bao gồm cả màn hình `Reader Profile` và `Booking` (gắn nhãn rõ `[Phase 1.5]` và `Miễn phí giai đoạn đầu`) cùng thanh chuyển đổi trạng thái `Default / Loading / Empty / Error / Success` và song ngữ `VI / EN` ngay trong Prototype.
4. **Hiệu năng & Trợ năng:** Không dùng animation nặng/particle, hỗ trợ `prefers-reduced-motion`, độ tương phản chữ đạt WCAG 2.1 AA/AAA, sử dụng HTML ngữ nghĩa và thành phần nhẹ.

### 5.2. Trạng thái Giả định & Điều chỉnh đã áp dụng
| Mã | Quyết định đã áp dụng | Trạng thái |
| :--- | :--- | :---: |
| **ASM-3.1** | Chuyển sang **font Sans-serif mặc định dễ nhìn (`Inter` / system-ui)** xuyên suốt, **tiết chế màu sắc đơn sắc** và hỗ trợ **cả 2 giao diện Light Mode & Dark Mode** (có nút chuyển `☀ Light | ☾ Dark` trên Topbar). | Đã cập nhật |
| **ASM-3.2** | Lá số Tử vi 12 cung: ưu tiên **Card View có bộ lọc (`Tất cả / Mệnh–Phúc / Quan–Tài–Di / Phu–Gia đạo`)** trên Mobile và **Grid 4×4 truyền thống** trên Desktop/Tablet. | Đã cập nhật |

### 5.3. Tiêu chí nghiệm thu Giai đoạn 3 (Acceptance Criteria)
- [x] Đầy đủ 6 đầu ra: Sitemap, Design System, Wireframes, UI Screens (13 màn hình), Prototype tương tác, Component Inventory.
- [x] Thiết kế đủ 13 trang chính: Landing Page, Dashboard, Tarot Reading, Zodiac/Horoscope, Astrology Chart, Numerology, Tử vi, Unified Reading, AI Companion, Reader Profile, Booking, User Profile, Admin Dashboard.
- [x] Thiết kế đầy đủ 4 trạng thái Loading, Empty, Error, Success và hỗ trợ Responsive Desktop/Tablet/Mobile + Song ngữ VI/EN.
- [x] Ưu tiên trải nghiệm xuyên suốt giữa các module, đặc biệt là **Unified Reading**.
- [x] Chưa triển khai Backend.
- [ ] Được bạn mở xem Prototype, rà soát tài liệu thiết kế và xác nhận nghiệm thu để chuyển sang Giai đoạn 4.

### 5.4. Đề xuất đầu vào cho Giai đoạn 4 (Kiến trúc Hệ thống & Thiết kế CSDL)
1. Bộ tài liệu Giai đoạn 2 (`docs/02-requirements/`) và Giai đoạn 3 (`docs/03-ui-ux/` + `prototype/`) đã phê duyệt.
2. Xác nhận của bạn cho `ASM-3.1` và `ASM-3.2`.
3. Ràng buộc công nghệ (Tech Stack) ưu tiên nếu bạn có (VD: Next.js / React + Node.js / NestJS / Laravel / Python, PostgreSQL, nhà cung cấp LLM ưu tiên).
