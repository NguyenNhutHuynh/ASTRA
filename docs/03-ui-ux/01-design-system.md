# GIAI ĐOẠN 3 — TÀI LIỆU 1: DESIGN SYSTEM & COMPONENT INVENTORY — ASTRA

> **Trạng thái:** Đã chỉnh sửa theo phản hồi (`ASM-3.1`, `ASM-3.2`) — Chờ xác nhận nghiệm thu  
> **Đầu vào:** Giai đoạn 2 ([01-prd.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/01-prd.md), [02-srs.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/02-srs.md), [03-use-cases-and-user-flows.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/03-use-cases-and-user-flows.md))  
> **Ngày lập:** 19/12/2026  

---

## 1. Triết lý Thiết kế: Modern Mystic

ASTRA kết hợp tinh hoa huyền học Đông – Tây với trải nghiệm công nghệ hiện đại. Phong cách **Modern Mystic** được định hình bởi 4 nguyên tắc:
1. **Cao cấp & Tối giản (Editorial Restraint):** Không gian thoáng, phân cấp chữ rõ ràng, dùng sắc tối sâu (Obsidian / Midnight Indigo) kết hợp điểm nhấn vàng ánh kim ấm (Celestial Gold) thay vì hiệu ứng neon hay đồ họa bói toán rườm rà.
2. **Dễ tiếp cận cho người mới (Clarity First):** Thuật ngữ huyền học luôn đi kèm nhãn giải thích ngắn, biểu tượng trực quan và tùy chọn chuyển đổi mức độ chi tiết (Cơ bản / Chuyên sâu).
3. **Minh bạch tri thức & Chiêm nghiệm (Grounded & Calm):** Mọi nhận định AI đều có thẻ trích dẫn căn cứ (`Source Citation Pill`) và thanh lưu ý chiêm nghiệm (`Disclaimer Banner`) tinh tế, không gây cảm giác sợ hãi hay mê tín.
4. **Nhẹ & Hiệu năng cao (Performance-conscious):** Tránh hiệu ứng hạt (particle), blur nặng hay animation liên tục; mọi chuyển động đều ngắn gọn (`150ms–220ms`), tôn trọng `prefers-reduced-motion`.

---

## 2. Hệ thống Màu sắc (Color Tokens — Hỗ trợ cả Light Mode & Dark Mode)

Thiết kế hỗ trợ chuyển đổi trực tiếp giữa **Dark Mode** và **Light Mode** theo cùng nguyên tắc tối giản đơn sắc (Monochrome-Plus-One), đảm bảo độ tương phản **WCAG 2.1 Level AA/AAA** trên cả hai chế độ.

### 2.1. Bảng màu Nền, Bề mặt & Chữ (Dark Mode vs Light Mode)
| Token | Dark Mode (`data-theme="dark"`) | Light Mode (`data-theme="light"`) | Mục đích sử dụng |
| :--- | :--- | :--- | :--- |
| `--bg-canvas` | `#0E1117` | `#F7F8FA` | Nền chính toàn trang |
| `--bg-surface` | `#151922` | `#FFFFFF` | Nền thẻ (Card), Sidebar, Header |
| `--bg-surface-elevated` | `#1C222E` | `#EEF0F4` | Nền Modal, Dropdown, Hover bề mặt |
| `--bg-surface-subtle` | `#12161E` | `#F3F4F7` | Nền khung trích dẫn, khối dữ liệu gốc |
| `--border-subtle` | `rgba(255, 255, 255, 0.08)` | `rgba(17, 24, 39, 0.09)` | Đường viền trung tính tinh tế |
| `--border-strong` | `rgba(200, 176, 138, 0.34)` | `rgba(138, 109, 63, 0.40)` | Đường viền Active / Focus / Thẻ nổi bật |
| `--text-primary` | `#F3F4F6` | `#111827` | Tiêu đề, văn bản chính (AAA) |
| `--text-secondary` | `#A5ADBD` | `#4B5563` | Mô tả phụ, nhãn form, metadata |
| `--text-muted` | `#768094` | `#6B7280` | Chú thích nhỏ, placeholder, timestamp |
| `--accent-gold` | `#C8B08A` | `#8A6D3F` | Một màu điểm nhấn duy nhất (CTA chính & Active) |

### 2.2. Nguyên tắc điểm nhấn đơn sắc & Trạng thái (Monochrome-Plus-One)
- **Không sử dụng bảng màu đa sắc cho 5 hệ thống**; phân biệt 5 hệ thống bằng **biểu tượng hình học đơn sắc** (`❖`, `☀`, `☉`, `△`, `▦`) và nhãn văn bản rõ ràng.
- **Màu trạng thái tiết chế (Muted Semantic):**
  - *Dark Mode:* Success `#5BA888`, Warning `#C99D56`, Error `#CC6E75`, Info `#7FA2C9`.
  - *Light Mode:* Success `#247A58`, Warning `#9A6B1F`, Error `#B93845`, Info `#2D6298`.

---

## 3. Hệ thống Chữ viết (Typography — Dễ đọc, Hiện đại)

Ưu tiên **font Sans-serif mặc định dễ nhìn, sắc nét tuyệt đối cho dấu tiếng Việt** (loại bỏ font Serif rườm rà ở tiêu đề theo `ASM-3.1`):
- **Heading & UI / Body Sans:** `'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif` — thống nhất từ tiêu đề đến nội dung, dễ đọc trên cả Desktop lẫn Mobile.
- **Data / Mono:** `'JetBrains Mono', ui-monospace, monospace` — chỉ dùng cho tọa độ hành tinh (`25°14' ♌`), công thức Thần số học và mã bản ghi.

### Thang kích thước chữ (Type Scale — Fluid/Responsive)
| Cấp độ | Font | Size (Desktop / Mobile) | Line Height | Weight | Sử dụng |
| :--- | :--- | :--- | :---: | :---: | :--- |
| `Display` | Serif | `48px` / `34px` | `1.15` | `600` | Hero Landing Page |
| `H1` | Serif | `34px` / `26px` | `1.22` | `600` | Tiêu đề trang chính |
| `H2` | Serif | `24px` / `20px` | `1.3` | `600` | Tiêu đề phân khu, tên lá bài, khối Unified |
| `H3` | Sans | `18px` / `16px` | `1.4` | `600` | Tiêu đề thẻ (Card Title) |
| `Body` | Sans | `15px` / `15px` | `1.65` | `400` | Nội dung luận giải, mô tả |
| `Body Small` | Sans | `13.5px` | `1.55` | `400` | Metadata, bảng, mô tả ngắn |
| `Caption / Label` | Sans | `12px` | `1.4` | `600` | Badge, nhãn viết hoa (`letter-spacing: 0.06em`) |
| `Mono Data` | Mono | `13px` | `1.5` | `500` | Độ hành tinh, công thức số, mã booking |

---

## 4. Spacing, Layout Grid, Radius & Motion

### 4.1. Spacing Scale (Base 4px)
`4px (--sp-1)`, `8px (--sp-2)`, `12px (--sp-3)`, `16px (--sp-4)`, `24px (--sp-6)`, `32px (--sp-8)`, `48px (--sp-12)`, `64px (--sp-16)`.

### 4.2. Responsive Breakpoints & Grid
- **Desktop (`≥ 1024px`):** Sidebar trái cố định `248px` (cho App) + vùng nội dung tối đa `1200px` căn giữa; lưới 12 cột, gutter `24px`.
- **Tablet (`768px – 1023px`):** Sidebar thu gọn thành Drawer; lưới 8 cột, gutter `16px`.
- **Mobile (`360px – 767px`):** Header gọn trên cùng + Thanh điều hướng đáy (Bottom Navigation Bar 5 mục chính: Dashboard, 5 Hệ thống, Unified, AI, Hồ sơ) + Drawer mở rộng cho Marketplace/Admin; lưới 4 cột, padding ngang `16px`.

### 4.3. Border Radius & Elevation
- `--radius-sm: 8px` (input, nút nhỏ, badge vuông).
- `--radius-md: 12px` (card mặc định, panel).
- `--radius-lg: 18px` (hero card, Unified Reading canvas, modal).
- `--radius-pill: 9999px` (pill lọc, citation chip, nút chọn ngôn ngữ).
- **Elevation:** Ưu tiên phân tầng bằng độ sáng bề mặt + viền `--border-subtle` thay vì bóng đổ nặng (`box-shadow` nhẹ tối đa `0 12px 32px rgba(0, 0, 0, 0.35)` cho Modal/Popover).

### 4.4. Iconography & Motion
- **Icon:** Bộ icon nét đơn (stroke `1.5px`, bo tròn góc, kích thước chuẩn `16px / 20px / 24px`), kết hợp biểu tượng hình học tối giản cho 5 hệ thống huyền học.
- **Motion:** Chỉ dùng transition nhẹ cho `opacity`, `transform`, `border-color`, `background-color` (`160ms cubic-bezier(0.2, 0.8, 0.2, 1)`). Khi `@media (prefers-reduced-motion: reduce)` được bật, tắt toàn bộ chuyển động không thiết yếu.

---

## 5. Danh mục Component (Component Inventory)

| Nhóm | Component | Biến thể (Variants) & Trạng thái | Vai trò trong ASTRA |
| :--- | :--- | :--- | :--- |
| **Navigation** | `AppSidebar` / `MobileBottomNav` | Active, Hover, Collapsed, Phase Badge (`MVP` / `P1.5`) | Điều hướng xuyên suốt giữa 13 màn hình |
| **Navigation** | `LanguageToggle` | `VI` / `EN` (Segmented Pill) | Chuyển đổi song ngữ tức thì trên mọi trang |
| **Action** | `Button` | Primary (Gold), Secondary (Outline Gold), Ghost, Danger; States: Default, Hover, Focus-visible, Disabled, Loading | Hành động chính/phụ |
| **Input** | `FormField` & `BirthProfileForm` | Text, Date, Time (kèm checkbox *"Không nhớ giờ sinh"*), Select, Textarea, Error message | Nhập Unified Birth Profile, câu hỏi Tarot/Unified |
| **Feedback** | `DisclaimerBanner` | Compact / Standard | **Bắt buộc** ở mọi màn hình luận giải (BR-02) |
| **Feedback** | `MissingBirthTimeBanner` | Warning banner kèm nút *"Bổ sung giờ sinh"* | Hiển thị khi `birth_time_unknown = true` (BR-03) |
| **Feedback** | `StateViews` | `LoadingSkeleton`, `EmptyState`, `ErrorState` (có nút Thử lại), `SuccessBanner` | 4 trạng thái chuẩn hóa cho mọi module |
| **Esoteric UI** | `TarotCard` | Face-down, Upright, Reversed (xoay 180° + nhãn Ngược), Selectable | Trải bài 1 lá / 3 lá |
| **Esoteric UI** | `NatalChartWheel` | SVG tối giản 12 cung + 7 hành tinh + Ascendant (ẩn nếu thiếu giờ sinh) | Màn hình Astrology Chart |
| **Esoteric UI** | `TuViGrid12` | Lưới 4×4 truyền thống (12 cung quanh Thiên Bàn giữa) | Màn hình Tử vi phương Đông |
| **Esoteric UI** | `NumerologyFormulaCard` | Hiển thị tên chuẩn hóa, từng bước cộng rút gọn & số kết quả | Màn hình Numerology |
| **Core Diff** | `UnifiedSynthesisPanel` | 4 khối cố định: Giao thoa, Bổ trợ, Căn cứ (`SourceCitationPill`), Chiêm nghiệm | Màn hình Unified Reading |
| **Core Diff** | `SourceCitationPill` | Tag có màu theo từng hệ thống (click mở xem giải thích nguồn) | Chống ảo giác, minh bạch tri thức (BR-01) |
| **AI** | `ChatBubble` & `GuardrailAlert` | User bubble, AI bubble (kèm context chip), Guardrail notice | Màn hình AI Companion |
| **Marketplace** | `ReaderCard` & `SlotPicker` | Tag `[Phase 1.5]`, `Miễn phí giai đoạn đầu`, Context Handoff Checkbox | Màn hình Reader Profile & Booking |
| **Admin** | `DataTable` & `WorkflowBadge` | Trạng thái `Draft`, `In Review`, `Published`, `Archived`; nút Duyệt SME | Màn hình Admin Dashboard |
