/* ==========================================================================
   ASTRA Fast AJAX SPA Shell + SWR Memory Cache (Zero Full-Page Reloads)
   ========================================================================== */

(function () {
  const root = document.getElementById('app-root');
  if (!root) return;

  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const userRole = root.dataset.role || 'USER';

  const ROUTE_TO_PAGE = {
    '/': 'dashboard',
    '/dashboard': 'dashboard',
    '/tarot': 'tarot',
    '/horoscope': 'horoscope',
    '/astrology': 'astrology',
    '/numerology': 'numerology',
    '/tu-vi': 'tuvi',
    '/huyen-hoc': 'esoteric',
    '/unified': 'unified',
    '/ai-companion': 'ai',
    '/marketplace': 'marketplace',
    '/reader-dashboard': 'reader_dashboard',
    '/profile': 'profile',
    '/activity': 'activity',
    '/admin': 'admin',
  };

  const appState = {
    page: root.dataset.page || 'dashboard',
    lang: document.documentElement.lang || 'vi',
    theme: document.documentElement.getAttribute('data-theme') || 'dark',
    activityCategory: '',
    adminTab: 'overview',
    flash: null,
  };

  // In-memory SWR cache (TTL 60s default, 10m for static decks/signs)
  const memCache = new Map();
  const pageHandlers = {};

  const lang = () => appState.lang;
  const L = (vi, en) => (appState.lang === 'vi' ? vi : en);

  function esc(str) {
    return String(str ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  async function api(path, options = {}) {
    const res = await fetch(`/api/v1${path}`, {
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'Accept-Language': appState.lang,
        'X-CSRF-TOKEN': csrf,
        ...(options.headers || {}),
      },
      ...options,
    });
    const body = await res.json().catch(() => ({ success: false, error: { message: 'Invalid JSON response' } }));
    if (res.status === 401) {
      window.location.reload();
      throw new Error('SESSION_REFRESH');
    }
    if (!res.ok || !body.success) {
      const details = body.error?.details
        ? Object.values(body.error.details).flat().join(' ')
        : (body.error?.message || 'Request failed');
      throw new Error(details);
    }
    return body.data;
  }

  async function cachedApi(path, ttlMs = 60000) {
    const key = `${appState.lang}:${path}`;
    const hit = memCache.get(key);
    if (hit && Date.now() < hit.exp) {
      return hit.data;
    }
    const data = await api(path);
    memCache.set(key, { data, exp: Date.now() + ttlMs });
    return data;
  }

  function invalidateCache(prefix = '') {
    if (!prefix) {
      memCache.clear();
      return;
    }
    for (const k of memCache.keys()) {
      if (k.includes(prefix)) memCache.delete(k);
    }
  }

  function flashHTML() {
    if (!appState.flash) return '';
    const cls = appState.flash.type === 'success' ? 'success-banner' : 'warning-banner';
    const html = `<div class="${cls}" role="status"><span>${esc(appState.flash.message)}</span></div>`;
    appState.flash = null;
    return html;
  }

  function setTitle(title) {
    const el = document.getElementById('page-title');
    if (el) el.textContent = title;
  }

  function syncNavAndControls() {
    document.documentElement.setAttribute('data-theme', appState.theme);
    document.documentElement.lang = appState.lang;

    document.querySelectorAll('#theme-switcher button').forEach((b) => {
      b.classList.toggle('active', b.dataset.themeVal === appState.theme);
    });
    document.querySelectorAll('#lang-switcher button').forEach((b) => {
      b.classList.toggle('active', b.dataset.langVal === appState.lang);
    });

    const curPath = window.location.pathname === '/' ? '/dashboard' : window.location.pathname;
    document.querySelectorAll('.sidebar a.nav-item').forEach((a) => {
      try {
        const p = new URL(a.href, window.location.origin).pathname;
        a.classList.toggle('active', p === curPath);
      } catch (_) {}
    });
  }

  function closeDrawer() {
    document.getElementById('sidebar')?.classList.remove('open');
    document.getElementById('drawer-backdrop')?.classList.remove('open');
  }

  function navigateTo(pathname, push = true) {
    const targetPage = ROUTE_TO_PAGE[pathname];
    if (!targetPage) {
      window.location.href = pathname;
      return;
    }
    appState.page = targetPage;
    root.dataset.page = targetPage;
    if (push && window.location.pathname !== pathname) {
      window.history.pushState({ page: targetPage }, '', pathname);
    }
    closeDrawer();
    syncNavAndControls();
    renderCurrentPage();
    window.scrollTo({ top: 0, behavior: 'auto' });
  }

  /* ======================== CORE PAGES ======================== */

  async function loadDashboard() {
    setTitle(L('Tổng quan', 'Overview'));
    const cacheKey = `${appState.lang}:/dashboard`;
    if (!memCache.has(cacheKey)) {
      root.innerHTML = `<div class="card"><div class="skeleton" style="height:120px;"></div></div>`;
    }
    try {
      const data = await cachedApi('/dashboard', 30000);
      const bp = data.birth_profile;
      const missingBanner = !bp
        ? `<div class="warning-banner"><span>⚠ ${L('Bạn chưa nhập ngày giờ sinh. Hãy cập nhật Hồ sơ để xem chính xác Bản Đồ Sao, Thần Số Học và Tử Vi.', 'Please complete your Birth Profile to unlock Astrology, Numerology, and Zi Wei.')}</span><a href="/profile" class="btn btn-primary btn-sm">${L('Cập nhật ngay', 'Set up now')}</a></div>`
        : bp.birth_time_unknown
        ? `<div class="warning-banner"><span>⚠ ${L('Hồ sơ đang bật "Chưa rõ giờ sinh": Cung Mọc và lá số 12 cung Tử vi sẽ tạm ẩn để tránh tính sai.', 'Birth time unknown mode active.')}</span><a href="/profile" class="btn btn-secondary btn-sm">${L('Bổ sung giờ sinh', 'Add birth time')}</a></div>`
        : '';

      const systemCards = [
        { code: 'TAROT', href: '/tarot', icon: '❖', titleVi: 'Tarot 78 Lá', titleEn: '78-Card Tarot', descVi: 'Xem theo câu hỏi hoặc chủ đề (Tình cảm, Tài chính, Sức khỏe, Sự nghiệp, Tổng quan)', descEn: 'Question & Topic readings with 78 RWS cards' },
        { code: 'HOROSCOPE', href: '/horoscope', icon: '☀', titleVi: 'Cung Hoàng Đạo', titleEn: 'Zodiac & Horoscope', descVi: '12 cung hoàng đạo, thông điệp ngày/tuần/tháng/năm & độ tương hợp', descEn: '12 signs, daily-yearly horoscopes & compatibility' },
        { code: 'ASTROLOGY', href: '/astrology', icon: '☉', titleVi: 'Bản Đồ Sao', titleEn: 'Natal Chart', descVi: 'Mặt Trời, Mặt Trăng, Cung Mọc, 10 hành tinh, 12 Nhà & Transits', descEn: 'Big 3, 10 planets, 12 Houses & Transits' },
        { code: 'NUMEROLOGY', href: '/numerology', icon: '△', titleVi: 'Thần Số Học', titleEn: 'Numerology', descVi: 'Đường Đời, Ngày Sinh, Linh Hồn, Sứ Mệnh, Năm & Tháng Cá Nhân', descEn: '7 core Pythagorean numbers with formulas' },
        { code: 'TUVI', href: '/tu-vi', icon: '▦', titleVi: 'Tử Vi Phương Đông', titleEn: 'Eastern Zi Wei', descVi: 'Lá số 12 cung tương tác, 14 Chính Tinh, Tứ Hóa, Mệnh–Cục, Đại Hạn & Lưu Niên', descEn: 'Interactive 12 Palaces, 14 Main Stars & annual cycles' },
        { code: 'ESOTERIC', href: '/huyen-hoc', icon: '☯', titleVi: 'Huyền Học (Kinh Dịch & Bát Tự)', titleEn: 'Esoteric (I Ching & Five Elements)', descVi: 'Gieo quẻ Kinh Dịch 64 quẻ (Quẻ Chủ – Quẻ Biến) & phân tích Bát Tự Ngũ Hành Nạp Âm', descEn: '64-Hexagram I Ching casting & Four Pillars Five Elements' },
      ];

      root.innerHTML = `
        ${flashHTML()}
        ${missingBanner}

        <section class="card-elevated flex-between" style="padding:28px;">
          <div class="stack-sm">
            <h2 style="font-size:1.75rem;">${bp?.full_name ? L(`Xin chào, ${esc(bp.full_name)}`, `Welcome, ${esc(bp.full_name)}`) : L('Chào mừng đến với ASTRA', 'Welcome to ASTRA')}</h2>
            <p class="text-secondary" style="font-size:1rem;">${bp ? `${esc(bp.full_name)} · ${esc(bp.birth_date)} ${bp.birth_time_unknown ? L('(Chưa rõ giờ sinh)', '(Time unknown)') : `· ${esc(bp.birth_time)}`}` : L('Hãy chọn một mục huyền học bên dưới để bắt đầu khám phá bản thân.', 'Choose a system below to begin your self-discovery.')}</p>
          </div>
          <div class="flex-wrap">
            <a href="/tarot" class="btn btn-primary">❖ ${L('Bốc bài Tarot ngay', 'Draw Tarot Now')}</a>
            <a href="/profile" class="btn btn-secondary">${L('Hồ sơ ngày sinh', 'Birth Profile')}</a>
          </div>
        </section>

        <section class="stack-md">
          <h2 style="font-size:1.35rem;">${L('Chọn hệ thống bạn muốn xem', 'Explore Divination Systems')}</h2>
          <div class="grid-3">
            ${systemCards
              .map(
                (s) => `
              <a href="${s.href}" class="card stack-sm" style="text-decoration:none; color:inherit; padding:22px; transition: border-color 150ms ease;">
                <div class="flex-between">
                  <span style="font-size:1.4rem; color:var(--accent-gold);">${s.icon}</span>
                  <span class="text-muted" style="font-size:0.82rem;">${L('Mở ngay →', 'Open →')}</span>
                </div>
                <strong style="font-size:1.15rem; color:var(--text-primary);">${L(s.titleVi, s.titleEn)}</strong>
                <p class="text-secondary" style="font-size:0.9rem;">${L(s.descVi, s.descEn)}</p>
              </a>`
              )
              .join('')}
          </div>
        </section>

        <div class="disclaimer-banner">✦ ${L('Nội dung trên ASTRA mang tính tham khảo và tự chiêm nghiệm, không cam kết dự đoán tương lai chắc chắn.', 'ASTRA content is for self-reflection only.')}</div>
      `;
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  async function loadProfile() {
    setTitle(L('Hồ sơ Bản mệnh & Nhật ký', 'User Profile & Journal'));
    try {
      const [meData, bpData, journalData] = await Promise.all([
        cachedApi('/auth/me', 60000),
        cachedApi('/profile/birth', 60000),
        cachedApi('/journal', 20000),
      ]);
      const bp = bpData.birth_profile || { full_name: meData.user.name, normalized_name: '', birth_date: '', birth_time: '', birth_time_unknown: false, birth_place_label: 'TP. Hồ Chí Minh, Việt Nam', gender: 'other' };

      root.innerHTML = `
        ${flashHTML()}
        <form id="birth-profile-form" class="card stack-md" novalidate>
          <div class="flex-between">
            <div><h2>${L('Hồ sơ Bản mệnh thống nhất', 'Unified Birth Profile')}</h2><p class="text-muted">${L('Họ tên được mã hóa & tự động chuẩn hóa tiếng Việt cho Thần số học.', 'Full name is encrypted and normalized for Numerology.')}</p></div>
            ${bp.normalized_name ? `<span class="mono badge badge-mvp">${esc(bp.normalized_name)}</span>` : ''}
          </div>
          <div id="bp-alert"></div>
          <div class="grid-2">
            <div class="field"><label for="full_name">${L('Họ và tên đầy đủ', 'Full Name')}</label><input id="full_name" name="full_name" class="input" required minlength="2" value="${esc(bp.full_name || '')}" /></div>
            <div class="field"><label for="birth_date">${L('Ngày sinh (Dương lịch)', 'Birth Date')}</label><input id="birth_date" name="birth_date" type="date" class="input" required value="${esc(bp.birth_date || '')}" /></div>
            <div class="field">
              <label for="birth_time">${L('Giờ sinh (24h)', 'Birth Time (24h)')}</label>
              <input id="birth_time" name="birth_time" type="time" class="input" value="${esc(bp.birth_time || '')}" ${bp.birth_time_unknown ? 'disabled' : ''} />
              <label class="checkbox-row" style="margin-top:4px;"><input type="checkbox" id="birth_time_unknown" ${bp.birth_time_unknown ? 'checked' : ''} /><span>${L('Tôi không nhớ giờ sinh (BR-03)', 'Birth time unknown (BR-03)')}</span></label>
            </div>
            <div class="field"><label for="birth_place_label">${L('Nơi sinh', 'Birth Place')}</label><input id="birth_place_label" name="birth_place_label" class="input" required value="${esc(bp.birth_place_label || '')}" /></div>
            <div class="field"><label for="gender">${L('Giới tính', 'Gender')}</label><select id="gender" name="gender" class="select"><option value="female" ${bp.gender === 'female' ? 'selected' : ''}>${L('Nữ', 'Female')}</option><option value="male" ${bp.gender === 'male' ? 'selected' : ''}>${L('Nam', 'Male')}</option><option value="other" ${bp.gender === 'other' ? 'selected' : ''}>${L('Khác', 'Other')}</option></select></div>
            <div class="field"><label for="explanation_level">${L('Trình độ diễn giải', 'Depth')}</label><select id="explanation_level" name="explanation_level" class="select"><option value="beginner" ${meData.user.explanation_level === 'beginner' ? 'selected' : ''}>Beginner</option><option value="intermediate" ${meData.user.explanation_level === 'intermediate' ? 'selected' : ''}>Intermediate</option><option value="advanced" ${meData.user.explanation_level === 'advanced' ? 'selected' : ''}>Advanced</option></select></div>
          </div>
          <div><button type="submit" class="btn btn-primary">${L('Lưu Hồ sơ Bản mệnh', 'Save Birth Profile')}</button></div>
        </form>

        <section class="card stack-md">
          <h2>${L('Nhật ký chiêm nghiệm', 'Reflection Journal')}</h2>
          <form id="journal-form" class="stack-sm" novalidate>
            <div class="grid-2">
              <div class="field"><label for="j_title">${L('Tiêu đề', 'Title')}</label><input id="j_title" name="title" class="input" required minlength="2" maxlength="160" /></div>
              <div class="field"><label for="j_system">${L('Hệ thống', 'System')}</label><select id="j_system" name="system_tag" class="select"><option value="UNIFIED">Unified</option><option value="TAROT">Tarot</option><option value="HOROSCOPE">Horoscope</option><option value="ASTROLOGY">Astrology</option><option value="NUMEROLOGY">Numerology</option><option value="TUVI">Tử vi</option></select></div>
            </div>
            <div class="field"><label for="j_note">${L('Nội dung', 'Note')}</label><textarea id="j_note" name="note" class="textarea" rows="3" required minlength="2"></textarea></div>
            <div><button type="submit" class="btn btn-secondary btn-sm">+ ${L('Lưu ghi chú mới', 'Add Entry')}</button></div>
          </form>
          <div class="stack-sm">
            ${journalData.items.map((item) => `<div class="card-subtle flex-between"><div class="stack-sm" style="gap:4px;"><div class="flex-wrap"><strong>${esc(item.title)}</strong><span class="badge badge-neutral">${esc(item.system_tag || 'UNIFIED')}</span><span class="text-muted" style="font-size:0.74rem;">${new Date(item.created_at).toLocaleString()}</span></div><p class="text-secondary" style="font-size:0.86rem;">${esc(item.note)}</p></div><button type="button" class="btn btn-ghost btn-sm" data-delete-journal="${item.id}">${L('Xóa', 'Delete')}</button></div>`).join('')}
          </div>
        </section>
      `;

      const unknownCheck = document.getElementById('birth_time_unknown');
      const timeInput = document.getElementById('birth_time');
      unknownCheck.addEventListener('change', () => {
        timeInput.disabled = unknownCheck.checked;
        if (unknownCheck.checked) timeInput.value = '';
      });

      document.getElementById('birth-profile-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.currentTarget;
        if (!form.checkValidity()) { form.reportValidity(); return; }
        const fd = new FormData(form);
        try {
          await api('/profile/birth', { method: 'PUT', body: JSON.stringify({ full_name: fd.get('full_name'), birth_date: fd.get('birth_date'), birth_time_unknown: unknownCheck.checked, birth_time: unknownCheck.checked ? null : (fd.get('birth_time') || null), birth_place_label: fd.get('birth_place_label'), gender: fd.get('gender') }) });
          await api('/profile/preferences', { method: 'PATCH', body: JSON.stringify({ explanation_level: fd.get('explanation_level') }) });
          invalidateCache();
          appState.flash = { type: 'success', message: L('Đã lưu Hồ sơ Bản mệnh thành công!', 'Birth Profile saved!') };
          loadProfile();
        } catch (err) {
          document.getElementById('bp-alert').innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
        }
      });

      document.getElementById('journal-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.currentTarget;
        if (!form.checkValidity()) { form.reportValidity(); return; }
        const fd = new FormData(form);
        await api('/journal', { method: 'POST', body: JSON.stringify({ title: fd.get('title'), system_tag: fd.get('system_tag'), note: fd.get('note') }) });
        invalidateCache('/journal');
        invalidateCache('/dashboard');
        appState.flash = { type: 'success', message: L('Đã thêm ghi chú Nhật ký!', 'Journal entry added!') };
        loadProfile();
      });
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  async function loadActivity() {
    setTitle(L('Lịch sử hoạt động', 'Activity History'));
    try {
      const qs = appState.activityCategory ? `?category=${appState.activityCategory}` : '';
      const data = await api(`/activity${qs}`);
      root.innerHTML = `
        <section class="card stack-md">
          <div class="flex-between">
            <h2>${L('Nhật ký hoạt động tài khoản', 'Account Activity History')}</h2>
            <div class="flex-wrap">${['', 'AUTH', 'PROFILE', 'JOURNAL', 'READING', 'BOOKING'].map((c) => `<button type="button" class="btn btn-sm ${appState.activityCategory === c ? 'btn-primary' : 'btn-ghost'}" data-act-cat="${c}">${c || L('Tất cả', 'All')}</button>`).join('')}</div>
          </div>
          <div tabindex="0" role="region" aria-label="Bảng lịch sử hoạt động" class="table-wrapper">
            <table class="astra-table">
              <thead><tr><th>${L('Thời gian', 'Time')}</th><th>${L('Nhóm', 'Category')}</th><th>${L('Hành động', 'Action')}</th><th>${L('Mô tả', 'Summary')}</th></tr></thead>
              <tbody>${data.items.map((a) => `<tr><th class="mono">${new Date(a.created_at).toLocaleString()}</th><td data-label="Category"><span class="badge badge-neutral">${esc(a.category)}</span></td><td class="mono" data-label="Action">${esc(a.action)}</td><td class="text-secondary" data-label="Summary">${esc(a.summary_i18n?.[appState.lang] || a.action)}</td></tr>`).join('')}</tbody>
            </table>
          </div>
        </section>
      `;
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  async function loadAdmin() {
    setTitle('Admin & SME Dashboard');
    try {
      const overview = await api('/admin/overview');
      const m = overview.metrics;
      let tabContent = '';
      if (appState.adminTab === 'users') {
        const uData = await api('/admin/users');
        tabContent = `<div tabindex="0" role="region" class="table-wrapper"><table class="astra-table"><thead><tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead><tbody>${uData.items.map((u) => `<tr><th>${esc(u.name)}</th><td class="mono">${esc(u.email)}</td><td><span class="badge badge-neutral">${esc(u.role)}</span></td><td><span class="badge ${u.status === 'ACTIVE' ? 'badge-success' : 'badge-error'}">${esc(u.status)}</span></td><td>${u.role !== 'SUPER_ADMIN' ? `<button type="button" class="btn btn-ghost btn-sm" data-toggle-user-status="${u.id}" data-next-status="${u.status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE'}">${u.status === 'ACTIVE' ? 'Suspend' : 'Activate'}</button>` : '<span class="text-muted">Protected</span>'}</td></tr>`).join('')}</tbody></table></div>`;
      } else if (appState.adminTab === 'kb') {
        const kbData = await api('/admin/kb');
        tabContent = `<div tabindex="0" role="region" class="table-wrapper"><table class="astra-table"><thead><tr><th>Code</th><th>System</th><th>Title</th><th>Status</th><th>SME Action</th></tr></thead><tbody>${kbData.items.map((e) => { const v = e.latest_version; return `<tr><th class="mono">${esc(e.canonical_code)}</th><td>${esc(e.system_type)}</td><td>${esc(v?.title_i18n?.[appState.lang] || '')}</td><td><span class="badge ${v?.status === 'PUBLISHED' ? 'badge-success' : 'badge-warning'}">${esc(v?.status || 'DRAFT')}</span></td><td>${v && v.status !== 'PUBLISHED' ? `<button type="button" class="btn btn-primary btn-sm" data-approve-kb="${v.id}">SME Approve</button>` : `<span class="text-muted">${esc(v?.reviewer_name || 'Published')}</span>`}</td></tr>`; }).join('')}</tbody></table></div>`;
      } else if (appState.adminTab === 'audit') {
        const auditData = await api('/admin/audit-logs');
        tabContent = `<div tabindex="0" role="region" class="table-wrapper"><table class="astra-table"><thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th></tr></thead><tbody>${auditData.items.map((l) => `<tr><th class="mono">${new Date(l.created_at).toLocaleString()}</th><td>${esc(l.actor?.name || 'System')}</td><td class="mono">${esc(l.action)}</td><td class="mono">${esc(l.target_type)}:${esc(l.target_id)}</td></tr>`).join('')}</tbody></table></div>`;
      } else {
        tabContent = `<p class="text-secondary">${L('Chọn tab bên trên để quản trị người dùng, Knowledge Base SME hoặc Audit Logs.', 'Select a tab above to manage Users, SME Knowledge Base, or Audit Logs.')}</p>`;
      }

      root.innerHTML = `
        ${flashHTML()}
        <div class="grid-4">
          <div class="card"><div class="text-muted">Users (Active)</div><strong style="font-size:1.7rem;">${m.total_users} (${m.active_users})</strong></div>
          <div class="card"><div class="text-muted">Birth Profiles</div><strong style="font-size:1.7rem;">${m.birth_profiles}</strong></div>
          <div class="card"><div class="text-muted">KB Published</div><strong class="text-gold" style="font-size:1.7rem;">${m.kb_published}</strong></div>
          <div class="card"><div class="text-muted">KB In Review</div><strong style="font-size:1.7rem;">${m.kb_in_review}</strong></div>
        </div>
        <div class="tabs">
          <button type="button" class="tab-btn ${appState.adminTab === 'overview' ? 'active' : ''}" data-admin-tab="overview">Overview</button>
          <button type="button" class="tab-btn ${appState.adminTab === 'kb' ? 'active' : ''}" data-admin-tab="kb">Knowledge Base SME</button>
          ${userRole === 'SUPER_ADMIN' ? `<button type="button" class="tab-btn ${appState.adminTab === 'users' ? 'active' : ''}" data-admin-tab="users">Users & Roles</button>` : ''}
          ${userRole === 'SUPER_ADMIN' ? `<button type="button" class="tab-btn ${appState.adminTab === 'audit' ? 'active' : ''}" data-admin-tab="audit">Audit Logs</button>` : ''}
        </div>
        <section class="card">${tabContent}</section>
      `;
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  pageHandlers.dashboard = loadDashboard;
  pageHandlers.profile = loadProfile;
  pageHandlers.activity = loadActivity;
  pageHandlers.admin = loadAdmin;

  function renderCurrentPage() {
    syncNavAndControls();
    const handler = pageHandlers[appState.page];
    if (handler) handler();
  }

  // Expose shared fast SPA bus for astra-divination.js
  window.ASTRA = {
    root,
    api,
    cachedApi,
    invalidateCache,
    esc,
    lang,
    L,
    setTitle,
    navigateTo,
    registerPage(name, fn) {
      pageHandlers[name] = fn;
      if (appState.page === name) fn();
    },
  };

  // Intercept ALL internal workspace <a> links for instant AJAX SPA navigation!
  document.addEventListener('click', async (e) => {
    const link = e.target.closest('a[href]');
    if (link && !link.target && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey) {
      try {
        const url = new URL(link.href, window.location.origin);
        if (url.origin === window.location.origin && ROUTE_TO_PAGE[url.pathname]) {
          e.preventDefault();
          navigateTo(url.pathname, true);
          return;
        }
      } catch (_) {}
    }

    const themeBtn = e.target.closest('[data-theme-val]');
    if (themeBtn) {
      appState.theme = themeBtn.dataset.themeVal;
      localStorage.setItem('astra-theme', appState.theme);
      syncNavAndControls();
      api('/profile/preferences', { method: 'PATCH', body: JSON.stringify({ preferred_theme: appState.theme }) }).catch(() => {});
      return;
    }

    const langBtn = e.target.closest('[data-lang-val]');
    if (langBtn) {
      appState.lang = langBtn.dataset.langVal;
      syncNavAndControls();
      api('/profile/preferences', { method: 'PATCH', body: JSON.stringify({ preferred_locale: appState.lang }) }).catch(() => {});
      renderCurrentPage();
      return;
    }

    const actCat = e.target.closest('[data-act-cat]');
    if (actCat) { appState.activityCategory = actCat.dataset.actCat; loadActivity(); return; }

    const delJournal = e.target.closest('[data-delete-journal]');
    if (delJournal) {
      await api(`/journal/${delJournal.dataset.deleteJournal}`, { method: 'DELETE' });
      invalidateCache('/journal');
      invalidateCache('/dashboard');
      appState.flash = { type: 'success', message: L('Đã xóa ghi chú.', 'Deleted.') };
      loadProfile();
      return;
    }

    const adminTab = e.target.closest('[data-admin-tab]');
    if (adminTab) { appState.adminTab = adminTab.dataset.adminTab; loadAdmin(); return; }

    const approveKb = e.target.closest('[data-approve-kb]');
    if (approveKb) {
      await api(`/admin/kb/${approveKb.dataset.approveKb}/approve`, { method: 'POST', body: JSON.stringify({}) });
      invalidateCache('/dashboard');
      appState.flash = { type: 'success', message: L('Đã phê duyệt SME!', 'SME Approved!') };
      loadAdmin();
      return;
    }

    const toggleUser = e.target.closest('[data-toggle-user-status]');
    if (toggleUser) {
      await api(`/admin/users/${toggleUser.dataset.toggleUserStatus}`, { method: 'PATCH', body: JSON.stringify({ status: toggleUser.dataset.nextStatus }) });
      appState.flash = { type: 'success', message: L('Đã cập nhật trạng thái tài khoản.', 'Updated.') };
      loadAdmin();
    }
  });

  window.addEventListener('popstate', () => {
    navigateTo(window.location.pathname, false);
  });

  document.getElementById('menu-btn')?.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.toggle('open');
    document.getElementById('drawer-backdrop')?.classList.toggle('open');
  });
  document.getElementById('drawer-backdrop')?.addEventListener('click', closeDrawer);

  renderCurrentPage();
})();
