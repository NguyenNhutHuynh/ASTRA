# GIAI ĐOẠN 6: DIVINATION SYSTEMS DEVELOPMENT — TÀI LIỆU QUY TẮC, NGUỒN THAM KHẢO & BÀN GIAO

> **Trạng thái:** Chờ nghiệm thu từng hệ thống (Chưa triển khai Unified Reading theo phạm vi Giai đoạn 6)  
> **Kết quả kiểm thử:** `28/28 tests PASSED` (`150 assertions`)  
> **Ngày hoàn tất:** 19/12/2026  

---

## 1. Kiến trúc chung cho cả 5 Hệ thống

Mỗi hệ thống được tổ chức độc lập trong `app/Modules/Divination/<System>/` với 4 lớp tách biệt hoàn toàn:
1. **Knowledge Base (`database/data/divination/*_v1.json`)**: Dữ liệu song ngữ VI/EN có `school`, `version: "1.0.0"` và danh sách `references` rõ ràng.
2. **Calculation Engine (`Engines/*CalculationEngine.php` / `TarotDrawEngine.php`)**: 100% tính toán xác định (Pure PHP / CSPRNG), **tuyệt đối không gọi AI để tính toán**.
3. **Interpretation Engine (`Engines/*InterpretationEngine.php`)**: Diễn giải dựa trên kết quả của Calculation Engine kết hợp truy xuất Knowledge Base, trả kèm `citations` và `disclaimer` chiêm nghiệm bắt buộc.
4. **Immutable Persistence (`ReadingRecorder`)**: Lưu toàn bộ `input_snapshot_json`, `computed_facts_json`, `interpretation_json` vào bảng `readings`, trích dẫn vào `reading_citations` và ghi nhận `activity_logs`.

---

## 2. Đặc tả Quy tắc, Nguồn Tham khảo & API từng Hệ thống

### Hệ thống 1: TAROT
- **Trường phái & Phiên bản:** `Rider-Waite-Smith` (`v1.0.0`) — [tarot_rws_v1.json](file:///e:/laragon/www/ASTRA/database/data/divination/tarot_rws_v1.json).
- **Nguồn tham khảo:** A. E. Waite (1910), *The Pictorial Key to the Tarot*; ASTRA Curated RWS Reference `v1.0.0`.
- **Quy tắc tính toán & rút bài:**
  - Bộ bài đầy đủ **78 lá** duy nhất (22 Major Arcana `0–21` + 56 Minor Arcana: Wands, Cups, Swords, Pentacles).
  - Rút bài không hoàn lại bằng Fisher-Yates kết hợp CSPRNG (`random_int`), hỗ trợ seed xác định cho kiểm thử tự động.
  - 4 kiểu trải bài: `single` (1 lá), `three_card_time` (3 lá), `three_card_action` (3 lá), `five_card_clarity` (5 lá); tùy chọn bật/tắt bài ngược (`allow_reversed`).
- **API:** `GET /api/v1/divination/tarot/deck`, `POST /api/v1/divination/tarot/draw`, `GET /api/v1/divination/tarot/history`.
- **Kiểm thử:** [TarotModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/TarotModuleTest.php) (`3/3 PASS`).

### Hệ thống 2: ZODIAC & HOROSCOPE
- **Trường phái & Phiên bản:** `Tropical Zodiac Standard` (`v1.0.0`) — [zodiac_v1.json](file:///e:/laragon/www/ASTRA/database/data/divination/zodiac_v1.json).
- **Nguồn tham khảo:** Ptolemy, *Tetrabiblos* (Elements, Modalities & Aspects); ASTRA Curated Horoscope Reference `v1.0.0`.
- **Quy tắc tính toán:**
  - Ánh xạ chính xác 12 cung hoàng đạo (xử lý chuẩn biên năm của Ma Kết `12-22 → 01-19`).
  - Bản tin `daily`, `weekly`, `monthly`, `yearly` chọn chủ đề xác định theo `(sign, period, period_key)` — nhất quán khi tải lại.
  - Tương hợp giữa 2 cung tính theo khoảng cách góc hoàng đạo (`0° Conjunction`, `30°`, `60° Sextile`, `90° Square`, `120° Trine`, `150° Quincunx`, `180° Opposition`) + hòa hợp Nguyên tố & Tính chất.
- **API:** `GET /api/v1/divination/zodiac/signs`, `GET /api/v1/divination/horoscope`, `GET /api/v1/divination/zodiac/compatibility`.
- **Kiểm thử:** [HoroscopeModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/HoroscopeModuleTest.php) (`3/3 PASS`).

### Hệ thống 3: ASTROLOGY (Chiêm tinh học phương Tây)
- **Trường phái & Phiên bản:** `Tropical Zodiac · Whole Sign Houses` (`v1.0.0`) — [astrology_v1.json](file:///e:/laragon/www/ASTRA/database/data/divination/astrology_v1.json).
- **Nguồn tham khảo:** Jean Meeus (1998), *Astronomical Algorithms (2nd Ed.)*; JPL/NASA Standish Approximate Positions (J2000.0).
- **Quy tắc tính toán:**
  - Quy đổi `(birth_date, birth_time, timezone)` → UTC → Julian Day (`J2000.0 = 2451545.0`).
  - Tính kinh độ hoàng đạo địa tâm cho **10 thiên thể** (Sun, Moon, Mercury, Venus, Mars, Jupiter, Saturn, Uranus, Neptune, Pluto).
  - Tính **Ascendant (Rising)** từ Local Sidereal Time (`LST`), vĩ độ & độ nghiêng hoàng đạo (`ε ≈ 23.439°`), từ đó lập **12 Nhà Whole Sign**.
  - Tính **5 góc chiếu chính** (`Conjunction 0° ±8°`, `Sextile 60° ±5°`, `Square 90° ±6°`, `Trine 120° ±6°`, `Opposition 180° ±8°`) và **Transits** so với bản đồ sao gốc theo ngày mục tiêu.
  - **BR-03:** Khi `birth_time_unknown = true`, ẩn Rising và 12 Nhà, gắn ghi chú sai số `±6°` cho Mặt Trăng.
- **API:** `POST /api/v1/divination/astrology/natal-chart`, `GET /api/v1/divination/astrology/transits`.
- **Kiểm thử:** [AstrologyModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/AstrologyModuleTest.php) (`3/3 PASS`).

### Hệ thống 4: NUMEROLOGY (Thần số học)
- **Trường phái & Phiên bản:** `Pythagorean Standard (Master 11/22/33)` (`v1.0.0`) — [numerology_pythagoras_v1.json](file:///e:/laragon/www/ASTRA/database/data/divination/numerology_pythagoras_v1.json).
- **Nguồn tham khảo:** Hans Decoz & Tom Monte (1994), *Numerology: Key to Your Inner Self*; Matthew Oliver Goodwin (1981).
- **Quy tắc tính toán (kèm công thức minh bạch từng bước):**
  - Chuẩn hóa tên tiếng Việt (`Đ/đ → D`, tách dấu NFD, chỉ giữ `A–Z`).
  - **Life Path:** Rút gọn riêng Tháng + Ngày + Năm rồi cộng (giữ Master `11/22/33`).
  - **Birthday:** Rút gọn ngày sinh (giữ `11/22`).
  - **Soul Urge:** Tổng nguyên âm (`A, E, I, O, U` và `Y` khi từ không có nguyên âm chuẩn khác), giữ Master.
  - **Expression & Destiny:** Tổng toàn bộ chữ cái tên khai sinh chuẩn hóa (giữ Master).
  - **Personal Year & Personal Month:** Rút gọn chu kỳ `1–9` theo ngày/tháng sinh và năm/tháng mục tiêu.
- **API:** `POST /api/v1/divination/numerology/calculate`.
- **Kiểm thử:** [NumerologyModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/NumerologyModuleTest.php) (`2/2 PASS`).

### Hệ thống 5: TỬ VI PHƯƠNG ĐÔNG
- **Trường phái & Phiên bản:** `Tử Vi Nam Phái (Lịch Việt Nam UTC+7)` (`v1.0.0`) — [tuvi_namphai_v1.json](file:///e:/laragon/www/ASTRA/database/data/divination/tuvi_namphai_v1.json).
- **Nguồn tham khảo:** Hồ Ngọc Đức (Thuật toán Âm lịch Việt Nam UTC+7 thiên văn); Văn Đằng Thái Thứ Lang (*Tử Vi Đẩu Số Tân Biên*).
- **Quy tắc tính toán:**
  - Chuyển đổi Dương lịch → Âm lịch Việt Nam (`UTC+7`, xử lý tháng nhuận) bằng [VietnameseLunarCalendar.php](file:///e:/laragon/www/ASTRA/app/Modules/Divination/TuVi/Engines/VietnameseLunarCalendar.php).
  - Tính Can Chi năm sinh, Âm Dương Thuận/Nghịch, Bản Mệnh Ngũ Hành, Ngũ Hổ Độn & Ngũ Hành Cục (`2–6`).
  - An **Cung Mệnh**, **Cung Thân**, **12 Cung chức năng**, **14 Chính Tinh** (vòng Tử Vi nghịch chiều + Thiên Phủ đối xứng trục Dần–Thân thuận chiều), nhóm Phụ Tinh cốt lõi (Tả Phù, Hữu Bật, Văn Xương, Văn Khúc, Lộc Tồn, Thiên Mã) và **Tứ Hóa** theo Can năm sinh.
  - Tính **Đại Hạn 10 năm** (thuận cho Dương Nam/Âm Nữ, nghịch cho Âm Nam/Dương Nữ), **Tiểu Hạn** (theo Tam Hợp năm sinh, Nam thuận/Nữ nghịch) và **Lưu Niên** cho năm mục tiêu.
  - **BR-03:** Khi `birth_time_unknown = true`, chỉ trả về Âm lịch, Can Chi năm và Bản Mệnh Ngũ Hành — không lập lá số 12 cung giả định.
- **API:** `POST /api/v1/divination/tuvi/chart`.
- **Kiểm thử:** [TuViModuleTest.php](file:///e:/laragon/www/ASTRA/tests/Feature/Divination/TuViModuleTest.php) (`3/3 PASS`).

### Lịch sử Luận giải Chung (Anti-IDOR)
- `GET /api/v1/divination/readings?type=...` và `GET /api/v1/divination/readings/{reading}`.

---

## 3. Tiêu chí Nghiệm thu từng Hệ thống & Ghi chú Mở

- [ ] **Hệ thống 1 — Tarot:** Xác nhận bộ 78 lá RWS, 4 kiểu trải bài, CSPRNG & API lưu lịch sử.
- [ ] **Hệ thống 2 — Zodiac & Horoscope:** Xác nhận 12 cung, 4 chu kỳ (`daily/weekly/monthly/yearly`) & công thức tương hợp.
- [ ] **Hệ thống 3 — Astrology:** Xác nhận Natal Chart (10 hành tinh, 12 nhà Whole Sign, 5 góc chiếu), Transits & xử lý BR-03. *(Ghi chú mở: Ở giai đoạn nâng cao Post-MVP có thể cắm thêm Swiss Ephemeris C-binary nếu cần độ chính xác cấp giây cung `0.001°` cho góc chiếu nâng cao).*
- [ ] **Hệ thống 4 — Numerology:** Xác nhận 7 chỉ số Pythagoras & quy tắc Master `11/22/33`.
- [ ] **Hệ thống 5 — Tử vi:** Xác nhận Âm lịch UTC+7, 12 cung, 14 Chính Tinh, Tứ Hóa, Đại hạn / Tiểu hạn / Lưu niên theo Nam Phái. *(Ghi chú mở: Nhóm phụ tinh mở rộng >100 sao và trạng thái Miếu/Vượng/Đắc/Hãm chi tiết từng cung sẽ được SME bổ sung sâu hơn trong Knowledge Base ở giai đoạn đào sâu sau).*

**Đầu vào đề xuất cho Giai đoạn 7:** Xác nhận nghiệm thu 5 hệ thống trên + `GEMINI_API_KEY` (hoặc chế độ mock/fallback) để triển khai **Unified Reading & AI Companion** tích hợp `LLMProviderPort`.
