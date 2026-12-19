# GIAI ĐOẠN 1: NGHIÊN CỨU VÀ XÁC ĐỊNH Ý TƯỞNG — DỰ ÁN ASTRA

> **Trạng thái:** Đã xác nhận & Nghiệm thu (Sẵn sàng cho Giai đoạn 2)  
> **Vai trò thực hiện:** Senior Product Manager, Business Analyst, Solution Architect, Tech Lead  
> **Ngày lập:** 19/12/2026  

---

## 0. Thông tin Giai đoạn

### 0.1. Mục tiêu
Xây dựng nền tảng định hướng sản phẩm, định vị thị trường, chân dung người dùng, mô hình vận hành kết hợp (AI Self-service + Human Expert), mô hình kinh doanh và khung quản trị rủi ro rõ ràng trước khi bước vào giai đoạn phân tích nghiệp vụ chi tiết.

### 0.2. Phạm vi
- **Trong phạm vi (In-scope):** Nghiên cứu thị trường, phân tích đối thủ, xác định nhóm người dùng & Personal, Product Vision, Product Positioning, Value Proposition, mô hình Hybrid AI + Human Expert, Business Model Canvas, nguồn doanh thu, SWOT, rủi ro – cơ hội, và danh sách giả định cần xác nhận.
- **Ngoài phạm vi (Out-of-scope):** Thiết kế giao diện (UI/UX, wireframe), thiết kế cơ sở dữ liệu/kiến trúc kỹ thuật chi tiết, viết mã nguồn (code).

### 0.3. Nguyên tắc sản phẩm xuyên suốt
1. **Tri thức có cơ sở (Grounded Knowledge):** Mọi phép tính lá số, bản đồ sao, con số, lá bài và quy tắc luận giải đều phải xuất phát từ cơ sở dữ liệu tri thức chuẩn hóa; AI chỉ thực hiện tổng hợp và diễn giải có kiểm soát, không tự bịa quy tắc.
2. **Định hướng chiêm nghiệm (Reflective & Ethical Framing):** Nội dung phục vụ tự nhận thức, khám phá bản thân và ra quyết định chủ động; không cam kết dự đoán tương lai chắc chắn hay cổ xúy mê tín.
3. **Phân tách rõ MVP và Post-MVP:** Mọi định hướng kinh doanh và vận hành đều được phân tầng để đảm bảo khả năng triển khai thực tế.

---

## 1. Phân tích Thị trường (Market Analysis)

### 1.1. Bối cảnh chung
Thị trường ứng dụng **Khám phá bản thân (Self-discovery), Sức khỏe tinh thần (Mental Wellness) và Huyền học số hóa (Spiritual Tech)** đang tăng trưởng mạnh nhờ ba động lực chính:
- **Nhu cầu giải tỏa bất định:** Áp lực công việc, tài chính và các mối quan hệ khiến người trẻ (Gen Z, Millennials) và nhóm trưởng thành (25–45 tuổi) tìm đến các công cụ chiêm nghiệm để hiểu bản thân và giảm lo âu.
- **Sự dịch chuyển lên môi trường số:** Người dùng ưu tiên tra cứu nhanh trên web/mobile thay vì chỉ gặp trực tiếp, đồng thời quen thuộc với mô hình trả phí số (subscription, micro-transaction, booking online).
- **Làn sóng AI tạo sinh:** AI giúp cá nhân hóa lời luận giải theo ngữ cảnh riêng của từng người, nhưng đồng thời tạo ra vấn đề mới là **thiếu độ tin cậy học thuật (AI tự bịa quy tắc/sai lá số)** và **thiếu sự đồng cảm sâu sắc của con người**.

> *Lưu ý minh bạch:* Các nhận định trong mục này mang tính phân tích định tính từ đặc thù thị trường Việt Nam và quốc tế. Các chỉ số định lượng chính xác (TAM/SAM/SOM cụ thể theo khu vực) được đưa vào danh sách giả định cần kiểm chứng nếu dự án cần cho mục tiêu gọi vốn hoặc lập kế hoạch ngân sách marketing.

### 1.2. Đặc thù từng hệ thống huyền học trong ASTRA

| Hệ thống | Đặc trưng hành vi & nhu cầu | Đối tượng phổ biến | Vai trò trong hệ sinh thái ASTRA |
| :--- | :--- | :--- | :--- |
| **Cung hoàng đạo & Horoscope** | Nhanh, dễ hiểu, tính giải trí và chia sẻ mạng xã hội cao; nhu cầu xem theo ngày/tuần/tháng. | 16–30 tuổi, người mới bắt đầu. | **Điểm chạm đầu phễu (Acquisition & Daily Retention)** — kéo người dùng quay lại hàng ngày. |
| **Tarot** | Giải đáp câu hỏi cụ thể, tức thời (tình yêu, công việc, lựa chọn); mang tính tương tác và chiêm nghiệm cảm xúc cao. | 18–35 tuổi, đặc biệt nữ giới và Gen Z/Millennials. | **Công cụ tương tác cao & cầu nối sang Human Expert** (nhu cầu đặt trải bài 1-1 rất lớn). |
| **Thần số học (Numerology)** | Rào cản nhập liệu thấp (chỉ cần Họ tên + Ngày sinh), dễ tiếp cận, đang rất phổ biến tại Việt Nam cho định hướng bản thân & nghề nghiệp. | 20–40 tuổi, người đi làm, phụ huynh. | **Công cụ lập hồ sơ nhanh & bán báo cáo chuyên sâu** (conversion tốt ở giai đoạn sớm). |
| **Chiêm tinh học phương Tây (Astrology)** | Độ sâu tâm lý cao (Natal Chart, Transit, Synastry); yêu cầu ngày/giờ/nơi sinh chính xác. | 20–35 tuổi, người thích khám phá tâm lý chuyên sâu. | **Trụ cột phân tích tính cách & tương hợp** theo hệ phương Tây. |
| **Tử vi phương Đông** | Giá trị văn hóa sâu sắc tại Việt Nam & Đông Á; độ tin tưởng cao với quyết định lớn; hệ thống kiến thức phức tạp, khó tự đọc. | 25–50+ tuổi, người đi làm, kinh doanh. | **Trụ cột chiều sâu bản địa & động lực doanh thu cao** cho cả AI luận giải có cấu trúc lẫn tư vấn chuyên gia 1-1. |

### 1.3. Cơ hội từ khoảng trống thị trường
- Người dùng hiện nay thường phải dùng **nhiều công cụ rời rạc** (một web lập lá số Tử vi, một app xem bản đồ sao, một web tra Thần số học, rồi lên TikTok/Facebook tìm Tarot reader) và tự chắp nối các kết quả đôi khi mâu thuẫn nhau.
- Chưa có nhiều nền tảng đóng vai trò **trung tâm hợp nhất Đông – Tây**, vừa chuẩn xác về thuật toán/tri thức nền, vừa có AI tổng hợp góc nhìn đa chiều, lại kết nối liền mạch với chuyên gia thật khi người dùng cần đào sâu.

---

## 2. Phân tích Đối thủ Cạnh tranh (Competitor Analysis)

### 2.1. Phân loại đối thủ

1. **Nhóm 1 — Ứng dụng Chiêm tinh & Tarot quốc tế:** *Co-Star, The Pattern, Nebula, Sanctuary, Labyrinthos.*
   - *Điểm mạnh:* UX hiện đại, cá nhân hóa tốt, độ phủ thương hiệu lớn; một số (Sanctuary, Nebula) đã kết hợp live advisor.
   - *Điểm yếu:* Thuần phương Tây (không có Tử vi phương Đông), ít bản địa hóa văn hóa Việt Nam, chủ yếu đơn hệ thống hoặc rời rạc giữa các tính năng.
2. **Nhóm 2 — Nền tảng Tử vi & Thần số học nội địa (Việt Nam):** Các website lập lá số Tử vi truyền thống, các trang tra cứu Thần số học tự động, ứng dụng Lịch Vạn Niên.
   - *Điểm mạnh:* Có sẵn tập người dùng bản địa lớn, thuật toán an sao Tử vi quen thuộc, SEO mạnh.
   - *Điểm yếu:* Giao diện cũ, nội dung luận giải dạng văn bản tĩnh (template cứng, ghép câu máy móc), thiếu cá nhân hóa theo ngữ cảnh câu hỏi, không kết hợp với Chiêm tinh/Tarot, chưa có trải nghiệm Marketplace chuyên nghiệp.
3. **Nhóm 3 — Thị trường tư vấn cá nhân phi tập trung & Marketplace quốc tế:** Reader hoạt động tự do trên *TikTok Live, Facebook Group, Instagram, Zalo*; quốc tế có *Keen, Kasamba, Purple Garden*.
   - *Điểm mạnh:* Yếu tố con người cao, đồng cảm tốt, linh hoạt.
   - *Điểm yếu:* Chất lượng chuyên gia không đồng đều, thiếu cơ chế thẩm định minh bạch, rủi ro lừa đảo/mê tín, quy trình đặt lịch – thanh toán thủ công, không có công cụ lưu trữ hồ sơ/lá số dùng chung.
4. **Nhóm 4 — Chatbot AI tổng quát:** *ChatGPT, Gemini, Claude.*
   - *Điểm mạnh:* Tiện lợi, miễn phí hoặc chi phí thấp, diễn đạt mượt mà.
   - *Điểm yếu:* **Thường xuyên tính sai lá số Tử vi / vị trí hành tinh / phép tính Thần số học**, dễ bịa đặt quy tắc (hallucination), không có giao diện chuyên biệt cho trải bài hay bản đồ sao, không kết nối được với chuyên gia thật.

### 2.2. Bảng so sánh tổng quan

| Tiêu chí | App Quốc tế (Co-Star, Nebula...) | Web Tử vi / Thần số học VN | Reader tự do (TikTok/FB) | AI Tổng quát (ChatGPT...) | **ASTRA (Mục tiêu)** |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Đa hệ thống Đông – Tây | Không (Thuần Tây) | Đơn lẻ | Tùy cá nhân | Không chuẩn hóa | **Có (5 hệ thống hợp nhất)** |
| Tổng hợp đa góc nhìn (Synthesis) | Thấp | Không | Rất hiếm | Tự phát, thiếu căn cứ | **Cốt lõi (Multi-System Synthesis)** |
| Độ chuẩn xác quy tắc & tính toán | Cao (phương Tây) | Cao (đơn hệ) | Phụ thuộc năng lực | Thấp (dễ sai/bịa) | **Cao (Rule Engine + Knowledge Base)** |
| Cá nhân hóa bằng AI | Trung bình – Cao | Thấp (Template tĩnh) | Không | Cao (nhưng thiếu dữ liệu chuẩn) | **Cao & có kiểm soát** |
| Kết nối Human Expert | Một số ít | Hầu như không | Có (nhưng rời rạc) | Không | **Tích hợp liền mạch kèm ngữ cảnh** |
| Định hướng chiêm nghiệm, minh bạch | Trung bình – Cao | Thấp – Trung bình | Rất phân hóa | Trung bình | **Chuẩn hóa & nhất quán** |

---

## 3. Chân dung Người dùng Mục tiêu (User Personas)

ASTRA vận hành theo mô hình nền tảng hai phía (Two-sided Platform), gồm **3 nhóm người dùng cuối (Demand Side)** và **1 nhóm chuyên gia (Supply Side)**.

### Persona 1: Người mới tò mò — *"Minh Anh" (The Curious Explorer)*
- **Nhân khẩu học:** 18–24 tuổi, sinh viên hoặc mới đi làm, sống tại đô thị, sử dụng smartphone thường xuyên.
- **Mức độ hiểu biết:** Cơ bản (biết cung hoàng đạo, từng xem Tarot trên TikTok hoặc tra Thần số học miễn phí).
- **Nhu cầu:** Giải trí lành mạnh, khám phá tính cách bản thân, xem thông điệp ngày mới, đặt câu hỏi nhanh về tình cảm/học tập/công việc.
- **Nỗi đau (Pain points):** Các tài liệu Tử vi/Chiêm tinh quá khó hiểu, nhiều thuật ngữ Hán Việt hoặc thiên văn; ngại bỏ số tiền lớn ngay từ đầu.
- **Kỳ vọng ở ASTRA:** Giao diện thân thiện, kết quả dễ đọc, có thể trải nghiệm miễn phí hàng ngày và chia sẻ với bạn bè.

### Persona 2: Người tìm kiếm sự thấu hiểu & định hướng — *"Hoàng Nam" (The Self-Reflective Seeker)*
- **Nhân khẩu học:** 25–38 tuổi, nhân sự văn phòng / quản lý cấp trung / chủ kinh doanh nhỏ, có thu nhập ổn định.
- **Mức độ hiểu biết:** Trung cấp (đã từng xem Tử vi, Thần số học hoặc Tarot; tin vào giá trị tham khảo nhưng không mê tín).
- **Nhu cầu:** Đứng trước các quyết định quan trọng (chuyển việc, khởi nghiệp, kết hôn, định hướng dài hạn); muốn đối chiếu nhiều hệ thống để có góc nhìn khách quan, toàn diện; sẵn sàng trả phí cho báo cáo sâu hoặc đặt lịch chuyên gia uy tín.
- **Nỗi đau (Pain points):** Xem mỗi nơi một kiểu, kết quả mâu thuẫn không biết tổng hợp thế nào; khó tìm Reader/Thầy Tử vi uy tín, minh bạch giá và không "hù dọa" tâm linh.
- **Kỳ vọng ở ASTRA:** Luận giải tổng hợp đa hệ thống rõ ràng, logic; đặt lịch chuyên gia đáng tin cậy, bảo mật thông tin cá nhân.

### Persona 3: Người có kiến thức chuyên sâu — *"Thu Hà" (The Esoteric Enthusiast)*
- **Nhân khẩu học:** 24–45 tuổi, người tự học hoặc nghiên cứu nghiêm túc về Chiêm tinh, Tarot, Tử vi hoặc Thần số học.
- **Mức độ hiểu biết:** Nâng cao.
- **Nhu cầu:** Công cụ lập lá số/bản đồ sao chính xác, tra cứu được cơ sở tri thức gốc (sao nào, góc chiếu nào, lá bài nào dẫn đến nhận định đó), lưu trữ nhật ký chiêm nghiệm (journaling) và so sánh nhiều hệ thống cùng lúc.
- **Nỗi đau (Pain points):** Các app đại chúng quá sơ sài, che giấu cơ sở tính toán; AI thông thường hay nói chung chung hoặc bịa kiến thức sai căn bản.
- **Kỳ vọng ở ASTRA:** Minh bạch căn cứ luận giải, dữ liệu chuẩn học thuật, hỗ trợ đối chiếu chéo giữa các trường phái.

### Persona 4: Reader / Chuyên gia huyền học — *"Lan Phương" (The Human Expert — Supply Side)*
- **Nhân khẩu học:** 24–50 tuổi, Tarot Reader, Chiêm tinh gia, Chuyên gia Thần số học hoặc Tử vi hoạt động bán thời gian hoặc toàn thời gian.
- **Nhu cầu:** Có nguồn khách hàng ổn định và đúng tệp, công cụ quản lý lịch hẹn – thanh toán tự động, xây dựng hồ sơ uy tín chuyên nghiệp, giảm thời gian hỏi lại thông tin nền của khách.
- **Nỗi đau (Pain points):** Phụ thuộc thuật toán mạng xã hội để tìm khách; mất thời gian chốt lịch/nhắc hẹn/thu tiền thủ công; hay bị khách hủy ngang; khó cạnh tranh với các kênh "câu view giật gân".
- **Kỳ vọng ở ASTRA:** Marketplace minh bạch, công cụ hỗ trợ chuẩn bị phiên tư vấn (xem trước hồ sơ/lá số khách đồng ý chia sẻ), chính sách chia sẻ doanh thu công bằng.

---

## 4. Product Vision (Tầm nhìn Sản phẩm)

### 4.1. Vision Statement
> **Trở thành nền tảng khám phá bản thân và chiêm nghiệm cuộc sống hàng đầu kết hợp tinh hoa huyền học Đông – Tây, nơi tri thức chuẩn hóa, trí tuệ nhân tạo có kiểm soát và chuyên gia con người cùng đồng hành giúp mỗi cá nhân thấu hiểu chính mình và đưa ra lựa chọn sáng suốt hơn.**

### 4.2. Mission Statement
- Hệ thống hóa tri thức từ 5 trường phái huyền học (Tarot, Horoscope, Chiêm tinh phương Tây, Thần số học, Tử vi phương Đông) thành trải nghiệm dễ tiếp cận cho mọi trình độ.
- Mang lại góc nhìn tổng hợp đa chiều, nhất quán và mang tính xây dựng, thay thế sự rời rạc và mê tín bằng sự tự chiêm nghiệm có cơ sở.

---

## 5. Product Positioning, Giá trị Cốt lõi & USP

### 5.1. Product Positioning Statement
- **Dành cho:** Những người đang tìm kiếm sự thấu hiểu bản thân và góc nhìn tham khảo trước các quyết định cuộc sống (từ người mới tò mò đến người nghiên cứu chuyên sâu),
- **Những người:** Muốn khám phá bản thân qua huyền học nhưng gặp khó khăn vì các công cụ hiện tại rời rạc, khó hiểu, thiếu căn cứ chuẩn xác hoặc mang màu sắc mê tín,
- **ASTRA là:** Một nền tảng khám phá bản thân & chiêm nghiệm đa hệ thống (Multi-System Self-Discovery Platform),
- **Mang lại:** Góc nhìn tổng hợp từ 5 hệ thống huyền học Đông – Tây trên một hồ sơ duy nhất, kết hợp mượt mà giữa AI luận giải dựa trên tri thức chuẩn hóa và Marketplace chuyên gia thực tế,
- **Khác biệt với:** Các ứng dụng đơn lẻ (như Co-Star, web Tử vi truyền thống), AI tổng quát dễ bịa đặt, hay kênh xem tự phát trên mạng xã hội,
- **Sản phẩm của chúng tôi:** Không phán đoán định mệnh tuyệt đối, mà kết nối tri thức chuẩn xác + AI cá nhân hóa + chuyên gia được thẩm định để tạo ra hành trình chiêm nghiệm sâu sắc, đáng tin cậy và thực tiễn.

### 5.2. Điểm khác biệt cốt lõi (Key Differentiators)
1. **Hợp nhất đa hệ thống Đông – Tây (Multi-System Synthesis):** Một lần nhập thông tin sinh (Unified Profile) → khai mở đồng thời Tử vi, Chiêm tinh phương Tây, Thần số học, Horoscope và kết hợp với trải bài Tarot để chỉ ra **điểm giao thoa (convergence)** và **góc nhìn bổ trợ** thay vì các bài đọc rời rạc.
2. **Kiến trúc Tri thức Chuẩn hóa (Grounded Knowledge, Zero Rule Hallucination):** Tách biệt hoàn toàn **Deterministic Calculation & Knowledge Base** (tính toán lá số, bản đồ sao, chỉ số, ý nghĩa chuẩn) với **AI Synthesis Layer** (diễn đạt, kết nối đa hệ thống theo ngữ cảnh người dùng).
3. **Trải nghiệm Lai liền mạch (Seamless AI ↔ Human Expert):** Người dùng có thể bắt đầu miễn phí/tự phục vụ với AI, và khi cần đào sâu tâm lý hoặc tình huống phức tạp, chuyển thẳng sang đặt lịch Reader/Chuyên gia kèm toàn bộ ngữ cảnh (lá số, câu hỏi, trải bài) nếu người dùng cho phép.
4. **Chuẩn mực đạo đức & chiêm nghiệm (Ethical & Reflective Standard):** Ngôn ngữ trung lập, trao quyền tự chủ (empowerment), luôn kèm khuyến nghị mang tính tham khảo và tự chiêm nghiệm.

### 5.3. Giá trị cốt lõi (Core Values)
- **Chuẩn xác & Minh bạch (Grounded & Transparent):** Mọi luận giải đều truy vết được cơ sở học thuật.
- **Tổng hợp & Sâu sắc (Holistic & Synthesized):** Kết nối đa hệ thống thay vì nhìn phiến diện.
- **Nhân văn & Chữa lành (Empathetic & Reflective):** Tôn trọng tự do ý chí, không gieo rắc sợ hãi.
- **An toàn & Riêng tư (Private & Trusted):** Bảo vệ dữ liệu ngày giờ sinh và tâm sự cá nhân ở mức cao.

### 5.4. Unique Selling Proposition (USP)
> **"Một hồ sơ – Năm hệ thống Đông Tây – Một góc nhìn tổng hợp: Tự chiêm nghiệm chuẩn xác cùng AI có cơ sở tri thức, và kết nối liền mạch với chuyên gia thật bất cứ khi nào bạn cần."**

---

## 6. Value Proposition (Đề xuất Giá trị)

### 6.1. Dành cho Người dùng cuối (End-Users)
- **Jobs-to-be-done:** Hiểu rõ điểm mạnh/điểm yếu bản thân; tìm góc nhìn tham khảo khi đối mặt với bước ngoặt sự nghiệp, tình cảm, tài chính; duy trì thói quen tự chiêm nghiệm hàng ngày.
- **Pain Relievers (Giải quyết nỗi đau):**
  - Không cần nhập lại thông tin ở 4–5 công cụ khác nhau.
  - Xóa bỏ sự hoang mang khi mỗi hệ thống nói một kiểu nhờ lớp tổng hợp (Synthesis).
  - Loại bỏ nỗi lo bị AI "bịa kiến thức" hoặc bị lừa đảo/dọa nạt bởi dịch vụ tâm linh thiếu kiểm chứng.
  - Phù hợp mọi cấp độ: có chế độ diễn giải dễ hiểu cho người mới và chế độ hiển thị căn cứ học thuật cho người chuyên sâu.
- **Gain Creators (Tạo giá trị gia tăng):**
  - Trải nghiệm cá nhân hóa liên tục theo dòng thời gian (lưu lịch sử trải bài, chu kỳ vận hạn, nhật ký chiêm nghiệm).
  - Linh hoạt lựa chọn ngân sách: từ miễn phí/AI chi phí thấp đến tư vấn 1-1 cao cấp với chuyên gia.

### 6.2. Dành cho Reader / Chuyên gia (Human Experts)
- **Jobs-to-be-done:** Tìm kiếm khách hàng có nhu cầu thực; cung cấp dịch vụ tư vấn chuyên nghiệp; xây dựng thương hiệu cá nhân bền vững.
- **Pain Relievers:**
  - Tự động hóa đặt lịch, nhắc lịch, thanh toán và chính sách hủy/đổi.
  - Giảm thời gian chuẩn bị nhờ hồ sơ/lá số/bản đồ sao của khách đã được hệ thống tính sẵn chính xác.
  - Không cần tự chạy quảng cáo hay phụ thuộc hoàn toàn vào thuật toán mạng xã hội.
- **Gain Creators:**
  - Tiếp cận nguồn khách hàng chất lượng cao đã được "làm ấm" từ luồng AI Self-service.
  - Hệ thống đánh giá, huy hiệu xác thực và quản lý danh mục dịch vụ giúp nâng cao uy tín và thu nhập.

---

## 7. Mô hình AI Self-service kết hợp Human Expert

### 7.1. Nguyên tắc phân vai 3 lớp

| Lớp hệ thống | Vai trò chính | Giới hạn trách nhiệm |
| :--- | :--- | :--- |
| **Lớp 1: Deterministic Engine & Knowledge Base** | Tính toán lá số Tử vi, bản đồ sao, chỉ số Thần số học, cấu trúc trải bài Tarot; lưu trữ quy tắc & ý nghĩa chuẩn. | Nguồn chân lý duy nhất (Single Source of Truth) về dữ liệu và quy tắc huyền học. |
| **Lớp 2: AI Self-service Layer** | Diễn giải dữ liệu từ Lớp 1 thành ngôn ngữ tự nhiên, cá nhân hóa theo trình độ người dùng, tổng hợp điểm chung/khác biệt giữa nhiều hệ thống, gợi ý câu hỏi chiêm nghiệm. | **Không tự tạo quy tắc huyền học mới**; không thay thế trị liệu tâm lý/y tế; không khẳng định tương lai tuyệt đối. |
| **Lớp 3: Human Expert (Marketplace)** | Tư vấn 1-1 cho tình huống phức tạp, nhạy cảm; lắng nghe đồng cảm; đào sâu đa tầng và đồng hành trực tiếp với người dùng. | Tuân thủ bộ quy tắc ứng xử (Code of Ethics) của ASTRA; không lợi dụng mê tín hay trục lợi ngoài nền tảng. |

### 7.2. Hành trình chuyển đổi liền mạch (AI-to-Human Funnel)
1. **Onboarding & Unified Profile:** Người dùng nhập thông tin cơ bản (ngày/giờ/nơi sinh, họ tên) → hệ thống khởi tạo Hồ sơ đa hệ thống.
2. **Daily & Instant AI Self-service:** Người dùng trải nghiệm Horoscope, rút bài Tarot nhanh, xem tổng quan Thần số học/Chiêm tinh/Tử vi với AI.
3. **Cross-System Synthesis (Điểm tạo khác biệt):** Khi người dùng đặt một câu hỏi lớn (VD: *"Có nên đổi hướng sự nghiệp trong năm nay?"*), AI tổng hợp tín hiệu từ nhiều hệ thống có sẵn của người dùng kèm căn cứ minh bạch.
4. **Contextual Escalation to Human Expert:** Nếu câu hỏi phức tạp hoặc người dùng muốn trao đổi sâu hơn, hệ thống gợi ý các Reader/Chuyên gia phù hợp theo đúng chuyên môn (VD: chuyên sâu Tử vi + Tarot sự nghiệp).
5. **Context Handoff (Có sự đồng ý của người dùng):** Người dùng chọn chia sẻ bản tóm tắt hồ sơ/lá số/trải bài cho chuyên gia trước buổi hẹn → buổi tư vấn đi thẳng vào trọng tâm.
6. **Post-Session Reflection:** Lưu ghi chú sau phiên tư vấn vào nhật ký cá nhân trên ASTRA → tăng gắn kết dài hạn (retention).

### 7.3. Phân tách phạm vi MVP vs Post-MVP cho mô hình Hybrid
- **MVP (Giai đoạn ra mắt ban đầu):**
  - AI Self-service với Knowledge Base chuẩn hóa cho nhóm tính năng cốt lõi (sẽ chốt danh sách hệ thống ưu tiên cụ thể ở Giai đoạn 2).
  - Marketplace phiên bản tinh gọn: hồ sơ chuyên gia được tuyển chọn thủ công (curated onboarding), đặt lịch & thanh toán tập trung, hình thức tư vấn cơ bản (chat / báo cáo bất đồng bộ hoặc link họp tích hợp đơn giản).
- **Post-MVP (Mở rộng sau khi chứng minh Product-Market Fit):**
  - Tổng hợp chéo nâng cao đủ cả 5 hệ thống kèm bộ nhớ hành trình dài hạn.
  - Tích hợp Audio/Video Call ngay trong nền tảng, chia sẻ lá số tương tác trực tiếp trong phiên (live co-browsing).
  - Gói đồng hành dài hạn (mentorship/coaching), tính năng xem tương hợp đôi (Synastry/Compatibility), cộng đồng & khóa học.

---

## 8. Business Model Canvas (BMC) & Mô hình Doanh thu

### 8.1. Business Model Canvas

| Khối BMC | Nội dung chi tiết cho ASTRA |
| :--- | :--- |
| **1. Customer Segments** | • *End-Users:* Người mới tò mò (18–24), Người tìm định hướng/tự chiêm nghiệm (25–38), Người nghiên cứu chuyên sâu.<br>• *Supply Side:* Tarot Readers, Chiêm tinh gia, Chuyên gia Thần số học & Tử vi có uy tín. |
| **2. Value Propositions** | • *End-Users:* Một hồ sơ kết nối 5 hệ thống Đông – Tây; AI luận giải chuẩn tri thức, không bịa đặt; chuyển tiếp mượt sang chuyên gia thẩm định; định hướng chiêm nghiệm lành mạnh.<br>• *Experts:* Nguồn khách chất lượng, công cụ tính lá số/quản lý lịch – thanh toán tự động, xây dựng thương hiệu uy tín. |
| **3. Channels** | • Web App / Mobile App (tối ưu trải nghiệm đa nền tảng).<br>• Content Marketing & SEO (kiến thức huyền học chuẩn hóa, công cụ tra cứu miễn phí).<br>• Social Media (TikTok, Instagram, Threads, YouTube) & Cộng đồng chiêm nghiệm.<br>• Kênh kéo người dùng chéo từ chính cộng đồng của các Reader/Chuyên gia đối tác. |
| **4. Customer Relationships** | • *AI Self-service:* Cá nhân hóa tự động, nhắc nhở chiêm nghiệm định kỳ, nhật ký cá nhân.<br>• *Marketplace:* Cơ chế đánh giá minh bạch, bảo vệ thanh toán (escrow), hỗ trợ xử lý tranh chấp.<br>• *Experts:* Chương trình đối tác, hỗ trợ vận hành & kiểm duyệt chất lượng định kỳ. |
| **5. Revenue Streams** | • Freemium → Subscription (Gói hội viên định kỳ).<br>• Pay-per-use / Credit packs (Báo cáo chuyên sâu, lượt tổng hợp đa hệ thống).<br>• Marketplace Commission (% hoa hồng trên mỗi phiên đặt lịch chuyên gia).<br>• *(Post-MVP)* Expert SaaS / Gói quảng bá hồ sơ, khóa học/nội dung học thuật. |
| **6. Key Resources** | • Cơ sở dữ liệu tri thức huyền học chuẩn hóa (5 hệ thống) & Rule Engine.<br>• Kiến trúc AI Synthesis & Prompt/RAG có kiểm soát.<br>• Mạng lưới Reader/Chuyên gia đã qua thẩm định.<br>• Thương hiệu định vị hiện đại, chuẩn mực đạo đức. |
| **7. Key Activities** | • Xây dựng, kiểm chứng và cập nhật tri thức huyền học & thuật toán tính toán.<br>• Phát triển nền tảng kỹ thuật, tối ưu chất lượng và chi phí AI.<br>• Tuyển chọn, đào tạo chuẩn mực ứng xử và giữ chân chuyên gia.<br>• Quản trị rủi ro nội dung, pháp lý và bảo mật dữ liệu. |
| **8. Key Partnerships** | • Các chuyên gia đầu ngành / cố vấn học thuật (Tử vi, Chiêm tinh, Tarot, Thần số học) để kiểm chứng tri thức.<br>• Nhà cung cấp hạ tầng Cloud & LLM API.<br>• Cổng thanh toán nội địa & quốc tế.<br>• KOLs/Creators lĩnh vực wellness, tâm lý, chiêm nghiệm. |
| **9. Cost Structure** | • Chi phí phát triển & vận hành hệ thống (Engineering, Cloud, Database).<br>• Chi phí biến đổi theo lượt dùng AI (LLM Token/API cost).<br>• Chi phí xây dựng & kiểm duyệt nội dung tri thức huyền học.<br>• Chi phí thu hút người dùng (CAC) & tuyển chọn chuyên gia.<br>• Chi phí cổng thanh toán, pháp lý và chăm sóc khách hàng. |

### 8.2. Cơ cấu Nguồn doanh thu (Phân tách MVP vs Post-MVP)

| Nguồn doanh thu | Cơ chế | Giai đoạn áp dụng | Mục tiêu tài chính |
| :--- | :--- | :---: | :--- |
| **1. Gói hội viên (Subscription)** | Trả phí tháng/năm để mở khóa AI luận giải sâu, tổng hợp đa hệ thống, lưu lịch sử không giới hạn. | **MVP** | Tạo doanh thu định kỳ ổn định (MRR/ARR). |
| **2. Gói lượt / Báo cáo lẻ (Pay-per-use / Credits)** | Mua credit hoặc báo cáo chuyên sâu một lần (VD: Vận hạn năm, Tổng hợp Đông–Tây, Tương hợp). | **MVP** | Giảm rào cản chi trả cho người chưa muốn đăng ký gói tháng. |
| **3. Hoa hồng Marketplace (Take-rate)** | Thu % phí nền tảng trên mỗi phiên tư vấn thành công giữa User và Expert (dự kiến tham khảo 15%–25%, cần xác nhận). | **MVP / Giai đoạn đầu mở Marketplace** | Tăng giá trị đơn hàng trung bình (AOV) & mở rộng doanh thu theo quy mô giao dịch (GMV). |
| **4. Gói công cụ & hiển thị cho Chuyên gia** | Phí tính năng quản lý nâng cao hoặc vị trí nổi bật có gắn nhãn minh bạch. | **Post-MVP** | Tối ưu doanh thu phía cung (Supply-side monetization). |
| **5. Nội dung học thuật & Sản phẩm bổ trợ** | Khóa học nhập môn, e-book, bộ công cụ cho người học chuyên sâu. | **Post-MVP** | Mở rộng LTV của nhóm Persona 3 (Enthusiast). |

---

## 9. Phân tích SWOT, Rủi ro & Cơ hội Phát triển

### 9.1. Ma trận SWOT

| **Strengths (Điểm mạnh)** | **Weaknesses (Điểm yếu)** |
| :--- | :--- |
| • Khác biệt rõ rệt với khả năng **hợp nhất 5 hệ thống Đông – Tây**.<br>• Tri thức chuẩn hóa giúp kiểm soát chất lượng AI, tránh bịa đặt.<br>• Mô hình Hybrid AI + Human Expert phục vụ trọn vẹn từ nhu cầu cơ bản đến chuyên sâu.<br>• Định vị hiện đại, nhân văn, tránh hình ảnh mê tín cũ kỹ. | • Phạm vi nghiệp vụ rộng (5 hệ thống + AI + Marketplace) dễ gây quá tải nếu không cắt gọt MVP chặt chẽ.<br>• Phụ thuộc vào chất lượng tri thức đầu vào (cần cố vấn học thuật uy tín).<br>• Bài toán "con gà – quả trứng" (cân bằng cung – cầu) khi xây dựng Marketplace.<br>• Chi phí biến đổi từ LLM API nếu người dùng miễn phí khai thác nhiều. |
| **Opportunities (Cơ hội)** | **Threats (Thách thức)** |
| • Nhu cầu khám phá bản thân & sức khỏe tinh thần tăng mạnh ở giới trẻ và người đi làm.<br>• Khoảng trống lớn giữa app phương Tây (thiếu Tử vi) và web nội địa (thiếu UX/AI hiện đại).<br>• Khả năng mở rộng ra thị trường Đông Nam Á / cộng đồng gốc Á toàn cầu nhờ trục Đông – Tây.<br>• Công nghệ AI ngày càng mạnh và chi phí token có xu hướng giảm dần. | • Rủi ro kiểm duyệt nội dung/pháp lý liên quan đến "mê tín dị đoan" hoặc chính sách App Store/Google Play.<br>• Cạnh tranh từ AI tổng quát miễn phí (ChatGPT, Gemini) và các app nước ngoài có ngân sách lớn.<br>• Hiện tượng lách nền tảng (User và Reader trao đổi trực tiếp ngoài ASTRA sau lần đầu).<br>• Rủi ro uy tín nếu một chuyên gia trên sàn có hành vi tư vấn thiếu chuẩn mực. |

### 9.2. Phân tích Rủi ro trọng yếu & Hướng giảm thiểu

| Nhóm rủi ro | Mức độ | Tác động | Hướng giảm thiểu định hướng |
| :--- | :---: | :--- | :--- |
| **1. Pháp lý & Chính sách nền tảng** (mê tín dị đoan, thanh toán, App Store) | Cao | Bị từ chối phát hành hoặc xử phạt nội dung. | Định vị rõ ràng là nền tảng **khám phá bản thân & tham khảo chiêm nghiệm**; bắt buộc disclaimer; kiểm duyệt chặt ngôn từ cấm (không cam kết tương lai, không chữa bệnh, không bán vật phẩm tâm linh mê tín). |
| **2. Độ chính xác học thuật & AI Hallucination** | Cao | Mất niềm tin với nhóm người dùng trung cấp/chuyên sâu. | Xây dựng Rule Engine độc lập cho tính toán; dùng RAG/Structured Prompting ràng buộc AI chỉ diễn giải dựa trên output từ Knowledge Base; có quy trình kiểm chứng cùng cố vấn chuyên môn. |
| **3. Chất lượng chuyên gia & Lách nền tảng (Disintermediation)** | Cao | Ảnh hưởng thương hiệu và thất thoát doanh thu Marketplace. | Tuyển chọn & xác thực Reader đầu vào; áp dụng Code of Ethics & cơ chế đánh giá; giữ chân giao dịch trên sàn bằng giá trị thực (bảo vệ thanh toán, công cụ lá số dùng chung, lưu nhật ký phiên, ưu đãi khách quay lại). |
| **4. Phình phạm vi MVP (Scope Creep)** | Cao | Chậm ra mắt, đội chi phí phát triển. | Phân kỳ phát hành rõ ràng: không xây toàn bộ 5 hệ thống + full Marketplace ở mức phức tạp nhất trong bản đầu tiên; chốt danh sách MVP ở Giai đoạn 2. |
| **5. Bảo mật dữ liệu cá nhân nhạy cảm** | Trung bình – Cao | Rò rỉ thông tin sinh, tâm sự riêng tư gây khủng hoảng niềm tin. | Thiết kế nguyên tắc Privacy-by-Design, mã hóa dữ liệu nhạy cảm, cơ chế xin phép tường minh (explicit consent) trước khi chia sẻ hồ sơ cho Human Expert. |
| **6. Biên lợi nhuận do chi phí AI** | Trung bình | Lỗ trên nhóm người dùng miễn phí hoặc dùng quá mức. | Áp dụng hạn mức (rate limit/credit), cache kết quả tĩnh từ Knowledge Base, phân tầng model AI theo độ phức tạp tác vụ. |

### 9.3. Cơ hội phát triển dài hạn
- **Mở rộng địa lý:** Bắt đầu tại thị trường Việt Nam (nơi cả 5 hệ thống đều có sức hút mạnh), sau đó mở rộng sang cộng đồng người Việt toàn cầu và thị trường Đông Á/Đông Nam Á (nơi có giao thoa văn hóa Đông – Tây tương đồng).
- **Cá nhân hóa dài hạn (Longitudinal Reflection):** Biến ASTRA từ công cụ tra cứu nhất thời thành "người bạn đồng hành chiêm nghiệm" lưu giữ hành trình phát triển cá nhân qua nhiều năm.
- **Chuẩn hóa thị trường Reader:** Xây dựng tiêu chuẩn nghề nghiệp minh bạch cho cộng đồng Reader/Chuyên gia tại Việt Nam.

---

## 10. Hạng mục Bàn giao Giai đoạn 1

### 10.1. Danh sách các quyết định đã thống nhất (Locked Decisions)
1. **Phạm vi 5 hệ thống huyền học đích:** Tarot, Cung hoàng đạo & Horoscope, Chiêm tinh học phương Tây, Thần số học, Tử vi phương Đông.
2. **Chiến lược MVP cho 5 hệ thống (`Q-03`, `ASM-03`):** Đưa **cả 5 hệ thống vào MVP ở mức cơ bản** (đảm bảo tính toán chuẩn xác, tri thức có cơ sở và khả năng tổng hợp đa hệ thống cơ bản), sau đó sẽ đào sâu dần từng hệ thống ở các giai đoạn tiếp theo.
3. **Điểm khác biệt cốt lõi:** Tổng hợp đa hệ thống (Multi-System Synthesis) trên một hồ sơ thống nhất.
4. **Lộ trình mô hình Hybrid (`Q-04`):**
   - **MVP (Phase 1.0):** Tập trung hoàn thiện **AI Self-service** (5 hệ thống ở mức cơ bản + Unified Reading).
   - **Phase 1.5:** Phát hành **Human Expert Marketplace** (kết nối Reader/Chuyên gia thực tế) sau khi AI Self-service ổn định.
5. **Thị trường & Ngôn ngữ (`ASM-01`, `Q-01`):** Thị trường ra mắt đầu tiên là **Việt Nam** (hỗ trợ cổng thanh toán nội địa + quốc tế), thiết kế **song ngữ Việt – Anh (i18n)** ngay từ đầu.
6. **Nền tảng phát hành MVP (`ASM-02`, `Q-02`):** **Web App (responsive mobile-first)**.
7. **Nguyên tắc tri thức & Kế hoạch xây dựng (`ASM-04`, `Q-05`):** Mọi quy tắc luận giải phải xuất phát từ cơ sở dữ liệu tri thức rõ ràng; AI không tự tạo quy tắc. Dự án sẽ **lập kế hoạch xây dựng mới hoàn toàn Knowledge Base**, có kế hoạch hợp tác với **cố vấn chuyên môn (SMEs)** cho từng hệ thống (đặc biệt Tử vi và Chiêm tinh) để kiểm duyệt.
8. **Mô hình doanh thu (`ASM-05`):** Kết hợp **Freemium (Subscription / Credits cho AI)** trong MVP và **Hoa hồng Marketplace (15%–25%)** khi ra mắt Phase 1.5.
9. **Nguyên tắc nội dung:** Tham khảo và tự chiêm nghiệm; không cam kết dự đoán tương lai chắc chắn.

### 10.2. Trạng thái Giả định & Câu hỏi mở (Đã chốt)

| Mã | Nội dung đã xác nhận | Trạng thái |
| :--- | :--- | :---: |
| **ASM-01 / Q-01** | Thị trường đầu tiên: **Việt Nam** (thanh toán nội địa + quốc tế), giao diện **song ngữ Việt – Anh**. | Đã chốt |
| **ASM-02 / Q-02** | Nền tảng ưu tiên MVP: **Web App (responsive mobile-first)**. | Đã chốt |
| **ASM-03 / Q-03** | Cả **5 hệ thống ở mức cơ bản trong MVP**, đào sâu từng hệ thống ở các phiên bản sau (tránh đội chi phí/thời gian do làm full ngay từ đầu). | Đã chốt |
| **Q-04** | **Human Expert Marketplace** phát hành ở **Phase 1.5**. | Đã chốt |
| **ASM-04 / Q-05** | **Xây dựng mới hoàn toàn Knowledge Base**, kết hợp hợp tác cố vấn chuyên môn (SMEs) cho từng hệ thống. | Đã chốt |
| **ASM-05** | Doanh thu: **Freemium (Subscription/Credits cho AI)** + **Commission Marketplace (15%–25%)** ở Phase 1.5. | Đã chốt |

### 10.3. Tiêu chí nghiệm thu Giai đoạn 1 (Acceptance Criteria)
- [x] Đầy đủ 8 đầu ra bắt buộc: Product Vision, Product Positioning, User Persona, Competitor Analysis, Value Proposition, Business Model Canvas, SWOT Analysis, Danh sách giả định cần xác nhận.
- [x] Bao phủ đầy đủ phân tích thị trường 5 hệ thống, mô hình Hybrid AI + Human Expert, nguồn doanh thu và phân tích rủi ro – cơ hội.
- [x] Phân biệt rõ định hướng MVP và Post-MVP.
- [x] Tuân thủ nguyên tắc: không tự bịa số liệu/quy tắc, định hướng tự chiêm nghiệm, không thiết kế UI và không viết code.
- [x] Đã xác nhận toàn bộ giả định (`ASM-01` → `ASM-05`) và câu hỏi mở (`Q-01` → `Q-05`).

### 10.4. Đầu vào đã sẵn sàng cho Giai đoạn 2 (Phân tích Nghiệp vụ — PRD, SRS, User Flow)
1. Tài liệu Giai đoạn 1 đã chốt (`docs/01-research-and-ideation.md`).
2. Các quyết định phạm vi đã khóa: **Web App mobile-first**, **song ngữ Việt – Anh**, **5 hệ thống mức cơ bản + AI Self-service trong MVP**, **Marketplace ở Phase 1.5**, **xây dựng mới Knowledge Base kèm quy trình kiểm duyệt SME**, **Freemium (Subscription/Credits) + Commission 15%–25%**.
