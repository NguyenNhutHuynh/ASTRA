<?php

namespace App\Modules\Divination\Horoscope\Engines;

use App\Modules\Divination\Horoscope\Knowledge\ZodiacKnowledgeRepository;
use App\Modules\Divination\Shared\Services\ReadingRecorder;

class HoroscopeInterpretationEngine
{
    private const ELEMENT_VI = [
        'Fire' => 'Lửa (Nhiệt huyết · Tiên phong)',
        'Earth' => 'Đất (Thực tế · Bền bỉ)',
        'Air' => 'Khí (Trí tuệ · Giao tiếp)',
        'Water' => 'Nước (Cảm xúc · Trực giác)',
    ];

    private const MODALITY_VI = [
        'Cardinal' => 'Thống lĩnh (Khởi xướng)',
        'Fixed' => 'Kiên định (Bền vững)',
        'Mutable' => 'Linh hoạt (Thích nghi)',
    ];

    private const RULER_VI = [
        'Sun' => 'Mặt Trời (Sun)',
        'Moon' => 'Mặt Trăng (Moon)',
        'Mercury' => 'Sao Thủy (Mercury)',
        'Venus' => 'Sao Kim (Venus)',
        'Mars' => 'Sao Hỏa (Mars)',
        'Jupiter' => 'Sao Mộc (Jupiter)',
        'Saturn' => 'Sao Thổ (Saturn)',
        'Uranus' => 'Sao Thiên Vương (Uranus)',
        'Neptune' => 'Sao Hải Vương (Neptune)',
        'Pluto' => 'Sao Diêm Vương (Pluto)',
    ];

    private const SIGN_DEEP_PROFILES = [
        'aries' => [
            'lucky_colors' => ['Đỏ thẫm', 'Cam san hô'], 'lucky_numbers' => [1, 9], 'gemstone' => 'Kim cương / Ruby',
            'love_vi' => 'Yêu hết mình, thẳng thắn và thích cảm giác chinh phục chân thành. Khi cảm thấy được tôn trọng sự độc lập, Bạch Dương là người bảo vệ ấm áp và trung thành.',
            'career_vi' => 'Tỏa sáng ở vai trò khởi xướng, dẫn dắt dự án mới, kinh doanh, thể thao hoặc môi trường đòi hỏi quyết định nhanh và bản lĩnh tiên phong.',
            'money_vi' => 'Kiếm tiền bằng sự xông xáo và nắm bắt cơ hội sớm; cần nguyên tắc trích lập dự phòng trước khi chi tiêu theo cảm hứng.',
            'shadow_vi' => 'Dễ nóng vội, thiếu kiên nhẫn với quy trình chậm hoặc phản ứng trước khi nghe hết câu chuyện.',
        ],
        'taurus' => [
            'lucky_colors' => ['Xanh ngọc lục bảo', 'Nâu đất'], 'lucky_numbers' => [2, 6], 'gemstone' => 'Ngọc lục bảo (Emerald)',
            'love_vi' => 'Chậm rãi nhưng sâu sắc và chung thủy. Kim Ngưu thể hiện tình cảm qua hành động chăm sóc thiết thực, sự ổn định và những trải nghiệm giác quan tinh tế.',
            'career_vi' => 'Xuất sắc trong tài chính, kiến trúc, ẩm thực, nghệ thuật, quản trị vận hành và mọi lĩnh vực cần sự kiên trì tích lũy giá trị bền vững.',
            'money_vi' => 'Có bản năng tích lũy và định giá chất lượng tốt; giàu lên nhờ đầu tư dài hạn và tránh rủi ro mạo hiểm thiếu cơ sở.',
            'shadow_vi' => 'Đôi khi quá cố chấp với vùng an toàn hoặc chậm thích ứng khi hoàn cảnh buộc phải thay đổi.',
        ],
        'gemini' => [
            'lucky_colors' => ['Vàng nhạt', 'Xanh bạc hà'], 'lucky_numbers' => [3, 5], 'gemstone' => 'Mã não (Agate) / Ngọc trai',
            'love_vi' => 'Bị thu hút mạnh bởi trí tuệ, sự hài hước và những cuộc trò chuyện không hồi kết. Cần không gian tự do tinh thần để luôn thấy mới mẻ trong tình yêu.',
            'career_vi' => 'Phù hợp truyền thông, báo chí, công nghệ, giáo dục, tư vấn, đối ngoại và các vị trí cần kết nối đa chiều, xử lý thông tin nhanh.',
            'money_vi' => 'Thường có nhiều nguồn thu song song nhờ sự linh hoạt; nên thiết lập hệ thống theo dõi ngân sách đơn giản để tránh thất thoát lặt vặt.',
            'shadow_vi' => 'Dễ phân tán năng lượng vào quá nhiều ý tưởng cùng lúc mà bỏ dở giai đoạn hoàn thiện cuối.',
        ],
        'cancer' => [
            'lucky_colors' => ['Bạc ánh trăng', 'Trắng ngọc'], 'lucky_numbers' => [2, 7], 'gemstone' => 'Đá Mặt Trăng (Moonstone)',
            'love_vi' => 'Yêu sâu lắng, tận tụy và luôn muốn xây dựng một mái ấm an toàn. Trực giác nhạy bén giúp Cự Giải cảm nhận tâm trạng người thương trước cả khi họ nói ra.',
            'career_vi' => 'Mạnh về quản trị nhân sự, tâm lý, giáo dục, y tế, bất động sản, thiết kế không gian sống và chăm sóc khách hàng cao cấp.',
            'money_vi' => 'Coi trọng quỹ an toàn gia đình và tài sản tích sản; trực giác tốt nhưng cần tránh quyết định tài chính khi tâm trạng đang lo âu.',
            'shadow_vi' => 'Dễ thu mình vào vỏ bọc khi bị tổn thương hoặc ghi nhớ quá lâu những chuyện buồn cũ.',
        ],
        'leo' => [
            'lucky_colors' => ['Vàng hoàng kim', 'Cam ấm'], 'lucky_numbers' => [1, 4], 'gemstone' => 'Đá Peridot / Hổ phách',
            'love_vi' => 'Lãng mạn, hào phóng và rực rỡ. Sư Tử muốn vừa là chỗ dựa vững chắc vừa được người thương ghi nhận và trân trọng chân thành.',
            'career_vi' => 'Nổi bật trong lãnh đạo, sáng tạo nội dung, nghệ thuật biểu diễn, xây dựng thương hiệu, quản trị dự án và khởi nghiệp.',
            'money_vi' => 'Có sức hút tài lộc nhờ uy tín cá nhân; cần cân bằng giữa sự rộng rãi với người thân và kỷ luật đầu tư dài hạn.',
            'shadow_vi' => 'Cái tôi nhạy cảm khi bị góp ý công khai; dễ ôm đồm trách nhiệm vì muốn tự tay kiểm soát chất lượng.',
        ],
        'virgo' => [
            'lucky_colors' => ['Xanh rêu', 'Be tối giản'], 'lucky_numbers' => [5, 8], 'gemstone' => 'Sapphire xanh',
            'love_vi' => 'Thể hiện tình yêu qua sự chu đáo trong từng chi tiết nhỏ. Xử Nữ chung thủy, chân thành và luôn muốn đồng hành để cả hai cùng tốt lên.',
            'career_vi' => 'Tỏa sáng trong phân tích dữ liệu, kỹ thuật, y dược, kiểm toán, biên tập, tối ưu quy trình và nghiên cứu chuyên sâu.',
            'money_vi' => 'Quản lý tài chính cực kỳ khoa học, ít khi chi tiêu bốc đồng; cần học cách tận hưởng thành quả mình tạo ra thay vì lo xa quá mức.',
            'shadow_vi' => 'Dễ tự phê bình khắt khe và cầu toàn quá mức, dẫn đến căng thẳng tinh thần không cần thiết.',
        ],
        'libra' => [
            'lucky_colors' => ['Hồng phấn', 'Xanh pastel'], 'lucky_numbers' => [6, 9], 'gemstone' => 'Đá Opal / Thạch anh hồng',
            'love_vi' => 'Tinh tế, lãng mạn và đề cao sự công bằng, đồng điệu tâm hồn. Thiên Bình hạnh phúc nhất trong mối quan hệ biết lắng nghe và tôn trọng nhau.',
            'career_vi' => 'Xuất sắc ở ngoại giao, luật pháp, thiết kế thẩm mỹ, thời trang, đàm phán đối tác và quản trị trải nghiệm khách hàng.',
            'money_vi' => 'Dễ thu hút cơ hội qua quan hệ hợp tác; lưu ý cân đối ngân sách cho sở thích làm đẹp và trải nghiệm thẩm mỹ.',
            'shadow_vi' => 'Thường do dự trước các quyết định lớn vì cân nhắc quá nhiều góc nhìn hoặc sợ làm phật lòng người khác.',
        ],
        'scorpio' => [
            'lucky_colors' => ['Đen huyền', 'Đỏ rượu vang'], 'lucky_numbers' => [4, 8], 'gemstone' => 'Topaz / Obsidian',
            'love_vi' => 'Yêu sâu thẳm, mãnh liệt và tuyệt đối đề cao sự chân thực. Một khi đã trao niềm tin, Bọ Cạp sẵn sàng đồng hành qua mọi giông bão.',
            'career_vi' => 'Rất hợp với chiến lược, điều tra phân tích, tâm lý học, tài chính đầu tư, an ninh mạng, y khoa chuyên sâu và tái cấu trúc doanh nghiệp.',
            'money_vi' => 'Có tầm nhìn sắc bén về dòng tiền và tài sản ngầm; phát triển mạnh khi biết kết hợp sự quyết đoán với quản trị rủi ro.',
            'shadow_vi' => 'Dễ phòng vệ cao, giữ kín cảm xúc hoặc muốn kiểm soát kết quả thay vì buông bớt sự hoài nghi.',
        ],
        'sagittarius' => [
            'lucky_colors' => ['Tím chàm', 'Xanh lam'], 'lucky_numbers' => [3, 9], 'gemstone' => 'Ngọc lam (Turquoise)',
            'love_vi' => 'Chân thành, phóng khoáng và thích một người đồng hành cùng khám phá thế giới, học hỏi và trưởng thành về tư duy.',
            'career_vi' => 'Phù hợp giáo dục đại học, xuất bản, du lịch, thương mại quốc tế, triết học, diễn giả và các dự án mở rộng thị trường mới.',
            'money_vi' => 'Lạc quan và dám mở rộng tầm nhìn kiếm tiền; nên có công cụ quản lý ngân sách định kỳ để tránh chi tiêu quá tay cho trải nghiệm.',
            'shadow_vi' => 'Đôi khi quá thẳng thắn dễ làm người nhạy cảm chạnh lòng, hoặc nhanh chán với các công việc lặp lại.',
        ],
        'capricorn' => [
            'lucky_colors' => ['Xám than', 'Nâu trầm'], 'lucky_numbers' => [4, 8], 'gemstone' => 'Garnet / Thạch anh khói',
            'love_vi' => 'Chín chắn, có trách nhiệm và coi trọng cam kết lâu dài. Ma Kết ít nói lời hoa mỹ nhưng chứng minh tình yêu bằng sự bền bỉ và che chở thực tế.',
            'career_vi' => 'Sinh ra cho quản trị cấp cao, tài chính, kiến trúc, kỹ thuật hệ thống, pháp chế và xây dựng sự nghiệp đường dài.',
            'money_vi' => 'Một trong những cung xây dựng tài sản bền vững nhất nhờ kỷ luật thép và tư duy đầu tư giá trị theo năm tháng.',
            'shadow_vi' => 'Dễ đặt áp lực thành tích quá nặng lên bản thân và quên cho phép mình nghỉ ngơi, thả lỏng cảm xúc.',
        ],
        'aquarius' => [
            'lucky_colors' => ['Xanh điện quang', 'Bạc'], 'lucky_numbers' => [4, 7], 'gemstone' => 'Thạch anh tím (Amethyst)',
            'love_vi' => 'Đề cao tình bạn làm nền tảng cho tình yêu, tôn trọng cá tính riêng và bị hấp dẫn bởi những tâm hồn độc lập, tiến bộ.',
            'career_vi' => 'Tỏa sáng trong công nghệ, AI, khoa học dữ liệu, đổi mới sáng tạo, hoạt động xã hội và kiến trúc hệ thống tương lai.',
            'money_vi' => 'Tư duy tài chính hiện đại, sớm tiếp cận mô hình mới; cần kiểm chứng thực tế để không bị cuốn vào ý tưởng quá xa rời dòng tiền.',
            'shadow_vi' => 'Đôi khi giữ khoảng cách cảm xúc quá lý trí khiến người thân khó đoán được suy nghĩ thật bên trong.',
        ],
        'pisces' => [
            'lucky_colors' => ['Xanh biển nhạt', 'Tím oải hương'], 'lucky_numbers' => [3, 7], 'gemstone' => 'Aquamarine',
            'love_vi' => 'Dịu dàng, lãng mạn và giàu lòng trắc ẩn. Song Ngư cảm nhận tình yêu bằng tất cả sự tinh tế và sẵn sàng chữa lành cho người mình thương.',
            'career_vi' => 'Phù hợp nghệ thuật, âm nhạc, điện ảnh, thiết kế, trị liệu tâm lý, viết lách và các lĩnh vực nhân văn, sáng tạo.',
            'money_vi' => 'Dòng tiền tốt nhất khi gắn với đam mê sáng tạo và giá trị giúp ích cộng đồng; nên tách riêng quỹ cố định để tránh cho vay/chi tiêu theo cảm tính.',
            'shadow_vi' => 'Dễ hấp thụ năng lượng tiêu cực xung quanh hoặc né tránh thực tế khi áp lực kéo dài.',
        ],
    ];

    private const SIGN_CANON_EXTRA = [
        'aries' => ['house' => 'Nhà 1 (Bản Ngã & Khởi Nguyên)', 'polarity' => 'Dương (Chủ động)', 'archetype' => 'Người Tiên Phong (The Pioneer)', 'psychology' => 'Bạch Dương được dẫn dắt bởi Sao Hỏa và bản năng "Tôi là" (I Am). Động lực sâu xa nhất là được tự chủ, chứng minh năng lực qua hành động trực diện và mở ra những con đường chưa ai đi. Dưới áp lực, Bạch Dương dễ hành động bốc đồng để giải tỏa bức bối; khi trưởng thành, nguồn lửa này trở thành lòng dũng cảm bảo vệ lẽ phải và truyền cảm hứng mạnh mẽ cho tập thể.', 'wellness' => 'Theo Chiêm tinh cổ điển, Bạch Dương chủ vùng đầu, mắt và hệ thần kinh phản xạ: cần tránh làm việc quá khuya, giảm caffeine khi căng thẳng và giải tỏa năng lượng qua vận động thể chất đều đặn.'],
        'taurus' => ['house' => 'Nhà 2 (Giá Trị & Tài Sản)', 'polarity' => 'Âm (Tiếp nhận)', 'archetype' => 'Người Kiến Tạo Bền Vững (The Builder)', 'psychology' => 'Kim Ngưu chịu sự chủ quản của Sao Kim (nguyên tố Đất) với trục tâm lý "Tôi sở hữu & Tôi gìn giữ" (I Have). Bạn tìm kiếm cảm giác an toàn qua chất lượng thực tế, sự trung thực và những giá trị bền lâu. Dưới áp lực, Kim Ngưu có thể trở nên cứng đầu hoặc bám chặt thói quen cũ; khi cân bằng, bạn là biểu tượng của sự vững chãi, thẩm mỹ tinh tế và lòng trung thành hiếm có.', 'wellness' => 'Theo Chiêm tinh cổ điển, Kim Ngưu chủ vùng cổ, họng và tuyến giáp: nên chú ý giữ ấm cổ họng, giãn cơ vai gáy thường xuyên và duy trì chế độ ăn điều độ thay vì ăn uống theo cảm xúc.'],
        'gemini' => ['house' => 'Nhà 3 (Tư Duy & Giao Tiếp)', 'polarity' => 'Dương (Chủ động)', 'archetype' => 'Người Kết Nối Tri Thức (The Messenger)', 'psychology' => 'Song Tử được Sao Thủy chủ quản với trục cốt lõi "Tôi tư duy" (I Think). Tâm trí bạn luôn vận hành nhanh, liên kết thông tin đa chiều và cảm thấy sống động nhất khi được học hỏi, trò chuyện và khám phá góc nhìn mới. Dưới áp lực, Song Tử dễ rơi vào quá tải thông tin và phân tán; khi làm chủ nhịp độ, bạn trở thành cầu nối trí tuệ sắc bén và linh hoạt bậc nhất.', 'wellness' => 'Theo Chiêm tinh cổ điển, Song Tử chủ vùng phổi, cánh tay và hệ thần kinh giao cảm: các bài tập hít thở sâu, thiền ngắn 10 phút và giới hạn đa nhiệm giúp hệ thần kinh phục hồi rất nhanh.'],
        'cancer' => ['house' => 'Nhà 4 (Gia Đình & Cội Nguồn)', 'polarity' => 'Âm (Tiếp nhận)', 'archetype' => 'Người Nuôi Dưỡng & Che Chở (The Nurturer)', 'psychology' => 'Cự Giải do Mặt Trăng chủ quản với trục cốt lõi "Tôi cảm nhận" (I Feel). Thế giới nội tâm của bạn sâu lắng, nhạy bén với bầu không khí cảm xúc xung quanh và luôn khao khát xây dựng một không gian an toàn cho người thân yêu. Dưới áp lực, Cự Giải có xu hướng thu mình vào vỏ bọc phòng vệ; khi trưởng thành, lòng trắc ẩn đi kèm ranh giới lành mạnh biến bạn thành điểm tựa tinh thần vô giá.', 'wellness' => 'Theo Chiêm tinh cổ điển, Cự Giải chủ vùng dạ dày và hệ tiêu hóa: tâm trạng ảnh hưởng trực tiếp tới thể chất, nên ăn uống đúng bữa, giữ tâm lý thoải mái và ngủ đủ giấc là nền tảng sức khỏe.'],
        'leo' => ['house' => 'Nhà 5 (Sáng Tạo & Tự Biểu Đạt)', 'polarity' => 'Dương (Chủ động)', 'archetype' => 'Người Dẫn Dắt Rực Rỡ (The Sovereign)', 'psychology' => 'Sư Tử là cung duy nhất do Mặt Trời chủ quản, mang trục cốt lõi "Tôi kiến tạo bằng trái tim" (I Will). Bạn có nhu cầu tự nhiên được tỏa sáng, tạo dấu ấn cá nhân và lan tỏa sự ấm áp, hào phóng đến mọi người. Dưới áp lực, cái tôi dễ nhạy cảm khi thiếu sự ghi nhận; khi trưởng thành, Sư Tử lãnh đạo bằng sự độ lượng, trung thành và ánh sáng khích lệ người khác cùng tỏa sáng.', 'wellness' => 'Theo Chiêm tinh cổ điển, Sư Tử chủ vùng tim mạch và cột sống lưng trên: nên duy trì các bài tập tốt cho tim mạch, giữ tư thế lưng thẳng và dành thời gian cho sở thích sáng tạo để giải tỏa áp lực.'],
        'virgo' => ['house' => 'Nhà 6 (Chuyên Môn & Phụng Sự)', 'polarity' => 'Âm (Tiếp nhận)', 'archetype' => 'Nhà Tinh Chế Chuẩn Xác (The Craftsperson)', 'psychology' => 'Xử Nữ chịu sự chủ quản của Sao Thủy (nguyên tố Đất) với trục cốt lõi "Tôi phân tích" (I Analyze). Bạn có đôi mắt quan sát tinh tường, khả năng nhận ra sai sót và khao khát làm mọi việc trở nên hữu ích, chỉn chu hơn. Dưới áp lực, Xử Nữ dễ rơi vào vòng lặp tự phê bình và cầu toàn; khi buông bớt sự khắt khe, bạn là chuyên gia đáng tin cậy và tận tâm hiếm có.', 'wellness' => 'Theo Chiêm tinh cổ điển, Xử Nữ chủ hệ tiêu hóa và nhịp sinh học hàng ngày: một lịch trình ăn ngủ khoa học, thực phẩm lành mạnh và học cách nghỉ ngơi không cảm thấy tội lỗi sẽ giúp bạn bền sức.'],
        'libra' => ['house' => 'Nhà 7 (Đối Tác & Hài Hòa)', 'polarity' => 'Dương (Chủ động)', 'archetype' => 'Nhà Ngoại Giao Thẩm Mỹ (The Harmonizer)', 'psychology' => 'Thiên Bình được Sao Kim (nguyên tố Khí) chủ quản với trục cốt lõi "Tôi cân bằng" (I Balance). Bạn nhìn thế giới qua lăng kính công bằng, thẩm mỹ và sự tương hỗ giữa mình với người khác. Dưới áp lực, Thiên Bình dễ do dự vì sợ làm mất hòa khí; khi trưởng thành, bạn giữ được sự lịch thiệp mà vẫn dứt khoát bảo vệ giá trị và lựa chọn của riêng mình.', 'wellness' => 'Theo Chiêm tinh cổ điển, Thiên Bình chủ vùng thắt lưng và thận: nên uống đủ nước, tránh ngồi quá lâu một tư thế và tạo không gian sống hài hòa, thoáng đãng để nuôi dưỡng tinh thần.'],
        'scorpio' => ['house' => 'Nhà 8 (Chuyển Hóa & Chiều Sâu)', 'polarity' => 'Âm (Tiếp nhận)', 'archetype' => 'Nhà Giả Kim Chuyển Hóa (The Alchemist)', 'psychology' => 'Bọ Cạp được Sao Diêm Vương (hiện đại) và Sao Hỏa (cổ điển) chủ quản với trục cốt lõi "Tôi đào sâu bản chất" (I Desire). Bạn không hài lòng với những điều hời hợt mà luôn nhìn thấu động cơ thật phía sau mọi việc. Dưới áp lực, Bọ Cạp dễ giữ tâm thế phòng thủ và muốn kiểm soát; khi trưởng thành, khả năng tái sinh sau thử thách và sự trung thành tuyệt đối tạo nên sức mạnh nội tâm phi thường.', 'wellness' => 'Theo Chiêm tinh cổ điển, Bọ Cạp gắn với cơ chế thải độc và tái tạo năng lượng: việc giải phóng cảm xúc dồn nén qua viết nhật ký, tập luyện cường độ vừa hoặc trò chuyện tin cậy rất quan trọng với sức khỏe tổng thể.'],
        'sagittarius' => ['house' => 'Nhà 9 (Triết Lý & Mở Rộng)', 'polarity' => 'Dương (Chủ động)', 'archetype' => 'Nhà Thám Hiểm Chân Lý (The Explorer)', 'psychology' => 'Nhân Mã do Sao Mộc chủ quản với trục cốt lõi "Tôi nhìn thấy tầm cao" (I See). Bạn luôn hướng về tri thức mới, trải nghiệm rộng mở, tự do tinh thần và ý nghĩa lớn lao phía sau cuộc sống. Dưới áp lực, Nhân Mã dễ bồn chồn, nói thẳng quá mức hoặc muốn thoát ly khỏi khuôn khổ; khi trưởng thành, sự lạc quan kết hợp kỷ luật biến bạn thành người thầy và nhà tiên phong đầy cảm hứng.', 'wellness' => 'Theo Chiêm tinh cổ điển, Nhân Mã chủ vùng hông, đùi và gan: vận động ngoài trời, đi bộ đường dài và duy trì chế độ ăn uống điều độ giúp năng lượng của bạn luôn sung mãn.'],
        'capricorn' => ['house' => 'Nhà 10 (Sự Nghiệp & Đỉnh Cao)', 'polarity' => 'Âm (Tiếp nhận)', 'archetype' => 'Nhà Kiến Trúc Chiến Lược (The Strategist)', 'psychology' => 'Ma Kết được Sao Thổ chủ quản với trục cốt lõi "Tôi xây dựng bền vững" (I Use). Bạn tôn trọng thực tế, thời gian, trách nhiệm và hiểu rằng mọi thành tựu vĩ đại đều cần nền móng kỷ luật. Dưới áp lực, Ma Kết dễ tự gồng gánh và khắt khe với bản thân; khi cân bằng được giữa tham vọng và sự dịu dàng với chính mình, bạn đạt đến đỉnh cao vững vàng và đáng kính nể.', 'wellness' => 'Theo Chiêm tinh cổ điển, Ma Kết chủ hệ xương khớp, đầu gối và da: nên bổ sung vận động giãn khớp, tránh làm việc kiệt sức kéo dài và cho phép bản thân tận hưởng những kỳ nghỉ trọn vẹn.'],
        'aquarius' => ['house' => 'Nhà 11 (Cộng Đồng & Tương Lai)', 'polarity' => 'Dương (Chủ động)', 'archetype' => 'Nhà Cải Cách Hệ Thống (The Visionary)', 'psychology' => 'Bảo Bình do Sao Thiên Vương (hiện đại) và Sao Thổ (cổ điển) chủ quản với trục cốt lõi "Tôi thấu hiểu quy luật" (I Know). Tư duy bạn vượt trước thời đại, độc lập, khách quan và quan tâm đến tiến bộ chung của cộng đồng. Dưới áp lực, Bảo Bình dễ tách rời cảm xúc để giữ an toàn lý trí; khi kết nối được trí tuệ sắc bén với sự ấm áp cá nhân, bạn tạo ra những đổi mới có giá trị nhân văn sâu sắc.', 'wellness' => 'Theo Chiêm tinh cổ điển, Bảo Bình chủ hệ tuần hoàn và vùng cổ chân: nên vận động lưu thông khí huyết đều đặn, ngủ đúng giờ và dành thời gian ngắt kết nối khỏi thiết bị điện tử.'],
        'pisces' => ['house' => 'Nhà 12 (Tiềm Thức & Hợp Nhất)', 'polarity' => 'Âm (Tiếp nhận)', 'archetype' => 'Nghệ Sĩ Giàu Trực Giác (The Mystic)', 'psychology' => 'Song Ngư do Sao Hải Vương (hiện đại) và Sao Mộc (cổ điển) chủ quản với trục cốt lõi "Tôi tin tưởng & cảm thông" (I Believe). Bạn sở hữu trí tưởng tượng phong phú, lòng trắc ẩn sâu sắc và khả năng cảm nhận tinh tế những tầng ý nghĩa vô hình. Dưới áp lực, Song Ngư dễ quá tải bởi cảm xúc của người khác; khi thiết lập được ranh giới rõ ràng và thói quen thực tế, tài năng sáng tạo và chữa lành của bạn tỏa sáng rực rỡ.', 'wellness' => 'Theo Chiêm tinh cổ điển, Song Ngư chủ bàn chân, hệ bạch huyết và chất lượng giấc ngủ: nghỉ ngơi trong không gian yên tĩnh, ngâm chân thư giãn và tránh môi trường ồn ào quá tải giúp tái tạo năng lượng nhanh nhất.'],
    ];

    public function __construct(
        private readonly ZodiacKnowledgeRepository $knowledge,
    ) {}

    public function interpretHoroscope(array $computed, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $sign = $this->knowledge->findSign($computed['sign_code']);
        $themes = $this->knowledge->reflectionThemes();
        $seed = (int) $computed['deterministic_seed'];
        $meta = $this->knowledge->metadata();
        $deep = self::SIGN_DEEP_PROFILES[$sign['code']] ?? self::SIGN_DEEP_PROFILES['aries'];
        $extra = self::SIGN_CANON_EXTRA[$sign['code']] ?? self::SIGN_CANON_EXTRA['aries'];

        $overview = $themes['overview'][$seed % count($themes['overview'])][$lang];
        $work = $themes['work'][($seed >> 2) % count($themes['work'])][$lang];
        $relationships = $themes['relationships'][($seed >> 4) % count($themes['relationships'])][$lang];

        $financePool = [
            'vi' => [
                'Dòng tiền giữ nhịp ổn định; ưu tiên rà soát các khoản chi định kỳ và tích lũy cho mục tiêu dài hạn thay vì quyết định vội.',
                'Có tín hiệu thuận lợi từ năng lực chuyên môn hoặc dự án phụ; hãy định giá đúng công sức của bạn và ghi chép rõ ràng.',
                'Thích hợp để sắp xếp lại ngân sách, tránh mua sắm theo cảm xúc nhất thời và ưu tiên giá trị sử dụng lâu dài.',
            ],
            'en' => [
                'Cash flow stays steady; review recurring expenses and favor long-term reserves over impulse decisions.',
                'Constructive financial momentum comes from core expertise; value your work clearly and track commitments.',
                'A good window to rebalance your budget and prioritize durable utility over short-term spending.',
            ],
        ];
        $healthPool = [
            'vi' => [
                'Chú ý chất lượng giấc ngủ và nhịp thở; dành 15–20 phút vận động nhẹ hoặc đi bộ ngoài trời giúp giải tỏa căng thẳng rất tốt.',
                'Cơ thể cần nhịp sinh học đều đặn hơn; uống đủ nước và giãn cơ cổ vai gáy sau mỗi khung giờ làm việc tập trung.',
                'Tinh thần dễ nhạy cảm hơn thường lệ; hãy giảm thời gian lướt màn hình trước khi ngủ để tái tạo năng lượng sâu.',
            ],
            'en' => [
                'Prioritize sleep quality and breathing space; 15–20 minutes of gentle movement resets your nervous system.',
                'Keep steady daily rhythms, hydrate well, and stretch between deep focus blocks.',
                'Reduce screen time before rest to recharge mental clarity and emotional resilience.',
            ],
        ];

        $finance = $financePool[$lang][($seed >> 3) % count($financePool[$lang])];
        $health = $healthPool[$lang][($seed >> 5) % count($healthPool[$lang])];

        // Deterministic 65..96 energy scores per sign + period
        $energyScores = [
            'love' => 68 + ($seed % 28),
            'career' => 66 + (($seed >> 3) % 30),
            'finance' => 65 + (($seed >> 6) % 29),
            'health' => 70 + (($seed >> 9) % 26),
        ];

        $scenarioCases = [
            [
                'case' => '♥ Tình cảm — Nếu bạn đang độc thân',
                'detail' => $energyScores['love'] >= 80
                    ? "Vận đào hoa của {$sign['name_i18n']['vi']} giai đoạn này khá sáng ({$energyScores['love']}%): dễ có duyên trò chuyện hợp gu qua bạn bè, công việc hoặc sở thích chung. Cứ cởi mở tự nhiên, đừng quá dè chừng."
                    : "Giai đoạn này ({$energyScores['love']}%) thích hợp để bạn chăm chút bản thân và hiểu rõ mình thật sự cần một người như thế nào hơn là vội bước vào mối quan hệ chỉ để đỡ trống trải.",
            ],
            [
                'case' => '💍 Tình cảm — Nếu bạn đang trong mối quan hệ / đã kết hôn',
                'detail' => $energyScores['love'] >= 80
                    ? "Hai bạn dễ tìm được tiếng nói chung và chia sẻ thoải mái hơn. Hãy tận dụng nhịp ấm áp này để dành thời gian chất lượng bên nhau hoặc bàn kế hoạch chung."
                    : "Dễ phát sinh hiểu lầm nhỏ vì bận rộn hoặc ngại nói thẳng. Một cuộc trò chuyện nhẹ nhàng, lắng nghe nhau trước khi phản ứng sẽ giúp hóa giải rất nhanh.",
            ],
            [
                'case' => '💼 Công việc — Nếu bạn đang đi làm ổn định',
                'detail' => $energyScores['career'] >= 80
                    ? "Hiệu suất công việc ở mức cao ({$energyScores['career']}%): thích hợp đề xuất ý tưởng mới, chốt dự án quan trọng hoặc thể hiện năng lực với cấp trên."
                    : "Nên tập trung làm chắc các đầu việc cốt lõi và kiểm tra kỹ chi tiết trước khi nộp, tránh ôm quá nhiều việc cùng lúc gây mệt.",
            ],
            [
                'case' => '🚀 Công việc — Nếu bạn đang tìm việc / kinh doanh tự do',
                'detail' => $energyScores['career'] >= 80
                    ? "Tín hiệu mở rộng tốt: mạnh dạn gửi hồ sơ, liên hệ khách hàng hoặc kết nối đối tác mới để nắm bắt cơ hội."
                    : "Hãy rà lại hồ sơ/dịch vụ, tối ưu thế mạnh riêng và giữ chắc tệp khách hàng cũ trước khi đầu tư mở rộng lớn.",
            ],
        ];

        return [
            'interpretation' => [
                'sign_code' => $sign['code'],
                'sign_name' => $sign['name_i18n'][$lang],
                'symbol' => $sign['symbol'],
                'element' => $sign['element'],
                'element_vi' => self::ELEMENT_VI[$sign['element']] ?? $sign['element'],
                'modality' => $sign['modality'],
                'modality_vi' => self::MODALITY_VI[$sign['modality']] ?? $sign['modality'],
                'ruler' => $sign['ruler'],
                'ruler_vi' => self::RULER_VI[$sign['ruler']] ?? $sign['ruler'],
                'date_range' => "{$sign['start']} → {$sign['end']}",
                'period' => $computed['period'],
                'period_key' => $computed['period_key'],
                'energy_scores' => $energyScores,
                'scenario_cases' => $scenarioCases,
                'sign_profile' => [
                    'archetype' => $extra['archetype'],
                    'natural_house' => $extra['house'],
                    'polarity' => $extra['polarity'],
                    'traits' => $sign['traits_i18n'][$lang],
                    'strengths' => $sign['strengths_i18n'][$lang],
                    'growth' => $sign['growth_i18n'][$lang],
                    'shadow' => $deep['shadow_vi'],
                    'psychology' => $extra['psychology'],
                    'wellness' => $extra['wellness'],
                    'love_style' => $deep['love_vi'],
                    'career_style' => $deep['career_vi'],
                    'money_style' => $deep['money_vi'],
                    'lucky_colors' => $deep['lucky_colors'],
                    'lucky_numbers' => $deep['lucky_numbers'],
                    'gemstone' => $deep['gemstone'],
                ],
                'sections' => [
                    'overview' => $overview,
                    'work' => $work,
                    'relationships' => $relationships,
                    'finance' => $finance,
                    'health' => $health,
                    'growth_reminder' => $sign['growth_i18n'][$lang],
                ],
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => [[
                'system_type' => 'HOROSCOPE',
                'canonical_code' => 'ZODIAC_'.strtoupper($sign['code']),
                'source_reference' => $meta['references'][0],
                'data_version' => $meta['version'],
            ]],
        ];
    }

    public function interpretCompatibility(array $computed, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $signA = $this->knowledge->findSign($computed['sign_a']);
        $signB = $this->knowledge->findSign($computed['sign_b']);
        $meta = $this->knowledge->metadata();
        $score = (int) $computed['harmony_score'];

        $summaryMap = [
            'ELEMENTAL_HARMONY' => [
                'vi' => 'Góc Tam Hợp (120°) cùng nguyên tố tạo dòng chảy tự nhiên, dễ thấu hiểu nhịp độ, cảm xúc và giá trị sống của nhau ngay từ lần đầu tiếp xúc.',
                'en' => 'Trine (120°) within the same element creates natural flow and shared instinctive understanding.',
            ],
            'COMPLEMENTARY_FLOW' => [
                'vi' => 'Góc Lục Hợp (60°) mang lại sự bổ trợ tích cực: hai cung khơi gợi điểm mạnh của nhau, dễ hợp tác xây dựng cả tình cảm lẫn công việc.',
                'en' => 'Sextile (60°) brings constructive synergy where each sign activates the other’s strengths.',
            ],
            'POLAR_BALANCE' => [
                'vi' => 'Góc Đối Xung (180°) tạo sức hút bổ khuyết cực mạnh như hai mảnh ghép đối lập; chìa khóa là tôn trọng khác biệt để cùng cân bằng.',
                'en' => 'Opposition (180°) creates magnetic polarity; mutual respect turns contrast into balance.',
            ],
            'MIRROR' => [
                'vi' => 'Đồng cung (0°) giúp dễ đồng cảm sâu sắc nhưng cũng cần lưu ý tránh nhân đôi điểm nóng hoặc sự cố chấp giống nhau.',
                'en' => 'Same-sign conjunction (0°) brings instant recognition while inviting mindfulness around shared blind spots.',
            ],
            'DYNAMIC_TENSION' => [
                'vi' => 'Góc Vuông (90°) tạo động lực trưởng thành mạnh qua cọ xát; khi cả hai giao tiếp thẳng thắn và kiên nhẫn, đây lại là cặp đôi thúc đẩy nhau tiến xa.',
                'en' => 'Square (90°) generates catalytic growth through friction; clear communication and patience unlock its potential.',
            ],
        ];

        $defaultText = [
            'vi' => 'Hai cung có góc tiếp cận khác biệt, đòi hỏi sự lắng nghe chủ động và tôn trọng nhịp sống riêng để tìm ra sự hòa hợp bền vững.',
            'en' => 'These signs approach life differently, rewarding curious listening and deliberate adjustment.',
        ];

        $adviceMap = [
            'ELEMENTAL_HARMONY' => 'Đừng quá chủ quan vì sự ăn ý ban đầu — hãy vẫn duy trì những cuộc trò chuyện sâu để cả hai cùng làm mới mối quan hệ.',
            'COMPLEMENTARY_FLOW' => 'Hãy tận dụng sự bổ trợ tự nhiên này trong các kế hoạch chung và luôn ghi nhận góc nhìn sáng tạo của đối phương.',
            'POLAR_BALANCE' => 'Thay vì tranh đúng sai, hãy xem điểm khác biệt của đối phương chính là phần còn thiếu giúp bạn hoàn thiện hơn.',
            'MIRROR' => 'Học cách nhường nhịp khi cả hai cùng căng thẳng; chia sẻ rõ vai trò sẽ giúp hai bạn phát huy gấp đôi sức mạnh.',
            'DYNAMIC_TENSION' => 'Thống nhất nguyên tắc giao tiếp bình tĩnh khi bất đồng; sự kiên nhẫn chính là chìa khóa biến thử thách thành gắn kết.',
        ];

        $summary = ($summaryMap[$computed['dynamic_code']] ?? $defaultText)[$lang];

        $breakdown = [
            'love' => min(98, max(52, $score + ($signA['element'] === $signB['element'] ? 4 : -2))),
            'communication' => min(98, max(50, $score + (in_array('Air', [$signA['element'], $signB['element']], true) ? 6 : -3))),
            'trust' => min(98, max(54, $score + (in_array('Earth', [$signA['element'], $signB['element']], true) ? 5 : 1))),
            'teamwork' => min(98, max(50, $score + ($signA['modality'] !== $signB['modality'] ? 4 : -4))),
        ];

        return [
            'interpretation' => [
                'pair_label' => "{$signA['name_i18n'][$lang]} {$signA['symbol']} × {$signB['name_i18n'][$lang]} {$signB['symbol']}",
                'harmony_score' => $score,
                'aspect' => $computed['aspect_name'],
                'elements_pair' => "{$signA['element']} × {$signB['element']}",
                'breakdown' => $breakdown,
                'summary' => $summary,
                'advice' => $adviceMap[$computed['dynamic_code']] ?? 'Dành thời gian lắng nghe và tôn trọng nhịp độ khác nhau của nhau để nuôi dưỡng sự thấu hiểu.',
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => [
                [
                    'system_type' => 'HOROSCOPE',
                    'canonical_code' => 'ZODIAC_'.strtoupper($signA['code']),
                    'source_reference' => $meta['references'][0],
                    'data_version' => $meta['version'],
                ],
                [
                    'system_type' => 'HOROSCOPE',
                    'canonical_code' => 'ZODIAC_'.strtoupper($signB['code']),
                    'source_reference' => $meta['references'][0],
                    'data_version' => $meta['version'],
                ],
            ],
        ];
    }
}
