<?php

namespace App\Modules\Divination\TuVi\Engines;

use App\Modules\Divination\Shared\Services\ReadingRecorder;

class TuViInterpretationEngine
{
    /**
     * Classical 14 Main Stars (Tử Vi Đẩu Số Toàn Thư & Nam Phái - Vân Đằng Thái Thứ Lang).
     */
    private const MAIN_STAR_CANON = [
        'Tử Vi' => [
            'hoa_khi' => 'Sao Thủ Lĩnh (Tử Vi — thích tự làm chủ)',
            'element' => 'Âm Thổ',
            'core' => 'Tử Vi là ngôi vua trong 14 Chính Tinh, chủ về uy quyền, năng lực bao quát, trọng danh dự, có phẩm chất dẫn dắt và khả năng giải ách trừ tai. Người có Tử Vi thủ Mệnh thường chững chạc, suy nghĩ sâu xa, thích làm chủ công việc thay vì chịu sự gò bó.',
            'career' => 'Rất hợp quản trị cấp cao, điều hành doanh nghiệp, hoạch định chiến lược, cơ quan công quyền hoặc vị trí đứng đầu chuyên môn. Khi hội Tả Phù – Hữu Bật – Thiên Tướng tạo thế "Quân Thần Khánh Hội" càng dễ đạt địa vị vững chắc.',
            'wealth' => 'Tài lộc đến từ uy tín, vị thế và khả năng điều phối nguồn lực lớn hơn là lao động tay chân đơn lẻ; càng đi cùng Thiên Phủ hoặc Lộc Tồn càng dễ tích sản bền vững.',
            'love' => 'Trong tình cảm có xu hướng nghiêm túc, chọn bạn đời có phẩm chất tương xứng và biết tôn trọng thể diện của nhau; cần tiết chế sự gia trưởng hoặc kỳ vọng quá cao để hôn nhân thêm ấm áp.',
            'remedy' => 'Tránh cô độc tự quyết ("Cô Quân"): hãy chủ động lắng nghe cộng sự, dùng người tài và giữ tâm khiêm hạ thì uy tín càng bền lâu.',
        ],
        'Thiên Cơ' => [
            'hoa_khi' => 'Sao Trí Tuệ & Mưu Lược (Thiên Cơ)',
            'element' => 'Âm Mộc',
            'core' => 'Thiên Cơ là sao chủ về trí tuệ sắc bén, mưu lược, khả năng phân tích nhanh, thiện lương và giàu lòng nhân ái. Đây là ngôi sao của sự vận động, đổi mới, giỏi lập kế hoạch và xử lý vấn đề phức tạp.',
            'career' => 'Xuất sắc ở vai trò cố vấn, kiến trúc sư hệ thống, công nghệ, kỹ thuật, nghiên cứu, giáo dục, truyền thông hoặc tham mưu chiến lược. Thiên Cơ mạnh về "trí lực" hơn là tranh đấu trực diện.',
            'wealth' => 'Kiếm tiền nhờ chất xám, sự nhạy bén với xu hướng và kỹ năng chuyên môn; dòng tiền thường luân chuyển liên tục nên cần kỷ luật tích lũy dài hạn.',
            'love' => 'Tâm hồn nhạy cảm, tinh tế, cần người bạn đời đồng điệu về tư duy và biết chia sẻ; nên tránh suy nghĩ quá nhiều (lo xa) gây tự tạo áp lực trong quan hệ.',
            'remedy' => 'Rèn sự kiên định để không "đứng núi này trông núi nọ"; khi đã chọn đúng hướng, hãy theo đuổi đến cùng để biến trí tuệ thành thành quả thực tế.',
        ],
        'Thái Dương' => [
            'hoa_khi' => 'Sao Danh Tiếng & Tỏa Sáng (Thái Dương)',
            'element' => 'Dương Hỏa',
            'core' => 'Thái Dương tượng trưng cho ánh sáng mặt trời: quang minh chính đại, nhiệt huyết, hào phóng, thích cống hiến và có sức ảnh hưởng công chúng mạnh mẽ. Bản tính thẳng thắn, không thích khuất tất.',
            'career' => 'Vượng nhất về danh tiếng, uy tín và các ngành hướng ra cộng đồng: quản lý, truyền thông, giáo dục, ngoại giao, luật pháp, năng lượng, thương hiệu cá nhân. Hợp vị trí cần sự minh bạch và tầm nhìn rộng.',
            'wealth' => 'Thường "Quý trọng hơn Phú" (danh tiếng đi trước, tiền bạc theo sau); tiền tài đến từ uy tín nghề nghiệp và sự rộng lượng kết nối.',
            'love' => 'Yêu nồng nhiệt, thẳng thắn và thích che chở người thương; cần chú ý cân bằng thời gian giữa công việc xã hội và gia đình để đối phương không cảm thấy bị bỏ quên.',
            'remedy' => 'Tránh ôm đồm quá nhiều việc vì cả nể hoặc muốn gánh vác thay người khác, dễ lao tâm tổn sức.',
        ],
        'Vũ Khúc' => [
            'hoa_khi' => 'Sao Tiền Bạc & Thực Tế (Vũ Khúc)',
            'element' => 'Âm Kim',
            'core' => 'Vũ Khúc là chính tài tinh mạnh nhất trong Tử Vi, chủ về sự quyết đoán, thực tế, kỷ luật sắt đá, nói đi đôi với làm và năng lực quản trị tài chính xuất sắc. Tính tình thẳng thắn, trọng hiệu quả.',
            'career' => 'Rất hợp tài chính, ngân hàng, kế toán – kiểm toán, đầu tư, kinh doanh thương mại, kỹ thuật cơ khí, công nghệ lõi và quản trị vận hành. Làm việc có nguyên tắc và sức bền cực cao.',
            'wealth' => 'Có duyên tích lũy tài sản thực chất qua lao động chuyên sâu và đầu tư kỷ luật; đặc biệt mạnh khi đi cùng Thiên Phủ, Lộc Tồn hoặc Hóa Lộc.',
            'love' => 'Vũ Khúc mang tính "Quả Tú" (hơi khô khan, ít nói lời hoa mỹ) nên dễ bị hiểu lầm là lạnh lùng; học cách bày tỏ sự quan tâm mềm mại sẽ giúp tình cảm rất bền chặt.',
            'remedy' => 'Dung hòa giữa lý trí và cảm xúc; đừng đặt tiêu chuẩn hiệu suất quá cứng nhắc lên người thân.',
        ],
        'Thiên Đồng' => [
            'hoa_khi' => 'Sao Phúc Hậu & Lạc Quan (Thiên Đồng)',
            'element' => 'Dương Thủy',
            'core' => 'Thiên Đồng là sao phúc thọ, chủ về sự ôn hòa, nhân hậu, lạc quan, tâm hồn trẻ trung và thích sự hài hòa. Người có Thiên Đồng thường dễ gần, giàu lòng trắc ẩn và có khả năng hóa giải căng thẳng.',
            'career' => 'Phù hợp lĩnh vực dịch vụ, chăm sóc sức khỏe, giáo dục, nghệ thuật, ẩm thực, du lịch, nhân sự và các môi trường đề cao văn hóa hợp tác. Thường phát triển tốt hơn ở trung vận sau khi đã có trải nghiệm.',
            'wealth' => 'Tài vận êm đềm, "bạch thủ thành gia" (tự tay gây dựng từ nhỏ đến lớn), có quý nhân giúp đỡ lúc cần; cần tránh tâm lý an phận quá sớm.',
            'love' => 'Lãng mạn, dịu dàng, coi trọng cảm giác ấm áp và sự đồng cảm; dễ tạo không khí vui vẻ trong gia đình.',
            'remedy' => 'Rèn luyện tính kỷ luật và sự dứt khoát trước áp lực; một chút thử thách lại là chất xúc tác giúp Thiên Đồng bứt phá mạnh mẽ.',
        ],
        'Liêm Trinh' => [
            'hoa_khi' => 'Sao Cá Tính & Sức Hút (Liêm Trinh)',
            'element' => 'Âm Hỏa',
            'core' => 'Liêm Trinh là ngôi sao sắc sảo, giàu đam mê, có nguyên tắc nội tại rõ ràng, cá tính mạnh và sức hút tự nhiên (Thứ Đào Hoa). Vừa có năng lực tổ chức kỷ luật vừa có óc thẩm mỹ tinh tế.',
            'career' => 'Rất hợp quản trị tổ chức, pháp chế, kiểm soát rủi ro, thiết kế sáng tạo, công nghệ, đối ngoại hoặc kinh doanh thương hiệu. Năng lực xử lý tình huống nhạy bén và quyết liệt.',
            'wealth' => 'Kiếm tiền nhờ bản lĩnh cạnh tranh, sự khéo léo trong giao dịch và khả năng nắm bắt thị trường; cần tuân thủ chặt chẽ quy chuẩn pháp lý và hợp đồng.',
            'love' => 'Yêu sâu đậm, mãnh liệt và đòi hỏi sự chung thủy tuyệt đối; dễ ghen hoặc tự làm tổn thương nếu mất niềm tin.',
            'remedy' => 'Giữ sự điềm tĩnh khi gặp chuyện trái ý, tránh cố chấp hoặc phản ứng cực đoan; biết buông nhẹ thì Liêm Trinh phát huy tối đa khí chất thanh liêm và bản lĩnh.',
        ],
        'Thiên Phủ' => [
            'hoa_khi' => 'Sao Giữ Tiền & Ổn Định (Thiên Phủ)',
            'element' => 'Dương Thổ',
            'core' => 'Thiên Phủ là kho tàng của trời đất, chủ về sự điềm đạm, khoan dung, thận trọng, giỏi giữ gìn và phát triển tài sản bền vững. Khác với Tử Vi thích khai mở, Thiên Phủ mạnh về bảo toàn và xây nền vững chắc.',
            'career' => 'Xuất sắc trong quản trị tài sản, ngân hàng, bất động sản, điều hành tổ chức lớn, chuỗi cung ứng và quản trị rủi ro. Phong thái chững chạc tạo sự tin cậy cao.',
            'wealth' => 'Là sao "Lộc Khố" điển hình: giỏi quản lý ngân sách, tích lũy tài sản cố định và giữ tiền rất chắc; ít khi rơi vào cảnh túng thiếu kéo dài.',
            'love' => 'Ấm áp, chu đáo, coi trọng nền nếp gia đình và sự ổn định lâu dài; biết chăm lo đời sống vật chất lẫn tinh thần cho người thương.',
            'remedy' => 'Tránh quá bảo thủ hoặc ngại thay đổi khi thị trường chuyển dịch; chủ động cập nhật cái mới sẽ giúp kho tài nguyên ngày càng sinh sôi.',
        ],
        'Thái Âm' => [
            'hoa_khi' => 'Sao Tích Lũy & Tinh Tế (Thái Âm)',
            'element' => 'Âm Thủy',
            'core' => 'Thái Âm tượng trưng cho ánh trăng: dịu dàng, sâu lắng, tinh tế, giàu trực giác và có khiếu thẩm mỹ cao. Người có Thái Âm thường sống nội tâm, chu đáo, kiên trì tích lũy âm thầm nhưng chắc chắn.',
            'career' => 'Hợp tài chính – đầu tư, bất động sản, nghệ thuật, thiết kế, văn học, tâm lý, chăm sóc sắc đẹp và các ngành cần sự tinh tế, bền bỉ.',
            'wealth' => 'Chủ về "Phú" (tài sản, nhà đất, tích lũy ngầm); càng về trung và hậu vận tài sản càng dày dặn nhờ chiến lược chắc chắn.',
            'love' => 'Lãng mạn, sâu sắc, nặng tình cảm gia đình; đôi khi dễ suy tư thầm lặng thay vì nói thẳng mong muốn của mình.',
            'remedy' => 'Mở lòng chia sẻ cảm xúc nhiều hơn, tránh để những lo âu nội tâm kéo dài ảnh hưởng đến giấc ngủ và tinh thần.',
        ],
        'Tham Lang' => [
            'hoa_khi' => 'Sao Đào Hoa & Đa Tài (Tham Lang)',
            'element' => 'Dương Mộc / Thủy',
            'core' => 'Tham Lang là ngôi sao đa tài, giao tiếp cuốn hút, nhạy bén với nhân tình thế thái, giàu khát vọng trải nghiệm và học hỏi đa lĩnh vực (từ kinh doanh, nghệ thuật đến triết học, huyền học).',
            'career' => 'Tỏa sáng trong kinh doanh, bán hàng, marketing, giải trí, đối ngoại, thương mại, thiết kế hoặc tư vấn. Giỏi xây dựng mạng lưới quan hệ và nắm bắt tâm lý khách hàng.',
            'wealth' => 'Có khả năng tạo ra những bước nhảy vọt về tài chính khi gặp đúng thời cơ (đặc biệt khi hội Hỏa Tinh/Linh Tinh); cần kiểm soát chi tiêu theo cảm hứng.',
            'love' => 'Đào hoa, hấp dẫn và giàu cảm xúc; cần giữ sự chung thủy và ranh giới rõ ràng để tránh rắc rối tình cảm.',
            'remedy' => 'Tập trung đào sâu 1–2 thế mạnh cốt lõi thay vì ôm quá nhiều đam mê cùng lúc; hướng năng lượng Tham Lang vào sáng tạo và tri thức thì thành tựu rất lớn.',
        ],
        'Cự Môn' => [
            'hoa_khi' => 'Sao Ăn Nói & Phân Tích Sâu (Cự Môn)',
            'element' => 'Âm Thủy',
            'core' => 'Cự Môn chủ về ngôn ngữ, tư duy phản biện sắc bén, khả năng nhìn thấu điểm khuất lấp và đào sâu bản chất vấn đề. Người có Cự Môn có trí nhớ tốt, cẩn trọng và rất giỏi phân tích.',
            'career' => 'Rất hợp luật sư, giảng viên, nhà báo, chuyên gia phân tích, tư vấn, phiên dịch, bán hàng chuyên sâu hoặc nghiên cứu khoa học ("dùng lời nói và trí tuệ để lập nghiệp").',
            'wealth' => 'Tài lộc đến từ năng lực thuyết phục, chuyên môn sâu và khả năng đàm phán; càng trải nghiệm nhiều càng sắc sảo.',
            'love' => 'Coi trọng sự minh bạch và thành thật; dễ nảy sinh tranh luận nếu cả hai không lắng nghe kỹ nhau.',
            'remedy' => 'Tu khẩu đức: nói lời chân thành nhưng mềm mỏng, tránh đa nghi hoặc tranh thắng thua bằng lời nói thì Cự Môn hóa thành ngôi sao trí tuệ xuất chúng.',
        ],
        'Thiên Tướng' => [
            'hoa_khi' => 'Sao Uy Tín & Hỗ Trợ Giỏi (Thiên Tướng)',
            'element' => 'Dương Thủy',
            'core' => 'Thiên Tướng là "Ấn tín của nhà vua", chủ về sự trung thực, công minh, trọng chữ tín, lịch thiệp và giàu lòng nghĩa hiệp. Người có Thiên Tướng luôn giữ phong thái chỉn chu, đáng tin cậy.',
            'career' => 'Xuất sắc ở vai trò quản lý vận hành, giám đốc điều hành (COO), nhân sự, đối ngoại, pháp lý, hành chính công hoặc trợ lý chiến lược cấp cao.',
            'wealth' => 'Thu nhập ổn định, minh bạch và tăng trưởng đều theo uy tín; dễ được cấp trên hoặc đối tác tin giao trọng trách tài chính.',
            'love' => 'Chân thành, chu đáo, trọng nghĩa tình và biết giữ gìn hình ảnh gia đình; dễ tìm được bạn đời tương xứng về nền tảng.',
            'remedy' => 'Mạnh dạn khẳng định chính kiến cá nhân thay vì quá nhường nhịn hoặc phụ thuộc vào môi trường xung quanh.',
        ],
        'Thiên Lương' => [
            'hoa_khi' => 'Sao Chín Chắn & Che Chở (Thiên Lương)',
            'element' => 'Dương Mộc',
            'core' => 'Thiên Lương là ngôi sao che chở, chín chắn, trọng đạo lý, giàu lòng bao dung và có khí chất của bậc thầy/người cố vấn. Có năng lực hóa giải khó khăn và giữ sự điềm tĩnh trước biến cố.',
            'career' => 'Rất hợp giáo dục, y dược, cố vấn chiến lược, kiểm soát chất lượng, công tác xã hội, luật pháp và quản trị rủi ro. Càng lớn tuổi uy tín và sức ảnh hưởng càng cao.',
            'wealth' => 'Không quá đặt nặng chuyện làm giàu bằng mọi giá, nhưng tiền bạc thường đủ đầy và bền vững nhờ thanh danh tốt và sự tích lũy cẩn trọng.',
            'love' => 'Chín chắn, giàu trách nhiệm và hay chăm lo cho người thương như người anh/chị lớn; cần tránh góp ý quá nghiêm khắc khiến đối phương cảm thấy bị dạy bảo.',
            'remedy' => 'Linh hoạt đón nhận góc nhìn trẻ trung mới mẻ, tránh cứng nhắc theo nguyên tắc cũ.',
        ],
        'Thất Sát' => [
            'hoa_khi' => 'Sao Bản Lĩnh & Độc Lập (Thất Sát)',
            'element' => 'Âm Kim / Hỏa',
            'core' => 'Thất Sát là vị đại tướng nơi sa trường: độc lập, dũng cảm, quyết liệt, thẳng thắn và không khuất phục trước nghịch cảnh. Sống có hoài bão lớn và luôn tự lực cánh sinh.',
            'career' => 'Phù hợp kinh doanh độc lập, khởi nghiệp, kỹ thuật, công nghệ, quản trị dự án áp lực cao, thể thao, quân đội/an ninh hoặc tái cấu trúc doanh nghiệp. Rất giỏi mở thị trường mới.',
            'wealth' => 'Tài vận có tính đột phá mạnh, dám mạo hiểm có tính toán; thành công lớn thường đến sau khi đã vượt qua những thử thách tôi luyện bản lĩnh.',
            'love' => 'Yêu dứt khoát, chân thật và bảo vệ người thương mạnh mẽ; cần học cách mềm mại và kiên nhẫn hơn khi xảy ra bất đồng.',
            'remedy' => 'Kiểm soát sự nóng vội và cái tôi quá mạnh; dùng bản lĩnh đi kèm chiến lược dài hơi thì Thất Sát lập nên đại nghiệp.',
        ],
        'Phá Quân' => [
            'hoa_khi' => 'Sao Tiên Phong Đổi Mới (Phá Quân)',
            'element' => 'Âm Thủy',
            'core' => 'Phá Quân là ngôi sao tiên phong phá cũ lập mới, sáng tạo không theo lối mòn, giàu năng lượng hành động và dám dấn thân vào lĩnh vực chưa ai làm. Tính cách phóng khoáng, ghét sự tù túng.',
            'career' => 'Hợp khởi nghiệp, đổi mới sản phẩm, kiến trúc/xây dựng, công nghệ đột phá, nghệ thuật đương đại, cải tổ quy trình và mở rộng thị trường mới.',
            'wealth' => 'Dòng tiền có biên độ dao động ("phá trước, thành sau"): đầu tư mạnh tay cho dự án mới nên bắt buộc phải có quỹ dự phòng tách biệt.',
            'love' => 'Mạnh mẽ, nồng nhiệt nhưng cần không gian tự do và một người bạn đời thấu hiểu cá tính đổi mới; tránh thay đổi quyết định quá đột ngột.',
            'remedy' => 'Trước khi "phá bỏ cái cũ", hãy chuẩn bị sẵn nền móng cho "cái mới" để giảm hao tổn công sức và tài chính.',
        ],
    ];

    private const PALACE_DOMAINS_VI = [
        'MENH' => ['domain' => 'Bản chất cốt lõi, khí chất, tư duy, ngoại hình tổng quát và định hướng xuyên suốt cuộc đời (đặc biệt rõ ở tiền vận trước 30 tuổi).', 'advice' => 'Hiểu rõ cấu trúc cung Mệnh giúp bạn chọn đúng môi trường phát huy sở trường thay vì gồng mình theo khuôn mẫu của người khác.'],
        'PHU_MAU' => ['domain' => 'Mối quan hệ với cha mẹ, người lớn tuổi, cấp trên trực tiếp, thầy cô và nền tảng giáo dục gia đình.', 'advice' => 'Giữ sự hiếu thuận, tôn trọng và giao tiếp cởi mở với bậc tiền bối giúp mở rộng phúc khí và quý nhân nâng đỡ.'],
        'PHUC_DUC' => ['domain' => 'Đời sống tinh thần, phúc khí dòng họ, mức độ bình an nội tâm, trực giác và khả năng hưởng thụ thành quả (xung chiếu trực tiếp cung Tài Bạch).', 'advice' => 'Phúc Đức là gốc rễ của Tài Bạch: nuôi dưỡng tâm thiện, biết ơn và giữ đời sống tinh thần cân bằng sẽ tự nhiên hút tài lộc bền vững.'],
        'DIEN_TRACH' => ['domain' => 'Nhà cửa, đất đai, nơi làm việc, khả năng tích lũy tài sản cố định và không khí hòa thuận trong mái ấm.', 'advice' => 'Chăm chút không gian sống thoáng sạch và duy trì thói quen tích sản dài hạn giúp nền tảng gia cư ngày càng vững vàng.'],
        'QUAN_LOC' => ['domain' => 'Sự nghiệp, năng lực chuyên môn, phong cách làm việc, con đường thăng tiến và uy tín xã hội (nằm trong Tam Hợp Mệnh – Tài – Quan).', 'advice' => 'Chọn nghề phù hợp hành khí Chính Tinh cung Quan Lộc và xây uy tín từ kết quả thực tế sẽ giúp sự nghiệp tiến xa bền bỉ.'],
        'NO_BOC' => ['domain' => 'Bạn bè, đồng nghiệp, cộng sự, khách hàng và mạng lưới quan hệ xã hội hỗ trợ hoặc cạnh tranh quanh bạn.', 'advice' => 'Kết giao chọn lọc, minh bạch quyền lợi khi hợp tác và giữ chữ tín giúp biến mạng lưới Nô Bộc thành quý nhân.'],
        'THIEN_DI' => ['domain' => 'Khả năng xuất hành, đi xa lập nghiệp, hình ảnh của bạn trong mắt xã hội và mức độ gặp quý nhân bên ngoài (xung chiếu trực tiếp cung Mệnh).', 'advice' => 'Chủ động bước ra khỏi vùng an toàn, giữ thái độ cởi mở và lịch thiệp khi giao tiếp bên ngoài sẽ mang lại nhiều cơ duyên bất ngờ.'],
        'TAT_ACH' => ['domain' => 'Thể chất bẩm sinh, điểm nhạy cảm về sức khỏe, cách cơ thể phản ứng với áp lực và khả năng tự hồi phục.', 'advice' => 'Lắng nghe tín hiệu sớm của cơ thể, giữ nhịp ngủ – vận động đều đặn và thăm khám định kỳ (luận giải Tử Vi không thay thế chẩn đoán y khoa).'],
        'TAI_BACH' => ['domain' => 'Cách kiếm tiền, khả năng giữ tiền, tư duy đầu tư và dòng chảy tài chính suốt đời (nằm trong Tam Hợp Mệnh – Tài – Quan).', 'advice' => 'Phân bổ rõ ràng giữa dòng tiền chi tiêu, quỹ dự phòng và đầu tư theo đúng khẩu vị rủi ro của bản mệnh.'],
        'TU_TUC' => ['domain' => 'Con cái, thế hệ kế cận, học trò, đồng nghiệp cấp dưới và các dự án sáng tạo bạn tâm huyết gây dựng.', 'advice' => 'Đồng hành bằng sự lắng nghe, làm gương và trao quyền đúng mức giúp thế hệ kế cận phát triển vững vàng.'],
        'PHU_THE' => ['domain' => 'Tình duyên, hôn nhân, đặc điểm người bạn đời và cách hai người tương tác, bổ trợ nhau trong đời sống chung.', 'advice' => 'Tình cảm bền vững được xây bằng sự tôn trọng ranh giới, chia sẻ chân thành và cùng nhau trưởng thành qua thử thách.'],
        'HUYNH_DE' => ['domain' => 'Anh chị em ruột thịt, bạn thân tri kỷ và những người cộng sự kề vai sát cánh trong cuộc sống.', 'advice' => 'Giữ sự công tâm, minh bạch trong chuyện chung và sẵn lòng nâng đỡ nhau khi cần sẽ củng cố tình thân bền chặt.'],
    ];

    private const THAN_RESIDENCE_VI = [
        'MENH' => 'Thân cư Mệnh (Mệnh Thân đồng cung): Là người có lập trường cực kỳ vững vàng, nhất quán từ trẻ đến già, tự quyết định vận mệnh của mình và ít bị ngoại cảnh làm lung lay. Cần giữ sự cởi mở lắng nghe để tránh cố chấp.',
        'PHUC_DUC' => 'Thân cư Phúc Đức: Càng trưởng thành (đặc biệt sau 30 tuổi), bạn càng coi trọng sự bình an nội tâm, giá trị tinh thần, gia tộc và chất lượng sống sâu sắc hơn là chạy đua bề nổi. Làm nhiều việc thiện và chăm sóc đời sống tinh thần sẽ giúp hậu vận rất an nhàn.',
        'QUAN_LOC' => 'Thân cư Quan Lộc: Là mẫu người đặt nặng sự nghiệp, trách nhiệm và giá trị cống hiến nghề nghiệp. Từ trung vận trở đi, năng lực chuyên môn và địa vị công việc chính là thước đo thành tựu và niềm tự hào lớn nhất của bạn.',
        'THIEN_DI' => 'Thân cư Thiên Di: Số hợp đi xa lập nghiệp, giao thiệp rộng, làm việc với đối tác bên ngoài hoặc môi trường đa văn hóa. Càng năng động bước ra thế giới, hậu vận càng rộng mở và nhiều cơ hội quý nhân.',
        'TAI_BACH' => 'Thân cư Tài Bạch: Từ sau 30 tuổi, trọng tâm cuộc sống hướng mạnh về quản trị tài chính, kinh doanh, đầu tư và xây dựng sự độc lập kinh tế vững chắc. Khi có nền tảng tài chính tốt, mọi phương diện khác cũng ổn định theo.',
        'PHU_THE' => 'Thân cư Phu Thê: Gia đình và người bạn đời có ảnh hưởng sâu sắc đến vận trình trung – hậu vận của bạn. Chọn đúng người đồng hành biết thấu hiểu và cùng chí hướng sẽ giúp cả tình cảm lẫn sự nghiệp thăng hoa song hành.',
    ];

    private const AUX_STAR_VI = [
        'Tả Phù' => 'Tả Phù (Quý tinh trợ lực): Mang lại cộng sự đắc lực, quý nhân hỗ trợ và sức mạnh tập thể.',
        'Hữu Bật' => 'Hữu Bật (Quý tinh phò tá): Tăng khả năng điều phối mềm mại, gặp người giúp đỡ đúng lúc.',
        'Văn Xương' => 'Văn Xương (Văn tinh chính thống): Tăng trí tuệ học thuật, bằng cấp, tư duy logic và khả năng viết lách/thi cử.',
        'Văn Khúc' => 'Văn Khúc (Văn tinh nghệ thuật): Tăng khiếu thẩm mỹ, hùng biện, sự tinh tế và duyên giao tiếp.',
        'Lộc Tồn' => 'Lộc Tồn (Thiên Lộc): Chủ về tài lộc tích lũy vững chắc, tính cẩn trọng và khả năng giữ của rất tốt.',
        'Thiên Mã' => 'Thiên Mã (Động tinh): Chủ về sự dịch chuyển, năng động, cơ hội đi xa hoặc mở rộng thị trường (gặp Lộc Tồn là cách "Lộc Mã Giao Trì" rất lợi kinh doanh).',
        'Thiên Khôi' => 'Thiên Khôi (Dương Quý Nhân): Gặp quý nhân nâng đỡ công khai, thuận lợi trong học vấn và công danh.',
        'Thiên Việt' => 'Thiên Việt (Âm Quý Nhân): Được hỗ trợ âm thầm trong hoàn cảnh khó, dễ gặp cơ duyên bất ngờ.',
        'Kình Dương' => 'Kình Dương (Sát tinh cương mãnh): Tăng sự quyết liệt, dám đương đầu thử thách nhưng cần kiềm chế nóng nảy và cẩn trọng va chạm.',
        'Đà La' => 'Đà La (Sát tinh bền bỉ): Tăng sức chịu đựng và chiều sâu chuyên môn, nhưng dễ gây trì hoãn nếu thiếu dứt khoát.',
        'Địa Không' => 'Địa Không (Không tinh): Tư duy đột phá, sáng tạo khác biệt và hợp triết học/công nghệ mới; cần quản trị rủi ro tài chính chặt chẽ.',
        'Địa Kiếp' => 'Địa Kiếp (Kiếp tinh): Tạo biến động mạnh rèn bản lĩnh lớn; tránh đầu tư mạo hiểm thiếu dự phòng.',
    ];

    private const TU_HOA_VI = [
        'Hóa Lộc' => 'Hóa Lộc (Sao May Mắn & Tiền Bạc): Mang lại sự thuận lợi, dễ kiếm tiền, có duyên gặp cơ hội tốt ở cung này.',
        'Hóa Quyền' => 'Hóa Quyền (Sao Chủ Động & Làm Chủ): Giúp bạn có tiếng nói, quyết đoán và dễ nắm vai trò dẫn dắt ở lĩnh vực này.',
        'Hóa Khoa' => 'Hóa Khoa (Sao Học Vấn & Quý Nhân): Đem lại sự thông minh, uy tín tốt và hay gặp người giúp đỡ khi cần.',
        'Hóa Kỵ' => 'Hóa Kỵ (Sao Cần Cẩn Trọng): Báo hiệu chỗ bạn hay lo nghĩ hoặc dễ vướng hiểu lầm nhất — càng làm kỹ và bình tĩnh thì càng dễ vượt qua.',
    ];

    private const ELEMENT_GENERATES = ['Kim' => 'Thủy', 'Thủy' => 'Mộc', 'Mộc' => 'Hỏa', 'Hỏa' => 'Thổ', 'Thổ' => 'Kim'];
    private const ELEMENT_OVERCOMES = ['Kim' => 'Mộc', 'Mộc' => 'Thổ', 'Thổ' => 'Thủy', 'Thủy' => 'Hỏa', 'Hỏa' => 'Kim'];

    public function __construct(
        private readonly TuViCalculationEngine $calculator,
    ) {}

    public function interpret(array $computed, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $kb = $this->calculator->kb();
        $citations = [];

        if ($computed['birth_time_unknown']) {
            return [
                'interpretation' => [
                    'overview' => $lang === 'en'
                        ? "Year Pillar {$computed['year_can_chi']} ({$computed['ban_menh_element']} Element). Because birth time is unknown, the 12-Palace chart is intentionally withheld (BR-03)."
                        : "Năm sinh Âm lịch {$computed['year_can_chi']} (Bản mệnh hành {$computed['ban_menh_element']}). Do chưa rõ giờ sinh, hệ thống không lập lá số 12 cung giả định (BR-03).",
                    'menh_cuc_relation' => null,
                    'cach_cuc' => null,
                    'than_analysis' => null,
                    'full_report' => [],
                    'key_palaces' => [],
                    'all_palaces' => [],
                    'cycles' => null,
                    'disclaimer' => ReadingRecorder::disclaimer($lang),
                ],
                'citations' => [[
                    'system_type' => 'TUVI',
                    'canonical_code' => 'TUVI_YEAR_PILLAR',
                    'source_reference' => $kb['references'][0],
                    'data_version' => $kb['version'],
                ]],
            ];
        }

        // Index palaces by branch_index and palace_code for Opposite (Xung Chiếu) & Tam Hợp lookup
        $byBranch = [];
        $byCode = [];
        foreach ($computed['palaces'] as $p) {
            $byBranch[$p['branch_index']] = $p;
            $byCode[$p['palace_code']] = $p;
        }

        $keyCodes = ['MENH', 'QUAN_LOC', 'TAI_BACH', 'PHU_THE', 'PHUC_DUC', 'THIEN_DI'];
        $keyPalaces = [];
        $allPalaces = [];
        $thanPalace = null;

        foreach ($computed['palaces'] as $p) {
            if ($p['is_than']) {
                $thanPalace = $p;
            }
            $oppBranch = ($p['branch_index'] + 6) % 12;
            $opposite = $byBranch[$oppBranch] ?? null;

            $starBreakdown = [];
            $starNarrative = [];
            foreach ($p['main_stars'] as $star) {
                $canon = self::MAIN_STAR_CANON[$star] ?? null;
                if ($canon) {
                    $contextNote = match ($p['palace_code']) {
                        'QUAN_LOC' => $canon['career'],
                        'TAI_BACH', 'DIEN_TRACH' => $canon['wealth'],
                        'PHU_THE' => $canon['love'],
                        default => $canon['core'],
                    };
                    $starBreakdown[] = [
                        'name' => $star,
                        'hoa_khi' => $canon['hoa_khi'],
                        'element' => $canon['element'],
                        'core' => $canon['core'],
                        'context' => $contextNote,
                        'remedy' => $canon['remedy'],
                    ];
                    $starNarrative[] = "★ {$star} ({$canon['hoa_khi']} · {$canon['element']}): {$contextNote}";
                }
                if (in_array($p['palace_code'], $keyCodes, true)) {
                    $citations[] = [
                        'system_type' => 'TUVI',
                        'canonical_code' => 'TUVI_'.$p['palace_code'].'_'.strtoupper(str_replace(' ', '_', $star)),
                        'source_reference' => $kb['references'][1],
                        'data_version' => $kb['version'],
                    ];
                }
            }

            // Vô Chính Diệu -> borrow opposite palace stars
            if (count($p['main_stars']) === 0 && $opposite) {
                $oppStars = count($opposite['main_stars']) > 0 ? implode(', ', $opposite['main_stars']) : 'không có Chính Tinh';
                $starNarrative[] = "Cung {$p['palace_name']} thuộc thế Vô Chính Diệu (không có Chính Tinh tọa thủ), nên tiếp nhận trực tiếp khoảng 60–70% năng lượng từ cung xung chiếu {$opposite['palace_name']} ({$opposite['branch_name']}) với bộ sao {$oppStars}. Người có cung Vô Chính Diệu thường linh hoạt, dễ thích nghi theo hoàn cảnh và phát huy mạnh nhất khi chọn đúng môi trường lành mạnh.";
                foreach ($opposite['main_stars'] as $oppStar) {
                    if (isset(self::MAIN_STAR_CANON[$oppStar])) {
                        $starNarrative[] = "↳ Ảnh hưởng xung chiếu từ {$oppStar}: ".self::MAIN_STAR_CANON[$oppStar]['core'];
                    }
                }
            }

            $auxNotes = [];
            foreach ($p['aux_stars'] as $aux) {
                if (isset(self::AUX_STAR_VI[$aux])) {
                    $auxNotes[] = self::AUX_STAR_VI[$aux];
                }
            }

            $tuHoaNotes = [];
            foreach ($p['tu_hoa'] as $thItem) {
                foreach (self::TU_HOA_VI as $hoaKey => $hoaDesc) {
                    if (str_contains($thItem, $hoaKey)) {
                        $tuHoaNotes[] = "{$thItem}: {$hoaDesc}";
                    }
                }
            }

            $domMeta = self::PALACE_DOMAINS_VI[$p['palace_code']] ?? ['domain' => '', 'advice' => ''];
            $entry = [
                'palace_code' => $p['palace_code'],
                'palace' => $p['palace_name'],
                'branch' => $p['branch_name'],
                'opposite_palace' => $opposite ? "{$opposite['palace_name']} ({$opposite['branch_name']})" : null,
                'opposite_stars' => $opposite ? $opposite['main_stars'] : [],
                'is_than' => $p['is_than'],
                'dai_han_range' => $p['dai_han_range'],
                'domain' => $domMeta['domain'],
                'main_stars' => $p['main_stars'],
                'aux_stars' => $p['aux_stars'],
                'tu_hoa' => $p['tu_hoa'],
                'star_breakdown' => $starBreakdown,
                'aux_notes' => $auxNotes,
                'tu_hoa_notes' => $tuHoaNotes,
                'summary' => implode("\n\n", $starNarrative),
                'advice' => $domMeta['advice'],
            ];

            $allPalaces[$p['palace_code']] = $entry;
            if (in_array($p['palace_code'], $keyCodes, true)) {
                $keyPalaces[$p['palace_code']] = $entry;
            }
        }

        // Bản Mệnh vs Cục relationship
        $menhEl = $computed['ban_menh_element'];
        $cucEl = $computed['cuc']['element'] ?? '';
        $menhCucRelation = $this->describeMenhCuc($menhEl, $cucEl);

        // Classical Cách Cục detection from Tam Phương Tứ Chính (Mệnh + Quan + Tài + Thiên Di)
        $cachCuc = $this->detectCachCuc($byCode);

        // Cung Thân analysis
        $thanCode = $thanPalace['palace_code'] ?? 'MENH';
        $thanAnalysis = [
            'palace_code' => $thanCode,
            'palace_name' => $thanPalace['palace_name'] ?? 'Mệnh',
            'branch_name' => $thanPalace['branch_name'] ?? $computed['than_branch'],
            'meaning' => self::THAN_RESIDENCE_VI[$thanCode] ?? self::THAN_RESIDENCE_VI['MENH'],
        ];

        // Detailed Cycles (Đại Hạn, Tiểu Hạn, Lưu Niên)
        $curDh = $computed['dai_han']['current'];
        $th = $computed['tieu_han'];
        $ln = $computed['luu_nien'];

        $dhPalaceInfo = $curDh ? ($allPalaces[$curDh['palace_code']] ?? null) : null;
        $lnPalaceInfo = $allPalaces[$ln['palace_code']] ?? null;

        $daiHanDetail = $curDh
            ? "Đại hạn 10 năm hiện tại ({$curDh['from_age']}–{$curDh['to_age']} tuổi) đi qua cung {$curDh['palace_name']} tại {$curDh['branch_name']}"
                .($dhPalaceInfo && count($dhPalaceInfo['main_stars']) > 0 ? ' với bộ Chính Tinh '.implode(', ', $dhPalaceInfo['main_stars']).'. ' : ' (Vô Chính Diệu). ')
                .($dhPalaceInfo ? $dhPalaceInfo['domain'].' '.$dhPalaceInfo['advice'] : '')
            : null;

        $tieuHanDetail = "Tiểu hạn năm {$th['target_year']} ({$th['target_can_chi']}) tọa tại cung {$th['palace_name']} ({$th['branch_name']}). Đây là cung kích hoạt các sự kiện thực tế nổi bật trong chu kỳ 12 tháng của năm {$th['target_year']}, đòi hỏi sự tập trung vào lĩnh vực ".mb_strtolower(self::PALACE_DOMAINS_VI[$th['palace_code']]['domain'] ?? '');

        $luuNienDetail = "Lưu niên Thái Tuế năm {$ln['target_year']} nhập cung {$ln['palace_name']} ({$ln['branch_name']})"
            .($lnPalaceInfo && count($lnPalaceInfo['main_stars']) > 0 ? ' (hội '.implode(', ', $lnPalaceInfo['main_stars']).'). ' : '. ')
            .($lnPalaceInfo ? $lnPalaceInfo['advice'] : '');

        // Build 6-Chapter Full Orthodox Report
        $menhP = $allPalaces['MENH'];
        $quanP = $allPalaces['QUAN_LOC'];
        $taiP = $allPalaces['TAI_BACH'];
        $dienP = $allPalaces['DIEN_TRACH'];
        $phuP = $allPalaces['PHU_THE'];
        $phucP = $allPalaces['PHUC_DUC'];
        $tatP = $allPalaces['TAT_ACH'];

        $fullReport = [
            [
                'chapter' => '01 · Tổng Cục Lá Số, Âm Dương & Cách Cục',
                'content' => "Lá số tuổi {$computed['year_can_chi']} ({$computed['am_duong']}), Bản Mệnh hành {$menhEl}, {$computed['cuc']['name']}. {$menhCucRelation['label']}: {$menhCucRelation['desc']}\n\n• Cách Cục Tam Phương Tứ Chính: {$cachCuc['name']} — {$cachCuc['desc']}",
            ],
            [
                'chapter' => "02 · Luận Cung Mệnh tại {$menhP['branch']} (Bản Chất Cốt Lõi)",
                'content' => $menhP['summary']
                    .(count($menhP['aux_notes']) ? "\n\n• Phụ Tinh hội chiếu: ".implode(' ', $menhP['aux_notes']) : '')
                    .(count($menhP['tu_hoa_notes']) ? "\n\n• Tứ Hóa tác động: ".implode(' ', $menhP['tu_hoa_notes']) : '')
                    ."\n\n• Lời khuyên bản mệnh: {$menhP['advice']}",
            ],
            [
                'chapter' => "03 · Luận Cung Thân cư {$thanAnalysis['palace_name']} ({$thanAnalysis['branch_name']}) — Hậu Vận Sau 30 Tuổi",
                'content' => $thanAnalysis['meaning'],
            ],
            [
                'chapter' => "04 · Luận Sự Nghiệp (Quan Lộc tại {$quanP['branch']}) & Tài Lộc (Tài Bạch tại {$taiP['branch']})",
                'content' => "▸ CUNG QUAN LỘC ({$quanP['branch']} — ".(count($quanP['main_stars']) ? implode(', ', $quanP['main_stars']) : 'Vô Chính Diệu')."):\n{$quanP['summary']}\n\n▸ CUNG TÀI BẠCH ({$taiP['branch']} — ".(count($taiP['main_stars']) ? implode(', ', $taiP['main_stars']) : 'Vô Chính Diệu')."):\n{$taiP['summary']}\n\n▸ CHIA THEO TRƯỜNG HỢP CÔNG VIỆC:\n• Nếu bạn đang đi làm công ăn lương / trong tổ chức: Tập trung rèn 1 kỹ năng chuyên môn mũi nhọn hợp với sao cung Quan Lộc, giữ uy tín đúng hẹn thì dễ được giao vị trí quản lý hoặc tăng thu nhập ổn định.\n• Nếu bạn đang muốn tự kinh doanh / làm chủ: Nên bắt đầu từ quy mô vừa sức, quản lý dòng tiền chặt theo nguyên tắc cung Tài Bạch và xây quỹ dự phòng trước khi mở rộng lớn.\n\n▸ CUNG ĐIỀN TRẠCH (Nhà cửa & Tài sản tích lũy tại {$dienP['branch']}):\n{$dienP['advice']}",
            ],
            [
                'chapter' => "05 · Luận Tình Duyên (Phu Thê tại {$phuP['branch']}), Phúc Đức & Sức Khỏe",
                'content' => "▸ CUNG PHU THÊ ({$phuP['branch']} — ".(count($phuP['main_stars']) ? implode(', ', $phuP['main_stars']) : 'Vô Chính Diệu')."):\n{$phuP['summary']}\n\n▸ CHIA THEO TRƯỜNG HỢP TÌNH CẢM:\n• Nếu bạn đang độc thân: Bạn thường bị thu hút bởi người có nét tính cách gần với bộ sao ở cung Phu Thê; đừng vội chọn vì áp lực tuổi tác, càng hiểu rõ mình cần gì bạn càng dễ gặp đúng người đồng hành lâu dài.\n• Nếu bạn đã có người yêu / lập gia đình: Điểm quan trọng nhất để giữ lửa là nói rõ mong muốn của nhau thay vì giữ trong lòng, cùng chia sẻ trách nhiệm tài chính và tôn trọng khoảng không gian riêng của mỗi người.\n• Lời khuyên chung cho hôn nhân: {$phuP['advice']}\n\n▸ CUNG PHÚC ĐỨC (Đời sống tinh thần tại {$phucP['branch']}): {$phucP['summary']}\n\n▸ CUNG TẬT ÁCH (Sức khỏe tại {$tatP['branch']}): {$tatP['advice']}",
            ],
            [
                'chapter' => "06 · Luận Vận Hạn Chi Tiết (Đại Hạn · Tiểu Hạn · Lưu Niên {$th['target_year']})",
                'content' => ($daiHanDetail ? "▸ ĐẠI HẠN 10 NĂM: {$daiHanDetail}\n\n" : '')."▸ TIỂU HẠN NĂM {$th['target_year']}: {$tieuHanDetail}\n\n▸ LƯU NIÊN THÁI TUẾ {$ln['target_year']}: {$luuNienDetail}",
            ],
        ];

        return [
            'interpretation' => [
                'overview' => $lang === 'en'
                    ? "Chart {$computed['year_can_chi']} ({$computed['am_duong']}), {$computed['ban_menh_element']} Element, {$computed['cuc']['name']}. Life Palace at {$computed['menh_branch']}, Body Palace at {$computed['than_branch']}."
                    : "Lá số {$computed['year_can_chi']} ({$computed['am_duong']}), Bản Mệnh hành {$computed['ban_menh_element']}, {$computed['cuc']['name']}. Mệnh an tại {$computed['menh_branch']}, Thân cư {$thanAnalysis['palace_name']} ({$computed['than_branch']}).",
                'menh_cuc_relation' => $menhCucRelation,
                'cach_cuc' => $cachCuc,
                'than_analysis' => $thanAnalysis,
                'full_report' => $fullReport,
                'key_palaces' => $keyPalaces,
                'all_palaces' => $allPalaces,
                'cycles' => [
                    'dai_han_summary' => $daiHanDetail,
                    'tieu_han_summary' => $tieuHanDetail,
                    'luu_nien_summary' => $luuNienDetail,
                ],
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => $citations,
        ];
    }

    private function detectCachCuc(array $byCode): array
    {
        $triadStars = array_unique(array_merge(
            $byCode['MENH']['main_stars'] ?? [],
            $byCode['QUAN_LOC']['main_stars'] ?? [],
            $byCode['TAI_BACH']['main_stars'] ?? [],
            $byCode['THIEN_DI']['main_stars'] ?? [],
        ));

        if (count($byCode['MENH']['main_stars'] ?? []) === 0) {
            return [
                'name' => 'Cách Cục Mệnh Vô Chính Diệu (Đắc Xung Chiếu Thiên Di)',
                'desc' => 'Cung Mệnh không có Chính Tinh tọa thủ mà mượn trực tiếp khí lực từ cung Thiên Di xung chiếu. Đặc trưng là khả năng thích nghi cao, nhạy bén với thời thế, rất hợp đi xa lập nghiệp, làm tư vấn hoặc phát triển trong môi trường năng động.',
            ];
        }
        if (count(array_intersect(['Tử Vi', 'Thiên Phủ', 'Vũ Khúc', 'Thiên Tướng'], $triadStars)) >= 2) {
            return [
                'name' => 'Cách Cục Tử Phủ Vũ Tướng (Nhóm Quản Trị & Lãnh Đạo)',
                'desc' => 'Một trong những cách cục vững vàng bậc nhất của Tử Vi Nam Phái: đề cao sự ổn định, kỷ luật, năng lực tổ chức và xây dựng giá trị lâu dài. Rất hợp quản trị doanh nghiệp, tài chính, điều hành và các vị trí nắm trọng trách.',
            ];
        }
        if (count(array_intersect(['Thất Sát', 'Phá Quân', 'Tham Lang'], $triadStars)) >= 2) {
            return [
                'name' => 'Cách Cục Sát Phá Tham (Nhóm Tiên Phong & Đột Phá)',
                'desc' => 'Nhóm cách cục của sự biến động mạnh, bản lĩnh khai phá và dám nghĩ dám làm. Không ngại thử thách hay thay đổi lớn; thành công rực rỡ nhất khi dấn thân vào kinh doanh, khởi nghiệp, công nghệ mới hoặc lĩnh vực cần sự đột phá.',
            ];
        }
        if (count(array_intersect(['Thiên Cơ', 'Thái Âm', 'Thiên Đồng', 'Thiên Lương'], $triadStars)) >= 2) {
            return [
                'name' => 'Cách Cục Cơ Nguyệt Đồng Lương (Nhóm Trí Tuệ & Cố Vấn)',
                'desc' => 'Cách cục kinh điển của giới trí thức, chuyên gia và nhà hoạch định: làm việc bài bản, đề cao chuyên môn sâu, sự nhân hậu và bền bỉ. Rất hợp giáo dục, y dược, kỹ thuật, nghiên cứu, tham mưu chiến lược và công chức/tổ chức lớn.',
            ];
        }
        if (count(array_intersect(['Cự Môn', 'Thái Dương'], $triadStars)) >= 2) {
            return [
                'name' => 'Cách Cục Cự Nhật (Nhóm Ngôn Luận & Quang Minh)',
                'desc' => 'Kết hợp chiều sâu phân tích của Cự Môn với ánh sáng minh bạch của Thái Dương: nổi bật về hùng biện, giảng dạy, truyền thông, pháp lý, ngoại giao và các nghề dùng uy tín tri thức để dẫn dắt cộng đồng.',
            ];
        }

        return [
            'name' => 'Cách Cục Phối Hợp Đa Nguyên (Linh Hoạt Đa Lĩnh Vực)',
            'desc' => 'Tam Phương Tứ Chính hội tụ nhiều nhóm sao bổ trợ nhau, cho phép bạn kết hợp linh hoạt giữa tư duy phân tích, giao tiếp và thực thi thực tế tùy theo từng giai đoạn Đại Hạn.',
        ];
    }

    private function describeMenhCuc(string $menhEl, string $cucEl): array
    {
        if ($menhEl === $cucEl) {
            return [
                'label' => "Mệnh & Hoàn cảnh Cân Bằng ({$menhEl} – {$cucEl})",
                'desc' => 'Tính cách của bạn và môi trường sống khá hợp nhau, cuộc sống nhìn chung ổn định, ít bị sốc hoàn cảnh và dễ tìm được công việc hợp gu.',
            ];
        }
        if ((self::ELEMENT_GENERATES[$cucEl] ?? '') === $menhEl) {
            return [
                'label' => "Hoàn cảnh Nâng Đỡ Bản Mệnh (Cục Sinh Mệnh: {$cucEl} sinh {$menhEl})",
                'desc' => 'Bạn có lợi thế gặp thời: ra ngoài dễ gặp môi trường thuận lợi, đồng nghiệp/sếp hoặc cơ hội hỗ trợ đúng lúc nếu bạn biết chủ động nắm bắt.',
            ];
        }
        if ((self::ELEMENT_GENERATES[$menhEl] ?? '') === $cucEl) {
            return [
                'label' => "Bạn Cho Đi Nhiều Cho Hoàn Cảnh (Mệnh Sinh Cục: {$menhEl} sinh {$cucEl})",
                'desc' => 'Bạn thường phải tự bỏ nhiều công sức trước rồi mới thu về kết quả. Vì vậy hãy chọn đúng môi trường và đúng người xứng đáng để đầu tư thời gian.',
            ];
        }
        if ((self::ELEMENT_OVERCOMES[$menhEl] ?? '') === $cucEl) {
            return [
                'label' => "Tự Lực Mạnh, Thích Tự Quyết (Mệnh Khắc Cục: {$menhEl} khắc {$cucEl})",
                'desc' => 'Bạn có cái tôi và ý chí tự lập cao, không thích phụ thuộc hay chờ đợi ai. Bạn làm tốt nhất khi được tự chủ tạo ra lối đi riêng cho mình.',
            ];
        }

        return [
            'label' => "Trưởng Thành Qua Thử Thách (Cục Khắc Mệnh: {$cucEl} khắc {$menhEl})",
            'desc' => 'Giai đoạn đầu đời hoặc khi đổi môi trường mới bạn hay gặp áp lực hơn người khác, nhưng chính những thử thách đó giúp bạn rèn bản lĩnh rất vững về sau.',
        ];
    }
}
