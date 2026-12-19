# GIAI ĐOẠN 2 — TÀI LIỆU 2: SOFTWARE REQUIREMENTS SPECIFICATION (SRS) — ASTRA

> **Trạng thái:** Đã xác nhận & Nghiệm thu (Cập nhật: MVP & Booking ban đầu miễn phí; thanh toán/Subscription/Credits/Escrow phát triển ở giai đoạn thương mại hóa sau)  
> **Liên kết:** [01-prd.md](file:///e:/laragon/www/ASTRA/docs/02-requirements/01-prd.md)  
> **Ngày lập:** 19/12/2026  

---

## 1. Đặc tả Yêu cầu Chức năng (Functional Requirements — FR)

Mỗi yêu cầu được gắn nhãn giai đoạn phát hành: **[MVP]** (Phase 1.0), **[P1.5]** (Phase 1.5 — Marketplace), **[P2.0]** (Post-MVP).

### FR-01: Authentication & User Profile
- **FR-01.1 [MVP] Đăng ký & Đăng nhập:** Hỗ trợ Email + Mật khẩu (có xác thực email, quên/đặt lại mật khẩu) và OAuth2 Google.
- **FR-01.2 [MVP] Phân quyền (RBAC):** Quản lý phiên đăng nhập và quyền truy cập theo 4 vai trò: `Guest`, `User`, `Reader`, `Admin` (Admin hỗ trợ vai trò con `SME_Reviewer` và `Super_Admin`).
- **FR-01.3 [MVP] Unified Birth Profile:** Cho phép User tạo/cập nhật Hồ sơ bản mệnh gồm: Họ tên đầy đủ (dùng cho Thần số học), Ngày sinh (Dương lịch), Giờ sinh (tùy chọn, có cờ `birth_time_unknown`), Nơi sinh (tên địa điểm + tọa độ Lat/Lng + múi giờ lịch sử IANA), Giới tính sinh học/xưng hô (cần cho an sao Âm Dương thuận/nghịch lý trong Tử vi).
- **FR-01.4 [MVP] Tùy chọn trải nghiệm:** Chọn ngôn ngữ hiển thị & phản hồi AI (`vi` / `en`), chọn cấp độ diễn giải (`beginner` / `intermediate` / `advanced`), đồng ý điều khoản & disclaimer chiêm nghiệm.
- **FR-01.5 [MVP] Lịch sử & Nhật ký chiêm nghiệm (Journal):** Lưu toàn bộ lịch sử phiên đọc (Tarot, Astrology, Numerology, Tử vi, Unified Reading); cho phép thêm/sửa ghi chú cá nhân cho từng phiên.
- **FR-01.6 [MVP] Xóa tài khoản & Xuất dữ liệu:** Cho phép User yêu cầu xuất dữ liệu cá nhân hoặc xóa tài khoản vĩnh viễn (kèm thời gian chờ hoặc xác nhận lại mật khẩu).

### FR-02: Tarot
- **FR-02.1 [MVP] Bộ bài & Cấu hình:** Sử dụng bộ 78 lá Rider-Waite-Smith chuẩn (22 Major Arcana + 56 Minor Arcana) song ngữ VI/EN; cho phép bật/tắt chế độ bài ngược (Reversed).
- **FR-02.2 [MVP] Trải bài cơ bản:** Hỗ trợ trải bài 1 lá (Thông điệp ngày / Câu hỏi nhanh) và 3 lá (Quá khứ – Hiện tại – Tương lai; hoặc Tình huống – Hành động – Góc nhìn).
- **FR-02.3 [MVP] Cơ chế rút bài xác định:** Sử dụng bộ sinh số ngẫu nhiên an toàn (CSPRNG) không trùng lặp trên server/client theo session, ghi nhận mã lá bài, vị trí và chiều (upright/reversed) trước khi gọi AI.
- **FR-02.4 [MVP] Luận giải có căn cứ:** Truy xuất từ khóa & ý nghĩa gốc của từng lá từ Knowledge Library, sau đó AI tổng hợp gắn với câu hỏi chiêm nghiệm của User (tối đa độ dài câu hỏi được cấu hình) kèm disclaimer.
- **FR-02.5 [P2.0] Mở rộng:** Hỗ trợ trải bài 5–10 lá và chế độ nhập bài đã rút từ bộ bài vật lý.

### FR-03: Zodiac & Horoscope
- **FR-03.1 [MVP] Xác định cung Mặt Trời:** Tự động tính cung Mặt Trời từ ngày sinh trong Unified Birth Profile (hoặc cho Guest chọn thủ công 1 trong 12 cung).
- **FR-03.2 [MVP] Bản tin Horoscope:** Hiển thị Horoscope theo ngày (Daily) song ngữ VI/EN chia theo các khía cạnh (Tổng quan, Công việc, Mối quan hệ, Gợi ý chiêm nghiệm); mở rộng Tuần/Tháng (Should-have).
- **FR-03.3 [MVP] Nguồn dữ liệu:** Bản tin được lấy từ cơ sở dữ liệu đã kiểm duyệt/sinh theo lịch có kiểm soát (cached theo ngày & ngôn ngữ), không gọi AI trực tiếp cho mỗi lượt xem của Guest để tối ưu chi phí.

### FR-04: Astrology (Chiêm tinh học phương Tây)
- **FR-04.1 [MVP] Tính toán thiên văn xác định (Deterministic Ephemeris):** Tính tọa độ hoàng đạo của các hành tinh chính (Sun, Moon, Mercury, Venus, Mars, Jupiter, Saturn) dựa trên ngày/giờ/nơi sinh (hỗ trợ chuẩn hóa UTC & múi giờ lịch sử).
- **FR-04.2 [MVP] Xử lý có/thiếu giờ sinh:**
  - Nếu có giờ sinh: Tính thêm Cung Mọc (Ascendant/Rising) và hệ thống 12 Nhà (mặc định Whole Sign hoặc Placidus — cần chốt ở bảng giả định).
  - Nếu thiếu giờ sinh: Tính Sun, các hành tinh chậm và ghi chú biên độ sai số của Moon; ẩn Rising và 12 Nhà kèm giải thích rõ.
- **FR-04.3 [MVP] Kết xuất & Luận giải cơ bản:** Hiển thị bảng vị trí hành tinh/cung/nhà, dữ liệu gốc từ Knowledge Base và phần diễn giải tổng hợp AI theo cấp độ hiểu biết của User.
- **FR-04.4 [P2.0] Mở rộng:** Góc chiếu (Aspects) nâng cao, Daily Transits cá nhân hóa, Synastry (tương hợp 2 bản đồ sao).

### FR-05: Numerology (Thần số học)
- **FR-05.1 [MVP] Bộ tính toán Pythagoras xác định:** Tính toán 5 chỉ số cốt lõi:
  1. Đường Đời (Life Path Number) — từ ngày sinh.
  2. Sứ Mệnh / Biểu Đạt (Expression/Destiny Number) — từ họ tên đầy đủ.
  3. Linh Hồn (Soul Urge / Heart's Desire) — từ nguyên âm trong họ tên.
  4. Nhân Cách (Personality Number) — từ phụ âm trong họ tên.
  5. Năm Cá Nhân (Personal Year) — từ ngày/tháng sinh + năm hiện tại.
- **FR-05.2 [MVP] Chuẩn hóa tên tiếng Việt:** Quy định rõ thuật toán bỏ dấu tiếng Việt về chữ cái Latin cơ sở (A–Z), xử lý chữ `Đ → D`, giữ số Master (`11`, `22`, `33`) theo quy tắc chuẩn và hiển thị minh bạch từng bước cộng rút gọn cho User.
- **FR-05.3 [MVP] Luận giải có căn cứ:** Trích xuất mô tả chuẩn của từng con số từ Knowledge Base và dùng AI tổng hợp thành bức tranh tính cách/định hướng cá nhân.

### FR-06: Tử vi phương Đông
- **FR-06.1 [MVP] Chuyển đổi Lịch & Can Chi:** Quy đổi chính xác Dương lịch → Âm lịch Việt Nam (múi giờ UTC+7, xử lý chính xác tháng nhuận), tính Can Chi Năm/Tháng/Ngày/Giờ, Bản Mệnh (Ngũ hành nạp âm), Cục và Âm Dương thuận/nghịch lý.
- **FR-06.2 [MVP] An sao cơ bản (Deterministic Engine):** Lập lá số 12 cung (Mệnh, Phụ Mẫu, Phúc Đức, Điền Trạch, Quan Lộc, Nô Bộc, Thiên Di, Tật Ách, Tài Bạch, Tử Tức, Phu Thê, Huynh Đệ), xác định cung Thân, an đủ **14 Chính Tinh** (kèm trạng thái Miếu/Vượng/Đắc/Bình/Hãm) và nhóm **Phụ Tinh cốt lõi** theo một trường phái chuẩn thống nhất (mặc định Nam Phái).
- **FR-06.3 [MVP] Xử lý thiếu giờ sinh:** Nếu `birth_time_unknown = true`, không lập lá số 12 cung giả định; hệ thống hiển thị thông tin Can Chi năm sinh, Bản Mệnh Ngũ hành cơ bản và hướng dẫn người dùng bổ sung giờ sinh (hoặc chọn khung giờ ước lượng có gắn nhãn *"Bản nháp giả định giờ sinh"*).
- **FR-06.4 [MVP] Luận giải cơ bản:** Cung cấp phần đọc tổng quan Mệnh – Thân và các cung trọng tâm (Quan Lộc, Tài Bạch, Phu Thê) dựa trên tổ hợp sao từ Knowledge Base.
- **FR-06.5 [P2.0] Mở rộng:** Đại vận 10 năm, Lưu niên chi tiết, Tứ Hóa nâng cao, tùy chọn Bắc Phái/Nam Phái.

### FR-07: Unified Reading (Tổng hợp Đa hệ thống — Điểm khác biệt cốt lõi)
- **FR-07.1 [MVP] Khởi tạo phiên Unified Reading:** Cho phép User chọn chủ đề (Bản thân tổng quan, Sự nghiệp, Tình cảm, Quyết định hiện tại) và nhập câu hỏi chiêm nghiệm (tùy chọn); tự động chọn các hệ thống khả dụng từ hồ sơ (tối thiểu 2 hệ thống, tối đa 5 hệ thống — có thể kèm rút 3 lá Tarot ngay trong phiên).
- **FR-07.2 [MVP] Gom tín hiệu xác định (Structured Evidence Aggregation):** Trước khi gọi AI, hệ thống tổng hợp gói dữ liệu có cấu trúc (JSON) gồm: các chỉ số/sao/hành tinh/lá bài đã tính toán + trích đoạn tri thức gốc từ Knowledge Base cho từng hệ thống.
- **FR-07.3 [MVP] Cấu trúc đầu ra bắt buộc:** Bài luận giải tổng hợp phải tuân thủ 4 khối rõ ràng:
  1. **Góc nhìn tổng hợp & Điểm giao thoa (Convergence):** Những xu hướng lặp lại ở nhiều hệ thống.
  2. **Góc nhìn bổ trợ / Điểm cần lưu ý (Nuances & Contrasts):** Những điểm khác nhau giữa các hệ thống và cách hiểu hài hòa.
  3. **Căn cứ minh bạch (Source Citations):** Liệt kê cụ thể mỗi nhận định xuất phát từ sao/hành tinh/con số/lá bài nào (có link về Knowledge Library).
  4. **Câu hỏi tự chiêm nghiệm & Disclaimer:** 2–3 câu hỏi gợi mở hành động + lưu ý mang tính tham khảo.
- **FR-07.4 [MVP] Hạn mức & Lưu trữ:** Kiểm tra quyền/credit trước khi thực thi; lưu toàn bộ dữ liệu nguồn + kết quả để xem lại và (ở Phase 1.5) làm ngữ cảnh chuyển giao cho Reader.

### FR-08: AI Companion
- **FR-08.1 [MVP] Hội thoại gắn ngữ cảnh:** Cho phép User hỏi đáp tiếp nối từ Unified Reading hoặc từ từng phiên đọc đơn lẻ; AI được nạp Unified Birth Profile + tóm tắt phiên đọc liên quan + tài liệu Knowledge Base tương ứng (RAG).
- **FR-08.2 [MVP] Cơ chế Guardrails (An toàn & Chống bịa quy tắc):**
  - Chặn AI tự tính toán lại lá số/con số hoặc tự sáng tạo quy tắc ngoài dữ liệu cung cấp.
  - Tự động phát hiện và từ chối/chuyển hướng an toàn các chủ đề rủi ro cao: y tế/chẩn đoán bệnh, pháp lý, lời khuyên đầu tư cam kết lợi nhuận, dấu hiệu tự hại/khủng hoảng tâm lý (kèm thông tin đường dây hỗ trợ).
- **FR-08.3 [MVP] Kiểm soát hạn mức:** Giới hạn số lượt tin nhắn/ngày với gói Free; trừ quota/credits rõ ràng với gói Paid; cắt gọn ngữ cảnh hội thoại (sliding window/summary) để kiểm soát chi phí token.

### FR-09: Reader Marketplace [P1.5]
- **FR-09.1 [P1.5] Danh mục & Tìm kiếm:** Hiển thị danh sách Reader đã ở trạng thái `Approved`; lọc theo hệ thống chuyên môn (Tarot, Astrology, Numerology, Tử vi, Đa hệ thống), ngôn ngữ tư vấn (VI/EN), khoảng giá, đánh giá và tình trạng có lịch trống.
- **FR-09.2 [P1.5] Hồ sơ Reader:** Hiển thị tiểu sử, kinh nghiệm, chứng chỉ/xác thực từ ASTRA, phong cách tư vấn, danh sách gói dịch vụ (thời lượng, hình thức, giá), lịch trống theo múi giờ người xem và danh sách đánh giá từ khách đã hoàn tất phiên.
- **FR-09.3 [P1.5] Gợi ý ngữ cảnh:** Từ trang kết quả Unified Reading, gợi ý tối đa 3 Reader có chuyên môn khớp với chủ đề/hệ thống người dùng vừa xem.

### FR-10: Booking & Payment
- **FR-10.1 [MVP] Gói hội viên (Subscription) & Credit Packs:** Quản lý bảng giá (VND/USD), cho phép User nâng cấp/gia hạn/hủy tự động gia hạn Subscription và mua Credit Packs không hết hạn (hoặc có hạn dùng công bố rõ).
- **FR-10.2 [MVP] Cổng thanh toán:** Tích hợp cổng nội địa Việt Nam (VNPay / MoMo / VietQR) và cổng quốc tế (Stripe / Thẻ Visa-Mastercard); xử lý callback/webhook có xác thực chữ ký và chống trùng lặp (idempotency).
- **FR-10.3 [P1.5] Đặt lịch Reader (Booking):** Chọn dịch vụ → chọn khung giờ trống (giữ chỗ tạm thời 10–15 phút để tránh trùng lịch) → nhập câu hỏi ngắn → **cấp quyền chia sẻ ngữ cảnh (Context Handoff opt-in)** → thanh toán.
- **FR-10.4 [P1.5] Thực hiện phiên & Escrow:** Tiền thanh toán giữ ở trạng thái Escrow; hỗ trợ hình thức phiên ban đầu (Chat trong hệ thống / Báo cáo bất đồng bộ / Link họp ngoài được gắn vào booking); sau khi hoàn tất phiên + hết thời gian khiếu nại (VD: 48h), hệ thống trừ hoa hồng **15%–25%** và cộng phần còn lại vào ví chờ rút của Reader.
- **FR-10.5 [P1.5] Hủy lịch, Đổi lịch & Đánh giá:** Áp dụng chính sách hoàn tiền theo mốc thời gian trước giờ hẹn; cho phép User đánh giá (1–5 sao + nhận xét) sau khi phiên hoàn tất.

### FR-11: Knowledge Library
- **FR-11.1 [MVP] Cấu trúc tra cứu:** Tổ chức theo 5 hệ thống huyền học, hỗ trợ song ngữ VI/EN, tìm kiếm toàn văn (full-text search) và lọc theo danh mục/từ khóa.
- **FR-11.2 [MVP] Truy xuất hai mục đích:** Vừa hiển thị công khai/nội bộ cho người dùng tự học, vừa làm nguồn dữ liệu tham chiếu (canonical records) cho Deterministic Engine và AI Layer.
- **FR-11.3 [MVP] Gắn nhãn kiểm duyệt:** Hiển thị trạng thái phiên bản & ghi chú nguồn/trường phái áp dụng.

### FR-12: Notification
- **FR-12.1 [MVP] Kênh & Sự kiện cốt lõi:** Gửi Email và In-app Notification cho các sự kiện: xác thực tài khoản, đặt lại mật khẩu, thanh toán thành công/thất bại, sắp hết hạn Subscription, cảnh báo hết Credit.
- **FR-12.2 [P1.5] Sự kiện Marketplace:** Thông báo cho User & Reader khi có booking mới, xác nhận/từ chối, nhắc lịch trước 24h và 1h, hủy/đổi lịch, hoàn tất phiên và nhắc đánh giá, trạng thái duyệt payout.
- **FR-12.3 [MVP] Quản lý tùy chọn:** Cho phép User bật/tắt nhóm thông báo không bắt buộc (VD: nhắc chiêm nghiệm hàng ngày).

### FR-13: Admin Dashboard
- **FR-13.1 [MVP] Quản lý Người dùng & Phân quyền:** Tìm kiếm, xem chi tiết tài khoản, khóa/mở khóa tài khoản vi phạm, điều chỉnh quyền `Admin` / `SME_Reviewer`.
- **FR-13.2 [MVP] Knowledge Base CMS & Luồng duyệt SME:** Tạo/sửa bài tri thức song ngữ VI/EN, quản lý trạng thái (`Draft → In Review → Published → Archived`), lưu lịch sử phiên bản và người duyệt.
- **FR-13.3 [MVP] Quản trị Gói dịch vụ, Thanh toán & AI:** Cấu hình bảng giá Subscription/Credit, xem lịch sử giao dịch/webhook lỗi, quản lý Prompt Templates & bộ lọc Guardrails, theo dõi lượng dùng AI/token.
- **FR-13.4 [P1.5] Vận hành Marketplace:** Duyệt/từ chối hồ sơ Reader mới, quản lý danh sách Booking, xử lý yêu cầu khiếu nại/hoàn tiền (Dispute Resolution), đối soát hoa hồng và duyệt yêu cầu rút tiền (Payout) của Reader.

---

## 2. Quy tắc Nghiệp vụ (Business Rules — BR)

| Mã | Quy tắc nghiệp vụ | Áp dụng |
| :--- | :--- | :---: |
| **BR-01** | **Tách biệt Tính toán & AI (Zero Rule Hallucination):** AI tuyệt đối không được tính toán lá số Tử vi, tọa độ hành tinh, chỉ số Thần số học hay tự chọn lá bài Tarot. Mọi đầu ra tính toán phải đến từ Deterministic Engine và đối chiếu với bản ghi `Published` trong Knowledge Base. | MVP |
| **BR-02** | **Bắt buộc Disclaimer Chiêm nghiệm:** Mọi màn hình kết quả luận giải (đơn hệ thống, Unified Reading, AI Companion) và phiên tư vấn Reader đều phải hiển thị thông báo nội dung mang tính tham khảo, tự chiêm nghiệm, không thay thế tư vấn y tế/pháp lý/tài chính và không cam kết tương lai chắc chắn. | MVP |
| **BR-03** | **Quy tắc Thiếu Giờ Sinh:** Khi `birth_time_unknown = true`, hệ thống không tự gán giờ mặc định (như 12:00) để hiển thị Rising Sign hay lá số Tử vi như dữ liệu thật; chỉ hiển thị các phần không phụ thuộc giờ sinh và ghi chú rõ ràng. | MVP |
| **BR-04** | **Chuẩn hóa Trường phái Mặc định:** Mỗi hệ thống chỉ áp dụng 1 trường phái chuẩn hóa nhất quán trong MVP (Tarot: RWS; Numerology: Pythagoras; Astrology: Tropical; Tử vi: Nam Phái chuẩn lịch Việt Nam UTC+7) để tránh mâu thuẫn nội bộ. | MVP |
| **BR-05** | **Quy tắc Song ngữ (i18n):** Mọi thực thể tri thức trước khi `Published` phải có đủ cả bản tiếng Việt (`vi`) và tiếng Anh (`en`) (hoặc có cơ chế fallback công bố rõ ràng ở giai đoạn biên soạn ban đầu). | MVP |
| **BR-06** | **Kiểm duyệt Tri thức SME:** Chỉ tài khoản có quyền `SME_Reviewer` hoặc `Super_Admin` mới được chuyển bản ghi Knowledge Base sang trạng thái `Published`. | MVP |
| **BR-07** | **Quy tắc Trừ Quota / Credits:** Hệ thống chỉ trừ credit khi lượt Unified Reading hoặc AI Companion trả về kết quả thành công; nếu lỗi hệ thống/timeout từ nhà cung cấp AI, credit phải được tự động hoàn lại (atomic refund). | MVP |
| **BR-08** | **Quy tắc Chống Trùng Giao dịch (Idempotency):** Mọi webhook thanh toán phải kiểm tra `transaction_id` duy nhất trước khi cấp gói/credit hoặc xác nhận booking. | MVP |
| **BR-09** | **Quyền Riêng tư & Context Handoff (Explicit Consent):** Reader không được tự ý xem Unified Birth Profile hay lịch sử đọc của User. Dữ liệu chỉ được chia sẻ ở dạng bản tóm tắt theo từng booking cụ thể khi User chủ động tick đồng ý, và tự động thu hồi quyền xem sau khi booking kết thúc + hết thời hạn hậu mãi (VD: 7 ngày). | P1.5 |
| **BR-10** | **Chính sách Hủy lịch & Hoàn tiền Booking (Đề xuất cần xác nhận):** User hủy trước ≥ 24h hoàn 100%; hủy trong khoảng 6h–24h hoàn 50%; hủy < 6h hoặc không tham gia (no-show) không hoàn tiền. Nếu Reader hủy hoặc vắng mặt, hoàn 100% cho User và ghi nhận điểm phạt uy tín Reader. | P1.5 |
| **BR-11** | **Hoa hồng & Giải ngân Escrow:** Phí nền tảng áp dụng trong khung **15%–25%** (có thể phân tầng theo cấp độ Reader, mặc định đề xuất 20%); tiền được mở khóa giải ngân cho Reader sau 48 giờ kể từ khi phiên kết thúc mà không có khiếu nại. | P1.5 |
| **BR-12** | **Chuẩn mực Đạo đức Reader (Code of Ethics):** Nghiêm cấm Reader hù dọa tâm linh, bán bùa ngải/vật phẩm mê tín, đưa lời khuyên y tế trái phép hoặc kéo khách giao dịch ngoài nền tảng. Vi phạm bị cảnh cáo hoặc khóa tài khoản vĩnh viễn. | P1.5 |

---

## 3. Xử lý Trạng thái Ngoại lệ & Trường hợp Biên (Exceptions & Edge Cases)

| Tình huống ngoại lệ | Hành vi kỳ vọng của hệ thống |
| :--- | :--- |
| **User không nhớ giờ sinh hoặc nơi sinh chính xác** | Cho phép lưu hồ sơ với cờ thiếu giờ sinh (`birth_time_unknown = true`). Astrology ẩn Rising/Houses và ghi chú độ lệch Moon; Tử vi hiển thị Can Chi/Ngũ hành năm sinh và gợi ý bổ sung giờ sinh sau. Unified Reading vẫn chạy trên các hệ thống đủ dữ liệu (Horoscope, Numerology, Tarot, Astrology cơ bản). |
| **Ngày sinh rơi vào tháng nhuận Âm lịch (Tử vi)** | Bộ chuyển đổi lịch phải nhận diện chính xác tháng nhuận và áp dụng quy tắc xử lý tháng nhuận đã chốt với SME (ghi chú rõ trên lá số). |
| **Họ tên chứa ký tự đặc biệt, số hoặc dấu tiếng Việt (Numerology)** | Chuẩn hóa Unicode, loại bỏ ký tự đặc biệt/số, bỏ dấu tiếng Việt theo bảng ánh xạ chuẩn (`Đ → D`, `Ă/Â → A`...) và hiển thị chuỗi tên đã chuẩn hóa cho User xác nhận trước khi tính. |
| **LLM / AI Provider timeout, quá tải hoặc trả về nội dung vi phạm Guardrail** | Retry tối đa 1–2 lần có timeout giới hạn; nếu vẫn lỗi, hiển thị thông báo thân thiện, giữ nguyên kết quả tính toán xác định từ Knowledge Base (không để màn hình trắng) và **hoàn lại credit** đã giữ trước đó. |
| **User đặt câu hỏi nhạy cảm (tự hại, bệnh lý nặng, cờ bạc/đầu tư)** | Bộ lọc Guardrail chặn luồng luận giải huyền học thông thường, trả về thông điệp đồng cảm, nêu rõ giới hạn của ASTRA và cung cấp thông tin hỗ trợ chuyên môn phù hợp (không trừ credit). |
| **Thanh toán thành công ở cổng nhưng webhook chậm/rớt mạng** | Hiển thị trạng thái `Đang xác nhận giao dịch (Pending)`, hỗ trợ cơ chế đối soát chủ động (polling/reconciliation job) với cổng thanh toán; không tạo đơn trùng nếu User bấm lại. |
| **Hai User cùng đặt một khung giờ của cùng Reader (P1.5)** | Áp dụng khóa slot tạm thời (slot lock 10–15 phút) ở mức database/transaction; người thứ hai nhận thông báo khung giờ đang được giữ và gợi ý khung giờ khác. |
| **Tranh chấp chất lượng phiên tư vấn / Reader vắng mặt (P1.5)** | User mở ticket khiếu nại trong vòng 48h sau phiên → tạm đóng băng giải ngân Escrow → Admin kiểm tra bằng chứng (log phiên/chat) → ra quyết định hoàn toàn bộ/một phần hoặc giải ngân cho Reader. |

---

## 4. Yêu cầu Phi chức năng (Non-Functional Requirements — NFR)

### 4.1. Security (Bảo mật)
- Toàn bộ giao tiếp bắt buộc sử dụng **HTTPS / TLS 1.3**; mật khẩu băm bằng thuật toán mạnh (`Argon2id` hoặc `bcrypt`).
- Bảo vệ trước OWASP Top 10 (XSS, CSRF, SQL Injection, IDOR — đặc biệt kiểm tra quyền sở hữu chặt chẽ trên hồ sơ sinh, lịch sử đọc và booking).
- Cơ chế Rate Limiting trên các endpoint xác thực, rút bài và gọi AI để chống lạm dụng/tấn công đốt token.
- Xác thực chữ ký số (HMAC/Webhook Signature) cho mọi callback từ cổng thanh toán.
- Không lưu trữ thông tin thẻ thanh toán trực tiếp trên máy chủ ASTRA (tuân thủ tiêu chuẩn PCI-DSS thông qua cổng thanh toán bên thứ 3).

### 4.2. Performance (Hiệu năng)
- **Trang tĩnh & điều hướng:** Thời gian tải trang đầu tiên (LCP) ≤ 2.5 giây trên mạng 4G di động.
- **Tính toán xác định (Deterministic Engines — Astrology, Numerology, Tử vi, Tarot):** Thời gian phản hồi API ≤ 500 ms (p95).
- **AI Self-service / Unified Reading / AI Companion:** Hỗ trợ streaming phản hồi (TTFT — Time to First Token ≤ 2.5 giây; hoàn tất phản hồi ≤ 15 giây với trạng thái loading rõ ràng).
- **Tìm kiếm Knowledge Library & Marketplace:** Phản hồi ≤ 800 ms (p95).

### 4.3. Scalability (Khả năng mở rộng)
- Kiến trúc ứng dụng không trạng thái (stateless API) cho phép mở rộng ngang (horizontal scaling) khi lưu lượng tăng đột biến (VD: dịp đầu năm mới, lễ Tết, rằm/mùng 1 — mùa cao điểm xem Tử vi/Tarot tại Việt Nam).
- Tách biệt lớp **Deterministic Calculation**, **Knowledge Base**, và **AI Orchestration** theo module độc lập để dễ nâng cấp/thay đổi mô hình LLM hoặc mở rộng thêm hệ thống huyền học mới.
- Sử dụng hàng đợi bất đồng bộ (Queue/Background Jobs) cho gửi email, đối soát thanh toán và tác vụ sinh nội dung định kỳ.

### 4.4. Availability & Reliability (Tính sẵn sàng & Tin cậy)
- Mục tiêu Uptime: **≥ 99.5%** cho giai đoạn MVP và **≥ 99.9%** khi vận hành Marketplace (Phase 1.5).
- Cơ chế sao lưu cơ sở dữ liệu tự động hàng ngày (RPO ≤ 24h cho MVP, ≤ 1h cho dữ liệu giao dịch ở Phase 1.5; RTO ≤ 4h).
- Khả năng suy giảm có kiểm soát (Graceful Degradation): Khi dịch vụ AI gặp sự cố, người dùng vẫn xem được lá số Tử vi, bản đồ sao, Thần số học, trải bài Tarot gốc và Knowledge Library bình thường.

### 4.5. Privacy & Compliance (Quyền riêng tư & Tuân thủ)
- Tuân thủ quy định bảo vệ dữ liệu cá nhân (Nghị định 13/2023/NĐ-CP tại Việt Nam và định hướng tương thích GDPR cho người dùng quốc tế).
- Mã hóa dữ liệu nhạy cảm ở trạng thái nghỉ (encryption at rest) đối với thông tin ngày giờ sinh chi tiết và nội dung nhật ký/hội thoại riêng tư.
- **Không sử dụng dữ liệu nhật ký/câu hỏi cá nhân của người dùng để huấn luyện (train) mô hình AI công khai** nếu chưa có sự đồng ý tường minh.
- Minh bạch Chính sách quyền riêng tư, Điều khoản sử dụng và Miễn trừ trách nhiệm (Disclaimer) bằng cả tiếng Việt và tiếng Anh.

### 4.6. Localization & Responsive Web (Đa ngôn ngữ & Đa thiết bị)
- Hỗ trợ chuyển đổi tức thì **Tiếng Việt (vi)** và **Tiếng Anh (en)** cho giao diện, thông báo, thư viện tri thức và ngôn ngữ trả lời AI; định dạng ngày/giờ/tiền tệ (`VND` / `USD`) tương ứng theo ngữ cảnh.
- Thiết kế Web App chuẩn **Mobile-first Responsive** hoạt động mượt mà trên Desktop (≥ 1280px), Tablet (768px–1279px) và Mobile (360px–767px), đáp ứng tiêu chuẩn tiếp cận cơ bản **WCAG 2.1 Level AA** về độ tương phản và điều hướng bàn phím.
