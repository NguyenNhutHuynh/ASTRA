# GIAI ĐOẠN 2 — TÀI LIỆU 1: PRODUCT REQUIREMENTS DOCUMENT (PRD) — ASTRA

> **Trạng thái:** Đã xác nhận & Nghiệm thu (Cập nhật: MVP & Booking ban đầu miễn phí, tính phí phát triển sau)  
> **Đầu vào:** [01-research-and-ideation.md](file:///e:/laragon/www/ASTRA/docs/01-research-and-ideation.md) (Đã xác nhận)  
> **Ngày lập:** 19/12/2026  

---

## 1. Mục tiêu, Phạm vi & Các quyết định đã khóa

### 1.1. Mục tiêu Giai đoạn 2
Chuyển hóa tầm nhìn và định hướng sản phẩm ASTRA từ Giai đoạn 1 thành bộ yêu cầu nghiệp vụ (PRD), đặc tả hệ thống (SRS), quy tắc nghiệp vụ, luồng người dùng (User Flows) và tiêu chí nghiệm thu đủ rõ ràng để triển khai Giai đoạn 3 (UI/UX Design) và Giai đoạn 4 (System Architecture).

### 1.2. Phạm vi & Ràng buộc từ Giai đoạn 1
- **Nền tảng MVP:** Web App (responsive mobile-first).
- **Thị trường & Ngôn ngữ:** Thị trường ra mắt Việt Nam (hỗ trợ cổng thanh toán nội địa + quốc tế), **song ngữ Việt – Anh (i18n)** ngay từ đầu.
- **Chiến lược phát hành phân kỳ:**
  - **MVP (Phase 1.0):** Đưa **cả 5 hệ thống huyền học ở mức cơ bản** (Tarot, Horoscope/Zodiac, Western Astrology, Numerology, Tử vi phương Đông) + **Unified Reading cơ bản** + **AI Companion** + **Knowledge Library** + **Freemium (Subscription/Credits)** + **Admin Dashboard (vận hành & quản trị tri thức)**.
  - **Phase 1.5:** Ra mắt **Reader Marketplace**, **Booking & Payment (Escrow + Hoa hồng 15%–25%)**, và tính năng quản trị Reader/Tranh chấp trên Admin Dashboard.
  - **Post-MVP (Phase 2.0+):** Đào sâu từng hệ thống huyền học (Transits/Synastry nâng cao, Tử vi Đại vận/Lưu niên chuyên sâu, trải bài Tarot nâng cao), gọi Audio/Video trực tiếp trong app, gói công cụ Expert SaaS, khóa học.
- **Nguyên tắc bất di bất dịch:**
  - Mọi phép tính và quy tắc huyền học thuộc **Deterministic Engine & Knowledge Base**; AI không được tự tạo quy tắc.
  - Nội dung mang tính **tham khảo & tự chiêm nghiệm**, không cam kết dự đoán tương lai chắc chắn.
  - Không viết code và không thiết kế UI chi tiết trong giai đoạn này.

---

## 2. Phân loại Người dùng & Vai trò Hệ thống (Actors & RBAC)

| Vai trò | Mô tả | Quyền hạn cốt lõi | Giai đoạn kích hoạt |
| :--- | :--- | :--- | :---: |
| **Guest** (Khách vãng lai) | Người dùng chưa đăng nhập. | Xem Landing Page, đổi ngôn ngữ VI/EN, xem Horoscope tổng quan theo cung, rút 1 lá Tarot trải nghiệm giới hạn, đọc bài viết Knowledge Library công khai, xem danh sách Reader (Phase 1.5). Không lưu lịch sử và không dùng Unified Reading/AI Companion. | MVP |
| **User** (Người dùng đã đăng ký) | Cá nhân có tài khoản (Free hoặc Paid — Subscription/Credits). | Tạo & quản lý **Unified Birth Profile**, sử dụng 5 hệ thống huyền học + Unified Reading + AI Companion (theo hạn mức gói), lưu lịch sử & nhật ký chiêm nghiệm, mua gói/credits. Ở Phase 1.5: đặt lịch Reader, chọn chia sẻ ngữ cảnh (Context Handoff), thanh toán, đánh giá. | MVP (Marketplace: Phase 1.5) |
| **Reader** (Chuyên gia huyền học) | Tarot Reader, Chiêm tinh gia, Chuyên gia Thần số học/Tử vi đã qua quy trình thẩm định. | Quản lý hồ sơ chuyên môn, danh mục dịch vụ & giá, lịch trống (availability), nhận/xác nhận/từ chối booking, xem bản tóm tắt hồ sơ khách hàng (chỉ khi khách cấp quyền), thực hiện phiên tư vấn, theo dõi thu nhập & yêu cầu rút tiền. | Phase 1.5 |
| **Admin** (Quản trị viên) | Đội ngũ vận hành, biên tập viên tri thức (Content/SME Reviewer) và quản trị hệ thống. | Quản lý người dùng & phân quyền; quản trị **Knowledge Library & quy trình duyệt SME**; cấu hình AI Guardrails/Prompt templates & hạn mức gói; theo dõi giao dịch/doanh thu; *(Phase 1.5)* duyệt hồ sơ Reader, xử lý tranh chấp/hoàn tiền và đối soát payout. | MVP (Marketplace Ops: Phase 1.5) |

---

## 3. Hành trình Người dùng (User Journeys)

### 3.1. Guest Journey (Khám phá → Chuyển đổi đăng ký)
1. **Tiếp cận:** Vào Landing Page từ SEO, mạng xã hội hoặc link chia sẻ → chọn ngôn ngữ VI/EN.
2. **Trải nghiệm tức thì (Zero-friction):** Xem Horoscope ngày hôm nay hoặc rút thử 1 lá Tarot nhanh (có disclaimer chiêm nghiệm).
3. **Nhận thấy giá trị mở rộng:** Hệ thống gợi ý *"Tạo hồ sơ bản mệnh để kết nối đồng thời 5 hệ thống Đông – Tây"*.
4. **Chuyển đổi:** Đăng ký tài khoản (Email/Google) → chuyển sang luồng Onboarding của **User**.

### 3.2. User Journey (AI Self-service → Retention → Monetization → Human Expert)
1. **Onboarding & Unified Birth Profile:** Nhập Họ tên, Ngày sinh (dương lịch), Giờ sinh (tùy chọn — có hướng dẫn nếu không nhớ), Nơi sinh (múi giờ/tọa độ), Giới tính (phục vụ Tử vi) và Mức độ hiểu biết (Người mới / Trung cấp / Chuyên sâu).
2. **Khám phá Dashboard:** Xem tổng quan 5 chỉ số trụ cột (Cung Mặt Trời, Đường Đời Thần số học, Bản mệnh Tử vi, Thông điệp ngày, Lối tắt rút Tarot).
3. **Sử dụng đơn hệ thống:** Trải bài Tarot, xem Natal Chart cơ bản, bảng Thần số học cơ bản, lá số Tử vi cơ bản; mỗi kết quả đều hiển thị **căn cứ tri thức gốc** và **diễn giải AI phù hợp trình độ**.
4. **Điểm đột phá — Unified Reading:** Đặt một câu hỏi/chủ đề (VD: Sự nghiệp, Tình cảm, Định hướng bản thân) → ASTRA tổng hợp tín hiệu từ 2–5 hệ thống, chỉ ra điểm giao thoa, góc nhìn bổ trợ và gợi ý câu hỏi tự chiêm nghiệm.
5. **Tương tác AI Companion:** Trao đổi tiếp về kết quả vừa xem, lưu ghi chú vào Nhật ký chiêm nghiệm (Journal).
6. **Nâng cấp (Monetization):** Khi chạm hạn mức miễn phí hoặc muốn xem báo cáo sâu/Unified Reading nâng cao → mua **Gói hội viên (Subscription)** hoặc **Gói Credits**.
7. *(Phase 1.5)* **Chuyển tiếp sang Human Expert:** Khi cần tư vấn sâu 1-1 → chọn Reader phù hợp → chọn lịch & gói dịch vụ → quyết định có chia sẻ bản tóm tắt hồ sơ/Unified Reading hay không → thanh toán (Escrow) → tham gia phiên → đánh giá & lưu ghi chú hậu phiên.

### 3.3. Reader Journey (Phase 1.5)
1. **Đăng ký & Thẩm định:** Nộp hồ sơ năng lực, chuyên môn (Tarot/Astrology/Numerology/Tử vi), cam kết **Code of Ethics** → chờ Admin xét duyệt.
2. **Thiết lập cửa hàng dịch vụ:** Cấu hình bio song ngữ (tùy chọn), gói dịch vụ, thời lượng, mức giá, lịch trống hàng tuần và thông tin nhận thanh toán.
3. **Tiếp nhận & Chuẩn bị phiên:** Nhận thông báo booking mới → xem tóm tắt hồ sơ/lá số khách hàng (nếu khách đã cấp quyền) → xác nhận lịch.
4. **Thực hiện tư vấn & Hoàn tất:** Tiến hành phiên (Chat/Async Report/Meeting link) → gửi tóm tắt/khuyến nghị chiêm nghiệm → đánh dấu hoàn tất.
5. **Đối soát & Rút tiền:** Sau thời gian bảo vệ tranh chấp (settlement window), doanh thu (đã trừ hoa hồng 15%–25%) chuyển vào số dư khả dụng → yêu cầu rút tiền.

### 3.4. Admin Journey
1. **Quản trị tri thức (SME Workflow):** Nhập/cập nhật dữ liệu tri thức song ngữ (lá bài Tarot, sao Tử vi, hành tinh Chiêm tinh, chỉ số Thần số học, nội dung Horoscope) → chuyển trạng thái `In Review` → SME/Reviewer duyệt → `Published`.
2. **Vận hành AI & Gói dịch vụ:** Theo dõi log chất lượng/tỷ lệ vi phạm guardrail của AI, quản lý gói Subscription/Credits, kiểm tra giao dịch thanh toán lỗi.
3. *(Phase 1.5)* **Quản trị Marketplace:** Duyệt/từ chối hồ sơ Reader, kiểm tra báo cáo vi phạm đạo đức, xử lý tranh chấp/hoàn tiền và duyệt lệnh chi trả (payout) cho Reader.

---

## 4. Danh sách 13 Module & Phân tầng Phát hành

| # | Module | Mô tả tóm tắt | Giai đoạn |
| :-: | :--- | :--- | :---: |
| 01 | **Authentication & User Profile** | Đăng ký/đăng nhập, quản lý Unified Birth Profile (hỗ trợ thiếu giờ sinh), tùy chọn ngôn ngữ VI/EN & trình độ diễn giải, lịch sử & nhật ký. | **MVP (1.0)** |
| 02 | **Tarot** | Bộ bài chuẩn (78 lá Rider-Waite-Smith), trải bài cơ bản (1 lá, 3 lá), chọn xuôi/ngược, tra cứu nghĩa gốc + diễn giải AI theo câu hỏi. | **MVP (1.0)** |
| 03 | **Zodiac & Horoscope** | 12 cung hoàng đạo, bản tin chiêm nghiệm ngày/tuần/tháng theo cơ sở dữ liệu chuẩn + cá nhân hóa theo hồ sơ. | **MVP (1.0)** |
| 04 | **Astrology (Chiêm tinh phương Tây)** | Tính toán Natal Chart cơ bản (Big 3: Sun, Moon, Rising + hành tinh cá nhân & 12 nhà khi có giờ sinh), diễn giải dựa trên tri thức chuẩn. | **MVP (1.0)** |
| 05 | **Numerology (Thần số học)** | Tính toán trường phái Pythagoras cơ bản (Đường Đời, Sứ Mệnh, Linh Hồn, Nhân Cách, Năm Cá Nhân) theo công thức xác định. | **MVP (1.0)** |
| 06 | **Tử vi phương Đông** | Đổi lịch Dương ↔ Âm, tính Can Chi, lập lá số cơ bản (12 cung, Mệnh – Thân, 14 Chính Tinh & nhóm Phụ Tinh cốt lõi), diễn giải mức cơ bản. | **MVP (1.0)** |
| 07 | **Unified Reading** | **Tính năng cốt lõi:** Tổng hợp đa hệ thống (2–5 hệ thống) cho một chủ đề/câu hỏi, nêu điểm giao thoa, điểm bổ trợ và trích dẫn căn cứ từng hệ thống. | **MVP (1.0)** |
| 08 | **AI Companion** | Trợ lý trò chuyện chiêm nghiệm gắn ngữ cảnh hồ sơ & lịch sử đọc gần nhất, có guardrail chống bịa quy tắc và kiểm soát hạn mức token/credit. | **MVP (1.0)** |
| 09 | **Reader Marketplace** | Danh bạ chuyên gia, bộ lọc chuyên môn/ngôn ngữ/giá/đánh giá, hồ sơ Reader xác thực, danh mục dịch vụ. | **Phase 1.5** |
| 10 | **Booking & Payment** | **MVP:** Thanh toán Subscription & Credit Packs (VN + Quốc tế). **Phase 1.5:** Đặt lịch Reader, chọn chia sẻ ngữ cảnh (Context Handoff), Escrow, hủy/hoàn tiền, hoa hồng 15%–25%. | **MVP (Billing) / Phase 1.5 (Booking)** |
| 11 | **Knowledge Library** | Thư viện tra cứu tri thức song ngữ VI/EN cho cả 5 hệ thống (Single Source of Truth cho người dùng và AI). | **MVP (1.0)** |
| 12 | **Notification** | Thông báo In-app & Email (xác thực, giao dịch, nhắc chiêm nghiệm hàng ngày; Phase 1.5 thêm nhắc lịch hẹn & cập nhật booking). | **MVP (Core) / Phase 1.5 (Booking)** |
| 13 | **Admin Dashboard** | Quản trị User, CMS Knowledge Base (luồng duyệt SME), cấu hình gói/credit & AI Guardrails; *(Phase 1.5)* duyệt Reader, tranh chấp & payout. | **MVP (Core) / Phase 1.5 (Marketplace)** |

---

## 5. Ma trận Ưu tiên Tính năng (Feature Priority Matrix — MoSCoW)

- **Must-have (M):** Bắt buộc có trong đợt phát hành mục tiêu (MVP 1.0 hoặc Phase 1.5), thiếu thì không đạt giá trị cốt lõi.
- **Should-have (S):** Quan trọng, nên có ngay sau khi các luồng Must-have ổn định trong cùng giai đoạn.
- **Could-have (C):** Tăng trải nghiệm/chuyển đổi, làm nếu còn thời gian hoặc đẩy sang Post-MVP (Phase 2.0+).

| Module | Must-have (MVP 1.0) | Should-have (MVP 1.0 / 1.5) | Could-have (Post-MVP 2.0+) |
| :--- | :--- | :--- | :--- |
| **01. Auth & Profile** | Đăng ký/đăng nhập Email & Google; Unified Birth Profile (hỗ trợ thiếu giờ sinh); Chuyển đổi VI/EN; Chọn trình độ đọc (Cơ bản/Nâng cao). | Lưu lịch sử các phiên đọc; Nhật ký chiêm nghiệm (Journal) gắn với từng phiên đọc; Quản lý nhiều hồ sơ phụ (VD: xem cho người thân — giới hạn). | Đăng nhập Apple/Passkey; Xuất báo cáo hồ sơ PDF. |
| **02. Tarot** | 78 lá chuẩn RWS (VI/EN); Trải bài 1 lá & 3 lá (Quá khứ–Hiện tại–Tương lai / Tình huống–Hành động–Góc nhìn); Luận giải từ KB + AI; Disclaimer. | Tùy chọn bật/tắt bài ngược (Reversed); Trải bài 5 lá (Tình yêu / Sự nghiệp); Lưu ghi chú cảm nhận sau khi rút. | Tự nhập bài đã rút bằng bộ bài vật lý; Trải bài Celtic Cross (10 lá); Thống kê lá bài hay gặp. |
| **03. Zodiac & Horoscope** | Xác định cung Mặt Trời; Horoscope hàng ngày (Daily) song ngữ VI/EN dựa trên dữ liệu chuẩn; Cho phép Guest xem. | Horoscope tuần/tháng; Cá nhân hóa Horoscope theo Unified Profile. | Tương hợp cung hoàng đạo nhanh; Chia sẻ thẻ thông điệp lên MXH (Social Card). |
| **04. Astrology** | Tính toán Natal Chart cơ bản bằng ephemeris (Sun, Moon, Rising — nếu có giờ sinh, 7 hành tinh chính, 12 cung hoàng đạo); Hiển thị dữ liệu gốc + diễn giải AI cơ bản. | Hiển thị 12 Nhà (Houses) & góc chiếu chính (Major Aspects: Conjunction, Square, Trine, Opposition). | Daily Transits cá nhân hóa; Synastry (so sánh 2 bản đồ sao); Solar Return. |
| **05. Numerology** | Tính toán chuẩn Pythagoras (Đường Đời, Sứ Mệnh, Linh Hồn, Nhân Cách, Năm Cá Nhân) có hỗ trợ chuẩn hóa dấu tiếng Việt; Hiển thị công thức tính + diễn giải cơ bản. | Biểu đồ ngày sinh (Birth Chart arrows), 4 Đỉnh cao cuộc đời (Pinnacles) & Thử thách. | Tháng/Ngày cá nhân; So sánh tương hợp Thần số học; Trường phái Chaldean. |
| **06. Tử vi phương Đông** | Quy đổi Dương lịch ↔ Âm lịch chính xác; Tính Can Chi & Mệnh Cục; An 12 Cung, Mệnh – Thân, 14 Chính Tinh & nhóm Phụ Tinh cốt lõi; Diễn giải tổng quan Mệnh/Thân/Cung chính. | Hiển thị Tứ Hóa (Lộc, Quyền, Khoa, Kỵ) cơ bản; Xem tổng quan Tiểu vận năm hiện tại. | Đại vận 10 năm & Lưu niên chi tiết; Lựa chọn trường phái an sao (Nam Phái / Bắc Phái); Hỏi đáp sâu từng cung. |
| **07. Unified Reading** | Tổng hợp tối thiểu 2–5 hệ thống hiện có trong hồ sơ theo chủ đề chọn trước hoặc câu hỏi người dùng; Bắt buộc hiển thị **Điểm giao thoa**, **Góc nhìn bổ trợ**, **Nguồn căn cứ từng hệ thống** và **Câu hỏi chiêm nghiệm**. | Cho phép người dùng bật/tắt từng hệ thống muốn đưa vào bài tổng hợp; Lưu & so sánh các lần Unified Reading theo thời gian. | Gợi ý tự động thời điểm nên làm lại Unified Reading; Xuất báo cáo tổng hợp PDF cao cấp. |
| **08. AI Companion** | Chat chiêm nghiệm gắn ngữ cảnh Unified Profile & kết quả đọc gần nhất; Guardrail chống bịa quy tắc & chặn nội dung rủi ro (tự hại, y tế, phán định mệnh); Đếm hạn mức Free/Paid. | Gợi ý câu hỏi tiếp theo (Follow-up prompts); Tóm tắt phiên trò chuyện lưu vào Journal. | Bộ nhớ dài hạn xuyên suốt nhiều tháng (Longitudinal Memory); Giọng đọc Audio (TTS). |
| **09. Reader Marketplace** | *(Phase 1.5 Must-have)* Danh sách Reader đã xác thực; Lọc theo hệ thống chuyên môn, ngôn ngữ, mức giá, đánh giá; Trang hồ sơ Reader & danh mục dịch vụ. | *(Phase 1.5 Should-have)* Đánh giá & nhận xét sau phiên đã hoàn tất; Gợi ý Reader phù hợp từ trang Unified Reading. | *(Phase 2.0+)* Huy hiệu xếp hạng tự động; Danh sách yêu thích; Gói quảng bá Featured Listing có gắn nhãn. |
| **10. Booking & Payment** | **MVP:** Thanh toán gói Subscription & Credit Packs (VNPay/MoMo/Chuyển khoản QR + Stripe/Thẻ quốc tế); Lịch sử hóa đơn.<br>**Phase 1.5:** Đặt khung giờ trống, chọn dịch vụ, đồng ý chia sẻ ngữ cảnh (Context Handoff), thanh toán Escrow, chính sách hủy/hoàn tiền, tính hoa hồng 15%–25%. | **MVP:** Mã giảm giá/khuyến mãi.<br>**Phase 1.5:** Đổi lịch (Reschedule); Chat bất đồng bộ / Link họp cho phiên tư vấn; Quy trình giải quyết tranh chấp. | **Phase 2.0+:** Gọi Video/Audio tích hợp trực tiếp trong app; Co-browsing lá số trong phiên; Gói đặt nhiều buổi (Bundle). |
| **11. Knowledge Library** | Danh mục tri thức song ngữ VI/EN cho cả 5 hệ thống (78 lá Tarot, 12 Cung, hành tinh/dấu hiệu cơ bản, các con số 1–9 & 11/22/33, 12 Cung & 14 Chính Tinh Tử vi); Tìm kiếm & liên kết từ kết quả luận giải. | Gắn nhãn nguồn/trường phái & trạng thái "Đã kiểm duyệt bởi SME"; Đánh dấu bài yêu thích. | Lộ trình tự học cơ bản; Từ điển đối chiếu thuật ngữ Đông – Tây. |
| **12. Notification** | **MVP:** Email xác thực, khôi phục mật khẩu, xác nhận thanh toán; In-app notification cơ bản.<br>**Phase 1.5:** Thông báo đặt lịch, xác nhận, nhắc hẹn trước phiên (24h & 1h), hoàn tất/đánh giá. | Tùy chọn bật/tắt thông báo theo kênh; Nhắc Horoscope/chiêm nghiệm hàng ngày (opt-in). | Web Push Notification; Tóm tắt chiêm nghiệm định kỳ cuối tháng. |
| **13. Admin Dashboard** | **MVP:** Quản lý User; CMS quản trị Knowledge Library kèm luồng duyệt SME (`Draft → In Review → Published`); Cấu hình gói Subscription/Credits & theo dõi giao dịch; Cấu hình AI Guardrails/Disclaimer.<br>**Phase 1.5:** Duyệt hồ sơ Reader; Quản lý Booking/Tranh chấp/Hoàn tiền; Đối soát hoa hồng & duyệt Payout. | Dashboard thống kê cơ bản (DAU/MAU, lượt gọi AI, chi phí token, doanh thu); Nhật ký kiểm toán (Audit Log) các thay đổi quan trọng. | Hệ thống A/B testing prompt AI; Tự động phát hiện hành vi lách nền tảng (anti-disintermediation alerts). |

---

## 6. User Stories & Acceptance Criteria (Tiêu biểu theo Module)

### Module 01: Authentication & User Profile
- **US-01.1:** *Là một Guest, tôi muốn đăng ký tài khoản bằng Email hoặc Google và chọn ngôn ngữ Việt/Anh để bắt đầu sử dụng ASTRA nhanh chóng.*
  - **AC:** Đăng ký thành công tạo User với vai trò `User`; mật khẩu (nếu dùng email) được mã hóa an toàn và yêu cầu xác thực email; chuyển đổi VI/EN cập nhật toàn bộ giao diện và ngôn ngữ phản hồi AI.
- **US-01.2:** *Là một User, tôi muốn nhập thông tin ngày/giờ/nơi sinh một lần duy nhất (Unified Birth Profile) và có thể bỏ qua giờ sinh nếu không nhớ để hệ thống vẫn hoạt động chính xác.*
  - **AC:** Lưu được Họ tên, Ngày sinh dương lịch, Giới tính, Nơi sinh (tọa độ + múi giờ), Giờ sinh (tùy chọn). Nếu thiếu giờ sinh, hệ thống gắn cờ `birth_time_unknown = true`, tự động ẩn/đánh dấu các yếu tố phụ thuộc giờ sinh (Rising/Houses trong Astrology, lập lá số đầy đủ trong Tử vi) và thông báo rõ giới hạn cho người dùng thay vì tính sai.

### Module 02–06: 5 Hệ thống Huyền học (MVP mức cơ bản)
- **US-02.1 (Tarot):** *Là một User, tôi muốn chọn trải bài (1 hoặc 3 lá), nhập câu hỏi chiêm nghiệm và nhận luận giải dựa trên ý nghĩa chuẩn của từng lá bài.*
  - **AC:** Hệ thống chọn bài ngẫu nhiên không trùng lặp từ bộ 78 lá; hiển thị tên lá bài, trạng thái xuôi/ngược, từ khóa gốc từ Knowledge Base, diễn giải AI gắn câu hỏi và disclaimer tham khảo.
- **US-03.1 (Horoscope):** *Là một Guest hoặc User, tôi muốn xem Horoscope hàng ngày của cung hoàng đạo của mình bằng tiếng Việt hoặc tiếng Anh.*
  - **AC:** Guest xem được Horoscope ngày cho 12 cung; User đã có ngày sinh tự động hiển thị cung tương ứng; nội dung lấy từ dữ liệu đã duyệt trong Knowledge Base.
- **US-04.1 (Astrology):** *Là một User, tôi muốn xem bản đồ sao cơ bản (Sun, Moon, Rising nếu có giờ sinh, và các hành tinh chính) để hiểu tính cách theo Chiêm tinh phương Tây.*
  - **AC:** Vị trí hành tinh được tính bằng thư viện thiên văn (ephemeris) chuẩn xác; mọi diễn giải đều trích xuất từ Knowledge Base tương ứng với cặp (Hành tinh + Cung/Nhà).
- **US-05.1 (Numerology):** *Là một User, tôi muốn xem các chỉ số Thần số học cốt lõi (Đường Đời, Sứ Mệnh, Linh Hồn, Nhân Cách, Năm Cá Nhân) kèm cách tính minh bạch.*
  - **AC:** Công thức Pythagoras được thực thi xác định (deterministic), xử lý chuẩn chữ cái tiếng Việt có dấu (chuẩn hóa sang bảng chữ cái Latin cơ sở, quy định rõ cách xử lý chữ `Y`), giữ nguyên số Master (11, 22, 33) theo cấu hình quy tắc; hiển thị công thức và ý nghĩa gốc.
- **US-06.1 (Tử vi):** *Là một User có đủ ngày giờ sinh, tôi muốn lập lá số Tử vi cơ bản (12 cung, Mệnh – Thân, 14 Chính Tinh và phụ tinh cốt lõi) và đọc phần luận giải dễ hiểu.*
  - **AC:** Quy đổi Dương lịch → Âm lịch và Can Chi chính xác (kể cả tháng nhuận); an sao đúng quy tắc của trường phái đã chọn trong Knowledge Base; nếu thiếu giờ sinh, hệ thống giải thích rõ và hướng dẫn bổ sung hoặc xem phần Ngũ hành/Can Chi năm sinh cơ bản.

### Module 07: Unified Reading (Khác biệt cốt lõi)
- **US-07.1:** *Là một User, tôi muốn đặt một câu hỏi/chủ đề và nhận bài tổng hợp đa hệ thống từ các hệ thống đang khả dụng trong hồ sơ để có góc nhìn toàn diện thay vì xem rời rạc.*
  - **AC:** Hệ thống lấy kết quả tính toán xác định từ ít nhất 2 hệ thống khả dụng (tối đa 5 hệ thống, có thể kèm 1 lần rút Tarot cho phiên đó); đầu ra bắt buộc có 4 phần rõ ràng: (1) Tóm tắt tổng hợp & Điểm giao thoa, (2) Góc nhìn bổ trợ / Khác biệt đáng lưu ý, (3) Căn cứ chi tiết dẫn nguồn từ từng hệ thống, (4) Gợi ý tự chiêm nghiệm & Disclaimer. Nếu hết lượt/credit, hiển thị thông báo nâng cấp rõ ràng trước khi gọi AI.

### Module 08: AI Companion
- **US-08.1:** *Là một User, tôi muốn trò chuyện tiếp với AI Companion về lá số hoặc bài đọc vừa xem để hiểu sâu hơn theo tình huống của mình.*
  - **AC:** AI nhận đúng ngữ cảnh hồ sơ và phiên đọc hiện tại; không tự tạo ra sao/lá bài/quy tắc mới ngoài dữ liệu đầu vào; từ chối lịch sự và đưa khuyến nghị chuyên môn phù hợp nếu người dùng hỏi về chẩn đoán y tế, pháp lý, đầu tư chắc thắng hoặc dấu hiệu khủng hoảng tâm lý/tự hại.

### Module 09 & 10: Reader Marketplace, Booking & Payment
- **US-10.1 (MVP — Billing):** *Là một User, tôi muốn mua gói Subscription hoặc Credit Pack qua cổng thanh toán nội địa hoặc thẻ quốc tế để mở khóa tính năng nâng cao.*
  - **AC:** Giao dịch được xử lý bất đồng bộ qua webhook có xác thực chữ ký (idempotent — không cộng trùng credit); cập nhật trạng thái gói ngay sau khi thanh toán thành công; gửi email biên lai.
- **US-09.1 & US-10.2 (Phase 1.5 — Marketplace & Booking):** *Là một User, tôi muốn tìm Reader uy tín, chọn lịch trống, quyết định có chia sẻ hồ sơ/Unified Reading hay không và thanh toán an toàn qua ASTRA.*
  - **AC:** Không cho phép đặt trùng khung giờ (locking); người dùng phải chủ động tick chọn cấp quyền chia sẻ ngữ cảnh (explicit consent); tiền được giữ ở trạng thái Escrow cho đến khi phiên hoàn tất và qua thời hạn khiếu nại; áp dụng đúng chính sách hủy/hoàn tiền và hoa hồng 15%–25%.

### Module 11–13: Knowledge Library, Notification & Admin Dashboard
- **US-11.1:** *Là một User hoặc Guest, tôi muốn tra cứu ý nghĩa chuẩn của lá bài Tarot, cung hoàng đạo, hành tinh, con số hoặc sao Tử vi bằng tiếng Việt/Anh.*
  - **AC:** Chỉ hiển thị các mục ở trạng thái `Published`; tìm kiếm theo từ khóa và lọc theo hệ thống hoạt động dưới 1 giây.
- **US-13.1 (Admin — SME Workflow):** *Là một Admin/SME Reviewer, tôi muốn quản lý và phê duyệt nội dung tri thức huyền học trước khi xuất bản để đảm bảo độ chuẩn xác cho cả người dùng và AI.*
  - **AC:** Mọi chỉnh sửa tri thức đều có lịch sử phiên bản (versioning); nội dung mới ở trạng thái `Draft` không được nạp vào AI/Knowledge Library cho đến khi chuyển sang `Published`.

---

## 7. Kế hoạch Xây dựng Knowledge Base & Kiểm duyệt SME (Phản hồi Q-05 / ASM-04)

Vì ASTRA xây dựng mới hoàn toàn cơ sở tri thức và phải tuân thủ **Nguyên tắc 9 (AI không tự bịa quy tắc)**, dữ liệu tri thức sẽ được xây dựng theo 3 đợt:
1. **Đợt 1 (Chuẩn hóa khung dữ liệu — Song song Giai đoạn 3 & 4):** Thiết kế cấu trúc JSON/DB cho 5 hệ thống (song ngữ VI/EN) và chọn rõ **1 trường phái chuẩn mặc định** cho mỗi hệ thống (VD: Tarot Rider-Waite-Smith; Numerology Pythagoras; Astrology Tropical + Placidus/Whole Sign; Tử vi Nam Phái phổ biến tại Việt Nam).
2. **Đợt 2 (Biên soạn & Kiểm duyệt SME — Phục vụ MVP 1.0):**
   - Tarot: 78 lá (xuôi/ngược, từ khóa, chủ đề tình cảm/sự nghiệp/chiêm nghiệm).
   - Horoscope: Khung nội dung 12 cung + quy tắc sinh bản tin ngày/tuần.
   - Numerology: Ý nghĩa số 1–9, Master 11/22/33 cho 5 chỉ số cốt lõi.
   - Astrology: 12 cung, 7 hành tinh chính + Ascendant, 12 nhà cơ bản.
   - Tử vi: 12 cung chức năng, 14 Chính Tinh theo trạng thái Miếu/Vượng/Đắc/Hãm cơ bản, nhóm Phụ Tinh cốt lõi và Ngũ hành nạp âm.
   - **Bắt buộc:** Mọi bộ dữ liệu trước khi `Published` đều có ký duyệt của SME tương ứng.
3. **Đợt 3 (Mở rộng chiều sâu — Post-MVP 2.0+):** Bổ sung cách cục Tử vi nâng cao, góc chiếu Chiêm tinh phức tạp, tổ hợp bài Tarot, Đại vận/Lưu niên và đối chiếu chéo chuyên sâu.
