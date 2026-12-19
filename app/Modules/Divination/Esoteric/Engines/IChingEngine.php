<?php

namespace App\Modules\Divination\Esoteric\Engines;

use App\Modules\Divination\Shared\Services\ReadingRecorder;

/**
 * Deterministic 64-Hexagram I Ching (Chu Dịch) Engine.
 * Trigram binary is bottom-to-top (line1, line2, line3): 1 = Yang (—), 0 = Yin (- -).
 */
class IChingEngine
{
    private const TRIGRAMS = [
        '111' => ['name' => 'Càn', 'nature' => 'Trời', 'element' => 'Kim', 'symbol' => '☰'],
        '110' => ['name' => 'Đoài', 'nature' => 'Đầm', 'element' => 'Kim', 'symbol' => '☱'],
        '101' => ['name' => 'Ly', 'nature' => 'Lửa', 'element' => 'Hỏa', 'symbol' => '☲'],
        '100' => ['name' => 'Chấn', 'nature' => 'Sấm', 'element' => 'Mộc', 'symbol' => '☳'],
        '011' => ['name' => 'Tốn', 'nature' => 'Gió', 'element' => 'Mộc', 'symbol' => '☴'],
        '010' => ['name' => 'Khảm', 'nature' => 'Nước', 'element' => 'Thủy', 'symbol' => '☵'],
        '001' => ['name' => 'Cấn', 'nature' => 'Núi', 'element' => 'Thổ', 'symbol' => '☶'],
        '000' => ['name' => 'Khôn', 'nature' => 'Đất', 'element' => 'Thổ', 'symbol' => '☷'],
    ];

    /**
     * Key format: "{lower_trigram}_{upper_trigram}" -> [King Wen #, Name, Unicode, Tone, Core Meaning, Advice]
     */
    private const HEXAGRAMS = [
        '111_111' => [1, 'Thuần Càn', '䷀', 'Đại Cát', 'Sức mạnh sáng tạo sung mãn, thời cơ thuận lợi để khởi xướng việc lớn bằng chính đạo.', 'Giữ tâm khiêm nhường và bền bỉ như rồng bay đúng thời, tránh kiêu ngạo thái quá.'],
        '000_000' => [2, 'Thuần Khôn', '䷁', 'Cát', 'Đức độ bao dung, nhu hòa và nuôi dưỡng; thành công đến từ sự kiên nhẫn và hợp tác.', 'Thuận theo dòng chảy tự nhiên, hỗ trợ đồng đội và tích lũy nền tảng vững chắc.'],
        '100_010' => [3, 'Thủy Lôi Truân', '䷂', 'Thử thách', 'Khởi đầu còn nhiều bỡ ngỡ và trở ngại như mầm non vươn khỏi mặt đất.', 'Chậm lại để củng cố nền tảng, tìm người cố vấn đáng tin và kiên trì từng bước nhỏ.'],
        '010_001' => [4, 'Sơn Thủy Mông', '䷃', 'Trung bình', 'Giai đoạn học hỏi và khai mở nhận thức; thông tin chưa thật sự sáng tỏ hết.', 'Giữ tâm thế cầu thị, đặt câu hỏi đúng và tránh hành động vội khi chưa đủ dữ kiện.'],
        '111_010' => [5, 'Thủy Thiên Nhu', '䷄', 'Cát', 'Thời cơ đang chín muồi nhưng cần chờ đúng nhịp; vội vàng sẽ làm hỏng đại sự.', 'Chuẩn bị kỹ năng và nguồn lực thật tốt trong lúc chờ đợi tín hiệu chín muồi.'],
        '010_111' => [6, 'Thiên Thủy Tụng', '䷅', 'Cẩn trọng', 'Dễ phát sinh bất đồng quan điểm, tranh cãi hoặc hiểu lầm về quyền lợi.', 'Ưu tiên đối thoại hòa giải, minh bạch cam kết và tránh đẩy mâu thuẫn đi quá xa.'],
        '010_000' => [7, 'Địa Thủy Sư', '䷆', 'Trung bình', 'Cần tính kỷ luật, tổ chức chặt chẽ và người dẫn dắt công tâm để vượt thử thách.', 'Lập kế hoạch rõ ràng, phân công minh bạch và giữ vững nguyên tắc chung.'],
        '000_010' => [8, 'Thủy Địa Tỷ', '䷇', 'Cát', 'Sự gắn kết, đồng lòng và hỗ trợ lẫn nhau tạo nên sức mạnh bền vững.', 'Chủ động kết nối với những người cùng giá trị và duy trì chữ tín lâu dài.'],
        '111_011' => [9, 'Phong Thiên Tiểu Súc', '䷈', 'Tiểu Cát', 'Tích lũy từng bước nhỏ; chưa phải lúc bứt phá ồ ạt nhưng tiến triển rất chắc chắn.', 'Chăm chút các chi tiết nhỏ, kiên nhẫn tích trữ nguồn lực và giữ thái độ mềm mỏng.'],
        '110_111' => [10, 'Thiên Trạch Lý', '䷉', 'Cẩn trọng', 'Tình thế đòi hỏi sự khéo léo, lễ độ và tỉnh táo như bước đi cẩn trọng trên đường hẹp.', 'Hành xử chuẩn mực, giữ bình tĩnh và tôn trọng quy tắc giúp bạn vượt qua an toàn.'],
        '111_000' => [11, 'Địa Thiên Thái', '䷊', 'Đại Cát', 'Âm dương giao hòa, thời vận hanh thông, công việc và quan hệ đều thuận lợi.', 'Tận dụng giai đoạn tốt đẹp này để gieo trồng giá trị dài hạn và chia sẻ thành quả.'],
        '000_111' => [12, 'Thiên Địa Bĩ', '䷋', 'Thử thách', 'Tạm thời có sự bế tắc hoặc lệch nhịp giao tiếp; chưa thuận để mở rộng ồ ạt.', 'Thu gọn phạm vi, quay về rèn nội lực và chờ chu kỳ chuyển biến tích cực hơn.'],
        '101_111' => [13, 'Thiên Hỏa Đồng Nhân', '䷌', 'Cát', 'Đồng tâm hiệp lực, gặp được người cùng chí hướng và mở rộng cộng đồng lành mạnh.', 'Đặt lợi ích chung lên trước cái tôi cá nhân để tạo nên sự hợp tác bền chặt.'],
        '111_101' => [14, 'Hỏa Thiên Đại Hữu', '䷍', 'Đại Cát', 'Tài nguyên dồi dào, năng lực được ghi nhận và kết quả thu hoạch rất sáng rõ.', 'Quản lý thành quả bằng sự hào phóng và tỉnh táo, tránh chủ quan khi đang thuận lợi.'],
        '001_000' => [15, 'Địa Sơn Khiêm', '䷎', 'Đại Cát', 'Sự khiêm tốn chân thành là chìa khóa vàng mở ra quý nhân và thành công lâu bền.', 'Nói ít làm nhiều, ghi nhận đóng góp của người khác và giữ tâm thế bình dị.'],
        '000_100' => [16, 'Lôi Địa Dự', '䷏', 'Cát', 'Tinh thần phấn chấn, nguồn cảm hứng dồi dào và sự ủng hộ từ tập thể.', 'Biến sự hào hứng thành kế hoạch có điểm dừng hợp lý, tránh chủ quan hưởng thụ sớm.'],
        '100_110' => [17, 'Trạch Lôi Tùy', '䷐', 'Cát', 'Linh hoạt thích nghi theo thời thế và biết chọn đúng người, đúng hướng để đồng hành.', 'Bớt cố chấp vào cách làm cũ; lắng nghe tín hiệu thực tế để điều chỉnh kịp thời.'],
        '011_001' => [18, 'Sơn Phong Cổ', '䷑', 'Trung bình', 'Đã đến lúc sửa chữa những tồn đọng cũ và làm mới lại hệ thống hoặc thói quen.', 'Đối diện thẳng thắn với gốc rễ vấn đề, xử lý dứt điểm từng phần để mở trang mới.'],
        '110_000' => [19, 'Địa Trạch Lâm', '䷒', 'Cát', 'Năng lượng đi lên mạnh mẽ, cơ hội đang tiến gần và tầm ảnh hưởng mở rộng.', 'Dẫn dắt bằng sự chân thành và chuẩn bị sẵn phương án bền vững cho giai đoạn tiếp theo.'],
        '000_011' => [20, 'Phong Địa Quán', '䷓', 'Trung bình', 'Thời điểm quan sát sâu sắc, chiêm nghiệm bức tranh toàn cảnh trước khi quyết định.', 'Lùi lại một bước để nhìn rõ bản chất sự việc và làm gương bằng hành động chuẩn mực.'],
        '100_101' => [21, 'Hỏa Lôi Phệ Hạp', '䷔', 'Trung bình', 'Cần quyết đoán tháo gỡ điểm nghẽn hoặc làm rõ ràng những điều còn mập mờ.', 'Xử lý công tâm, minh bạch nhưng vẫn giữ sự chừng mực và thấu tình đạt lý.'],
        '101_001' => [22, 'Sơn Hỏa Bí', '䷕', 'Tiểu Cát', 'Vẻ đẹp tinh tế, thẩm mỹ và cách trình bày tạo ấn tượng tốt trong giao tiếp.', 'Chú trọng hình thức chỉn chu nhưng vẫn phải giữ nội dung thực chất làm gốc.'],
        '000_001' => [23, 'Sơn Địa Bác', '䷖', 'Cẩn trọng', 'Giai đoạn loại bỏ những yếu tố không còn phù hợp; nên giữ thế thủ và bảo toàn lực.', 'Không nên mạo hiểm đầu tư lớn lúc này; hãy đơn giản hóa và chăm sóc nền tảng cốt lõi.'],
        '100_000' => [24, 'Địa Lôi Phục', '䷗', 'Cát', 'Ánh sáng mới quay trở lại sau giai đoạn trầm lắng; chu kỳ phục hồi bắt đầu.', 'Bắt đầu lại nhẹ nhàng, nuôi dưỡng thói quen tốt từng ngày để năng lượng hồi sinh tự nhiên.'],
        '100_111' => [25, 'Thiên Lôi Vô Vọng', '䷘', 'Cát', 'Sự chân thành, ngay thẳng và không tính toán vụ lợi sẽ mang lại kết quả tốt đẹp.', 'Giữ tâm trong sáng, hành động đúng lương tâm và tránh những kỳ vọng thiếu thực tế.'],
        '111_001' => [26, 'Sơn Thiên Đại Súc', '䷙', 'Đại Cát', 'Tích lũy nội lực, tri thức và tài chính ở quy mô lớn, sẵn sàng cho bước tiến xa.', 'Kiên trì trau dồi chuyên môn sâu và tận dụng kinh nghiệm quý báu từ người đi trước.'],
        '100_001' => [27, 'Sơn Lôi Di', '䷚', 'Trung bình', 'Chủ đề nuôi dưỡng cả thân thể, lời nói và tinh thần; cẩn trọng với những gì bạn nạp vào.', 'Chọn lọc thông tin tích cực, giữ lời nói ôn hòa và chăm sóc sức khỏe đều đặn.'],
        '011_110' => [28, 'Trạch Phong Đại Quá', '䷛', 'Cẩn trọng', 'Áp lực hoặc trách nhiệm đang hơi vượt tải; cần giải pháp linh hoạt để giảm sức nặng.', 'Phân bổ lại nguồn lực, đừng gánh hết một mình và mạnh dạn điều chỉnh cấu trúc công việc.'],
        '010_010' => [29, 'Thuần Khảm', '䷜', 'Thử thách', 'Thử thách nối tiếp đòi hỏi bản lĩnh vững vàng, trung thực và dòng chảy bền bỉ như nước.', 'Giữ sự điềm tĩnh, đi từng bước chắc chắn và tin vào khả năng vượt khó của bản thân.'],
        '101_101' => [30, 'Thuần Ly', '䷝', 'Cát', 'Trí tuệ sáng rõ, nhận thức sắc bén và sức lan tỏa ấm áp như ánh sáng mặt trời.', 'Gắn kết với nền tảng vững chắc, tránh bốc đồng để duy trì ánh sáng bền bỉ lâu dài.'],
        '001_110' => [31, 'Trạch Sơn Hàm', '䷞', 'Đại Cát', 'Sự cảm ứng tự nhiên, đồng điệu tâm hồn và sức hút chân thành trong các mối quan hệ.', 'Mở lòng đón nhận bằng sự chân thật, lắng nghe tinh tế thay vì gượng ép kiểm soát.'],
        '011_100' => [32, 'Lôi Phong Hằng', '䷟', 'Cát', 'Sự bền bỉ, nhất quán và giữ vững cam kết theo thời gian tạo nên thành quả lớn.', 'Duy trì nhịp độ đều đặn, linh hoạt trong tiểu tiết nhưng kiên định với giá trị cốt lõi.'],
        '001_111' => [33, 'Thiên Sơn Độn', '䷠', 'Cẩn trọng', 'Biết lùi đúng lúc là trí tuệ cao, giúp bảo toàn năng lượng và tránh va chạm vô ích.', 'Rút lui chiến lược khỏi những cuộc tranh đua không cần thiết để tái tạo sức mạnh.'],
        '111_100' => [34, 'Lôi Thiên Đại Tráng', '䷡', 'Cát', 'Nguồn lực và khí thế đang rất mạnh mẽ; thuận lợi cho hành động quyết đoán.', 'Dùng sức mạnh đi kèm lễ nghĩa và sự tiết chế, tránh hành xử cứng nhắc gây phản tác dụng.'],
        '000_101' => [35, 'Hỏa Địa Tấn', '䷢', 'Đại Cát', 'Tiến bước thuận lợi như mặt trời lên cao, công sức được công nhận và mở rộng uy tín.', 'Tiếp tục giữ phong độ minh bạch, chia sẻ cơ hội và nuôi dưỡng sự tin cậy lâu dài.'],
        '101_000' => [36, 'Địa Hỏa Minh Di', '䷣', 'Thử thách', 'Ánh sáng tạm ẩn mình trong bối cảnh chưa thuận; cần kín đáo bảo vệ nội lực.', 'Giữ thái độ khiêm nhường, tránh phô trương và âm thầm trau dồi năng lực chờ thời.'],
        '101_011' => [37, 'Phong Hỏa Gia Nhân', '䷤', 'Cát', 'Sự ấm áp, nề nếp và trách nhiệm trong gia đình hoặc đội ngũ thân cận là gốc rễ bình an.', 'Chăm chút người thân yêu, giữ lời hứa và xây dựng môi trường tin cậy từ bên trong.'],
        '110_101' => [38, 'Hỏa Trạch Khuê', '䷥', 'Trung bình', 'Có sự khác biệt về góc nhìn hoặc phong cách; hiểu lầm nhỏ dễ xảy ra nếu thiếu lắng nghe.', 'Tôn trọng khác biệt trong những việc nhỏ, tìm điểm chung lớn để cùng hợp tác hài hòa.'],
        '001_010' => [39, 'Thủy Sơn Kiển', '䷦', 'Thử thách', 'Con đường phía trước tạm có chướng ngại; nên dừng lại rà soát và tìm đồng minh hỗ trợ.', 'Quay vào tự hoàn thiện bản thân, đổi hướng tiếp cận khôn ngoan thay vì cố đâm đầu vào đá.'],
        '010_100' => [40, 'Lôi Thủy Giải', '䷧', 'Cát', 'Nút thắt dần được tháo gỡ, căng thẳng tan biến và không gian thông thoáng trở lại.', 'Giải quyết dứt điểm những việc còn dang dở, bao dung bỏ qua chuyện cũ và tiến bước nhẹ nhàng.'],
        '110_001' => [41, 'Sơn Trạch Tổn', '䷨', 'Trung bình', 'Cắt giảm bớt những thứ rườm rà, đầu tư có chọn lọc hôm nay để thu hoạch lớn về sau.', 'Đơn giản hóa mục tiêu, giữ tấm lòng chân thành và ưu tiên điều thực sự quan trọng.'],
        '100_011' => [42, 'Phong Lôi Ích', '䷩', 'Đại Cát', 'Dòng năng lượng tăng trưởng, được hỗ trợ và có lợi thế rõ rệt khi mạnh dạn triển khai.', 'Nắm bắt cơ hội phát triển, đồng thời mang lại lợi ích thiết thực cho cộng đồng xung quanh.'],
        '111_110' => [43, 'Trạch Thiên Quải', '䷪', 'Cát', 'Thời điểm ra quyết định dứt khoát để loại bỏ yếu tố tiêu cực và mở ra bước ngoặt.', 'Hành động rõ ràng, minh bạch nhưng điềm tĩnh, tránh nóng nảy cực đoan.'],
        '011_111' => [44, 'Thiên Phong Cấu', '䷫', 'Cẩn trọng', 'Gặp gỡ bất ngờ hoặc cám dỗ mới xuất hiện nhanh; cần tỉnh táo đánh giá tính bền vững.', 'Giữ ranh giới rõ ràng, kiểm chứng kỹ thông tin trước khi cam kết lâu dài.'],
        '000_110' => [45, 'Trạch Địa Tụy', '䷬', 'Cát', 'Hội tụ nhân lực, tài lực và nguồn cảm hứng chung quanh một mục tiêu rõ ràng.', 'Tổ chức chu đáo, chuẩn bị phương án dự phòng và dẫn dắt tập thể bằng sự chân thành.'],
        '011_000' => [46, 'Địa Phong Thăng', '䷭', 'Đại Cát', 'Đi lên từng nấc vững chắc như cây non vươn cao, sự nghiệp và uy tín tăng tiến đều đặn.', 'Kiên trì tích lũy từng bước, tìm kiếm sự dìu dắt từ bậc tiền bối và đừng đốt cháy giai đoạn.'],
        '010_110' => [47, 'Trạch Thủy Khốn', '䷮', 'Thử thách', 'Cảm giác bị hạn chế nguồn lực hoặc ít người thấu hiểu; bài kiểm tra về bản lĩnh nội tâm.', 'Giữ vững niềm tin và phẩm giá, tiết kiệm năng lượng và chờ thời điểm xoay chuyển.'],
        '011_010' => [48, 'Thủy Phong Tỉnh', '䷯', 'Cát', 'Nguồn tri thức và giá trị cốt lõi luôn dồi dào như giếng nước sâu không cạn.', 'Quay về khai thác thế mạnh cốt lõi, làm mới kỹ năng để phục vụ bền bỉ cho nhiều người.'],
        '101_110' => [49, 'Trạch Hỏa Cách', '䷰', 'Cát', 'Đổi mới sâu sắc, thay cũ đổi mới đúng thời điểm mang lại sức sống hoàn toàn khác.', 'Chuẩn bị lộ trình chuyển đổi rõ ràng và chỉ thay đổi khi điều kiện đã chín muồi.'],
        '011_101' => [50, 'Hỏa Phong Đỉnh', '䷱', 'Đại Cát', 'Tạo dựng nền tảng vững vàng, hội tụ tinh hoa và chuyển hóa mọi nguồn lực thành thành quả.', 'Giữ sự cân bằng giữa sáng tạo và kỷ luật, trân trọng nhân tài và giá trị văn hóa.'],
        '100_100' => [51, 'Thuần Chấn', '䷲', 'Trung bình', 'Biến động bất ngờ đánh thức sự tỉnh táo và mở ra động lực thay đổi tích cực.', 'Giữ tâm bất động giữa biến cố, biến cú hích bất ngờ thành cơ hội rà soát lại mình.'],
        '001_001' => [52, 'Thuần Cấn', '䷳', 'Trung bình', 'Nghệ thuật dừng lại đúng lúc, tĩnh tại nội tâm để lắng nghe sự sáng suốt bên trong.', 'Tạm ngưng lo âu về tương lai, tập trung trọn vẹn vào hiện tại và giữ sự bình an.'],
        '001_011' => [53, 'Phong Sơn Tiệm', '䷴', 'Cát', 'Tiến bộ tuần tự, chậm mà chắc như chim hồng bay theo đàn về đích.', 'Tôn trọng tiến trình tự nhiên, xây dựng từng nấc thang vững chắc trong công việc và tình cảm.'],
        '110_100' => [54, 'Lôi Trạch Quy Muội', '䷵', 'Cẩn trọng', 'Tình huống có yếu tố cảm tính hoặc chưa ở vị thế chủ động hoàn toàn.', 'Giữ sự tỉnh táo, hiểu rõ vai trò của mình và tránh vội vàng hứa hẹn khi chưa rõ dài hạn.'],
        '101_100' => [55, 'Lôi Hỏa Phong', '䷶', 'Đại Cát', 'Giai đoạn rực rỡ, năng lượng dồi dào và cơ hội tỏa sáng ở đỉnh cao.', 'Tận dụng trọn vẹn thời khắc thuận lợi với tinh thần tỉnh thức, chuẩn bị sẵn cho chu kỳ kế tiếp.'],
        '001_101' => [56, 'Hỏa Sơn Lữ', '䷷', 'Trung bình', 'Trạng thái dịch chuyển, khám phá môi trường mới hoặc đang trên hành trình tìm điểm tựa.', 'Giữ thái độ khiêm nhường, linh hoạt thích ứng và bảo vệ kỹ những giá trị cốt lõi của mình.'],
        '011_011' => [57, 'Thuần Tốn', '䷸', 'Cát', 'Sự mềm mại, tinh tế và kiên trì thấm sâu như làn gió nhẹ mang lại hiệu quả bền bỉ.', 'Thuyết phục bằng sự nhẹ nhàng và nhất quán, tránh nóng vội áp đặt ý chí.'],
        '110_110' => [58, 'Thuần Đoài', '䷹', 'Cát', 'Niềm vui, sự cởi mở và giao tiếp chân thành lan tỏa năng lượng tích cực xung quanh.', 'Chia sẻ niềm vui đi kèm nguyên tắc vững vàng, nuôi dưỡng các mối quan hệ lành mạnh.'],
        '010_011' => [59, 'Phong Thủy Hoán', '䷺', 'Cát', 'Hóa giải sự cứng nhắc và tan băng những khoảng cách cũ nhờ tinh thần cởi mở.', 'Buông bỏ định kiến hẹp hòi, kết nối mọi người hướng tới mục tiêu chung rộng lớn hơn.'],
        '110_010' => [60, 'Thủy Trạch Tiết', '䷻', 'Cát', 'Biết tiết chế, đặt giới hạn hợp lý và kỷ luật vừa phải tạo nên sự tự do bền vững.', 'Thiết lập quy tắc rõ ràng nhưng không quá khắc nghiệt để duy trì lâu dài.'],
        '110_011' => [61, 'Phong Trạch Trung Phu', '䷼', 'Đại Cát', 'Lòng chân thành sâu sắc và chữ tín vững vàng cảm hóa được cả những tình huống khó.', 'Sống thật với giá trị của mình, minh bạch trong lời nói và hành động sẽ thu hút niềm tin.'],
        '001_100' => [62, 'Lôi Sơn Tiểu Quá', '䷽', 'Trung bình', 'Nên tập trung làm thật tốt các việc nhỏ, tỉ mỉ và khiêm tốn thay vì ôm tham vọng quá lớn.', 'Chú ý chi tiết, giữ thái độ thận trọng và hoàn thành xuất sắc những nhiệm vụ trước mắt.'],
        '101_010' => [63, 'Thủy Hỏa Ký Tế', '䷾', 'Cát', 'Mọi việc đang vào guồng hoàn chỉnh và cân bằng tốt; thành quả đã hiện rõ.', 'Đừng chủ quan khi đã đạt mục tiêu — hãy duy trì bảo dưỡng và đề phòng rủi ro nhỏ sớm.'],
        '010_101' => [64, 'Hỏa Thủy Vị Tế', '䷿', 'Trung bình', 'Còn một chặng cuối trước khi hoàn tất; đầy tiềm năng mở ra chu kỳ mới sáng sủa.', 'Giữ sự cẩn trọng ở bước về đích, rà soát kỹ chi tiết cuối để chuyển hóa trọn vẹn.'],
    ];

    /**
     * @param  array<int, int>|null  $lines  6 values from bottom (line 1) to top (line 6), each in {6,7,8,9}
     */
    public function cast(?string $question = null, ?array $lines = null, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';

        if (! $lines || count($lines) !== 6) {
            $lines = [];
            for ($i = 0; $i < 6; $i++) {
                // Authentic 3-coin toss probabilities: tail=2, head=3 -> sum in {6,7,8,9}
                $lines[] = random_int(2, 3) + random_int(2, 3) + random_int(2, 3);
            }
        }

        $primaryBits = [];
        $transformedBits = [];
        $movingLines = [];
        $lineDetails = [];

        foreach ($lines as $idx => $val) {
            $pos = $idx + 1;
            $isYang = in_array($val, [7, 9], true);
            $isMoving = in_array($val, [6, 9], true);

            $primaryBits[] = $isYang ? '1' : '0';
            $transformedBits[] = $isMoving ? ($isYang ? '0' : '1') : ($isYang ? '1' : '0');

            if ($isMoving) {
                $movingLines[] = $pos;
            }

            $lineDetails[] = [
                'position' => $pos,
                'value' => $val,
                'type' => match ($val) {
                    6 => 'Lão Âm (Động)',
                    7 => 'Thiếu Dương (Tĩnh)',
                    8 => 'Thiếu Âm (Tĩnh)',
                    9 => 'Lão Dương (Động)',
                    default => 'Tĩnh',
                },
                'is_yang' => $isYang,
                'is_moving' => $isMoving,
            ];
        }

        $primaryHex = $this->lookupHexagram(implode('', $primaryBits));
        $transformedHex = count($movingLines) > 0
            ? $this->lookupHexagram(implode('', $transformedBits))
            : null;

        $linePosMeaning = [
            1 => 'Hào 1 (Sơ Hào — Giai đoạn khởi phát): Sự việc mới chớm hình thành, cần giữ nền móng vững và quan sát kỹ trước khi mở rộng.',
            2 => 'Hào 2 (Nội Quái Trung Chính — Giai đoạn nội lực): Thời điểm xây dựng uy tín từ bên trong, giữ thái độ trung dung sẽ gặp quý nhân.',
            3 => 'Hào 3 (Giao điểm Nội–Ngoại Quái — Giai đoạn thử thách): Dễ có biến động hoặc áp lực chuyển tiếp; giữ kỷ luật và thận trọng là thượng sách.',
            4 => 'Hào 4 (Cận Quân — Giai đoạn kết nối đối tác): Cơ hội làm việc cùng cấp trên hoặc cộng sự quan trọng; sự khéo léo và minh bạch quyết định thành bại.',
            5 => 'Hào 5 (Quân Vị — Giai đoạn đỉnh cao): Vị thế trung tâm sáng rõ nhất trong quẻ, thuận lợi để dẫn dắt, chốt quyết định và phát huy ảnh hưởng.',
            6 => 'Hào 6 (Thượng Hào — Giai đoạn cực thịnh/chuyển chu kỳ): Mọi việc đã tới ngưỡng cao nhất; cần biết điểm dừng, tiết chế và chuẩn bị cho chu kỳ mới.',
        ];
        $movingNotes = array_map(fn ($pos) => $linePosMeaning[$pos] ?? '', $movingLines);

        $tone = $primaryHex['tone'];
        $isFavorable = in_array($tone, ['Đại Cát', 'Cát', 'Tiểu Cát'], true);
        $aspects = [
            'career' => $isFavorable
                ? "Công việc & Sự nghiệp: Quẻ {$primaryHex['name']} ({$tone}) cho thấy dòng khí thuận lợi. Tượng {$primaryHex['upper_trigram']['nature']} trên {$primaryHex['lower_trigram']['nature']} ủng hộ việc chủ động triển khai kế hoạch, kết nối đồng đội và khẳng định năng lực chuyên môn."
                : "Công việc & Sự nghiệp: Quẻ {$primaryHex['name']} ({$tone}) nhắc nhở chưa nên hành động vội vàng hay mở rộng quá sức. Hãy rà soát lại nền tảng, củng cố nội lực và xử lý dứt điểm từng điểm nghẽn nhỏ trước.",
            'finance' => $isFavorable
                ? 'Tài chính & Đầu tư: Xu hướng dòng tiền tích cực nếu đi đúng chiến lược đã kiểm chứng; ưu tiên tích lũy bền vững và minh bạch hợp đồng, tránh chủ quan.'
                : 'Tài chính & Đầu tư: Nên giữ thế phòng thủ, ưu tiên bảo toàn vốn và kiểm soát chi tiêu; chưa phải thời điểm phù hợp cho các khoản đầu tư mạo hiểm cao.',
            'love' => "Tình cảm & Gia đạo: Lấy tinh thần của quẻ {$primaryHex['name']} làm kim chỉ nam — {$primaryHex['advice']} Sự chân thành, lắng nghe và tôn trọng nhịp độ của nhau giúp mối quan hệ hóa giải hiểu lầm.",
            'mindset' => "Tượng Quẻ ({$primaryHex['upper_trigram']['name']} trên {$primaryHex['lower_trigram']['name']}): Ngoại quái hành {$primaryHex['upper_trigram']['element']} ({$primaryHex['upper_trigram']['nature']}) kết hợp Nội quái hành {$primaryHex['lower_trigram']['element']} ({$primaryHex['lower_trigram']['nature']}), phản ánh mối tương tác giữa bối cảnh bên ngoài và tâm thế bên trong bạn.",
        ];

        $qLead = $question ? "Trả lời cho câu hỏi \"{$question}\": " : '';
        $tonePlain = match ($tone) {
            'Đại Cát' => 'Rất thuận lợi / Nên tiến hành',
            'Cát' => 'Thuận lợi / Khả quan',
            'Tiểu Cát' => 'Khá ổn / Tiến từng bước nhỏ',
            'Trung bình' => 'Ở mức trung bình / Cần quan sát thêm',
            'Cẩn trọng' => 'Cần cẩn thận / Chưa nên vội',
            default => 'Đang có thử thách / Nên giữ an toàn trước',
        };

        $summary = $transformedHex
            ? "{$qLead}Tình hình hiện tại (Quẻ Chủ #{$primaryHex['number']} {$primaryHex['name']} — {$tonePlain}): {$primaryHex['meaning']} Vì có ".count($movingLines).' hào đang thay đổi (Hào '.implode(', ', $movingLines)."), mọi việc sẽ chuyển hướng sang Quẻ Biến #{$transformedHex['number']} {$transformedHex['name']} ({$transformedHex['tone']}): {$transformedHex['meaning']}"
            : "{$qLead}Tình hình hiện tại (Quẻ Chủ #{$primaryHex['number']} {$primaryHex['name']} — {$tonePlain}, 6 hào đều ổn định không biến động): {$primaryHex['meaning']}";

        return [
            'computed' => [
                'school' => 'Chu Dịch 64 Quẻ (Gieo 3 đồng xu)',
                'data_version' => '1.0.0',
                'question' => $question,
                'lines' => $lineDetails,
                'moving_lines' => $movingLines,
                'primary' => $primaryHex,
                'transformed' => $transformedHex,
            ],
            'interpretation' => [
                'summary' => $summary,
                'primary' => $primaryHex,
                'transformed' => $transformedHex,
                'moving_notes' => $movingNotes,
                'aspects' => $aspects,
                'advice' => $transformedHex
                    ? "{$primaryHex['advice']} Khi tình thế chuyển dịch sang {$transformedHex['name']}, hãy lưu ý: {$transformedHex['advice']}"
                    : $primaryHex['advice'],
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => [[
                'system_type' => 'ESOTERIC_ICHING',
                'canonical_code' => 'ICHING_HEX_'.$primaryHex['number'],
                'source_reference' => 'Kinh Dịch (Chu Dịch 64 Quẻ chuẩn hóa ASTRA v1.0.0)',
                'data_version' => '1.0.0',
            ]],
        ];
    }

    private function lookupHexagram(string $bits6): array
    {
        $lowerBits = substr($bits6, 0, 3);
        $upperBits = substr($bits6, 3, 3);
        $key = "{$lowerBits}_{$upperBits}";
        $hex = self::HEXAGRAMS[$key] ?? self::HEXAGRAMS['111_111'];

        return [
            'number' => $hex[0],
            'name' => $hex[1],
            'unicode' => $hex[2],
            'tone' => $hex[3],
            'meaning' => $hex[4],
            'advice' => $hex[5],
            'bits' => $bits6,
            'lower_trigram' => self::TRIGRAMS[$lowerBits],
            'upper_trigram' => self::TRIGRAMS[$upperBits],
        ];
    }
}
