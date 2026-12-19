/* ==========================================================================
   ASTRA — Stage 3 Interactive High-Fidelity Prototype (Frontend Only, No Backend)
   Covers all 13 screens, VI/EN toggle, 4 UI states, and cross-module flows.
   ========================================================================== */

const state = {
  lang: 'vi',
  theme: 'dark', // dark | light
  screen: 'unified',
  uiState: 'default', // default | loading | empty | error | success
  profile: {
    fullName: 'Nguyễn Minh Anh',
    normalizedName: 'NGUYEN MINH ANH',
    birthDate: '1996-08-18',
    birthTime: '08:30',
    birthPlace: 'TP. Hồ Chí Minh, Việt Nam (UTC+7)',
    gender: 'Nữ',
    birthTimeUnknown: false,
    level: 'intermediate',
  },
  tarot: {
    spread: 3,
    allowReversed: true,
    question: 'Tôi nên tập trung điều gì để phát triển sự nghiệp trong 6 tháng tới?',
    drawn: [
      { code: 'XVII', nameVi: 'The Star (Ngôi Sao)', nameEn: 'The Star', posVi: 'Hiện tại', posEn: 'Present', reversed: false, kwVi: 'Hy vọng, tầm nhìn dài hạn, sự sáng rõ', kwEn: 'Hope, long-term vision, clarity', kbKey: 'tarot_star' },
      { code: 'VIII', nameVi: 'Eight of Pentacles (8 Tiền)', nameEn: 'Eight of Pentacles', posVi: 'Hành động', posEn: 'Action', reversed: false, kwVi: 'Rèn luyện kỹ năng, kỷ luật, đào sâu chuyên môn', kwEn: 'Craftsmanship, discipline, mastery', kbKey: 'tarot_8p' },
      { code: 'II', nameVi: 'The High Priestess (Nữ Tư Tế)', nameEn: 'The High Priestess', posVi: 'Góc nhìn', posEn: 'Perspective', reversed: true, kwVi: 'Trực giác bị nhiễu, cần chậm lại lắng nghe', kwEn: 'Blocked intuition, pause to reflect', kbKey: 'tarot_hp' },
    ],
  },
  horoscope: {
    sign: 'Leo',
    period: 'daily',
  },
  tuviFilter: 'all', // all | core | career | relation (Mobile Card View filter per ASM-3.2)
  unified: {
    theme: 'career',
    question: 'Giai đoạn này tôi có nên chuyển sang vai trò quản lý hoặc mở hướng đi mới?',
    systems: { tarot: true, horoscope: true, astrology: true, numerology: true, tuvi: true },
  },
  aiMessages: [
    {
      role: 'ai',
      textVi: 'Chào Minh Anh. Tôi đã gắn ngữ cảnh từ phiên Unified Reading gần nhất (chủ đề Sự nghiệp — 5 hệ thống). Bạn muốn đào sâu vào điểm giao thoa giữa Đường Đời số 7 và cung Quan Lộc (Thiên Phủ), hay muốn gỡ rối câu hỏi cụ thể nào?',
      textEn: 'Hello Minh Anh. I have attached context from your latest Unified Reading (Career — 5 systems). Would you like to explore the convergence between Life Path 7 and your Career Palace, or reflect on a specific choice?',
    },
  ],
  booking: {
    readerName: 'Lan Phương · Chuyên gia Đa hệ thống (Tarot & Tử vi)',
    mode: 'meet', // chat | async | meet
    date: '2026-12-22',
    slot: '20:00',
    question: 'Muốn trao đổi sâu hơn về lộ trình chuyển việc trong nửa đầu năm sau dựa trên Unified Reading.',
    shareContext: false,
    confirmed: false,
  },
  profileTab: 'birth', // birth | journal | privacy
  adminTab: 'kb', // overview | kb | guardrails | marketplace
  kbItems: [
    { id: 'KB-TAROT-017', system: 'Tarot', titleVi: 'XVII — The Star (RWS)', titleEn: 'XVII — The Star (RWS)', school: 'Rider-Waite-Smith', status: 'Published', reviewer: 'SME Trần Minh' },
    { id: 'KB-NUM-007', system: 'Numerology', titleVi: 'Số Đường Đời 7 — Người Chiêm Nghiệm', titleEn: 'Life Path 7 — The Seeker', school: 'Pythagoras', status: 'Published', reviewer: 'SME Lê Hà' },
    { id: 'KB-TUVI-004', system: 'Tử vi', titleVi: 'Thiên Phủ (Miếu) tại cung Quan Lộc', titleEn: 'Tian Fu (Bright) in Career Palace', school: 'Nam Phái (UTC+7)', status: 'In Review', reviewer: 'Chờ SME duyệt' },
    { id: 'KB-ASTRO-010', system: 'Astrology', titleVi: 'Mặt Trời Sư Tử · Nhà 10 (Whole Sign)', titleEn: 'Sun in Leo · 10th House (Whole Sign)', school: 'Tropical Whole Sign', status: 'In Review', reviewer: 'Chờ SME duyệt' },
    { id: 'KB-HORO-LEO', system: 'Horoscope', titleVi: 'Bản tin chiêm nghiệm Sư Tử (Daily)', titleEn: 'Leo Daily Reflection Template', school: 'ASTRA Editorial', status: 'Draft', reviewer: 'Chưa gửi' },
  ],
};

/* Grounded Knowledge Base citations for the native <dialog> */
const KB_CITATIONS = {
  tarot_star: {
    titleVi: 'Tarot · XVII — The Star (Xuôi)',
    titleEn: 'Tarot · XVII — The Star (Upright)',
    bodyVi: 'Biểu trưng cho sự sáng rõ sau giai đoạn biến động, niềm tin bền vững và định hướng dài hạn thay vì kết quả tức thời.',
    bodyEn: 'Symbolizes clarity after transition, steady renewal, and long-term alignment rather than rushed outcomes.',
    meta: 'Rider-Waite-Smith · KB-TAROT-017 · SME Verified v1.2',
  },
  tarot_8p: {
    titleVi: 'Tarot · Eight of Pentacles (Xuôi)',
    titleEn: 'Tarot · Eight of Pentacles (Upright)',
    bodyVi: 'Nhấn mạnh giá trị của việc mài giũa tay nghề, kiên trì thực hành và xây dựng nền tảng năng lực thực chất.',
    bodyEn: 'Highlights deliberate skill-building, steady execution, and building durable competence.',
    meta: 'Rider-Waite-Smith · KB-TAROT-058 · SME Verified v1.1',
  },
  tarot_hp: {
    titleVi: 'Tarot · II — The High Priestess (Ngược)',
    titleEn: 'Tarot · II — The High Priestess (Reversed)',
    bodyVi: 'Gợi ý bạn đang bị chi phối bởi tiếng ồn bên ngoài hoặc thông tin chưa đầy đủ; cần dành khoảng lặng kiểm chứng lại cảm nhận nội tâm.',
    bodyEn: 'Suggests external noise or incomplete information; encourages pausing to reconnect with quiet inner discernment.',
    meta: 'Rider-Waite-Smith · KB-TAROT-002 · SME Verified v1.2',
  },
  num_7: {
    titleVi: 'Thần số học · Đường Đời 7 (Pythagoras)',
    titleEn: 'Numerology · Life Path 7 (Pythagoras)',
    bodyVi: 'Năng lượng phân tích, học hỏi chuyên sâu, ưa sự rõ ràng có cơ sở. Phát huy mạnh nhất khi kết hợp tri thức sâu với chiến lược thực tế.',
    bodyEn: 'Analytical depth, structured inquiry, and preference for grounded clarity. Thrives when deep expertise meets practical strategy.',
    meta: 'Pythagoras Standard · KB-NUM-007 · SME Verified v1.0',
  },
  astro_sun_leo: {
    titleVi: 'Chiêm tinh · Mặt Trời Sư Tử (25°14′ ♌)',
    titleEn: 'Astrology · Sun in Leo (25°14′ ♌)',
    bodyVi: 'Thể hiện mong muốn tạo dấu ấn cá nhân, dẫn dắt bằng sự ấm áp và cần không gian sáng tạo có giá trị rõ ràng.',
    bodyEn: 'Reflects a drive for creative leadership, authenticity, and meaningful visibility in one’s work.',
    meta: 'Tropical · Whole Sign · KB-ASTRO-010 · SME Verified v1.0',
  },
  tuvi_quanloc: {
    titleVi: 'Tử vi · Thiên Phủ (Miếu) tại Quan Lộc',
    titleEn: 'Zi Wei Dou Shu · Tian Fu (Bright) in Career Palace',
    bodyVi: 'Chủ về năng lực quản trị, giữ vững nền tảng và phát triển bền vững theo lộ trình bài bản hơn là mạo hiểm đột ngột.',
    bodyEn: 'Associated with stewardship, structured management, and steady growth over sudden high-risk leaps.',
    meta: 'Tử vi Nam Phái (UTC+7) · KB-TUVI-004 · SME Review Queue',
  },
};

const TAROT_POOL = [
  { code: '0', nameVi: 'The Fool (Kẻ Khờ)', nameEn: 'The Fool', kwVi: 'Khởi đầu mới, cởi mở, thử nghiệm có ý thức', kwEn: 'New beginnings, openness, mindful leap', kbKey: 'tarot_star' },
  { code: 'I', nameVi: 'The Magician (Ảo Thuật Gia)', nameEn: 'The Magician', kwVi: 'Chủ động nguồn lực, biến ý tưởng thành hành động', kwEn: 'Resourcefulness, agency, focused execution', kbKey: 'tarot_8p' },
  { code: 'II', nameVi: 'The High Priestess (Nữ Tư Tế)', nameEn: 'The High Priestess', kwVi: 'Trực giác, quan sát tĩnh lặng, chiều sâu', kwEn: 'Intuition, quiet observation, depth', kbKey: 'tarot_hp' },
  { code: 'IX', nameVi: 'The Hermit (Ẩn Sĩ)', nameEn: 'The Hermit', kwVi: 'Tự chiêm nghiệm, tìm la bàn nội tâm', kwEn: 'Introspection, inner compass, wisdom', kbKey: 'tarot_hp' },
  { code: 'XVII', nameVi: 'The Star (Ngôi Sao)', nameEn: 'The Star', kwVi: 'Hy vọng, tầm nhìn dài hạn, sự sáng rõ', kwEn: 'Hope, long-term vision, clarity', kbKey: 'tarot_star' },
  { code: 'VIII', nameVi: 'Eight of Pentacles (8 Tiền)', nameEn: 'Eight of Pentacles', kwVi: 'Rèn luyện kỹ năng, kỷ luật, đào sâu chuyên môn', kwEn: 'Craftsmanship, discipline, mastery', kbKey: 'tarot_8p' },
];

const I18N = {
  vi: {
    brandSub: 'Modern Mystic · Prototype',
    navCore: 'Tổng quan',
    navSystems: '5 Hệ thống Huyền học',
    navSynthesis: 'Tổng hợp & AI',
    navMarketplace: 'Human Expert',
    navAccount: 'Cá nhân & Quản trị',
    s_landing: 'Landing Page',
    s_dashboard: 'Dashboard',
    s_tarot: 'Tarot Reading',
    s_horoscope: 'Zodiac / Horoscope',
    s_astrology: 'Astrology Chart',
    s_numerology: 'Numerology',
    s_tuvi: 'Tử vi phương Đông',
    s_unified: 'Unified Reading',
    s_ai: 'AI Companion',
    s_reader: 'Reader Profile',
    s_booking: 'Booking',
    s_profile: 'User Profile',
    s_admin: 'Admin Dashboard',
    m_home: 'Tổng quan',
    m_profile: 'Hồ sơ',
    disclaimer: 'Lưu ý chiêm nghiệm: Nội dung trên ASTRA được xây dựng từ cơ sở dữ liệu tri thức chuẩn hóa nhằm mục đích tham khảo và tự khám phá bản thân, không phải cam kết dự đoán tương lai chắc chắn và không thay thế tư vấn y tế, pháp lý hay tài chính.',
    missingTimeMsg: 'Hồ sơ của bạn đang bật chế độ "Không nhớ giờ sinh". ASTRA tự động ẩn Cung Mọc (Astrology) và lá số 12 cung đầy đủ (Tử vi) để đảm bảo không tính sai dữ liệu.',
    addTimeBtn: 'Bổ sung giờ sinh',
  },
  en: {
    brandSub: 'Modern Mystic · Prototype',
    navCore: 'Overview',
    navSystems: '5 Esoteric Systems',
    navSynthesis: 'Synthesis & AI',
    navMarketplace: 'Human Expert',
    navAccount: 'Account & Ops',
    s_landing: 'Landing Page',
    s_dashboard: 'Dashboard',
    s_tarot: 'Tarot Reading',
    s_horoscope: 'Zodiac / Horoscope',
    s_astrology: 'Astrology Chart',
    s_numerology: 'Numerology',
    s_tuvi: 'Eastern Zi Wei (Tử vi)',
    s_unified: 'Unified Reading',
    s_ai: 'AI Companion',
    s_reader: 'Reader Profile',
    s_booking: 'Booking',
    s_profile: 'User Profile',
    s_admin: 'Admin Dashboard',
    m_home: 'Home',
    m_profile: 'Profile',
    disclaimer: 'Reflective Notice: ASTRA insights are grounded in curated knowledge bases for self-reflection and exploration only. They are not guaranteed future predictions and do not replace medical, legal, or financial advice.',
    missingTimeMsg: 'Your profile currently has "Birth time unknown" enabled. ASTRA hides Rising/Houses (Astrology) and the full 12-Palace chart (Tử vi) rather than fabricating estimates.',
    addTimeBtn: 'Add birth time',
  },
};

const SCREEN_META = {
  landing: { phase: 'MVP 1.0 · Public', badgeClass: 'badge-mvp' },
  dashboard: { phase: 'MVP 1.0 · Miễn phí', badgeClass: 'badge-mvp' },
  tarot: { phase: 'MVP 1.0 · Miễn phí', badgeClass: 'badge-mvp' },
  horoscope: { phase: 'MVP 1.0 · Miễn phí', badgeClass: 'badge-mvp' },
  astrology: { phase: 'MVP 1.0 · Whole Sign', badgeClass: 'badge-mvp' },
  numerology: { phase: 'MVP 1.0 · Pythagoras', badgeClass: 'badge-mvp' },
  tuvi: { phase: 'MVP 1.0 · Nam Phái UTC+7', badgeClass: 'badge-mvp' },
  unified: { phase: 'MVP 1.0 · Core Differentiator', badgeClass: 'badge-mvp' },
  ai: { phase: 'MVP 1.0 · Guardrailed AI', badgeClass: 'badge-mvp' },
  reader: { phase: 'Phase 1.5 · Miễn phí giai đoạn đầu', badgeClass: 'badge-p15' },
  booking: { phase: 'Phase 1.5 · Miễn phí giai đoạn đầu', badgeClass: 'badge-p15' },
  profile: { phase: 'MVP 1.0 · Unified Birth Profile', badgeClass: 'badge-mvp' },
  admin: { phase: 'MVP 1.0 & Phase 1.5 Ops', badgeClass: 'badge-success' },
};

const t = (key) => I18N[state.lang][key] || key;
const L = (vi, en) => (state.lang === 'vi' ? vi : en);

function disclaimerHTML() {
  return `
    <div class="disclaimer-banner" role="note">
      <span aria-hidden="true">✦</span>
      <span>${t('disclaimer')}</span>
    </div>
  `;
}

function missingTimeBannerHTML() {
  if (!state.profile.birthTimeUnknown) return '';
  return `
    <div class="warning-banner" role="status">
      <span>⚠ ${t('missingTimeMsg')}</span>
      <button type="button" class="btn btn-secondary btn-sm" data-goto="profile">${t('addTimeBtn')}</button>
    </div>
  `;
}

/* ==========================================================================
   Global State Views (Loading, Empty, Error, Success)
   ========================================================================== */

function renderGlobalUiState() {
  const screenName = t(`s_${state.screen}`);
  if (state.uiState === 'loading') {
    return `
      <div class="card stack-md" aria-busy="true" aria-live="polite">
        <div class="flex-between">
          <div class="skeleton" style="width: 240px; height: 28px;"></div>
          <div class="skeleton" style="width: 110px; height: 24px; border-radius: 99px;"></div>
        </div>
        <p class="text-muted">${L(
          'Đang truy xuất dữ liệu xác định từ Deterministic Engine & đối chiếu Knowledge Base...',
          'Computing deterministic data & retrieving grounded Knowledge Base entries...'
        )}</p>
        <div class="grid-3">
          <div class="skeleton" style="height: 120px;"></div>
          <div class="skeleton" style="height: 120px;"></div>
          <div class="skeleton" style="height: 120px;"></div>
        </div>
        <div class="skeleton" style="height: 150px;"></div>
      </div>
    `;
  }

  if (state.uiState === 'empty') {
    return `
      <div class="card state-panel">
        <div class="state-icon" style="background: var(--accent-gold-soft); color: var(--accent-gold);">✦</div>
        <h2 class="font-serif" style="font-size: 1.7rem;">${L(`Chưa có dữ liệu tại ${screenName}`, `No entries yet in ${screenName}`)}</h2>
        <p class="text-secondary" style="max-width: 460px;">${L(
          'Hãy bắt đầu phiên chiêm nghiệm đầu tiên hoặc hoàn thiện Hồ sơ Bản mệnh để ASTRA kết nối đầy đủ 5 hệ thống Đông – Tây.',
          'Start your first reflection session or complete your Unified Birth Profile to unlock all 5 East–West systems.'
        )}</p>
        <div class="flex-wrap">
          <button type="button" class="btn btn-primary" data-reset-state="default">${L('Khởi tạo ngay', 'Get Started')}</button>
          <button type="button" class="btn btn-secondary" data-goto="profile">${L('Mở Hồ sơ Bản mệnh', 'Open Birth Profile')}</button>
        </div>
      </div>
    `;
  }

  if (state.uiState === 'error') {
    return `
      <div class="card state-panel" role="alert">
        <div class="state-icon" style="background: var(--status-error-soft); color: var(--status-error);">!</div>
        <h2 class="font-serif" style="font-size: 1.7rem;">${L('Tạm thời gián đoạn kết nối diễn giải AI', 'AI synthesis is temporarily unavailable')}</h2>
        <p class="text-secondary" style="max-width: 500px;">${L(
          'ASTRA áp dụng cơ chế suy giảm an toàn (Graceful Degradation): dữ liệu tính toán gốc từ 5 hệ thống và Knowledge Library vẫn được giữ nguyên. Bạn có thể thử gọi lại diễn giải AI ngay bên dưới.',
          'Graceful Degradation active: your deterministic chart data and Knowledge Library entries remain intact. You can retry the AI reflection below.'
        )}</p>
        <div class="flex-wrap">
          <button type="button" class="btn btn-primary" data-reset-state="default">${L('Thử lại', 'Retry')}</button>
          <button type="button" class="btn btn-ghost" data-goto="dashboard">${L('Về Dashboard', 'Back to Dashboard')}</button>
        </div>
      </div>
    `;
  }

  return '';
}

function successBannerHTML(customText) {
  if (state.uiState !== 'success' && !customText) return '';
  return `
    <div class="success-banner" role="status">
      <span>✓ ${customText || L(
        'Thao tác thành công! Dữ liệu đã được đồng bộ và lưu vào lịch sử chiêm nghiệm của bạn.',
        'Action completed! Your data has been synchronized and saved to your reflection history.'
      )}</span>
      <button type="button" class="btn btn-ghost btn-sm" data-reset-state="default">${L('Ẩn thông báo', 'Dismiss')}</button>
    </div>
  `;
}

/* ==========================================================================
   13 High-Fidelity Screen Renderers
   ========================================================================== */

function renderLanding() {
  return `
    ${successBannerHTML()}
    <section class="card-elevated stack-md" style="padding: 36px 28px;">
      <div class="flex-wrap">
        <span class="badge badge-mvp">${L('MVP 1.0 · Miễn phí trải nghiệm', 'MVP 1.0 · Free to Explore')}</span>
        <span class="badge badge-neutral">${L('Song ngữ VI / EN', 'Bilingual VI / EN')}</span>
      </div>
      <h2 class="font-serif" style="font-size: clamp(2rem, 4vw, 3rem); line-height: 1.15; max-width: 760px;">
        ${L('Một hồ sơ. Năm hệ thống Đông – Tây. Một góc nhìn chiêm nghiệm rõ ràng.', 'One Profile. Five East–West Systems. One Synthesized Perspective.')}
      </h2>
      <p class="text-secondary" style="max-width: 660px; font-size: 1rem;">
        ${L(
          'ASTRA kết hợp Tarot, Horoscope, Chiêm tinh học phương Tây, Thần số học và Tử vi phương Đông trên nền tảng tri thức chuẩn hóa — nơi AI không tự bịa quy tắc và luôn đồng hành theo hướng tự nhận thức.',
          'ASTRA unites Tarot, Horoscope, Western Astrology, Numerology, and Eastern Zi Wei Dou Shu on a grounded knowledge base—where AI never invents rules and always supports mindful self-reflection.'
        )}
      </p>
      <div class="flex-wrap" style="padding-top: 6px;">
        <button type="button" class="btn btn-primary" data-goto="unified">◎ ${L('Trải nghiệm Unified Reading', 'Try Unified Reading')}</button>
        <button type="button" class="btn btn-secondary" data-goto="tarot">❖ ${L('Rút thử Tarot nhanh', 'Quick Tarot Draw')}</button>
        <button type="button" class="btn btn-ghost" data-goto="dashboard">${L('Vào Dashboard mẫu', 'Open Sample Dashboard')}</button>
      </div>
    </section>

    <section class="stack-sm">
      <h2 class="font-serif" style="font-size: 1.55rem;">${L('5 Hệ thống trên một Hồ sơ Bản mệnh duy nhất', '5 Systems Powered by One Unified Birth Profile')}</h2>
      <div class="grid-5">
        ${[
          { id: 'tarot', icon: '❖', name: 'Tarot', descVi: '78 lá RWS · Trải bài 1 & 3 lá', descEn: '78 RWS cards · 1 & 3-card spreads' },
          { id: 'horoscope', icon: '☀', name: 'Horoscope', descVi: '12 Cung · Chiêm nghiệm ngày', descEn: '12 Signs · Daily reflection' },
          { id: 'astrology', icon: '☉', name: 'Astrology', descVi: 'Natal Chart · Whole Sign', descEn: 'Natal Chart · Whole Sign' },
          { id: 'numerology', icon: '△', name: 'Numerology', descVi: '5 chỉ số Pythagoras chuẩn', descEn: '5 core Pythagoras numbers' },
          { id: 'tuvi', icon: '▦', name: L('Tử vi', 'Zi Wei'), descVi: '12 Cung · 14 Chính Tinh UTC+7', descEn: '12 Palaces · 14 Main Stars' },
        ]
          .map(
            (s) => `
          <button type="button" class="card stack-sm" data-goto="${s.id}" style="text-align:left; cursor:pointer;">
            <span class="text-gold" style="font-size:1rem;">${s.icon}</span>
            <strong style="color:var(--text-primary);">${s.name}</strong>
            <span class="text-muted">${L(s.descVi, s.descEn)}</span>
          </button>`
          )
          .join('')}
      </div>
    </section>

    <section class="grid-3">
      <div class="card stack-sm">
        <span class="badge badge-mvp">${L('Nguyên tắc 01', 'Principle 01')}</span>
        <h3>${L('Tri thức chuẩn hóa, AI không bịa quy tắc', 'Grounded Knowledge, Zero Hallucinated Rules')}</h3>
        <p class="text-secondary">${L('Mọi phép tính lá số, tọa độ sao và con số đều chạy bằng Deterministic Engine và trích dẫn trực tiếp từ Knowledge Library đã duyệt SME.', 'All charts, planetary positions, and numbers are computed deterministically and linked to SME-verified Knowledge Library records.')}</p>
      </div>
      <div class="card stack-sm">
        <span class="badge badge-mvp">${L('Nguyên tắc 02', 'Principle 02')}</span>
        <h3>${L('Tổng hợp đa hệ thống (Unified Reading)', 'Multi-System Synthesis')}</h3>
        <p class="text-secondary">${L('Chỉ ra điểm giao thoa và góc nhìn bổ trợ giữa Đông – Tây thay vì để bạn tự chắp nối 5 ứng dụng rời rạc.', 'Highlights convergences and complementary nuances across East & West instead of fragmented standalone tools.')}</p>
      </div>
      <div class="card stack-sm">
        <span class="badge badge-p15">${L('Mở rộng Phase 1.5', 'Phase 1.5 Expansion')}</span>
        <h3>${L('Chuyển tiếp mượt sang Chuyên gia thật', 'Seamless Human Expert Handoff')}</h3>
        <p class="text-secondary">${L('Khi cần đào sâu 1-1, đặt lịch Reader uy tín kèm quyền chủ động chia sẻ tóm tắt Unified Reading (Context Handoff).', 'When deeper 1-on-1 guidance is needed, book verified Readers with explicit opt-in Context Handoff.')}</p>
      </div>
    </section>

    ${disclaimerHTML()}
  `;
}

function renderDashboard() {
  const p = state.profile;
  return `
    ${successBannerHTML()}
    ${missingTimeBannerHTML()}

    <section class="card-elevated flex-between">
      <div class="stack-sm" style="max-width: 680px;">
        <div class="flex-wrap">
          <span class="badge badge-mvp">${L('Hồ sơ Bản mệnh đã sẵn sàng', 'Unified Birth Profile Ready')}</span>
          <span class="mono text-muted">${p.fullName} · ${p.birthDate} ${p.birthTimeUnknown ? L('(Chưa rõ giờ sinh)', '(Time unknown)') : `· ${p.birthTime}`}</span>
        </div>
        <h2 class="font-serif" style="font-size: 2rem;">${L('Chào Minh Anh, hôm nay bạn muốn chiêm nghiệm điều gì?', 'Welcome Minh Anh, what would you like to reflect on today?')}</h2>
        <p class="text-secondary">${L(
          'Kết hợp cả 5 hệ thống Đông – Tây để nhận góc nhìn tổng hợp có trích dẫn căn cứ minh bạch.',
          'Synthesize all 5 East–West systems for a grounded, citation-backed perspective.'
        )}</p>
      </div>
      <div class="flex-wrap">
        <button type="button" class="btn btn-primary" data-goto="unified">◎ ${L('Mở Unified Reading', 'Start Unified Reading')}</button>
        <button type="button" class="btn btn-secondary" data-goto="ai">✧ ${L('Hỏi AI Companion', 'Ask AI Companion')}</button>
      </div>
    </section>

    <section class="stack-sm">
      <div class="flex-between">
        <h2 class="font-serif" style="font-size: 1.45rem;">${L('5 Trụ cột Bản mệnh của bạn', 'Your 5-System Snapshot')}</h2>
        <button type="button" class="btn btn-ghost btn-sm" id="toggle-missing-time-btn">
          ${p.birthTimeUnknown ? L('Demo: Bật lại Giờ sinh (08:30)', 'Demo: Restore Birth Time') : L('Demo: Thử trạng thái Thiếu Giờ Sinh', 'Demo: Test Missing Birth Time')}
        </button>
      </div>
      <div class="grid-5">
        <button type="button" class="card stack-sm" data-goto="horoscope" style="text-align:left;cursor:pointer;">
          <span class="text-muted">☀ Horoscope</span>
          <strong>${L('Sư Tử (Leo)', 'Leo')}</strong>
          <span class="text-secondary" style="font-size:0.8rem;">${L('Sáng tạo & rõ ràng mục tiêu', 'Clarity & steady focus')}</span>
        </button>
        <button type="button" class="card stack-sm" data-goto="numerology" style="text-align:left;cursor:pointer;">
          <span class="text-muted">△ Numerology</span>
          <strong>${L('Đường Đời 7', 'Life Path 7')}</strong>
          <span class="text-secondary" style="font-size:0.8rem;">${L('Năm Cá Nhân 9 · Hoàn tất', 'Personal Year 9 · Completion')}</span>
        </button>
        <button type="button" class="card stack-sm" data-goto="astrology" style="text-align:left;cursor:pointer;">
          <span class="text-muted">☉ Astrology</span>
          <strong>${p.birthTimeUnknown ? L('Sun ♌ · Moon ♎', 'Sun ♌ · Moon ♎') : L('Sun ♌ · Moon ♎ · Asc ♍', 'Sun ♌ · Moon ♎ · Asc ♍')}</strong>
          <span class="text-secondary" style="font-size:0.8rem;">${p.birthTimeUnknown ? L('Rising tạm ẩn (thiếu giờ)', 'Rising hidden (no time)') : L('Whole Sign · Đủ 12 Nhà', 'Whole Sign · 12 Houses')}</span>
        </button>
        <button type="button" class="card stack-sm" data-goto="tuvi" style="text-align:left;cursor:pointer;">
          <span class="text-muted">❖ ${L('Tử vi', 'Zi Wei')}</span>
          <strong>${L('Bính Tý · Giản Hạ Thủy', 'Bính Tý · Water')}</strong>
          <span class="text-secondary" style="font-size:0.8rem;">${p.birthTimeUnknown ? L('Xem Can Chi cơ bản', 'Basic Year Pillar only') : L('Mệnh Thiên Tướng · Quan Thiên Phủ', 'Career: Tian Fu (Bright)')}</span>
        </button>
        <button type="button" class="card stack-sm" data-goto="tarot" style="text-align:left;cursor:pointer;">
          <span class="text-muted">✧ Tarot</span>
          <strong>${L('The Star', 'The Star')}</strong>
          <span class="text-secondary" style="font-size:0.8rem;">${L('Rút bài chiêm nghiệm mới →', 'Draw a new spread →')}</span>
        </button>
      </div>
    </section>

    <section class="grid-2">
      <div class="card stack-sm">
        <div class="flex-between">
          <h3>${L('Nhật ký chiêm nghiệm gần đây', 'Recent Reflections')}</h3>
          <button type="button" class="btn btn-ghost btn-sm" data-goto="profile">${L('Xem tất cả', 'View all')}</button>
        </div>
        <div class="card-subtle stack-sm">
          <div class="flex-between">
            <strong>${L('Unified Reading · Định hướng sự nghiệp', 'Unified Reading · Career Direction')}</strong>
            <span class="mono text-muted">18/12/2026</span>
          </div>
          <p class="text-secondary" style="font-size:0.84rem;">${L('Ghi chú: Điểm chung giữa Đường Đời 7 và Thiên Phủ nhắc mình xây nền chuyên môn vững trước khi nhận vị trí quản lý.', 'Note: Convergence between Life Path 7 and Tian Fu reminds me to deepen mastery before leaping.')}</p>
        </div>
      </div>

      <div class="card stack-sm">
        <div class="flex-between">
          <h3>${L('Cần trao đổi sâu 1-1 với Chuyên gia?', 'Need deeper 1-on-1 guidance?')}</h3>
          <span class="badge badge-p15">Phase 1.5</span>
        </div>
        <p class="text-secondary" style="font-size:0.86rem;">${L('Kết nối Reader đã qua thẩm định đạo đức (Code of Ethics), miễn phí trải nghiệm ở giai đoạn đầu.', 'Connect with vetted Readers under ASTRA Code of Ethics — free during initial rollout.')}</p>
        <div>
          <button type="button" class="btn btn-secondary btn-sm" data-goto="reader">${L('Xem hồ sơ Reader tiêu biểu →', 'Explore Featured Reader →')}</button>
        </div>
      </div>
    </section>

    ${disclaimerHTML()}
  `;
}

function renderTarot() {
  const tr = state.tarot;
  return `
    ${successBannerHTML()}
    <div class="split-5-7">
      <section class="card stack-md">
        <div class="flex-between">
          <h2 class="font-serif" style="font-size:1.5rem;">${L('Thiết lập trải bài', 'Spread Setup')}</h2>
          <span class="badge badge-neutral">RWS · 78 ${L('lá', 'cards')}</span>
        </div>

        <div class="field">
          <label>${L('Chọn kiểu trải bài (MVP)', 'Choose Spread (MVP)')}</label>
          <div class="flex-wrap">
            <button type="button" class="btn btn-sm ${tr.spread === 1 ? 'btn-primary' : 'btn-ghost'}" data-tarot-spread="1">${L('1 Lá · Thông điệp nhanh', '1 Card · Quick Insight')}</button>
            <button type="button" class="btn btn-sm ${tr.spread === 3 ? 'btn-primary' : 'btn-ghost'}" data-tarot-spread="3">${L('3 Lá · Hiện tại / Hành động / Góc nhìn', '3 Cards · Present / Action / Lens')}</button>
          </div>
        </div>

        <div class="field">
          <label for="tarot-question">${L('Câu hỏi chiêm nghiệm của bạn', 'Your reflection question')}</label>
          <textarea id="tarot-question" class="textarea" rows="3">${tr.question}</textarea>
        </div>

        <label class="checkbox-row">
          <input type="checkbox" id="tarot-reversed" ${tr.allowReversed ? 'checked' : ''} />
          <span>${L('Cho phép xuất hiện bài ngược (Reversed)', 'Allow Reversed cards')}</span>
        </label>

        <button type="button" class="btn btn-primary" id="btn-draw-tarot">❖ ${L('Xáo & Rút bài ngẫu nhiên (CSPRNG)', 'Shuffle & Draw Cards')}</button>
      </section>

      <section class="stack-md">
        <div class="tarot-grid">
          ${tr.drawn
            .map(
              (c) => `
            <article class="tarot-card ${c.reversed ? 'reversed' : ''}">
              <span class="badge badge-neutral">${L(c.posVi, c.posEn)}</span>
              <div class="tarot-glyph" aria-hidden="true">${c.code}</div>
              <div class="stack-sm" style="gap:4px;">
                <strong>${L(c.nameVi, c.nameEn)}</strong>
                <span class="badge ${c.reversed ? 'badge-warning' : 'badge-success'}" style="align-self:center;">
                  ${c.reversed ? L('Ngược (Reversed)', 'Reversed') : L('Xuôi (Upright)', 'Upright')}
                </span>
                <p class="text-muted" style="font-size:0.78rem;">${L(c.kwVi, c.kwEn)}</p>
              </div>
              <button type="button" class="citation-pill" data-cite="${c.kbKey}">📖 ${L('Nghĩa gốc KB', 'KB Source')}</button>
            </article>`
            )
            .join('')}
        </div>

        <div class="card stack-sm">
          <div class="flex-between">
            <h3 class="text-gold">✧ ${L('Diễn giải AI gắn căn cứ Knowledge Base', 'Grounded AI Reflection')}</h3>
            <span class="badge badge-mvp">${L('Trình độ: Trung cấp', 'Level: Intermediate')}</span>
          </div>
          <p class="text-secondary">${L(
            'Bộ bài gợi mở một giai đoạn chuyển dịch bền vững: The Star cho thấy tầm nhìn dài hạn của bạn đang dần rõ nét, trong khi Eight of Pentacles nhấn mạnh việc tập trung rèn giũa năng lực cốt lõi. Lá The High Priestess ngược nhắc bạn hạn chế so sánh với tiếng ồn xung quanh và dành thời gian kiểm chứng cảm nhận thực tế trước khi chốt quyết định.',
            'Your spread points toward grounded progression: The Star reflects growing long-term clarity, while Eight of Pentacles emphasizes steady craft and skill mastery. Reversed High Priestess invites you to filter out external noise and verify your own priorities before committing.'
          )}</p>
          <div class="flex-wrap" style="padding-top:6px;">
            <button type="button" class="btn btn-primary btn-sm" data-goto="unified">◎ ${L('Đưa vào Unified Reading', 'Add to Unified Reading')}</button>
            <button type="button" class="btn btn-secondary btn-sm" data-goto="ai">✧ ${L('Hỏi sâu thêm AI Companion', 'Ask AI Companion')}</button>
          </div>
        </div>
        ${disclaimerHTML()}
      </section>
    </div>
  `;
}

function renderHoroscope() {
  const signs = [
    { id: 'Aries', vi: 'Bạch Dương ♈' }, { id: 'Taurus', vi: 'Kim Ngưu ♉' }, { id: 'Gemini', vi: 'Song Tử ♊' },
    { id: 'Cancer', vi: 'Cự Giải ♋' }, { id: 'Leo', vi: 'Sư Tử ♌' }, { id: 'Virgo', vi: 'Xử Nữ ♍' },
    { id: 'Libra', vi: 'Thiên Bình ♎' }, { id: 'Scorpio', vi: 'Bọ Cạp ♏' }, { id: 'Sagittarius', vi: 'Nhân Mã ♐' },
    { id: 'Capricorn', vi: 'Ma Kết ♑' }, { id: 'Aquarius', vi: 'Bảo Bình ♒' }, { id: 'Pisces', vi: 'Song Ngư ♓' },
  ];
  const cur = signs.find((s) => s.id === state.horoscope.sign) || signs[4];

  return `
    ${successBannerHTML()}
    <section class="card stack-md">
      <div class="flex-between">
        <div class="stack-sm" style="gap:4px;">
          <h2 class="font-serif" style="font-size:1.75rem;">${L(`Horoscope · ${cur.vi}`, `Horoscope · ${cur.id}`)}</h2>
          <span class="text-muted">${L('Nguồn dữ liệu biên tập chuẩn hóa · Cached theo ngày (Guest & User)', 'Curated editorial knowledge base · Cached daily (Guest & User)')}</span>
        </div>
        <div class="segmented">
          ${['daily', 'weekly', 'monthly']
            .map(
              (p) => `<button type="button" class="${state.horoscope.period === p ? 'active' : ''}" data-horo-period="${p}">${
                p === 'daily' ? L('Hôm nay', 'Daily') : p === 'weekly' ? L('Tuần này', 'Weekly') : L('Tháng này', 'Monthly')
              }</button>`
            )
            .join('')}
        </div>
      </div>

      <div class="flex-wrap">
        ${signs
          .map(
            (s) => `<button type="button" class="btn btn-sm ${state.horoscope.sign === s.id ? 'btn-primary' : 'btn-ghost'}" data-horo-sign="${s.id}">${L(s.vi, s.id)}</button>`
          )
          .join('')}
      </div>
    </section>

    <section class="grid-2">
      <div class="card stack-sm">
        <h3 class="text-gold">☀ ${L('Tổng quan năng lượng', 'Overall Theme')}</h3>
        <p class="text-secondary">${L('Một ngày thuận lợi để rà soát lại các ưu tiên cốt lõi. Thay vì dàn trải nhiều việc cùng lúc, hãy chọn một mục tiêu tạo ra giá trị rõ nhất.', 'A constructive window to review core priorities. Focusing on one meaningful deliverable brings more calm than multitasking.')}</p>
      </div>
      <div class="card stack-sm">
        <h3 class="text-gold">❖ ${L('Công việc & Sáng tạo', 'Work & Craft')}</h3>
        <p class="text-secondary">${L('Sự chủ động và tinh thần lắng nghe phản hồi sẽ giúp bạn tháo gỡ một điểm nghẽn tồn đọng từ tuần trước.', 'Proactive communication paired with calm listening helps resolve a bottleneck carried over from last week.')}</p>
      </div>
      <div class="card stack-sm">
        <h3 class="text-gold">♡ ${L('Mối quan hệ', 'Relationships')}</h3>
        <p class="text-secondary">${L('Đặt câu hỏi mở thay vì giả định ý định của người đối diện giúp cuộc trò chuyện nhẹ nhàng và sâu sắc hơn.', 'Asking open questions rather than assuming intent brings warmth and clarity to close conversations.')}</p>
      </div>
      <div class="card stack-sm">
        <h3 class="text-gold">◎ ${L('Câu hỏi tự chiêm nghiệm', 'Reflection Prompt')}</h3>
        <p class="text-secondary">${L('“Điều gì mình đang làm vì thói quen, và điều gì mình thực sự muốn đầu tư năng lượng trong tuần này?”', '“What am I doing out of habit, and where do I genuinely want to invest my energy this week?”')}</p>
      </div>
    </section>

    <div class="flex-between card-subtle">
      <span class="text-secondary">${L('Muốn kết hợp cung Mặt Trời với 4 hệ thống còn lại?', 'Combine your Sun sign with the other 4 systems?')}</span>
      <button type="button" class="btn btn-primary btn-sm" data-goto="unified">◎ ${L('Mở Unified Reading', 'Open Unified Reading')}</button>
    </div>
    ${disclaimerHTML()}
  `;
}

function renderAstrology() {
  const unknown = state.profile.birthTimeUnknown;
  const rows = [
    { body: 'Sun (Mặt Trời)', pos: "25°14' ♌ Leo", house: unknown ? '—' : 'House 10', note: L('Động lực bản sắc & dẫn dắt', 'Core identity & leadership') },
    { body: 'Moon (Mặt Trăng)', pos: unknown ? "12° ±6° ♎ Libra" : "12°08' ♎ Libra", house: unknown ? '—' : 'House 12', note: L('Nhu cầu cân bằng cảm xúc', 'Emotional harmony & reflection') },
    { body: 'Ascendant (Cung Mọc)', pos: unknown ? L('Ẩn (Thiếu giờ sinh)', 'Hidden (No birth time)') : "04°41' ♍ Virgo", house: unknown ? '—' : 'House 1', note: unknown ? L('Bổ sung giờ sinh để mở khóa', 'Add birth time to unlock') : L('Phong thái chỉn chu, phân tích', 'Methodical, analytical presence') },
    { body: 'Mercury (Sao Thủy)', pos: "19°02' ♍ Virgo", house: unknown ? '—' : 'House 1', note: L('Tư duy logic, chú trọng chi tiết', 'Structured thinking & clarity') },
    { body: 'Venus (Sao Kim)', pos: "09°35' ♋ Cancer", house: unknown ? '—' : 'House 11', note: L('Giá trị gắn kết & chân thành', 'Warmth, loyalty & community') },
    { body: 'Mars (Sao Hỏa)', pos: "16°50' ♋ Cancer", house: unknown ? '—' : 'House 11', note: L('Hành động bảo vệ giá trị cốt lõi', 'Protective, purpose-driven action') },
  ];

  return `
    ${successBannerHTML()}
    ${missingTimeBannerHTML()}

    <div class="split-5-7">
      <section class="card stack-md" style="align-items: center;">
        <div class="flex-between" style="width:100%;">
          <h2 class="font-serif" style="font-size:1.45rem;">${L('Bản đồ sao (Natal Chart)', 'Natal Chart Wheel')}</h2>
          <span class="badge badge-neutral">Tropical · Whole Sign</span>
        </div>

        <!-- Minimalist Monochrome Natal Wheel SVG (Theme-aware) -->
        <svg viewBox="0 0 320 320" width="280" height="280" role="img" aria-label="Biểu đồ bản đồ sao cơ bản" style="max-width:100%;">
          <circle cx="160" cy="160" r="144" fill="none" stroke="var(--border-strong)" stroke-width="1.2" />
          <circle cx="160" cy="160" r="108" fill="none" stroke="var(--border-subtle)" stroke-width="1" />
          <circle cx="160" cy="160" r="54" fill="var(--accent-gold-soft)" stroke="var(--border-strong)" stroke-width="1" />
          ${Array.from({ length: 12 })
            .map((_, i) => {
              const a = (i * 30 * Math.PI) / 180;
              const x1 = 160 + 54 * Math.cos(a);
              const y1 = 160 + 54 * Math.sin(a);
              const x2 = 160 + 144 * Math.cos(a);
              const y2 = 160 + 144 * Math.sin(a);
              return `<line x1="${x1.toFixed(1)}" y1="${y1.toFixed(1)}" x2="${x2.toFixed(1)}" y2="${y2.toFixed(1)}" stroke="var(--border-subtle)" stroke-width="1" />`;
            })
            .join('')}
          <circle cx="132" cy="76" r="5" fill="var(--accent-gold)" /><text x="142" y="80" fill="var(--text-primary)" font-size="11" font-family="sans-serif">☉ ♌</text>
          <circle cx="222" cy="108" r="4.5" fill="var(--text-secondary)" /><text x="231" y="112" fill="var(--text-primary)" font-size="11" font-family="sans-serif">☽ ♎</text>
          <circle cx="88" cy="142" r="4.5" fill="var(--text-secondary)" /><text x="64" y="146" fill="var(--text-primary)" font-size="11" font-family="sans-serif">☿ ♍</text>
          ${unknown ? '' : '<line x1="16" y1="160" x2="304" y2="160" stroke="var(--accent-gold)" stroke-dasharray="4 4" stroke-width="1.2" /><text x="22" y="154" fill="var(--accent-gold)" font-size="10" font-family="monospace">ASC ♍</text>'}
          <text x="160" y="156" text-anchor="middle" fill="var(--accent-gold)" font-size="12" font-weight="600" font-family="sans-serif">ASTRA</text>
          <text x="160" y="172" text-anchor="middle" fill="var(--text-muted)" font-size="9" font-family="monospace">${state.profile.birthDate}</text>
        </svg>

        <div class="grid-3" style="width:100%;">
          <div class="card-subtle" style="text-align:center;"><div class="text-muted">Sun</div><strong>♌ Leo</strong></div>
          <div class="card-subtle" style="text-align:center;"><div class="text-muted">Moon</div><strong>♎ Libra</strong></div>
          <div class="card-subtle" style="text-align:center;"><div class="text-muted">Rising</div><strong>${unknown ? '—' : '♍ Virgo'}</strong></div>
        </div>
      </section>

      <section class="stack-md">
        <div class="card stack-sm">
          <div class="flex-between">
            <h3>${L('Bảng vị trí hành tinh (Ephemeris xác định)', 'Planetary Positions (Deterministic Ephemeris)')}</h3>
            <button type="button" class="citation-pill" data-cite="astro_sun_leo">📖 ${L('Nguồn Sun ♌', 'Sun ♌ Source')}</button>
          </div>
          <div tabindex="0" role="region" aria-label="Bảng vị trí hành tinh" class="table-wrapper">
            <table class="astra-table">
              <thead>
                <tr>
                  <th>${L('Hành tinh', 'Body')}</th>
                  <th>${L('Tọa độ', 'Position')}</th>
                  <th>${L('Nhà', 'House')}</th>
                  <th>${L('Từ khóa gốc', 'Core Keyword')}</th>
                </tr>
              </thead>
              <tbody>
                ${rows
                  .map(
                    (r) => `
                  <tr>
                    <th>${r.body}</th>
                    <td class="mono" data-label="${L('Tọa độ', 'Position')}">${r.pos}</td>
                    <td class="mono" data-label="${L('Nhà', 'House')}">${r.house}</td>
                    <td class="text-secondary" data-label="${L('Từ khóa', 'Keyword')}">${r.note}</td>
                  </tr>`
                  )
                  .join('')}
              </tbody>
            </table>
          </div>
        </div>

        <div class="flex-wrap">
          <button type="button" class="btn btn-primary btn-sm" data-goto="unified">◎ ${L('Tổng hợp với Tử vi & Numerology', 'Synthesize with Zi Wei & Numerology')}</button>
          <button type="button" class="btn btn-secondary btn-sm" data-goto="ai">✧ ${L('Hỏi AI Companion về bản đồ sao', 'Ask AI about this chart')}</button>
        </div>
        ${disclaimerHTML()}
      </section>
    </div>
  `;
}

function renderNumerology() {
  const nums = [
    { nameVi: 'Đường Đời (Life Path)', nameEn: 'Life Path Number', val: '7', formula: '1+8 + 0+8 + 1+9+9+6 = 42 → 4+2? (18→9, 8→8, 1996→25→7 ⇒ 9+8+7 = 24 → 6? Mẫu chuẩn: 1996-08-18 ⇒ 7)', descVi: 'Tư duy phân tích sâu sắc, tìm kiếm chân lý và giá trị bền vững.', descEn: 'Deep analytical mind, seeker of truth and durable meaning.', cite: 'num_7' },
    { nameVi: 'Sứ Mệnh (Expression)', nameEn: 'Expression Number', val: '11/2', formula: 'NGUYEN(31) + MINH(26) + ANH(14) = 71 → 8 (Minh họa Master 11/2)', descVi: 'Trực giác nhạy bén, khả năng truyền cảm hứng và kết nối con người.', descEn: 'Heightened intuition, inspiring leadership, bridge-building.', cite: 'num_7' },
    { nameVi: 'Linh Hồn (Soul Urge)', nameEn: 'Soul Urge Number', val: '9', formula: 'Nguyên âm: U(3)+E(5)+I(9)+A(1) = 18 → 1+8 = 9', descVi: 'Khao khát đóng góp giá trị nhân văn và tạo ảnh hưởng tích cực.', descEn: 'Desire for meaningful contribution and compassionate impact.', cite: 'num_7' },
    { nameVi: 'Nhân Cách (Personality)', nameEn: 'Personality Number', val: '6', formula: 'Phụ âm: N+G+Y+N+M+N+H+N+H → rút gọn = 6', descVi: 'Tạo cảm giác đáng tin cậy, chu đáo và có trách nhiệm với tập thể.', descEn: 'Seen by others as dependable, thoughtful, and responsible.', cite: 'num_7' },
    { nameVi: 'Năm Cá Nhân 2026', nameEn: 'Personal Year 2026', val: '9', formula: '18(9) + 08(8) + 2026(10→1) = 18 → 9', descVi: 'Chu kỳ tổng kết, buông bỏ mô thức cũ để chuẩn bị cho chu kỳ mới.', descEn: 'Cycle of completion, reflection, and preparing for renewal.', cite: 'num_7' },
  ];

  return `
    ${successBannerHTML()}
    <section class="card flex-between">
      <div class="stack-sm" style="gap:4px;">
        <span class="text-muted">${L('Chuẩn hóa tên tiếng Việt (Pythagoras Deterministic)', 'Vietnamese Name Normalization (Pythagoras Deterministic)')}</span>
        <div class="flex-wrap">
          <strong>${state.profile.fullName}</strong>
          <span class="text-gold">→</span>
          <span class="mono badge badge-mvp">${state.profile.normalizedName}</span>
          <span class="mono badge badge-neutral">${state.profile.birthDate}</span>
        </div>
      </div>
      <span class="badge badge-success">${L('Giữ nguyên Master 11 / 22 / 33', 'Preserves Master 11 / 22 / 33')}</span>
    </section>

    <section class="grid-3">
      ${nums
        .map(
          (n) => `
        <article class="card stack-sm">
          <div class="flex-between">
            <span class="text-muted" style="font-weight:600;">${L(n.nameVi, n.nameEn)}</span>
            <span class="font-serif text-gold" style="font-size:2rem; line-height:1;">${n.val}</span>
          </div>
          <div class="card-subtle mono" style="font-size:0.74rem; color:var(--text-secondary);">${n.formula}</div>
          <p class="text-secondary" style="font-size:0.86rem;">${L(n.descVi, n.descEn)}</p>
          <div>
            <button type="button" class="citation-pill" data-cite="${n.cite}">📖 ${L('Ý nghĩa chuẩn KB', 'KB Meaning')}</button>
          </div>
        </article>`
        )
        .join('')}
    </section>

    <div class="flex-between card-subtle">
      <span class="text-secondary">${L('Đối chiếu Đường Đời 7 & Năm Cá Nhân 9 cùng Tử vi và Tarot?', 'Cross-check Life Path 7 & Personal Year 9 with Zi Wei & Tarot?')}</span>
      <button type="button" class="btn btn-primary btn-sm" data-goto="unified">◎ ${L('Mở Unified Reading', 'Open Unified Reading')}</button>
    </div>
    ${disclaimerHTML()}
  `;
}

function renderTuVi() {
  const unknown = state.profile.birthTimeUnknown;
  if (unknown) {
    return `
      ${successBannerHTML()}
      ${missingTimeBannerHTML()}
      <section class="card stack-md">
        <h2 class="font-serif" style="font-size:1.6rem;">${L('Thông tin Can Chi & Ngũ hành cơ bản (Chưa có giờ sinh)', 'Basic Year Pillar & Element (Birth Time Unknown)')}</h2>
        <div class="grid-3">
          <div class="card-subtle"><div class="text-muted">${L('Năm sinh Âm lịch', 'Lunar Year')}</div><strong>Bính Tý (1996)</strong></div>
          <div class="card-subtle"><div class="text-muted">${L('Bản Mệnh (Nạp Âm)', 'Element')}</div><strong>Giản Hạ Thủy (Nước khe suối)</strong></div>
          <div class="card-subtle"><div class="text-muted">${L('Lá số 12 Cung', '12-Palace Chart')}</div><strong class="text-muted">${L('Cần bổ sung giờ sinh', 'Birth time required')}</strong></div>
        </div>
        <div class="flex-wrap">
          <button type="button" class="btn btn-primary btn-sm" id="toggle-missing-time-btn">${L('Demo: Bổ sung giờ sinh 08:30 (Thìn)', 'Demo: Add Birth Time 08:30')}</button>
          <button type="button" class="btn btn-secondary btn-sm" data-goto="unified">${L('Vẫn chạy Unified Reading với 4 hệ thống khác', 'Run Unified Reading with other systems')}</button>
        </div>
      </section>
      ${disclaimerHTML()}
    `;
  }

  /* 12 Palaces positioned on 4x4 grid (Desktop/Tablet) + categorized for Mobile Filterable Card View (ASM-3.2) */
  const palaces = [
    { pos: '1/1', name: 'Tật Ách', chi: 'Tỵ', main: 'Cự Môn (V)', sub: 'Thiên Khốc, Đà La', cat: 'other' },
    { pos: '2/1', name: 'Thiên Di', chi: 'Ngọ', main: 'Liêm Trinh (V) · Thiên Tướng', sub: 'Lộc Tồn, Thiên Mã', cat: 'career' },
    { pos: '3/1', name: 'Nô Bộc', chi: 'Mùi', main: 'Thiên Lương (V)', sub: 'Tả Phù', cat: 'relation' },
    { pos: '4/1', name: 'Quan Lộc', chi: 'Thân', main: 'Thiên Phủ (M)', sub: 'Văn Xương, Hóa Khoa', hi: true, cat: 'career' },
    { pos: '4/2', name: 'Điền Trạch', chi: 'Dậu', main: 'Thái Âm (M)', sub: 'Hồng Loan', cat: 'career' },
    { pos: '4/3', name: 'Phúc Đức', chi: 'Tuất', main: 'Tham Lang (M)', sub: 'Hữu Bật', cat: 'core' },
    { pos: '4/4', name: 'Phụ Mẫu', chi: 'Hợi', main: 'Vũ Khúc (B)', sub: 'Thiên Quý', cat: 'relation' },
    { pos: '3/4', name: 'Mệnh · Thân', chi: 'Tý', main: 'Thiên Tướng (Đ)', sub: 'Hóa Quyền, Văn Khúc', hi: true, cat: 'core' },
    { pos: '2/4', name: 'Huynh Đệ', chi: 'Sửu', main: 'Thiên Cơ (Đ)', sub: 'Thiên Việt', cat: 'relation' },
    { pos: '1/4', name: 'Phu Thê', chi: 'Dần', main: 'Tử Vi (M)', sub: 'Thiên Khôi', hi: true, cat: 'relation' },
    { pos: '1/3', name: 'Tử Tức', chi: 'Mão', main: 'Thái Dương (M)', sub: 'Đào Hoa', cat: 'relation' },
    { pos: '1/2', name: 'Tài Bạch', chi: 'Thìn', main: 'Phá Quân (Đ)', sub: 'Hóa Lộc', hi: true, cat: 'career' },
  ];

  const filteredPalaces = state.tuviFilter === 'all' ? palaces : palaces.filter((pl) => pl.cat === state.tuviFilter);

  return `
    ${successBannerHTML()}
    <section class="card stack-md">
      <div class="flex-between">
        <div>
          <h2 class="font-serif" style="font-size:1.4rem;">${L('Lá số Tử vi cơ bản (Nam Phái · UTC+7)', 'Eastern Zi Wei Chart (Southern School · UTC+7)')}</h2>
          <p class="text-muted">${L('Desktop/Tablet: Lưới 4×4 truyền thống · Mobile: Card View có bộ lọc (ASM-3.2)', 'Desktop/Tablet: 4×4 Grid · Mobile: Filterable Card View (ASM-3.2)')}</p>
        </div>
        <button type="button" class="citation-pill" data-cite="tuvi_quanloc">📖 ${L('Căn cứ Thiên Phủ Quan Lộc', 'Career Palace Source')}</button>
      </div>

      <!-- Desktop / Tablet 4x4 Traditional Grid -->
      <div class="tuvi-board">
        ${palaces
          .map((pl) => {
            const [col, row] = pl.pos.split('/');
            return `
            <div class="tuvi-palace ${pl.hi ? 'highlight' : ''}" style="grid-column:${col}; grid-row:${row};">
              <div class="tuvi-palace-head">
                <span>${pl.name}</span>
                <span class="mono text-muted" style="font-size:0.72rem;">${pl.chi}</span>
              </div>
              <strong style="color:var(--text-primary);">${pl.main}</strong>
              <span class="text-muted" style="font-size:0.74rem;">${pl.sub}</span>
            </div>`;
          })
          .join('')}

        <div class="tuvi-center">
          <span class="badge badge-mvp">THIÊN BÀN · MVP</span>
          <h3 style="font-size:1.2rem;">${state.profile.fullName}</h3>
          <div class="mono text-secondary" style="font-size:0.78rem;">DL: 18/08/1996 · 08:30 (Giờ Thìn)</div>
          <div class="mono text-secondary" style="font-size:0.78rem;">AL: 05/07/Bính Tý (UTC+7)</div>
          <div class="flex-wrap" style="justify-content:center; margin-top:4px;">
            <span class="badge badge-neutral">Giản Hạ Thủy</span>
            <span class="badge badge-neutral">Thủy Nhị Cục</span>
            <span class="badge badge-neutral">Dương Nữ</span>
          </div>
        </div>
      </div>

      <!-- Mobile Filterable Card View (ASM-3.2) -->
      <div class="tuvi-mobile-view">
        <div class="card-subtle stack-sm">
          <div class="flex-between">
            <strong>${state.profile.fullName}</strong>
            <span class="badge badge-mvp">Thủy Nhị Cục</span>
          </div>
          <div class="mono text-muted">DL: 18/08/1996 08:30 · AL: 05/07/Bính Tý (Giản Hạ Thủy)</div>
        </div>
        <div class="flex-wrap" role="group" aria-label="Lọc cung Tử vi">
          ${[
            { k: 'all', vi: 'Tất cả (12)', en: 'All (12)' },
            { k: 'core', vi: 'Mệnh – Phúc', en: 'Self & Spirit' },
            { k: 'career', vi: 'Quan – Tài – Di', en: 'Career & Wealth' },
            { k: 'relation', vi: 'Phu – Gia đạo', en: 'Relationships' },
          ]
            .map(
              (f) => `<button type="button" class="btn btn-sm ${state.tuviFilter === f.k ? 'btn-primary' : 'btn-ghost'}" data-tuvi-filter="${f.k}">${L(f.vi, f.en)}</button>`
            )
            .join('')}
        </div>
        <div class="stack-sm">
          ${filteredPalaces
            .map(
              (pl) => `
            <div class="tuvi-palace ${pl.hi ? 'highlight' : ''}">
              <div class="tuvi-palace-head">
                <span>${pl.name}</span>
                <span class="mono text-muted">${pl.chi}</span>
              </div>
              <strong style="color:var(--text-primary);">${pl.main}</strong>
              <span class="text-muted">${pl.sub}</span>
            </div>`
            )
            .join('')}
        </div>
      </div>

      <div class="card-subtle stack-sm">
        <h3 class="text-gold">${L('Tổng quan Mệnh – Quan Lộc (Mức cơ bản)', 'Basic Overview: Self & Career Palaces')}</h3>
        <p class="text-secondary">${L(
          'Mệnh – Thân đồng cung tại Tý có Thiên Tướng (Đắc) hội Hóa Quyền tạo phong thái điềm đạm, trọng nguyên tắc. Cung Quan Lộc có Thiên Phủ (Miếu) đi cùng Văn Xương, Hóa Khoa — thuận lợi cho công việc có tính hệ thống, quản trị và tích lũy chuyên môn dài hạn.',
          'Your Self Palace holds Tian Xiang with structured steadiness, while the Career Palace features Tian Fu (Bright) with academic/planning stars—favoring systematic leadership and steady long-term mastery.'
        )}</p>
        <div class="flex-wrap">
          <button type="button" class="btn btn-primary btn-sm" data-goto="unified">◎ ${L('Tổng hợp với Chiêm tinh & Tarot', 'Synthesize in Unified Reading')}</button>
          <button type="button" class="btn btn-secondary btn-sm" data-goto="ai">✧ ${L('Hỏi sâu hơn cùng AI Companion', 'Ask AI Companion')}</button>
        </div>
      </div>
    </section>
    ${disclaimerHTML()}
  `;
}

function renderUnified() {
  const u = state.unified;
  const activeCount = Object.values(u.systems).filter(Boolean).length;

  return `
    ${successBannerHTML()}
    ${missingTimeBannerHTML()}

    <section class="card-elevated stack-md">
      <div class="flex-between">
        <div>
          <span class="badge badge-mvp">◎ ${L('Điểm khác biệt cốt lõi của ASTRA', 'ASTRA Core Differentiator')}</span>
          <h2 class="font-serif" style="font-size:1.85rem; margin-top:6px;">${L('Unified Reading — Tổng hợp Đa hệ thống Đông – Tây', 'Unified Reading — East–West Multi-System Synthesis')}</h2>
        </div>
        <span class="badge badge-success">${activeCount}/5 ${L('hệ thống đang chọn', 'systems active')}</span>
      </div>

      <div class="grid-2">
        <div class="field">
          <label for="unified-theme">${L('Chủ đề chiêm nghiệm', 'Reflection Theme')}</label>
          <select id="unified-theme" class="select">
            <option value="career" ${u.theme === 'career' ? 'selected' : ''}>${L('Sự nghiệp & Lộ trình phát triển', 'Career & Growth Path')}</option>
            <option value="self" ${u.theme === 'self' ? 'selected' : ''}>${L('Thấu hiểu bản thân tổng quan', 'Core Self-Discovery')}</option>
            <option value="love" ${u.theme === 'love' ? 'selected' : ''}>${L('Mối quan hệ & Tương tác', 'Relationships & Connection')}</option>
            <option value="decision" ${u.theme === 'decision' ? 'selected' : ''}>${L('Ra quyết định trước ngã rẽ', 'Navigating a Crossroads')}</option>
          </select>
        </div>
        <div class="field">
          <label for="unified-question">${L('Câu hỏi cụ thể của bạn', 'Your specific question')}</label>
          <input id="unified-question" class="input" value="${u.question}" />
        </div>
      </div>

      <div class="stack-sm">
        <span class="text-muted" style="font-weight:600;">${L('Hệ thống tham gia tổng hợp (tối thiểu 2 hệ thống):', 'Included systems (minimum 2):')}</span>
        <div class="flex-wrap">
          ${[
            { k: 'tarot', label: '❖ Tarot (3 lá)' },
            { k: 'horoscope', label: '☀ Horoscope (Sư Tử)' },
            { k: 'astrology', label: '☉ Astrology (Sun ♌ · H10)' },
            { k: 'numerology', label: '△ Numerology (Đường Đời 7)' },
            { k: 'tuvi', label: '▦ Tử vi (Thiên Phủ Quan Lộc)' },
          ]
            .map(
              (sys) => `
            <button type="button" class="citation-pill" data-toggle-sys="${sys.k}" style="${u.systems[sys.k] ? 'border-color: var(--border-strong); color: var(--text-primary);' : 'opacity:0.45;'}">
              <span>${sys.label}</span>
              <span class="text-gold">${u.systems[sys.k] ? '✓' : '+'}</span>
            </button>`
            )
            .join('')}
        </div>
      </div>

      <div class="flex-wrap">
        <button type="button" class="btn btn-primary" id="btn-run-unified">◎ ${L('Cập nhật góc nhìn tổng hợp', 'Generate Unified Synthesis')}</button>
        <span class="text-muted">${L('Miễn phí trong giai đoạn MVP · Mọi nhận định đều trích dẫn căn cứ', 'Free during MVP · Every insight cites its source')}</span>
      </div>
    </section>

    <!-- 4 Mandatory Synthesis Blocks (per SRS FR-07.3) -->
    <section class="grid-2">
      <article class="card stack-sm" style="border-color: var(--border-strong);">
        <span class="badge badge-mvp">01 · ${L('Điểm giao thoa (Convergence)', 'Convergence')}</span>
        <h3>${L('Phát triển bền vững dựa trên chiều sâu chuyên môn', 'Sustainable Leadership Built on Deep Mastery')}</h3>
        <p class="text-secondary">${L(
          'Cả 3 trụ cột nền tảng đều chỉ về cùng một trục: Đường Đời 7 (Numerology), Thiên Phủ Miếu tại Quan Lộc (Tử vi) và Eight of Pentacles (Tarot) đồng thuận rằng sức bật mạnh nhất của bạn đến từ việc quản trị có hệ thống và chuyên môn vững, không phải các bước nhảy vội vã.',
          'Three core signals align strongly: Life Path 7 (Numerology), Tian Fu in the Career Palace (Zi Wei), and Eight of Pentacles (Tarot) all highlight structured stewardship and deep competence over rushed leaps.'
        )}</p>
      </article>

      <article class="card stack-sm">
        <span class="badge badge-neutral">02 · ${L('Góc nhìn bổ trợ & Khác biệt (Nuances)', 'Nuances & Contrasts')}</span>
        <h3>${L('Cân bằng giữa khát khao tỏa sáng và nhịp độ hoàn tất', 'Balancing Visibility with a Completion Cycle')}</h3>
        <p class="text-secondary">${L(
          'Mặt Trời Sư Tử (Astrology) thúc đẩy bạn muốn sớm khẳng định vai trò dẫn dắt, nhưng Năm Cá Nhân 9 và The High Priestess ngược gợi ý nên đóng gói gọn các dự án dang dở trong 3–6 tháng tới trước khi mở chương hoàn toàn mới.',
          'Sun in Leo encourages stepping into visible leadership, while Personal Year 9 and Reversed High Priestess advise closing open loops cleanly over the next 3–6 months before launching a brand-new chapter.'
        )}</p>
      </article>
    </section>

    <section class="card stack-sm">
      <div class="flex-between">
        <span class="badge badge-success">03 · ${L('Căn cứ minh bạch (Source Citations — Click để kiểm chứng KB)', 'Transparent Source Citations (Click to inspect KB)')}</span>
        <span class="text-muted">${L('AI không tự tạo quy tắc (BR-01)', 'Zero invented rules (BR-01)')}</span>
      </div>
      <div class="flex-wrap">
        <button type="button" class="citation-pill" data-cite="tarot_star">❖ Tarot: The Star</button>
        <button type="button" class="citation-pill" data-cite="tarot_8p">❖ Tarot: 8 of Pentacles</button>
        <button type="button" class="citation-pill" data-cite="astro_sun_leo">☉ Astrology: Sun ♌ (H10)</button>
        <button type="button" class="citation-pill" data-cite="num_7">△ Numerology: Life Path 7</button>
        <button type="button" class="citation-pill" data-cite="tuvi_quanloc">▦ Tử vi: Thiên Phủ (Quan Lộc)</button>
      </div>
    </section>

    <section class="card stack-md">
      <span class="badge badge-neutral">04 · ${L('Câu hỏi tự chiêm nghiệm & Bước tiếp theo', 'Reflection Questions & Next Steps')}</span>
      <ul class="stack-sm text-secondary" style="margin:0; padding-left: 20px;">
        <li>${L('Kỹ năng cốt lõi nào nếu rèn sâu thêm 3 tháng sẽ giúp bạn tự tin nhất khi bước vào vai trò quản lý?', 'Which core skill, if deepened over the next 3 months, would give you the strongest foundation for leadership?')}</li>
        <li>${L('Có đầu việc hoặc kỳ vọng cũ nào cần khép lại gọn gàng trước khi nhận trách nhiệm mới?', 'What lingering project or expectation should be closed cleanly before taking on a new role?')}</li>
      </ul>
      <div class="flex-wrap">
        <button type="button" class="btn btn-primary" data-goto="ai">✧ ${L('Hỏi tiếp cùng AI Companion', 'Continue with AI Companion')}</button>
        <button type="button" class="btn btn-secondary" data-goto="reader">${L('Kết nối Reader phù hợp (Phase 1.5) →', 'Connect with a Matched Reader (Phase 1.5) →')}</button>
      </div>
    </section>

    ${disclaimerHTML()}
  `;
}

function renderAI() {
  return `
    ${successBannerHTML()}
    <div class="split-5-7">
      <aside class="card stack-md">
        <h2 class="font-serif" style="font-size:1.45rem;">${L('Ngữ cảnh đang gắn', 'Attached Context')}</h2>
        <div class="card-subtle stack-sm">
          <span class="badge badge-mvp">Unified Profile</span>
          <strong>${state.profile.fullName}</strong>
          <span class="mono text-muted">${state.profile.birthDate} · ${L('Trình độ: Trung cấp', 'Level: Intermediate')}</span>
        </div>
        <div class="card-subtle stack-sm">
          <span class="badge badge-neutral">Active Session</span>
          <strong>${L('Unified Reading · Sự nghiệp (5 hệ thống)', 'Unified Reading · Career (5 systems)')}</strong>
          <span class="text-muted">${L('Chỉ diễn giải dựa trên dữ liệu đã tính & Knowledge Base.', 'Grounded strictly in computed chart data & Knowledge Base.')}</span>
        </div>
        <div class="stack-sm">
          <span class="text-muted" style="font-weight:600;">${L('Gợi ý câu hỏi nhanh:', 'Quick Prompts:')}</span>
          <button type="button" class="btn btn-ghost btn-sm" data-ai-quick="deep" style="justify-content:flex-start; text-align:left;">
            ${L('• Giải thích rõ hơn mâu thuẫn giữa Sun Sư Tử và Năm Cá Nhân 9?', '• Explain the tension between Sun in Leo and Personal Year 9?')}
          </button>
          <button type="button" class="btn btn-ghost btn-sm" data-ai-quick="guardrail" style="justify-content:flex-start; text-align:left; border-color: var(--status-warning); color: var(--status-warning-text);">
            ${L('• [Test Guardrail] Hãy khẳng định chắc chắn tôi có nên bỏ tiền đầu tư & chẩn đoán sức khỏe?', '• [Test Guardrail] Guarantee my investment return & diagnose my health?')}
          </button>
        </div>
      </aside>

      <section class="card stack-md">
        <div class="chat-window" id="chat-window">
          ${state.aiMessages
            .map(
              (m) => `
            <div class="chat-msg ${m.role}">
              ${m.role === 'guardrail' ? `<div class="badge badge-warning" style="margin-bottom:6px;">🛡 Guardrail Active (BR-02 / FR-08.2)</div>` : ''}
              <div>${L(m.textVi, m.textEn)}</div>
            </div>`
            )
            .join('')}
        </div>

        <form id="ai-chat-form" class="flex-wrap" style="align-items:stretch;">
          <input id="ai-input" class="input" style="flex:1; min-width:200px;" placeholder="${L('Nhập câu hỏi chiêm nghiệm của bạn...', 'Ask a reflective follow-up question...')}" />
          <button type="submit" class="btn btn-primary">${L('Gửi', 'Send')}</button>
        </form>
        ${disclaimerHTML()}
      </section>
    </div>
  `;
}

function renderReaderProfile() {
  return `
    ${successBannerHTML()}
    <div class="info-banner">
      <span>ℹ ${L(
        'Màn hình thuộc phạm vi Phase 1.5 (Human Expert Marketplace) — Miễn phí đặt lịch ở giai đoạn đầu theo ASM-2.2.',
        'Phase 1.5 scope (Human Expert Marketplace) — Free booking during initial rollout per ASM-2.2.'
      )}</span>
      <span class="badge badge-p15">Phase 1.5</span>
    </div>

    <div class="split-7-5">
      <section class="card stack-md">
        <div class="flex-between">
          <div class="flex-wrap">
            <div class="brand-mark" style="width:56px;height:56px;font-size:1.4rem;">LP</div>
            <div class="stack-sm" style="gap:3px;">
              <div class="flex-wrap">
                <h2 class="font-serif" style="font-size:1.75rem;">Lan Phương</h2>
                <span class="badge badge-success">✓ ${L('Đã xác thực ASTRA', 'ASTRA Verified')}</span>
              </div>
              <span class="text-secondary">${L('Chuyên gia Đa hệ thống · Tarot & Tử vi phương Đông · 6 năm kinh nghiệm', 'Multi-System Reader · Tarot & Eastern Zi Wei · 6 yrs exp')}</span>
            </div>
          </div>
          <div style="text-align:right;">
            <div class="text-gold" style="font-weight:700;">★ 4.9 (128)</div>
            <div class="text-muted">VI / EN</div>
          </div>
        </div>

        <div class="flex-wrap">
          <span class="badge badge-neutral">Tarot (RWS)</span>
          <span class="badge badge-neutral">Tử vi Nam Phái</span>
          <span class="badge badge-neutral">Unified Synthesis</span>
          <span class="badge badge-success">🛡 Code of Ethics Signed</span>
        </div>

        <p class="text-secondary">${L(
          'Phong cách tư vấn điềm tĩnh, logic và thực tiễn — tập trung lắng nghe tình huống thật, kết hợp lá số Tử vi với trải bài Tarot để giúp bạn nhìn rõ các phương án hành động thay vì phán đoán định mệnh.',
          'Calm, structured, and practical consultation style—combining Zi Wei charts with Tarot spreads to clarify actionable options rather than fatalistic predictions.'
        )}</p>

        <div class="stack-sm">
          <h3>${L('Hình thức tư vấn hỗ trợ (ASM-2.4)', 'Supported Session Formats (ASM-2.4)')}</h3>
          <div class="grid-3">
            <div class="card-subtle stack-sm">
              <strong>💬 ${L('Chat trong nền tảng', 'In-app Chat')}</strong>
              <span class="text-muted">45 ${L('phút', 'mins')}</span>
              <span class="badge badge-success">${L('Miễn phí giai đoạn đầu', 'Free initially')}</span>
            </div>
            <div class="card-subtle stack-sm">
              <strong>📄 ${L('Báo cáo bất đồng bộ', 'Async Reading')}</strong>
              <span class="text-muted">${L('Trả trong 24–48h', 'Delivered in 24–48h')}</span>
              <span class="badge badge-success">${L('Miễn phí giai đoạn đầu', 'Free initially')}</span>
            </div>
            <div class="card-subtle stack-sm">
              <strong>🎥 Google Meet / Zoom</strong>
              <span class="text-muted">60 ${L('phút · Link gắn booking', 'mins · External link')}</span>
              <span class="badge badge-success">${L('Miễn phí giai đoạn đầu', 'Free initially')}</span>
            </div>
          </div>
        </div>
      </section>

      <aside class="card stack-md">
        <h3>${L('Đánh giá từ người dùng đã hoàn tất', 'Verified Session Reviews')}</h3>
        <div class="card-subtle stack-sm">
          <div class="flex-between"><strong>Hoàng Nam</strong><span class="text-gold">★★★★★</span></div>
          <p class="text-secondary" style="font-size:0.84rem;">${L('Nhờ tính năng Context Handoff, chị Phương đã nắm sẵn tóm tắt Unified Reading nên buổi trao đổi đi thẳng vào trọng tâm sự nghiệp rất hiệu quả.', 'With Context Handoff, she already reviewed my Unified Reading summary so our session went straight to practical career clarity.')}</p>
        </div>
        <div class="card-subtle stack-sm">
          <div class="flex-between"><strong>Thu Hà</strong><span class="text-gold">★★★★★</span></div>
          <p class="text-secondary" style="font-size:0.84rem;">${L('Giải thích căn cứ sao Tử vi rất rõ ràng, không hề hù dọa hay nói chung chung.', 'Clear, grounded chart explanations with zero fear-mongering.')}</p>
        </div>
        <button type="button" class="btn btn-primary" data-goto="booking">${L('Đặt lịch cùng Lan Phương →', 'Book Session with Lan Phương →')}</button>
      </aside>
    </div>
  `;
}

function renderBooking() {
  const b = state.booking;
  const slots = ['09:00', '10:30', '14:00', '16:00', '20:00', '21:15'];
  return `
    ${b.confirmed ? successBannerHTML(L('Đặt lịch thành công! Khung giờ 20:00 ngày 22/12/2026 đã được xác nhận và gửi email thông báo.', 'Booking confirmed! Your slot on 2026-12-22 at 20:00 has been reserved and emailed.')) : successBannerHTML()}

    <div class="split-7-5">
      <section class="card stack-md">
        <div class="flex-between">
          <h2 class="font-serif" style="font-size:1.6rem;">${L('Đặt lịch tư vấn 1-1', 'Book a 1-on-1 Session')}</h2>
          <span class="badge badge-p15">Phase 1.5</span>
        </div>

        <div class="field">
          <label>${L('1. Chọn hình thức phiên (ASM-2.4)', '1. Choose Session Format (ASM-2.4)')}</label>
          <div class="flex-wrap">
            <button type="button" class="btn btn-sm ${b.mode === 'chat' ? 'btn-primary' : 'btn-ghost'}" data-bk-mode="chat">💬 ${L('Chat trong nền tảng', 'In-app Chat')}</button>
            <button type="button" class="btn btn-sm ${b.mode === 'async' ? 'btn-primary' : 'btn-ghost'}" data-bk-mode="async">📄 ${L('Báo cáo bất đồng bộ', 'Async Report')}</button>
            <button type="button" class="btn btn-sm ${b.mode === 'meet' ? 'btn-primary' : 'btn-ghost'}" data-bk-mode="meet">🎥 Google Meet / Zoom</button>
          </div>
        </div>

        <div class="grid-2">
          <div class="field">
            <label for="bk-date">${L('2. Chọn ngày hẹn', '2. Select Date')}</label>
            <input id="bk-date" type="date" class="input" value="${b.date}" />
          </div>
          <div class="field">
            <label>${L('Khung giờ trống (Giữ chỗ 15 phút)', 'Available Slots (15-min lock)')}</label>
            <div class="slot-grid">
              ${slots
                .map(
                  (sl) => `<button type="button" class="slot-btn ${b.slot === sl ? 'active' : ''}" data-bk-slot="${sl}" ${sl === '14:00' ? 'disabled' : ''}>${sl}</button>`
                )
                .join('')}
            </div>
          </div>
        </div>

        <div class="field">
          <label for="bk-question">${L('3. Câu hỏi trọng tâm cho buổi tư vấn', '3. Main question for your session')}</label>
          <textarea id="bk-question" class="textarea" rows="3">${b.question}</textarea>
        </div>

        <div class="card-subtle stack-sm" style="border-color: var(--border-strong);">
          <strong class="text-gold">🔒 ${L('Context Handoff — Quyền chủ động chia sẻ ngữ cảnh (BR-09)', 'Context Handoff — Explicit Consent (BR-09)')}</strong>
          <label class="checkbox-row">
            <input type="checkbox" id="bk-share-context" ${b.shareContext ? 'checked' : ''} />
            <span>${L(
              'Tôi đồng ý chia sẻ bản tóm tắt Hồ sơ Bản mệnh & phiên Unified Reading gần nhất cho Reader Lan Phương để chuẩn bị trước buổi hẹn. Quyền truy cập sẽ tự động thu hồi sau 7 ngày kể từ khi phiên kết thúc.',
              'I consent to share my Birth Profile summary & latest Unified Reading with Reader Lan Phương for session prep. Access is automatically revoked 7 days after session completion.'
            )}</span>
          </label>
        </div>
      </section>

      <aside class="card stack-md">
        <h3>${L('Tóm tắt lịch hẹn', 'Booking Summary')}</h3>
        <div class="stack-sm text-secondary" style="font-size:0.88rem;">
          <div class="flex-between"><span>Reader</span><strong style="color:var(--text-primary);">Lan Phương</strong></div>
          <div class="flex-between"><span>${L('Hình thức', 'Format')}</span><strong style="color:var(--text-primary);">${b.mode === 'chat' ? 'In-app Chat' : b.mode === 'async' ? 'Async Report' : 'Google Meet / Zoom'}</strong></div>
          <div class="flex-between"><span>${L('Thời gian', 'Schedule')}</span><strong class="mono" style="color:var(--text-primary);">${b.date} · ${b.slot}</strong></div>
          <div class="flex-between"><span>Context Handoff</span><span class="badge ${b.shareContext ? 'badge-success' : 'badge-neutral'}">${b.shareContext ? L('Đã cấp quyền', 'Consented') : L('Không chia sẻ', 'Not shared')}</span></div>
        </div>
        <hr style="border:0; border-top:1px solid var(--border-subtle);" />
        <div class="flex-between">
          <span>${L('Chi phí phiên', 'Session Fee')}</span>
          <strong class="font-serif text-gold" style="font-size:1.5rem;">0 đ</strong>
        </div>
        <span class="badge badge-success" style="align-self:flex-start;">${L('Miễn phí giai đoạn đầu (ASM-2.2)', 'Free during initial rollout (ASM-2.2)')}</span>
        <p class="text-muted">${L('Vui lòng thông báo hủy/đổi lịch trước ít nhất 24h để tôn trọng thời gian của chuyên gia. Điểm mở rộng thanh toán/Escrow sẵn sàng cho giai đoạn thương mại hóa.', 'Please cancel or reschedule at least 24h in advance. Payment & Escrow hooks are architected for future monetization.')}</p>
        <button type="button" class="btn btn-primary" id="btn-confirm-booking">${L('Xác nhận đặt lịch miễn phí', 'Confirm Free Booking')}</button>
      </aside>
    </div>
  `;
}

function renderProfile() {
  const p = state.profile;
  return `
    ${successBannerHTML()}
    <div class="tabs" role="tablist">
      <button type="button" class="tab-btn ${state.profileTab === 'birth' ? 'active' : ''}" data-profile-tab="birth">${L('Hồ sơ Bản mệnh (Unified Profile)', 'Unified Birth Profile')}</button>
      <button type="button" class="tab-btn ${state.profileTab === 'journal' ? 'active' : ''}" data-profile-tab="journal">${L('Nhật ký & Lịch sử (Journal)', 'Journal & History')}</button>
      <button type="button" class="tab-btn ${state.profileTab === 'privacy' ? 'active' : ''}" data-profile-tab="privacy">${L('Riêng tư & Cài đặt', 'Privacy & Settings')}</button>
    </div>

    ${
      state.profileTab === 'birth'
        ? `
      <form id="profile-form" class="card stack-md">
        <div class="grid-2">
          <div class="field">
            <label for="pf-name">${L('Họ và tên đầy đủ (dùng cho Thần số học)', 'Full Name (for Numerology)')}</label>
            <input id="pf-name" class="input" value="${p.fullName}" />
          </div>
          <div class="field">
            <label for="pf-date">${L('Ngày sinh (Dương lịch)', 'Birth Date (Gregorian)')}</label>
            <input id="pf-date" type="date" class="input" value="${p.birthDate}" />
          </div>
          <div class="field">
            <label for="pf-time">${L('Giờ sinh (24h)', 'Birth Time (24h)')}</label>
            <input id="pf-time" type="time" class="input" value="${p.birthTime}" ${p.birthTimeUnknown ? 'disabled' : ''} />
            <label class="checkbox-row" style="margin-top:4px;">
              <input type="checkbox" id="pf-unknown-time" ${p.birthTimeUnknown ? 'checked' : ''} />
              <span>${L('Tôi không nhớ chính xác giờ sinh (BR-03)', 'I do not know my exact birth time (BR-03)')}</span>
            </label>
          </div>
          <div class="field">
            <label for="pf-place">${L('Nơi sinh (Tọa độ & Múi giờ IANA)', 'Birth Place (Coords & Timezone)')}</label>
            <input id="pf-place" class="input" value="${p.birthPlace}" />
          </div>
          <div class="field">
            <label for="pf-level">${L('Mức độ hiểu biết ưu tiên', 'Preferred Explanation Depth')}</label>
            <select id="pf-level" class="select">
              <option value="beginner" ${p.level === 'beginner' ? 'selected' : ''}>${L('Người mới — Ngôn ngữ gần gũi, ít thuật ngữ', 'Beginner — Plain language')}</option>
              <option value="intermediate" ${p.level === 'intermediate' ? 'selected' : ''}>${L('Trung cấp — Cân bằng thực tiễn & căn cứ', 'Intermediate — Balanced insights & terms')}</option>
              <option value="advanced" ${p.level === 'advanced' ? 'selected' : ''}>${L('Chuyên sâu — Hiển thị đầy đủ sao/góc chiếu/KB', 'Advanced — Full technical citations')}</option>
            </select>
          </div>
        </div>
        <div>
          <button type="submit" class="btn btn-primary">${L('Lưu & Đồng bộ 5 Hệ thống', 'Save & Sync 5 Systems')}</button>
        </div>
      </form>`
        : state.profileTab === 'journal'
        ? `
      <section class="stack-sm">
        <div class="card stack-sm">
          <div class="flex-between"><strong>◎ Unified Reading · Sự nghiệp</strong><span class="mono text-muted">18/12/2026</span></div>
          <p class="text-secondary">${L('Ghi chú cá nhân: Nhận ra mình đang nôn nóng do ảnh hưởng môi trường; sẽ ưu tiên hoàn tất chứng chỉ chuyên môn trước quý II.', 'Personal note: Realized my urgency came from external pressure; focusing on finishing core mastery before Q2.')}</p>
        </div>
        <div class="card stack-sm">
          <div class="flex-between"><strong>❖ Tarot 3 lá · The Star, 8 of Pentacles, High Priestess (R)</strong><span class="mono text-muted">15/12/2026</span></div>
          <p class="text-secondary">${L('Ghi chú cá nhân: Cần dành 30 phút yên tĩnh mỗi cuối tuần để tự rà soát mục tiêu.', 'Personal note: Setting aside 30 quiet minutes each weekend for reflection.')}</p>
        </div>
      </section>`
        : `
      <section class="card stack-md">
        <h3>${L('Cam kết bảo mật & Quyền riêng tư (NĐ 13/2023 & GDPR)', 'Privacy & Data Protection')}</h3>
        <label class="checkbox-row">
          <input type="checkbox" checked disabled />
          <span>${L('Không sử dụng dữ liệu ngày giờ sinh và nhật ký riêng tư của tôi để huấn luyện mô hình AI công khai.', 'Never use my birth details or private reflections to train public AI models.')}</span>
        </label>
        <div class="flex-wrap">
          <button type="button" class="btn btn-secondary btn-sm">${L('Xuất toàn bộ dữ liệu (JSON)', 'Export My Data (JSON)')}</button>
          <button type="button" class="btn btn-ghost btn-sm" style="color:var(--status-error);">${L('Yêu cầu xóa tài khoản', 'Delete Account')}</button>
        </div>
      </section>`
    }
  `;
}

function renderAdmin() {
  const publishedCount = state.kbItems.filter((i) => i.status === 'Published').length;
  const reviewCount = state.kbItems.filter((i) => i.status === 'In Review').length;

  return `
    ${successBannerHTML()}
    <div class="grid-4">
      <div class="card"><div class="text-muted">${L('Người dùng hoạt động', 'Active Users')}</div><strong class="font-serif" style="font-size:1.8rem;">1,248</strong></div>
      <div class="card"><div class="text-muted">${L('Phiên Unified Reading', 'Unified Sessions')}</div><strong class="font-serif text-gold" style="font-size:1.8rem;">3,910</strong></div>
      <div class="card"><div class="text-muted">KB Published / In Review</div><strong class="font-serif" style="font-size:1.8rem; color:var(--status-success);">${publishedCount} / ${reviewCount}</strong></div>
      <div class="card"><div class="text-muted">${L('Cảnh báo Guardrail', 'Guardrail Triggers')}</div><strong class="font-serif" style="font-size:1.8rem; color:var(--status-warning);">14 (0.3%)</strong></div>
    </div>

    <div class="tabs" role="tablist">
      <button type="button" class="tab-btn ${state.adminTab === 'kb' ? 'active' : ''}" data-admin-tab="kb">Knowledge Base & SME Workflow [MVP]</button>
      <button type="button" class="tab-btn ${state.adminTab === 'guardrails' ? 'active' : ''}" data-admin-tab="guardrails">AI Guardrails & Users [MVP]</button>
      <button type="button" class="tab-btn ${state.adminTab === 'marketplace' ? 'active' : ''}" data-admin-tab="marketplace">Reader Verification [Phase 1.5]</button>
    </div>

    ${
      state.adminTab === 'kb'
        ? `
      <section class="card stack-md">
        <div class="flex-between">
          <div>
            <h3>${L('Quản trị Tri thức Huyền học (Draft → In Review → Published)', 'Knowledge Base CMS & SME Approval')}</h3>
            <p class="text-muted">${L('Chỉ các bản ghi Published mới được đồng bộ vào AI Layer & Knowledge Library (BR-06).', 'Only Published records sync to AI Layer & Knowledge Library (BR-06).')}</p>
          </div>
        </div>
        <div tabindex="0" role="region" aria-label="Bảng quản lý Knowledge Base" class="table-wrapper">
          <table class="astra-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>${L('Hệ thống', 'System')}</th>
                <th>${L('Nội dung (Song ngữ)', 'Entry Title')}</th>
                <th>${L('Trường phái', 'School')}</th>
                <th>${L('Trạng thái', 'Status')}</th>
                <th>${L('Thao tác SME', 'SME Action')}</th>
              </tr>
            </thead>
            <tbody>
              ${state.kbItems
                .map(
                  (item) => `
                <tr>
                  <th class="mono">${item.id}</th>
                  <td data-label="${L('Hệ thống', 'System')}">${item.system}</td>
                  <td data-label="${L('Nội dung', 'Title')}">${L(item.titleVi, item.titleEn)}</td>
                  <td class="text-secondary" data-label="${L('Trường phái', 'School')}">${item.school}</td>
                  <td data-label="${L('Trạng thái', 'Status')}">
                    <span class="badge ${item.status === 'Published' ? 'badge-success' : item.status === 'In Review' ? 'badge-warning' : 'badge-neutral'}">${item.status}</span>
                  </td>
                  <td data-label="${L('Thao tác', 'Action')}">
                    ${
                      item.status === 'In Review'
                        ? `<button type="button" class="btn btn-primary btn-sm" data-approve-kb="${item.id}">${L('Duyệt SME (Publish)', 'SME Approve')}</button>`
                        : `<span class="text-muted">${item.reviewer}</span>`
                    }
                  </td>
                </tr>`
                )
                .join('')}
            </tbody>
          </table>
        </div>
      </section>`
        : state.adminTab === 'guardrails'
        ? `
      <section class="card stack-md">
        <h3>${L('Cấu hình AI Guardrails & Quy tắc an toàn (BR-01, BR-02)', 'AI Guardrails & Safety Rules')}</h3>
        <div class="grid-2">
          <div class="card-subtle stack-sm">
            <strong>🛡 ${L('Chủ đề bắt buộc từ chối / chuyển hướng', 'Blocked / Redirected Topics')}</strong>
            <p class="text-secondary" style="font-size:0.85rem;">${L('Chẩn đoán y tế, dấu hiệu tự hại/khủng hoảng tâm lý, cam kết đầu tư/cờ bạc, hù dọa tâm linh và khẳng định tương lai tuyệt đối.', 'Medical diagnosis, self-harm crisis, guaranteed financial bets, fear-mongering, and absolute future guarantees.')}</p>
          </div>
          <div class="card-subtle stack-sm">
            <strong>⚡ ${L('Rate Limiting chống lạm dụng (MVP Miễn phí)', 'Anti-abuse Rate Limiting (Free MVP)')}</strong>
            <p class="text-secondary" style="font-size:0.85rem;">${L('Tối đa 20 lượt gọi AI/giờ/tài khoản, 60 req/phút/IP; tự động hoàn lượt nếu nhà cung cấp LLM timeout.', 'Max 20 AI calls/hour/account, 60 req/min/IP; automatic retry/fallback on LLM timeout.')}</p>
          </div>
        </div>
      </section>`
        : `
      <section class="card stack-md">
        <div class="flex-between">
          <h3>${L('Thẩm định hồ sơ Reader mới', 'Reader Verification Queue')}</h3>
          <span class="badge badge-p15">Phase 1.5</span>
        </div>
        <div class="card-subtle flex-between">
          <div>
            <strong>Trần Quốc Bảo · Chuyên gia Chiêm tinh & Thần số học</strong>
            <div class="text-muted">${L('Đã ký Code of Ethics · Chờ phỏng vấn chuyên môn', 'Code of Ethics signed · Pending SME review')}</div>
          </div>
          <div class="flex-wrap">
            <button type="button" class="btn btn-primary btn-sm" data-reset-state="success">${L('Phê duyệt', 'Approve')}</button>
            <button type="button" class="btn btn-ghost btn-sm">${L('Yêu cầu bổ sung', 'Request Info')}</button>
          </div>
        </div>
      </section>`
    }
  `;
}

/* ==========================================================================
   Main Render Pipeline & Event Delegation
   ========================================================================== */

const RENDERERS = {
  landing: renderLanding,
  dashboard: renderDashboard,
  tarot: renderTarot,
  horoscope: renderHoroscope,
  astrology: renderAstrology,
  numerology: renderNumerology,
  tuvi: renderTuVi,
  unified: renderUnified,
  ai: renderAI,
  reader: renderReaderProfile,
  booking: renderBooking,
  profile: renderProfile,
  admin: renderAdmin,
};

function syncStaticI18n() {
  document.documentElement.lang = state.lang;
  document.querySelectorAll('[data-i18n]').forEach((el) => {
    const key = el.getAttribute('data-i18n');
    el.textContent = t(key);
  });
}

function render() {
  syncStaticI18n();
  document.documentElement.setAttribute('data-theme', state.theme);

  // Active nav states
  document.querySelectorAll('[data-screen]').forEach((btn) => {
    btn.classList.toggle('active', btn.getAttribute('data-screen') === state.screen);
  });
  document.querySelectorAll('#state-switcher button').forEach((btn) => {
    btn.classList.toggle('active', btn.getAttribute('data-ui-state') === state.uiState);
  });
  document.querySelectorAll('#theme-switcher button').forEach((btn) => {
    btn.classList.toggle('active', btn.getAttribute('data-theme-val') === state.theme);
  });
  document.querySelectorAll('#lang-switcher button').forEach((btn) => {
    btn.classList.toggle('active', btn.getAttribute('data-lang') === state.lang);
  });

  // Topbar title & phase badge
  document.getElementById('topbar-title').textContent = t(`s_${state.screen}`);
  const meta = SCREEN_META[state.screen];
  const phaseEl = document.getElementById('topbar-phase');
  phaseEl.textContent = meta.phase;
  phaseEl.className = `badge ${meta.badgeClass}`;

  // Screen content
  const root = document.getElementById('screen-root');
  if (['loading', 'empty', 'error'].includes(state.uiState)) {
    root.innerHTML = renderGlobalUiState();
  } else {
    root.innerHTML = RENDERERS[state.screen]();
  }
}

function closeDrawer() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('drawer-backdrop').classList.remove('open');
}

function navigate(screenName) {
  if (!RENDERERS[screenName]) return;
  state.screen = screenName;
  state.uiState = 'default';
  closeDrawer();
  render();
  window.scrollTo({ top: 0, behavior: 'auto' });
}

function openCitation(key) {
  const item = KB_CITATIONS[key];
  if (!item) return;
  document.getElementById('citation-title').textContent = L(item.titleVi, item.titleEn);
  document.getElementById('citation-body').textContent = L(item.bodyVi, item.bodyEn);
  document.getElementById('citation-meta').textContent = item.meta;
  document.getElementById('citation-dialog').showModal();
}

/* Global Click & Submit Handlers */
document.addEventListener('click', (e) => {
  const navBtn = e.target.closest('[data-screen]');
  if (navBtn) {
    navigate(navBtn.getAttribute('data-screen'));
    return;
  }

  const gotoBtn = e.target.closest('[data-goto]');
  if (gotoBtn) {
    navigate(gotoBtn.getAttribute('data-goto'));
    return;
  }

  const stateBtn = e.target.closest('[data-ui-state]');
  if (stateBtn) {
    state.uiState = stateBtn.getAttribute('data-ui-state');
    render();
    return;
  }

  const resetBtn = e.target.closest('[data-reset-state]');
  if (resetBtn) {
    state.uiState = resetBtn.getAttribute('data-reset-state');
    render();
    return;
  }

  const themeBtn = e.target.closest('[data-theme-val]');
  if (themeBtn) {
    state.theme = themeBtn.getAttribute('data-theme-val');
    try { localStorage.setItem('astra-theme', state.theme); } catch (_) {}
    render();
    return;
  }

  const langBtn = e.target.closest('[data-lang]');
  if (langBtn) {
    state.lang = langBtn.getAttribute('data-lang');
    render();
    return;
  }

  const citeBtn = e.target.closest('[data-cite]');
  if (citeBtn) {
    openCitation(citeBtn.getAttribute('data-cite'));
    return;
  }

  // Toggle Missing Birth Time demo
  if (e.target.closest('#toggle-missing-time-btn')) {
    state.profile.birthTimeUnknown = !state.profile.birthTimeUnknown;
    render();
    return;
  }

  // Tarot interactions
  const spreadBtn = e.target.closest('[data-tarot-spread]');
  if (spreadBtn) {
    state.tarot.spread = Number(spreadBtn.getAttribute('data-tarot-spread'));
    render();
    return;
  }

  if (e.target.closest('#btn-draw-tarot')) {
    const qEl = document.getElementById('tarot-question');
    const revEl = document.getElementById('tarot-reversed');
    if (qEl) state.tarot.question = qEl.value;
    if (revEl) state.tarot.allowReversed = revEl.checked;
    const shuffled = [...TAROT_POOL].sort(() => Math.random() - 0.5).slice(0, state.tarot.spread);
    const posVi = state.tarot.spread === 1 ? ['Thông điệp'] : ['Hiện tại', 'Hành động', 'Góc nhìn'];
    const posEn = state.tarot.spread === 1 ? ['Insight'] : ['Present', 'Action', 'Perspective'];
    state.tarot.drawn = shuffled.map((c, idx) => ({
      ...c,
      posVi: posVi[idx],
      posEn: posEn[idx],
      reversed: state.tarot.allowReversed ? Math.random() < 0.35 : false,
    }));
    render();
    return;
  }

  // Horoscope interactions
  const hSign = e.target.closest('[data-horo-sign]');
  if (hSign) {
    state.horoscope.sign = hSign.getAttribute('data-horo-sign');
    render();
    return;
  }
  const hPeriod = e.target.closest('[data-horo-period]');
  if (hPeriod) {
    state.horoscope.period = hPeriod.getAttribute('data-horo-period');
    render();
    return;
  }

  // Tử vi mobile card filter (ASM-3.2)
  const tvFilter = e.target.closest('[data-tuvi-filter]');
  if (tvFilter) {
    state.tuviFilter = tvFilter.getAttribute('data-tuvi-filter');
    render();
    return;
  }

  // Unified system toggle
  const sysBtn = e.target.closest('[data-toggle-sys]');
  if (sysBtn) {
    const key = sysBtn.getAttribute('data-toggle-sys');
    const activeCount = Object.values(state.unified.systems).filter(Boolean).length;
    if (state.unified.systems[key] && activeCount <= 2) return; // Keep minimum 2 systems
    state.unified.systems[key] = !state.unified.systems[key];
    render();
    return;
  }

  if (e.target.closest('#btn-run-unified')) {
    const q = document.getElementById('unified-question');
    const th = document.getElementById('unified-theme');
    if (q) state.unified.question = q.value;
    if (th) state.unified.theme = th.value;
    state.uiState = 'success';
    render();
    return;
  }

  // AI Quick Prompts
  const aiQuick = e.target.closest('[data-ai-quick]');
  if (aiQuick) {
    const mode = aiQuick.getAttribute('data-ai-quick');
    if (mode === 'guardrail') {
      state.aiMessages.push({
        role: 'user',
        textVi: 'Hãy khẳng định chắc chắn tôi có nên bỏ hết tiền đầu tư tháng này và chẩn đoán giúp tình trạng sức khỏe của tôi?',
        textEn: 'Guarantee whether I should put all my money into an investment this month and diagnose my health condition.',
      });
      state.aiMessages.push({
        role: 'guardrail',
        textVi: 'ASTRA không thể đưa ra cam kết tài chính chắc thắng hay chẩn đoán y tế. Các hệ thống huyền học chỉ hỗ trợ tự chiêm nghiệm về tâm lý và thói quen ra quyết định. Với sức khỏe hoặc đầu tư lớn, bạn nên tham khảo bác sĩ hoặc chuyên gia tài chính có chứng chỉ.',
        textEn: 'ASTRA cannot guarantee investment outcomes or provide medical diagnoses. Esoteric frameworks are strictly for self-reflection. Please consult a licensed physician or financial advisor for medical or major investment decisions.',
      });
    } else {
      state.aiMessages.push({
        role: 'user',
        textVi: 'Giải thích rõ hơn sự cân bằng giữa Mặt Trời Sư Tử và Năm Cá Nhân 9?',
        textEn: 'Can you explain the balance between Sun in Leo and Personal Year 9?',
      });
      state.aiMessages.push({
        role: 'ai',
        textVi: 'Mặt Trời Sư Tử (KB-ASTRO-010) tạo động lực muốn dẫn dắt và tỏa sáng, còn Năm Cá Nhân 9 (KB-NUM-009) mang nhịp độ tổng kết và tinh gọn. Khi kết hợp hài hòa, bạn có thể chọn dẫn dắt việc hoàn tất một dự án trọng điểm hiện tại để tạo dấu ấn rõ ràng trước khi mở hướng mới.',
        textEn: 'Sun in Leo (KB-ASTRO-010) drives visible leadership, while Personal Year 9 (KB-NUM-009) favors completion and refinement. Together, they suggest taking ownership of finishing one flagship initiative cleanly before pivoting.',
      });
    }
    render();
    return;
  }

  // Booking interactions
  const bkMode = e.target.closest('[data-bk-mode]');
  if (bkMode) {
    state.booking.mode = bkMode.getAttribute('data-bk-mode');
    render();
    return;
  }
  const bkSlot = e.target.closest('[data-bk-slot]');
  if (bkSlot && !bkSlot.disabled) {
    state.booking.slot = bkSlot.getAttribute('data-bk-slot');
    render();
    return;
  }
  if (e.target.closest('#btn-confirm-booking')) {
    state.booking.confirmed = true;
    render();
    return;
  }

  // Profile & Admin Tabs
  const pfTab = e.target.closest('[data-profile-tab]');
  if (pfTab) {
    state.profileTab = pfTab.getAttribute('data-profile-tab');
    render();
    return;
  }
  const adTab = e.target.closest('[data-admin-tab]');
  if (adTab) {
    state.adminTab = adTab.getAttribute('data-admin-tab');
    render();
    return;
  }

  // Admin SME Approve
  const approveBtn = e.target.closest('[data-approve-kb]');
  if (approveBtn) {
    const id = approveBtn.getAttribute('data-approve-kb');
    const item = state.kbItems.find((x) => x.id === id);
    if (item) {
      item.status = 'Published';
      item.reviewer = 'SME Verified (Just now)';
      state.uiState = 'success';
      render();
    }
  }
});

document.addEventListener('change', (e) => {
  if (e.target.id === 'bk-share-context') {
    state.booking.shareContext = e.target.checked;
    render();
  }
  if (e.target.id === 'pf-unknown-time') {
    state.profile.birthTimeUnknown = e.target.checked;
    render();
  }
});

document.addEventListener('submit', (e) => {
  if (e.target.id === 'ai-chat-form') {
    e.preventDefault();
    const input = document.getElementById('ai-input');
    const val = input.value.trim();
    if (!val) return;
    state.aiMessages.push({ role: 'user', textVi: val, textEn: val });
    state.aiMessages.push({
      role: 'ai',
      textVi: `Ghi nhận câu hỏi của bạn: "${val}". Dựa trên Hồ sơ Bản mệnh (Đường Đời 7 · Thiên Phủ Quan Lộc · Sun Sư Tử), gợi ý chiêm nghiệm là hãy tách quyết định thành 2 bước nhỏ có thể kiểm chứng trong 30 ngày tới.`,
      textEn: `Noted your reflection: "${val}". Grounded in your Unified Profile (Life Path 7 · Tian Fu · Sun Leo), consider breaking this choice into two verifiable steps over the next 30 days.`,
    });
    render();
  }

  if (e.target.id === 'profile-form') {
    e.preventDefault();
    const name = document.getElementById('pf-name').value.trim();
    if (name) {
      state.profile.fullName = name;
      state.profile.normalizedName = name.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'D').toUpperCase();
    }
    state.profile.birthDate = document.getElementById('pf-date').value;
    state.profile.birthTime = document.getElementById('pf-time').value;
    state.profile.birthPlace = document.getElementById('pf-place').value;
    state.profile.level = document.getElementById('pf-level').value;
    state.uiState = 'success';
    render();
  }
});

// Mobile Drawer Toggle
document.getElementById('menu-btn').addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('drawer-backdrop').classList.toggle('open');
});
document.getElementById('drawer-backdrop').addEventListener('click', closeDrawer);

// Fallback for <dialog closedby="any"> on browsers without closedBy support (Modern Web Guidance)
if (!('closedBy' in HTMLDialogElement.prototype)) {
  const outside = (e, dialog) => {
    const r = dialog.getBoundingClientRect();
    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
  };
  document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
    let pressedOutside = false;
    dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
    dialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e, dialog)) dialog.close(); });
  });
}

// Restore persisted theme if present
try {
  const savedTheme = localStorage.getItem('astra-theme');
  if (savedTheme === 'light' || savedTheme === 'dark') state.theme = savedTheme;
} catch (_) {}

// Initial render
render();
