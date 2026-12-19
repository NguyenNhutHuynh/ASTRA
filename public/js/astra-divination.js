/* ==========================================================================
   ASTRA Fast AJAX Feature Modules (Stages 6 & 7)
   Uses window.ASTRA SWR cache + in-place DOM updates (0ms card picks & tabs!)
   ========================================================================== */

(function () {
  const A = window.ASTRA;
  if (!A) return;
  const { root, api, cachedApi, invalidateCache, esc, lang, L, setTitle, registerPage } = A;

  /* ==================== 1. TAROT (0ms Card Picking + Instant Tabs) ==================== */
  const tarotState = {
    mode: 'question',
    topic: 'love',
    question: '',
    allowReversed: true,
    showFaceUp: false,
    allCards: [],
    deckOrder: [],
    selectedCodes: [],
    history: [],
    historyTotal: 0,
    lastResult: null,
  };

  function shuffleArray(arr) {
    const copy = [...arr];
    for (let i = copy.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
  }

  function tarotImgTag(cardOrPos, cls) {
    const primary = esc(cardOrPos.image_url || '');
    const secondary = esc(cardOrPos.fallback_image_url || '');
    const local = esc(cardOrPos.local_image_url || `/images/tarot/${cardOrPos.canonical_code}.svg`);
    const alt = esc(cardOrPos.card_name || cardOrPos.name_i18n?.[lang()] || cardOrPos.canonical_code);
    return `<img class="${cls}" src="${primary}" data-fb1="${secondary}" data-fb2="${local}" alt="${alt}" referrerpolicy="no-referrer" loading="lazy" onerror="if(!this.dataset.s){this.dataset.s='1';if(this.dataset.fb1){this.src=this.dataset.fb1;return;}}if(this.dataset.s!=='2'){this.dataset.s='2';this.src=this.dataset.fb2;}" />`;
  }

  function renderFanRow(cardsSlice) {
    const total = cardsSlice.length;
    const maxIdx = Math.max(1, total - 1);
    const mid = (total - 1) / 2;
    return `
      <div class="tarot-fan-row" style="--total:${maxIdx};">
        ${cardsSlice
          .map((card, i) => {
            const t = mid === 0 ? 0 : (i - mid) / mid;
            const rot = (t * 18).toFixed(2);
            const arcY = (t * t * 42).toFixed(1);
            const pickOrder = tarotState.selectedCodes.indexOf(card.canonical_code);
            const isSelected = pickOrder !== -1;
            return `
            <button type="button" class="tarot-fan-card ${isSelected ? 'selected' : ''}" data-pick-card="${esc(card.canonical_code)}" style="--i:${i}; --arc-rot:${rot}deg; --arc-y:${arcY}px; z-index:${i + 1};" title="Lá bài #${i + 1}">
              <span class="tarot-order-badge" style="${isSelected ? '' : 'display:none;'}">${isSelected ? pickOrder + 1 : ''}</span>
              <img src="/images/tarot/card-back.svg" alt="" />
            </button>`;
          })
          .join('')}
      </div>
    `;
  }

  function syncTarotSelectionInPlace() {
    const count = tarotState.selectedCodes.length;
    const canSubmit = count >= 3 && count <= 7;

    // Update counter & submit button instantly (0ms, zero DOM rebuild!)
    const badge = document.getElementById('tarot-count-badge');
    if (badge) {
      badge.textContent = `${L('Đã chọn', 'Selected')}: ${count} / 3–7 ${L('lá', 'cards')}`;
      badge.className = `badge ${canSubmit ? 'badge-success' : 'badge-mvp'}`;
    }
    const submitBtn = document.getElementById('btn-submit-tarot');
    if (submitBtn) {
      submitBtn.disabled = !canSubmit;
      submitBtn.style.opacity = canSubmit ? '1' : '0.45';
      submitBtn.style.cursor = canSubmit ? 'pointer' : 'not-allowed';
    }

    // Update each card's selected state & order number in-place
    root.querySelectorAll('[data-pick-card]').forEach((btn) => {
      const idx = tarotState.selectedCodes.indexOf(btn.dataset.pickCard);
      const isSel = idx !== -1;
      btn.classList.toggle('selected', isSel);
      const orderEl = btn.querySelector('.tarot-order-badge');
      if (orderEl) {
        orderEl.style.display = isSel ? 'grid' : 'none';
        orderEl.textContent = isSel ? String(idx + 1) : '';
      }
    });
  }

  function renderTarotResultBlock() {
    const container = document.getElementById('tarot-result-slot');
    if (!container) return;
    if (!tarotState.lastResult) {
      container.innerHTML = '';
      return;
    }
    const interp = tarotState.lastResult.interpretation;
    const contact = interp.personal_energy_contact;

    container.innerHTML = `
      <section class="stack-md" id="tarot-reading-output">
        <div class="success-banner">
          <span>✓ ${L(`Đã bốc & lật mở ${interp.positions.length} lá bài của bạn!`, `Revealed your ${interp.positions.length} selected cards!`)}</span>
          <button type="button" class="btn btn-ghost btn-sm" id="btn-tarot-reset">${L('Bốc trải bài mới', 'New Reading')}</button>
        </div>

        <div class="tarot-reveal-grid">
          ${interp.positions
            .map(
              (p, idx) => `
            <article class="tarot-card tarot-reveal-slot ${p.orientation === 'REVERSED' ? 'reversed' : ''}" style="--delay:${idx * 150}ms;">
              <span class="badge badge-neutral">${p.position_index}. ${esc(p.position_label)}</span>
              <div class="tarot-flip-card" data-flip-idx="${idx}">
                <div class="tarot-flip-face back"><img src="/images/tarot/card-back.svg" alt="" /></div>
                <div class="tarot-flip-face front">${tarotImgTag(p, '')}</div>
              </div>
              <div class="stack-sm" style="gap:4px;">
                <strong>${esc(p.card_name)}</strong>
                <span class="badge ${p.orientation === 'REVERSED' ? 'badge-warning' : 'badge-success'}" style="align-self:center;">
                  ${p.orientation === 'REVERSED' ? L('Ngược (Reversed)', 'Reversed') : L('Xuôi (Upright)', 'Upright')}
                </span>
              </div>
            </article>`
            )
            .join('')}
        </div>

        <div class="card tarot-editorial-wrap tarot-reading-reveal" id="tarot-detailed-reading">
          <div class="tarot-headline-pill">${esc(interp.headline || interp.topic_label || L('Trải bài Tarot của bạn', 'Your Tarot Reading'))}</div>
          <div class="tarot-universe-block">
            <h3>${L('Trả lời trực tiếp & Thông điệp tổng quan:', 'Direct Answer & Overview:')}</h3>
            <p>${esc(interp.universe_message || interp.overall_summary)}</p>
          </div>
          ${(interp.scenario_breakdown || []).length ? `
            <div class="stack-sm" style="margin-top:4px;">
              <h3 class="text-gold" style="font-size:1.05rem;">✦ Chia Chi Tiết Theo Từng Trường Hợp Của Bạn</h3>
              <div class="grid-2">
                ${interp.scenario_breakdown.map((sc) => `
                  <div class="card-subtle stack-sm" style="padding:14px 16px;">
                    <strong class="text-gold">${esc(sc.case)}</strong>
                    <p class="text-secondary" style="font-size:0.92rem; line-height:1.72;">${esc(sc.summary)}</p>
                  </div>
                `).join('')}
              </div>
            </div>
          ` : ''}
          <div class="tarot-detail-list">
            ${interp.positions
              .map(
                (p) => `
              <article class="tarot-detail-row">
                <div class="tarot-detail-card-frame ${p.orientation === 'REVERSED' ? 'reversed' : ''}">${tarotImgTag(p, '')}</div>
                <div class="tarot-detail-copy">
                  <div class="flex-wrap">
                    <strong>${p.position_index}. ${esc(p.card_name)}</strong>
                    <span class="badge ${p.orientation === 'REVERSED' ? 'badge-warning' : 'badge-success'}">${p.orientation === 'REVERSED' ? L('Ngược', 'Reversed') : L('Xuôi', 'Upright')}</span>
                    <span class="badge badge-neutral">${esc(p.position_label)}</span>
                  </div>
                  <p>${esc(p.contextual_guidance)}</p>
                  ${(p.scenarios || []).length ? `
                    <div class="stack-sm" style="margin:6px 0;">
                      ${p.scenarios.map((sc) => `<div class="card-subtle" style="padding:10px 12px; font-size:0.9rem; line-height:1.68;"><strong class="text-gold">• ${esc(sc.case)}:</strong> <span class="text-secondary">${esc(sc.detail)}</span></div>`).join('')}
                    </div>
                  ` : ''}
                  <p><strong>${L('Lời khuyên cụ thể:', 'Actionable Advice:')}</strong> ${esc(p.action_tip)}</p>
                </div>
              </article>`
              )
              .join('')}
          </div>

          <div class="contact-cta-card">
            <div class="stack-sm" style="gap:4px;">
              <strong class="text-gold">✦ ${L('Muốn xem chính xác hơn theo năng lượng thực tế?', 'Want a deeper reading tuned to your personal energy?')}</strong>
              <p class="text-secondary" style="font-size:0.88rem;">${esc(contact?.message || 'Nếu bạn muốn xem chính xác hơn năng lượng thực tế của bản thân, vui lòng liên hệ Nguyễn Nhựt Huỳnh — Zalo: 0382583013.')}</p>
            </div>
            <a href="${esc(contact?.zalo_url || 'https://zalo.me/0382583013')}" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
              Zalo: ${esc(contact?.zalo || '0382583013')} · ${esc(contact?.name || 'Nguyễn Nhựt Huỳnh')}
            </a>
          </div>
        </div>
        <div class="disclaimer-banner">✦ ${esc(interp.disclaimer)}</div>
      </section>
    `;

    // Trigger fly-up + staggered 3D flip -> then fade in detailed reading
    const flipCards = container.querySelectorAll('.tarot-flip-card');
    flipCards.forEach((el, idx) => setTimeout(() => el.classList.add('is-revealed'), 240 + idx * 200));
    setTimeout(() => document.getElementById('tarot-detailed-reading')?.classList.add('visible'), 340 + flipCards.length * 200);

    document.getElementById('btn-tarot-reset')?.addEventListener('click', () => {
      tarotState.selectedCodes = [];
      tarotState.lastResult = null;
      tarotState.deckOrder = shuffleArray(tarotState.allCards);
      drawTarotDOM();
    });
  }

  function drawTarotDOM() {
    const topics = [
      { code: 'love', vi: 'Tình cảm', en: 'Love' },
      { code: 'finance', vi: 'Tài chính', en: 'Finance' },
      { code: 'health', vi: 'Sức khỏe', en: 'Health' },
      { code: 'career', vi: 'Sự nghiệp', en: 'Career' },
      { code: 'general', vi: 'Tổng quan', en: 'General' },
    ];
    const count = tarotState.selectedCodes.length;
    const canSubmit = count >= 3 && count <= 7;

    root.innerHTML = `
      <section class="card stack-md">
        <div class="flex-between">
          <div>
            <h2>${L('Trải bài Tarot 78 lá Rider-Waite-Smith', '78-Card Rider-Waite-Smith Tarot')}</h2>
            <p class="text-muted">${L('Chọn mục xem, sau đó bấm trực tiếp 3 đến 7 lá bài trên quạt 78 lá.', 'Choose a mode, then pick 3 to 7 cards from the 78-card fan.')}</p>
          </div>
          <span class="badge badge-neutral">78 ${L('lá chuẩn RWS', 'RWS Cards')}</span>
        </div>

        <div class="tabs" role="tablist">
          <button type="button" class="tab-btn ${tarotState.mode === 'question' ? 'active' : ''}" data-t-mode="question">1. ${L('Xem theo câu hỏi', 'Read by Question')}</button>
          <button type="button" class="tab-btn ${tarotState.mode === 'topic' ? 'active' : ''}" data-t-mode="topic">2. ${L('Xem theo chủ đề', 'Read by Topic')}</button>
        </div>

        <div id="tarot-mode-panel">
          ${
            tarotState.mode === 'question'
              ? `<div class="field"><label for="tarot-q-input">${L('Nhập câu hỏi tình huống của bạn', 'Enter your question')}</label><textarea id="tarot-q-input" class="textarea" rows="2" placeholder="${L('VD: Chuyện tình cảm sắp tới của tôi như thế nào?', 'e.g. How is my love life unfolding?')}">${esc(tarotState.question)}</textarea></div>`
              : `<div class="stack-sm"><label style="font-size:0.82rem;font-weight:600;color:var(--text-secondary);">${L('Chọn 1 chủ đề:', 'Choose a topic:')}</label><div class="flex-wrap">${topics.map((tp) => `<button type="button" class="btn btn-sm ${tarotState.topic === tp.code ? 'btn-primary' : 'btn-ghost'}" data-t-topic="${tp.code}">${L(tp.vi, tp.en)}</button>`).join('')}</div></div>`
          }
        </div>

        <div class="card-subtle flex-between">
          <div class="flex-wrap">
            <span id="tarot-count-badge" class="badge ${canSubmit ? 'badge-success' : 'badge-mvp'}">${L('Đã chọn', 'Selected')}: ${count} / 3–7 ${L('lá', 'cards')}</span>
            <label class="checkbox-row" style="font-size:0.8rem;"><input type="checkbox" id="tarot-rev-chk" ${tarotState.allowReversed ? 'checked' : ''} /><span>${L('Cho phép bài ngược', 'Allow Reversed')}</span></label>
          </div>
          <div class="flex-wrap">
            <button type="button" class="btn btn-ghost btn-sm" id="btn-toggle-face">${tarotState.showFaceUp ? L('Quay lại quạt 78 lá úp', 'Back to 78-Card Fan') : L('Xem hình ảnh đầy đủ 78 lá', 'View All 78 Card Images')}</button>
            <button type="button" class="btn btn-ghost btn-sm" id="btn-shuffle-78">↻ ${L('Xáo lại 78 lá', 'Shuffle')}</button>
            <button type="button" class="btn btn-primary btn-sm" id="btn-submit-tarot" ${canSubmit ? '' : 'disabled style="opacity:0.45;cursor:not-allowed;"'}>✦ ${L('Xem kết quả & Giải luận', 'View Result & Reading')}</button>
          </div>
        </div>

        ${
          tarotState.showFaceUp
            ? `<div class="tarot-deck-78">${tarotState.deckOrder.map((card) => {
                const idx = tarotState.selectedCodes.indexOf(card.canonical_code);
                const isSel = idx !== -1;
                return `<button type="button" class="tarot-pick-card ${isSel ? 'selected' : ''}" data-pick-card="${esc(card.canonical_code)}"><span class="tarot-order-badge" style="${isSel ? '' : 'display:none;'}">${isSel ? idx + 1 : ''}</span>${tarotImgTag(card, 'tarot-face-img')}<span style="font-size:0.7rem;line-height:1.25;text-align:center;">${esc(card.name_i18n[lang()])}</span></button>`;
              }).join('')}</div>`
            : `<div class="tarot-fan-stage">${renderFanRow(tarotState.deckOrder)}</div>`
        }
      </section>

      <div id="tarot-result-slot"></div>

      <section class="card stack-sm" id="tarot-history-box">
        <h3>${L('Lịch sử trải bài Tarot gần đây', 'Recent Tarot History')} (${tarotState.historyTotal})</h3>
        ${tarotState.history.length === 0 ? `<p class="text-muted">${L('Chưa có phiên rút bài nào.', 'No readings yet.')}</p>` : tarotState.history.slice(0, 5).map((r) => `<div class="card-subtle stack-sm" style="gap:4px;"><div class="flex-between"><strong>${esc(r.interpretation_json?.headline || r.interpretation_json?.spread_label || r.school)}</strong><span class="mono text-muted">${new Date(r.created_at).toLocaleString()}</span></div><p class="text-secondary" style="font-size:0.84rem;">${esc(r.interpretation_json?.universe_message || r.interpretation_json?.overall_summary || '')}</p></div>`).join('')}
      </section>
    `;

    // Instant in-memory event handlers (ZERO API calls on card clicks or mode switches!)
    root.querySelectorAll('[data-t-mode]').forEach((b) => b.addEventListener('click', () => { tarotState.mode = b.dataset.tMode; drawTarotDOM(); }));
    root.querySelectorAll('[data-t-topic]').forEach((b) => b.addEventListener('click', () => { tarotState.topic = b.dataset.tTopic; drawTarotDOM(); }));
    document.getElementById('tarot-q-input')?.addEventListener('input', (e) => { tarotState.question = e.target.value; });
    document.getElementById('tarot-rev-chk')?.addEventListener('change', (e) => { tarotState.allowReversed = e.target.checked; });
    document.getElementById('btn-toggle-face')?.addEventListener('click', () => { tarotState.showFaceUp = !tarotState.showFaceUp; drawTarotDOM(); });
    document.getElementById('btn-shuffle-78')?.addEventListener('click', () => {
      tarotState.deckOrder = shuffleArray(tarotState.allCards);
      tarotState.selectedCodes = [];
      tarotState.lastResult = null;
      drawTarotDOM();
    });

    // 0ms in-place card pick/unpick (no re-render of 78 cards!)
    root.querySelectorAll('[data-pick-card]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const code = btn.dataset.pickCard;
        const idx = tarotState.selectedCodes.indexOf(code);
        if (idx !== -1) tarotState.selectedCodes.splice(idx, 1);
        else if (tarotState.selectedCodes.length < 7) tarotState.selectedCodes.push(code);
        syncTarotSelectionInPlace();
      });
    });

    document.getElementById('btn-submit-tarot')?.addEventListener('click', async () => {
      if (tarotState.selectedCodes.length < 3 || tarotState.selectedCodes.length > 7) return;
      const btn = document.getElementById('btn-submit-tarot');
      btn.disabled = true;
      btn.textContent = L('Đang lật bài...', 'Revealing...');
      try {
        tarotState.lastResult = await api('/divination/tarot/draw', {
          method: 'POST',
          body: JSON.stringify({
            mode: tarotState.mode,
            topic: tarotState.mode === 'topic' ? tarotState.topic : null,
            question: tarotState.mode === 'question' ? (tarotState.question.trim() || null) : null,
            selected_cards: tarotState.selectedCodes,
            allow_reversed: tarotState.allowReversed,
          }),
        });
        invalidateCache('/divination/tarot/history');
        invalidateCache('/dashboard');
        renderTarotResultBlock();
        document.getElementById('tarot-reading-output')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } catch (err) {
        alert(err.message);
      } finally {
        btn.disabled = false;
        btn.textContent = `✦ ${L('Xem kết quả & Giải luận', 'View Result & Reading')}`;
      }
    });

    if (tarotState.lastResult) renderTarotResultBlock();
  }

  async function renderTarot() {
    setTitle('Tarot Reading (78 lá RWS)');
    if (tarotState.allCards.length > 0) {
      drawTarotDOM(); // Instant 0ms render from memory!
      return;
    }
    root.innerHTML = `<div class="card"><div class="skeleton" style="height:160px;"></div></div>`;
    try {
      const [deckData, histData] = await Promise.all([
        cachedApi('/divination/tarot/deck', 600000),
        cachedApi('/divination/tarot/history', 30000),
      ]);
      tarotState.allCards = deckData.cards;
      tarotState.deckOrder = shuffleArray(deckData.cards);
      tarotState.history = histData.items;
      tarotState.historyTotal = histData.pagination.total;
      drawTarotDOM();
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  const EXPERT_CONTACT_BANNER = `
    <div class="tarot-contact-banner">
      <div>✦ <strong>Muốn xem chuyên sâu và chính xác hơn theo năng lượng riêng của bạn?</strong></div>
      <div>Vui lòng liên hệ trực tiếp: <strong>Nguyễn Nhựt Huỳnh</strong> · Zalo: <a href="https://zalo.me/0382583013" target="_blank" rel="noopener noreferrer" style="color:var(--accent-gold); font-weight:700;">0382583013</a></div>
    </div>
  `;

  function meterHTML(label, pct, sub = '') {
    const safe = Math.max(0, Math.min(100, Number(pct) || 0));
    return `
      <div class="meter-row">
        <div class="meter-head">
          <span>${esc(label)}</span>
          <strong class="mono text-gold">${safe}%${sub ? ` · ${esc(sub)}` : ''}</strong>
        </div>
        <div class="meter-track"><div class="meter-fill" style="width:${safe}%;"></div></div>
      </div>
    `;
  }

  /* ==================== 2. ZODIAC & HOROSCOPE (Chuyên sâu) ==================== */
  let horoSign = 'leo';
  let horoPeriod = 'daily';
  const PERIOD_LABELS = { daily: 'Hôm nay', weekly: 'Tuần này', monthly: 'Tháng này', yearly: 'Năm nay' };

  function detectSignFromDate(dateStr) {
    if (!dateStr || !dateStr.includes('-')) return null;
    const [, mm, dd] = dateStr.split('-').map(Number);
    const md = mm * 100 + dd;
    if (md >= 321 && md <= 419) return 'aries';
    if (md >= 420 && md <= 520) return 'taurus';
    if (md >= 521 && md <= 620) return 'gemini';
    if (md >= 621 && md <= 722) return 'cancer';
    if (md >= 723 && md <= 822) return 'leo';
    if (md >= 823 && md <= 922) return 'virgo';
    if (md >= 923 && md <= 1022) return 'libra';
    if (md >= 1023 && md <= 1121) return 'scorpio';
    if (md >= 1122 && md <= 1221) return 'sagittarius';
    if (md >= 1222 || md <= 119) return 'capricorn';
    if (md >= 120 && md <= 218) return 'aquarius';
    return 'pisces';
  }

  async function renderHoroscope() {
    setTitle(L('Cung Hoàng Đạo chuyên sâu', 'Zodiac & Horoscope'));
    try {
      const [signsData, horoData] = await Promise.all([
        cachedApi('/divination/zodiac/signs', 600000),
        cachedApi(`/divination/horoscope?sign=${horoSign}&period=${horoPeriod}`, 120000),
      ]);
      const interp = horoData.interpretation;
      const prof = interp.sign_profile || {};
      const scores = interp.energy_scores || { love: 80, career: 82, finance: 78, health: 85 };

      root.innerHTML = `
        <section class="card-elevated stack-md">
          <div class="flex-between">
            <div>
              <h2 style="font-size:1.75rem;">${esc(interp.symbol)} ${esc(interp.sign_name)}</h2>
              <div class="text-secondary" style="margin-top:4px;">${esc(interp.element_vi || interp.element)} · ${esc(interp.modality_vi || interp.modality)} · Chủ quản: <strong>${esc(interp.ruler_vi || interp.ruler || '')}</strong> · ${esc(interp.date_range || '')}</div>
            </div>
            <div class="segmented">${['daily', 'weekly', 'monthly', 'yearly'].map((p) => `<button type="button" class="${horoPeriod === p ? 'active' : ''}" data-h-period="${p}">${PERIOD_LABELS[p]}</button>`).join('')}</div>
          </div>

          <div class="flex-wrap" style="align-items:center;">
            <span class="text-muted" style="font-size:0.88rem;">Tìm nhanh theo ngày sinh:</span>
            <input type="date" id="horo-bday" class="input" style="max-width:190px; padding:7px 10px;" />
            <button type="button" class="btn btn-secondary btn-sm" id="btn-find-sign">Tìm cung của tôi</button>
          </div>

          <div class="flex-wrap">${signsData.signs.map((s) => `<button type="button" class="btn btn-sm ${horoSign === s.code ? 'btn-primary' : 'btn-ghost'}" data-h-sign="${s.code}">${esc(s.symbol)} ${esc(s.name_i18n[lang()])}</button>`).join('')}</div>
        </section>

        <section class="grid-2">
          <div class="card stack-md">
            <h3 class="text-gold">Chỉ số năng lượng (${PERIOD_LABELS[horoPeriod]} · ${esc(interp.period_key)})</h3>
            ${meterHTML('Tình cảm & Kết nối', scores.love)}
            ${meterHTML('Sự nghiệp & Công việc', scores.career)}
            ${meterHTML('Tài chính & Quản lý', scores.finance)}
            ${meterHTML('Sức khỏe & Tinh thần', scores.health)}
          </div>
          <div class="card stack-sm">
            <h3 class="text-gold">Hồ sơ biểu tượng cung ${esc(interp.sign_name)}</h3>
            <p class="text-secondary"><strong>Tính cách cốt lõi:</strong> ${esc(prof.traits || '')}</p>
            <p class="text-secondary"><strong>Điểm mạnh nổi bật:</strong> ${esc(prof.strengths || '')}</p>
            <p class="text-secondary"><strong>Điểm cần cân bằng:</strong> ${esc(prof.shadow || '')}</p>
            <div class="flex-wrap" style="margin-top:6px;">
              <span class="badge badge-neutral">🎨 Màu: ${esc((prof.lucky_colors || []).join(', '))}</span>
              <span class="badge badge-neutral">🔢 Số may mắn: ${esc((prof.lucky_numbers || []).join(', '))}</span>
              <span class="badge badge-neutral">💎 Đá: ${esc(prof.gemstone || '')}</span>
            </div>
          </div>
        </section>

        ${(interp.scenario_cases || []).length ? `
          <section class="card stack-md">
            <h3 class="text-gold">Chia Chi Tiết Theo Từng Trường Hợp (${PERIOD_LABELS[horoPeriod]})</h3>
            <div class="grid-2">
              ${interp.scenario_cases.map((sc) => `<div class="card-subtle stack-sm"><strong class="text-gold">${esc(sc.case)}</strong><p class="text-secondary" style="line-height:1.72;">${esc(sc.detail)}</p></div>`).join('')}
            </div>
          </section>
        ` : ''}

        <section class="grid-3">
          <div class="card stack-sm"><h3 class="text-gold">Tổng quan</h3><p class="text-secondary">${esc(interp.sections.overview)}</p></div>
          <div class="card stack-sm"><h3 class="text-gold">Công việc</h3><p class="text-secondary">${esc(interp.sections.work)}</p></div>
          <div class="card stack-sm"><h3 class="text-gold">Tình cảm & Quan hệ</h3><p class="text-secondary">${esc(interp.sections.relationships)}</p></div>
          <div class="card stack-sm"><h3 class="text-gold">Tài chính</h3><p class="text-secondary">${esc(interp.sections.finance || '')}</p></div>
          <div class="card stack-sm"><h3 class="text-gold">Sức khỏe</h3><p class="text-secondary">${esc(interp.sections.health || '')}</p></div>
          <div class="card stack-sm"><h3 class="text-gold">Gợi ý phát triển</h3><p class="text-secondary">${esc(interp.sections.growth_reminder)}</p></div>
        </section>

        <section class="card stack-md">
          <h3>Giải mã chuyên sâu bản chất ${esc(interp.sign_name)} (${esc(prof.archetype || '')})</h3>
          <div class="flex-wrap">
            ${prof.natural_house ? `<span class="badge badge-mvp">Ngôi nhà tự nhiên: ${esc(prof.natural_house)}</span>` : ''}
            ${prof.polarity ? `<span class="badge badge-neutral">Cực tính: ${esc(prof.polarity)}</span>` : ''}
          </div>
          ${prof.psychology ? `<div class="card-subtle stack-sm"><strong class="text-gold">✦ Phân tích tâm lý học chiều sâu (Ánh sáng & Bóng tối)</strong><p class="text-secondary" style="line-height:1.78;">${esc(prof.psychology)}</p></div>` : ''}
          <div class="grid-3">
            <div class="card-subtle stack-sm"><strong class="text-gold">♥ Trong tình yêu</strong><p class="text-secondary" style="line-height:1.7;">${esc(prof.love_style || '')}</p></div>
            <div class="card-subtle stack-sm"><strong class="text-gold">💼 Trong sự nghiệp</strong><p class="text-secondary" style="line-height:1.7;">${esc(prof.career_style || '')}</p></div>
            <div class="card-subtle stack-sm"><strong class="text-gold">💰 Trong tài chính</strong><p class="text-secondary" style="line-height:1.7;">${esc(prof.money_style || '')}</p></div>
          </div>
          ${prof.wellness ? `<div class="card-subtle stack-sm"><strong class="text-gold">🌿 Chăm sóc sức khỏe (Chiêm tinh cổ điển — tham khảo)</strong><p class="text-secondary" style="line-height:1.7;">${esc(prof.wellness)}</p></div>` : ''}
        </section>

        <section class="card stack-md">
          <h3>Tương hợp 2 Cung Hoàng Đạo</h3>
          <form id="compat-form" class="flex-wrap">
            <select id="compat-a" class="select" style="max-width:220px;">${signsData.signs.map((s) => `<option value="${s.code}" ${s.code === horoSign ? 'selected' : ''}>${esc(s.symbol)} ${esc(s.name_i18n[lang()])}</option>`).join('')}</select>
            <span style="font-weight:700;">×</span>
            <select id="compat-b" class="select" style="max-width:220px;">${signsData.signs.map((s) => `<option value="${s.code}" ${s.code === 'libra' ? 'selected' : ''}>${esc(s.symbol)} ${esc(s.name_i18n[lang()])}</option>`).join('')}</select>
            <button type="submit" class="btn btn-primary btn-sm">Phân tích tương hợp</button>
          </form>
          <div id="compat-result"></div>
        </section>

        ${EXPERT_CONTACT_BANNER}
        <div class="disclaimer-banner">✦ ${esc(interp.disclaimer)}</div>
      `;

      root.querySelectorAll('[data-h-sign]').forEach((b) => b.addEventListener('click', () => { horoSign = b.dataset.hSign; renderHoroscope(); }));
      root.querySelectorAll('[data-h-period]').forEach((b) => b.addEventListener('click', () => { horoPeriod = b.dataset.hPeriod; renderHoroscope(); }));
      document.getElementById('btn-find-sign').addEventListener('click', () => {
        const found = detectSignFromDate(document.getElementById('horo-bday').value);
        if (found) { horoSign = found; renderHoroscope(); }
      });
      document.getElementById('compat-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const res = await cachedApi(`/divination/zodiac/compatibility?sign_a=${document.getElementById('compat-a').value}&sign_b=${document.getElementById('compat-b').value}`, 600000);
        const ci = res.interpretation;
        const bk = ci.breakdown || {};
        document.getElementById('compat-result').innerHTML = `
          <div class="card-subtle stack-md">
            <div class="flex-between">
              <div><strong style="font-size:1.1rem;">${esc(ci.pair_label)}</strong><div class="text-muted">${esc(ci.aspect)} · ${esc(ci.elements_pair || '')}</div></div>
              <span class="badge badge-mvp" style="font-size:0.95rem; padding:6px 12px;">Hòa hợp ${ci.harmony_score}/100</span>
            </div>
            <div class="grid-2">
              ${meterHTML('Tình cảm & Hấp dẫn', bk.love || ci.harmony_score)}
              ${meterHTML('Giao tiếp & Thấu hiểu', bk.communication || ci.harmony_score)}
              ${meterHTML('Tin cậy & Bền vững', bk.trust || ci.harmony_score)}
              ${meterHTML('Hợp tác & Đồng hành', bk.teamwork || ci.harmony_score)}
            </div>
            <p class="text-secondary">${esc(ci.summary)}</p>
            <p class="text-secondary"><strong class="text-gold">Lời khuyên:</strong> ${esc(ci.advice || '')}</p>
          </div>
        `;
      });
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  /* ==================== 3. ASTROLOGY (Bản Đồ Sao chuyên sâu + SVG Wheel) ==================== */
  const VN_CITIES = [
    { name: 'TP. Hồ Chí Minh', lat: 10.823099, lng: 106.629664 },
    { name: 'Hà Nội', lat: 21.028511, lng: 105.804817 },
    { name: 'Đà Nẵng', lat: 16.054407, lng: 108.202167 },
    { name: 'Huế', lat: 16.463713, lng: 107.590866 },
    { name: 'Cần Thơ', lat: 10.045162, lng: 105.746857 },
    { name: 'Hải Phòng', lat: 20.844912, lng: 106.688084 },
    { name: 'Nha Trang', lat: 12.238791, lng: 109.196749 },
  ];
  const PLANET_GLYPHS = { Sun: '☉', Moon: '☽', Mercury: '☿', Venus: '♀', Mars: '♂', Jupiter: '♃', Saturn: '♄', Uranus: '♅', Neptune: '♆', Pluto: '♇' };
  const SIGN_GLYPHS = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];

  let astroInput = { birth_date: '1998-08-15', birth_time: '09:30', birth_time_unknown: false, cityIdx: 0 };
  let cachedAstro = null;

  function buildNatalWheelSVG(computed) {
    const cx = 210, cy = 210, rOuter = 192, rSign = 158, rPlanet = 122, rInner = 82;
    const ascLon = computed.big_three?.rising ? computed.big_three.rising.longitude : 0;
    const toRad = (lon) => ((180 - (lon - ascLon)) * Math.PI) / 180;
    const pt = (r, lon) => [cx + r * Math.cos(toRad(lon)), cy - r * Math.sin(toRad(lon))];

    let segments = '';
    for (let i = 0; i < 12; i++) {
      const deg = i * 30;
      const [x1, y1] = pt(rInner, deg);
      const [x2, y2] = pt(rOuter, deg);
      const [sx, sy] = pt((rOuter + rSign) / 2, deg + 15);
      segments += `<line x1="${x1.toFixed(1)}" y1="${y1.toFixed(1)}" x2="${x2.toFixed(1)}" y2="${y2.toFixed(1)}" stroke="rgba(196,154,87,0.28)" stroke-width="1" />`;
      segments += `<text x="${sx.toFixed(1)}" y="${sy.toFixed(1)}" text-anchor="middle" dominant-baseline="central" fill="#d9b574" font-size="15">${SIGN_GLYPHS[i]}</text>`;
    }

    const planetCoords = {};
    let planetNodes = '';
    computed.planets.forEach((p, idx) => {
      const rOff = rPlanet - (idx % 2) * 16;
      const [px, py] = pt(rOff, p.longitude);
      const [dotX, dotY] = pt(rSign - 4, p.longitude);
      planetCoords[p.planet] = [px, py];
      planetNodes += `<circle cx="${dotX.toFixed(1)}" cy="${dotY.toFixed(1)}" r="2.5" fill="#d9b574" />`;
      planetNodes += `<g><circle cx="${px.toFixed(1)}" cy="${py.toFixed(1)}" r="12" fill="rgba(22,27,38,0.92)" stroke="#c49a57" stroke-width="1.2" /><text x="${px.toFixed(1)}" y="${py.toFixed(1)}" text-anchor="middle" dominant-baseline="central" fill="#f3f5f8" font-size="12">${PLANET_GLYPHS[p.planet] || p.planet[0]}</text><title>${esc(p.planet)} · ${esc(p.formatted)}</title></g>`;
    });

    let aspectLines = '';
    (computed.aspects || []).slice(0, 14).forEach((a) => {
      const cA = planetCoords[a.body_a];
      const cB = planetCoords[a.body_b];
      if (!cA || !cB) return;
      const color = a.aspect_code === 'TRINE' || a.aspect_code === 'SEXTILE' ? 'rgba(63,166,114,0.45)' : a.aspect_code === 'SQUARE' || a.aspect_code === 'OPPOSITION' ? 'rgba(217,107,107,0.45)' : 'rgba(217,181,116,0.55)';
      aspectLines += `<line x1="${cA[0].toFixed(1)}" y1="${cA[1].toFixed(1)}" x2="${cB[0].toFixed(1)}" y2="${cB[1].toFixed(1)}" stroke="${color}" stroke-width="1.2" />`;
    });

    return `
      <svg viewBox="0 0 420 420" width="380" height="380" style="max-width:100%; height:auto;" role="img" aria-label="Bản Đồ Sao Natal Chart">
        <circle cx="${cx}" cy="${cy}" r="${rOuter}" fill="rgba(16,20,29,0.75)" stroke="#c49a57" stroke-width="1.5" />
        <circle cx="${cx}" cy="${cy}" r="${rSign}" fill="none" stroke="rgba(196,154,87,0.45)" stroke-width="1" />
        <circle cx="${cx}" cy="${cy}" r="${rInner}" fill="rgba(11,13,18,0.8)" stroke="rgba(196,154,87,0.35)" stroke-width="1" />
        ${segments}
        ${aspectLines}
        ${planetNodes}
        <text x="${cx}" y="${cy - 6}" text-anchor="middle" fill="#d9b574" font-size="11" font-weight="600">ASTRA</text>
        <text x="${cx}" y="${cy + 10}" text-anchor="middle" fill="#8b95a6" font-size="9">NATAL CHART</text>
      </svg>
    `;
  }

  async function calculateAstrologyAndRender() {
    const city = VN_CITIES[astroInput.cityIdx] || VN_CITIES[0];
    const payload = {
      birth_date: astroInput.birth_date,
      birth_time_unknown: astroInput.birth_time_unknown,
      birth_time: astroInput.birth_time_unknown ? null : astroInput.birth_time,
      birth_lat: city.lat,
      birth_lng: city.lng,
      birth_timezone: 'Asia/Ho_Chi_Minh',
    };
    const qs = new URLSearchParams({
      birth_date: payload.birth_date,
      birth_time_unknown: payload.birth_time_unknown ? '1' : '0',
      ...(payload.birth_time ? { birth_time: payload.birth_time } : {}),
      birth_lat: String(city.lat),
      birth_lng: String(city.lng),
    });
    const [natalRes, transitRes] = await Promise.all([
      api('/divination/astrology/natal-chart', { method: 'POST', body: JSON.stringify(payload) }),
      api(`/divination/astrology/transits?${qs.toString()}`),
    ]);
    cachedAstro = { natalRes, transitRes };
    drawAstrologyDOM();
  }

  function drawAstrologyDOM() {
    const { natalRes, transitRes } = cachedAstro;
    const c = natalRes.computed;
    const interp = natalRes.interpretation;
    const tr = transitRes.transits;
    const b3 = interp.big_three_details || {};
    const elBal = interp.element_balance || { percentages: {}, dominant_vi: '', insight: '' };
    const modBal = interp.modality_balance || { percentages: {}, dominant_vi: '', insight: '' };

    root.innerHTML = `
      <form id="astro-form" class="card-elevated stack-md">
        <div class="flex-between">
          <div><h2>Lập Bản Đồ Sao Cá Nhân (Natal Chart)</h2><span class="text-muted">Chiêm tinh học phương Tây · Hoàng Đạo Nhiệt Đới & 12 Nhà Whole Sign</span></div>
          <span class="mono badge badge-neutral">JD ${c.julian_day}</span>
        </div>
        <div class="grid-4">
          <div class="field"><label for="a-date">Ngày sinh dương lịch</label><input id="a-date" type="date" class="input" required value="${esc(astroInput.birth_date)}" /></div>
          <div class="field"><label for="a-time">Giờ sinh</label><input id="a-time" type="time" class="input" ${astroInput.birth_time_unknown ? 'disabled' : ''} value="${esc(astroInput.birth_time)}" /></div>
          <div class="field"><label for="a-city">Nơi sinh</label><select id="a-city" class="select">${VN_CITIES.map((ct, idx) => `<option value="${idx}" ${idx === astroInput.cityIdx ? 'selected' : ''}>${esc(ct.name)}</option>`).join('')}</select></div>
          <div class="field" style="justify-content:flex-end;">
            <label class="checkbox-row" style="margin-bottom:8px;"><input type="checkbox" id="a-unk" ${astroInput.birth_time_unknown ? 'checked' : ''} /><span>Chưa rõ giờ sinh</span></label>
            <button type="submit" class="btn btn-primary btn-sm">✦ Lập Bản Đồ Sao</button>
          </div>
        </div>
      </form>

      ${c.birth_time_unknown ? `<div class="warning-banner"><span>⚠ Chưa rõ giờ sinh (BR-03): Cung Mọc và hệ thống 12 Nhà được tạm ẩn để tránh tính sai.</span></div>` : ''}

      <section class="grid-3">
        <div class="card stack-sm"><div class="text-muted">☉ Mặt Trời (Bản sắc)</div><strong style="font-size:1.25rem;" class="text-gold">${esc(b3.sun?.symbol || '')} ${esc(b3.sun?.sign_vi || c.big_three.sun.sign)}</strong><div class="mono text-muted">${esc(c.big_three.sun.formatted)}</div><p class="text-secondary">${esc(b3.sun?.meaning || '')}</p></div>
        <div class="card stack-sm"><div class="text-muted">☽ Mặt Trăng (Cảm xúc)</div><strong style="font-size:1.25rem;" class="text-gold">${esc(b3.moon?.symbol || '')} ${esc(b3.moon?.sign_vi || c.big_three.moon.sign)}</strong><div class="mono text-muted">${esc(c.big_three.moon.formatted)}</div><p class="text-secondary">${esc(b3.moon?.meaning || '')}</p></div>
        <div class="card stack-sm"><div class="text-muted">↑ Cung Mọc (Khí chất)</div><strong style="font-size:1.25rem;" class="text-gold">${esc(b3.rising?.symbol || '')} ${esc(b3.rising?.sign_vi || '—')}</strong><div class="mono text-muted">${esc(b3.rising?.position || '—')}</div><p class="text-secondary">${esc(b3.rising?.meaning || '')}</p></div>
      </section>

      <section class="split-5-7">
        <div class="card stack-sm">
          <h3 class="text-gold">Vòng tròn Bản Đồ Sao</h3>
          <div class="astro-wheel-wrap">${buildNatalWheelSVG(c)}</div>
          <div class="flex-wrap" style="justify-content:center; font-size:0.78rem;">
            <span class="badge badge-success">Xanh: Tam hợp / Lục hợp</span>
            <span class="badge badge-warning">Đỏ: Vuông góc / Đối xung</span>
            <span class="badge badge-mvp">Vàng: Trùng tụ</span>
          </div>
        </div>
        <div class="stack-md">
          <div class="card stack-sm">
            <h3 class="text-gold">Phân bổ 4 Nguyên tố (Nổi trội: ${esc(elBal.dominant_vi)})</h3>
            ${meterHTML('🔥 Lửa (Fire)', elBal.percentages?.Fire)}
            ${meterHTML('🌱 Đất (Earth)', elBal.percentages?.Earth)}
            ${meterHTML('💨 Khí (Air)', elBal.percentages?.Air)}
            ${meterHTML('💧 Nước (Water)', elBal.percentages?.Water)}
            <p class="text-secondary" style="margin-top:4px;">${esc(elBal.insight)}</p>
          </div>
          <div class="card stack-sm">
            <h3 class="text-gold">Phân bổ 3 Phẩm chất (Nổi trội: ${esc(modBal.dominant_vi)})</h3>
            ${meterHTML('Thống lĩnh (Cardinal)', modBal.percentages?.Cardinal)}
            ${meterHTML('Kiên định (Fixed)', modBal.percentages?.Fixed)}
            ${meterHTML('Linh hoạt (Mutable)', modBal.percentages?.Mutable)}
            <p class="text-secondary" style="margin-top:4px;">${esc(modBal.insight)}</p>
          </div>
        </div>
      </section>

      ${(interp.deep_chapters || []).length ? `
        <section class="card stack-md">
          <h2>Bản Tổng Luận Chuyên Sâu Bản Đồ Sao</h2>
          <div class="stack-md">
            ${interp.deep_chapters.map((ch) => `<div class="card-subtle stack-sm"><h3 class="text-gold" style="font-size:1.05rem;">${esc(ch.title)}</h3><div class="text-secondary" style="white-space:pre-line; line-height:1.78;">${esc(ch.content)}</div></div>`).join('')}
          </div>
        </section>
      ` : ''}

      <section class="card stack-md">
        <h3>Luận giải chi tiết 10 Thiên thể</h3>
        <div tabindex="0" role="region" class="table-wrapper">
          <table class="astra-table">
            <thead><tr><th>Hành tinh</th><th>Vị trí</th><th>Nhà</th><th>Luận giải chi tiết</th></tr></thead>
            <tbody>${interp.placements.map((p) => `<tr><th>${PLANET_GLYPHS[p.planet] || ''} ${esc(p.label)}</th><td class="mono">${esc(p.symbol || '')} ${esc(p.position)}</td><td>${esc(p.house_label || '—')}</td><td class="text-secondary">${esc(p.summary)}</td></tr>`).join('')}</tbody>
          </table>
        </div>
      </section>

      <section class="grid-2">
        <div class="card stack-sm">
          <h3 class="text-gold">Các Góc Chiếu Chính (${c.aspects.length})</h3>
          ${(interp.aspect_interpretations || []).map((a) => `<div class="card-subtle stack-sm"><div class="flex-between"><strong>${esc(a.label)}</strong><span class="badge ${a.tone === 'harmonic' ? 'badge-success' : a.tone === 'dynamic' ? 'badge-warning' : 'badge-mvp'}">orb ${a.orb}°</span></div><p class="text-secondary" style="font-size:0.86rem;">${esc(a.meaning)}</p></div>`).join('')}
        </div>
        <div class="card stack-sm">
          <h3 class="text-gold">Vận hành Transits hôm nay (${esc(tr.target_date_utc)})</h3>
          ${tr.active_transits.length === 0 ? `<p class="text-muted">Hôm nay không có góc chiếu transit quá gấp — nhịp năng lượng tương đối êm đềm.</p>` : tr.active_transits.slice(0, 10).map((a) => `<div class="card-subtle flex-between"><span>Transit <strong>${esc(a.body_a)}</strong> ${esc(a.aspect_code)} Natal <strong>${esc(a.body_b)}</strong></span><span class="mono text-muted">orb ${a.orb}°</span></div>`).join('')}
        </div>
      </section>

      ${EXPERT_CONTACT_BANNER}
      <div class="disclaimer-banner">✦ ${esc(interp.disclaimer)}</div>
    `;

    document.getElementById('a-unk').addEventListener('change', (e) => {
      document.getElementById('a-time').disabled = e.target.checked;
    });
    document.getElementById('astro-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      astroInput = {
        birth_date: document.getElementById('a-date').value,
        birth_time: document.getElementById('a-time').value || '12:00',
        birth_time_unknown: document.getElementById('a-unk').checked,
        cityIdx: Number(document.getElementById('a-city').value),
      };
      root.innerHTML = `<div class="card"><div class="skeleton" style="height:180px;"></div></div>`;
      try { await calculateAstrologyAndRender(); } catch (err) { root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
    });
  }

  async function renderAstrology() {
    setTitle(L('Bản Đồ Sao chuyên sâu', 'Astrology Natal Chart'));
    if (cachedAstro) { drawAstrologyDOM(); return; }
    root.innerHTML = `<div class="card"><div class="skeleton" style="height:180px;"></div></div>`;
    try {
      const dash = await cachedApi('/dashboard', 30000).catch(() => null);
      if (dash?.birth_profile) {
        astroInput.birth_date = dash.birth_profile.birth_date || astroInput.birth_date;
        astroInput.birth_time = dash.birth_profile.birth_time ? dash.birth_profile.birth_time.slice(0, 5) : astroInput.birth_time;
        astroInput.birth_time_unknown = !!dash.birth_profile.birth_time_unknown;
      }
      await calculateAstrologyAndRender();
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  /* ==================== 4. NUMEROLOGY (Thần Số Học chuyên sâu: Biểu đồ 3x3 + Mũi tên + 4 Đỉnh cao) ==================== */
  let numInput = { full_name: 'Nguyễn Minh Anh', birth_date: '1998-08-15' };
  let cachedNum = null;

  async function calculateNumerologyAndRender() {
    cachedNum = await api('/divination/numerology/calculate', {
      method: 'POST',
      body: JSON.stringify(numInput),
    });
    drawNumerologyDOM();
  }

  function drawNumerologyDOM() {
    const c = cachedNum.computed;
    const interp = cachedNum.interpretation;
    const sections = interp.sections;
    const grid = c.birth_chart?.counts || {};
    const arrows = interp.arrows || { strengths: [], empty: [] };
    const pinnacles = interp.pinnacles || [];
    // Pythagoras 3x3 layout: Top [3,6,9], Mid [2,5,8], Bot [1,4,7]
    const pythOrder = [3, 6, 9, 2, 5, 8, 1, 4, 7];

    root.innerHTML = `
      <form id="num-form" class="card-elevated stack-md">
        <div class="flex-between">
          <div><h2>Giải Mã Thần Số Học Pythagoras</h2><span class="text-muted">Biểu đồ Ngày sinh 3×3 · Mũi tên tính cách · 7 Chỉ số cốt lõi · 4 Đỉnh cao cuộc đời</span></div>
          <span class="badge badge-mvp">${esc(c.school)}</span>
        </div>
        <div class="grid-3">
          <div class="field"><label for="n-name">Họ và tên đầy đủ</label><input id="n-name" class="input" required value="${esc(numInput.full_name)}" placeholder="Ví dụ: Nguyễn Minh Anh" /></div>
          <div class="field"><label for="n-date">Ngày sinh dương lịch</label><input id="n-date" type="date" class="input" required value="${esc(numInput.birth_date)}" /></div>
          <div class="field" style="justify-content:flex-end;"><button type="submit" class="btn btn-primary">△ Tính Thần Số Học</button></div>
        </div>
        <div class="text-muted" style="font-size:0.85rem;">Tên chuẩn hóa: <strong class="mono">${esc(c.normalized_name)}</strong> · Ngày sinh: <strong class="mono">${esc(c.birth_date)}</strong></div>
      </form>

      <section class="split-5-7">
        <div class="card stack-md">
          <h3 class="text-gold">Biểu Đồ Ngày Sinh Pythagoras (3×3)</h3>
          <div class="pyth-grid">
            ${pythOrder.map((n) => {
              const cnt = Number(grid[n] || 0);
              return `<div class="pyth-cell ${cnt > 0 ? 'present' : 'empty'}"><strong style="font-size:1.45rem; color:${cnt > 0 ? 'var(--accent-gold)' : 'var(--text-muted)'};">${cnt > 0 ? String(n).repeat(cnt) : '—'}</strong><span class="mono text-muted" style="font-size:0.74rem;">Số ${n} (${cnt})</span></div>`;
            }).join('')}
          </div>
          <span class="text-muted" style="font-size:0.82rem;">Trục trên (3-6-9): Trí tuệ · Trục giữa (2-5-8): Tâm hồn · Trục dưới (1-4-7): Thực tế</span>
        </div>
        <div class="card stack-md">
          <h3 class="text-gold">Mũi Tên Tính Cách Trong Biểu Đồ</h3>
          <div class="stack-sm">
            ${arrows.strengths.length > 0 ? arrows.strengths.map((a) => `<div class="card-subtle"><strong style="color:var(--accent-success);">✦ ${esc(a.name)}</strong><p class="text-secondary" style="margin-top:4px;">${esc(a.desc)}</p></div>`).join('') : `<p class="text-muted">Không có mũi tên sức mạnh liền 3 số — năng lượng phân bổ đa chiều linh hoạt.</p>`}
            ${arrows.empty.map((a) => `<div class="card-subtle"><strong style="color:var(--accent-gold);">◇ ${esc(a.name)}</strong><p class="text-secondary" style="margin-top:4px;">${esc(a.desc)}</p></div>`).join('')}
          </div>
        </div>
      </section>

      ${(interp.digit_notes || []).length ? `
        <section class="card stack-md">
          <h3 class="text-gold">Giải Mã Cường Độ Từng Con Số Trong Ngày Sinh (Chuẩn David A. Phillips)</h3>
          <div class="grid-3">
            ${interp.digit_notes.map((dn) => `<div class="card-subtle stack-sm"><div class="flex-between"><strong>${esc(dn.label)}</strong><span class="badge badge-mvp">${dn.count} lần</span></div><p class="text-secondary" style="font-size:0.88rem; line-height:1.68;">${esc(dn.note)}</p></div>`).join('')}
          </div>
        </section>
      ` : ''}

      <section class="stack-md">
        <h2>7 Chỉ Số Cốt Lõi & Lời Khuyên Hành Động</h2>
        <div class="grid-2">
          ${Object.values(sections).map((s) => `
            <article class="card stack-sm">
              <div class="flex-between">
                <div><span class="text-muted" style="font-weight:600;">${esc(s.label)}</span><div style="font-weight:700; font-size:1.05rem; margin-top:2px;">${esc(s.archetype)}</div></div>
                <strong class="text-gold" style="font-size:2.1rem; line-height:1;">${s.value}</strong>
              </div>
              <div class="card-subtle mono" style="font-size:0.78rem;">${esc(s.formula)}</div>
              <p class="text-secondary">${esc(s.meaning)}</p>
              <p class="text-secondary" style="font-size:0.88rem;"><strong class="text-gold">Nghề nghiệp phù hợp:</strong> ${esc(s.careers || '')}</p>
              <p class="text-secondary" style="font-size:0.88rem;"><strong class="text-gold">Lời khuyên:</strong> ${esc(s.advice || '')}</p>
            </article>
          `).join('')}
        </div>
      </section>

      <section class="card stack-md">
        <h3 class="text-gold">4 Đỉnh Cao Cuộc Đời & 4 Thử Thách (Kim Tự Tháp Pythagoras)</h3>
        <div class="grid-4">
          ${pinnacles.map((p) => `
            <div class="card-subtle stack-sm">
              <div class="flex-between"><span class="badge badge-mvp">Đỉnh ${p.stage}</span><span class="mono text-muted">${p.from_age}–${p.to_age ?? 'Trọn đời'} tuổi</span></div>
              <div class="flex-between"><span>Số Đỉnh Cao: <strong class="text-gold" style="font-size:1.4rem;">${p.value}</strong></span><span class="text-muted">Thử thách: <strong>${p.challenge}</strong></span></div>
              <strong style="font-size:0.9rem;">${esc(p.archetype)}</strong>
              <p class="text-secondary" style="font-size:0.84rem;">${esc(p.advice)}</p>
            </div>
          `).join('')}
        </div>
      </section>

      ${EXPERT_CONTACT_BANNER}
      <div class="disclaimer-banner">✦ ${esc(interp.disclaimer)}</div>
    `;

    document.getElementById('num-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      numInput = {
        full_name: document.getElementById('n-name').value.trim(),
        birth_date: document.getElementById('n-date').value,
      };
      root.innerHTML = `<div class="card"><div class="skeleton" style="height:180px;"></div></div>`;
      try { await calculateNumerologyAndRender(); } catch (err) { root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
    });
  }

  async function renderNumerology() {
    setTitle(L('Thần Số Học chuyên sâu', 'Numerology (Pythagoras)'));
    if (cachedNum) { drawNumerologyDOM(); return; }
    root.innerHTML = `<div class="card"><div class="skeleton" style="height:180px;"></div></div>`;
    try {
      const dash = await cachedApi('/dashboard', 30000).catch(() => null);
      if (dash?.birth_profile) {
        numInput.full_name = dash.birth_profile.full_name || numInput.full_name;
        numInput.birth_date = dash.birth_profile.birth_date || numInput.birth_date;
      }
      await calculateNumerologyAndRender();
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  /* ==================== 5. TỬ VI PHƯƠNG ĐÔNG (Chuyên sâu + Click 12 cung) ==================== */
  const TUVI_HOURS = [
    ['00:00', 'Giờ Tý (23h–01h)'], ['02:00', 'Giờ Sửu (01h–03h)'], ['04:00', 'Giờ Dần (03h–05h)'],
    ['06:00', 'Giờ Mão (05h–07h)'], ['08:00', 'Giờ Thìn (07h–09h)'], ['10:00', 'Giờ Tỵ (09h–11h)'],
    ['12:00', 'Giờ Ngọ (11h–13h)'], ['14:00', 'Giờ Mùi (13h–15h)'], ['16:00', 'Giờ Thân (15h–17h)'],
    ['18:00', 'Giờ Dậu (17h–19h)'], ['20:00', 'Giờ Tuất (19h–21h)'], ['22:00', 'Giờ Hợi (21h–23h)'],
  ];

  let tuviInput = { birth_date: '1998-08-15', birth_time: '10:00', birth_time_unknown: false, gender: 'female', target_year: new Date().getFullYear() };
  let cachedTuVi = null;
  let tuviFilter = 'all';
  let activePalaceCode = 'MENH';

  async function calculateTuViAndRender() {
    cachedTuVi = await api('/divination/tuvi/chart', {
      method: 'POST',
      body: JSON.stringify({
        birth_date: tuviInput.birth_date,
        birth_time_unknown: tuviInput.birth_time_unknown,
        birth_time: tuviInput.birth_time_unknown ? null : tuviInput.birth_time,
        gender: tuviInput.gender,
        target_year: Number(tuviInput.target_year) || new Date().getFullYear(),
      }),
    });
    activePalaceCode = 'MENH';
    drawTuViDOM();
  }

  function renderActivePalaceDetail(interp) {
    const p = interp.all_palaces?.[activePalaceCode];
    if (!p) return '';
    return `
      <div class="card-elevated stack-md" id="tuvi-palace-detail">
        <div class="flex-between">
          <div>
            <span class="badge badge-mvp">LUẬN GIẢI CỤ THỂ CUNG ĐANG CHỌN</span>
            <h3 style="margin-top:6px; font-size:1.35rem;">Cung ${esc(p.palace)} tại ${esc(p.branch)}${p.is_than ? ' ★ An Thân (Hậu vận)' : ''}</h3>
          </div>
          <div class="flex-wrap">
            <span class="mono badge badge-neutral">Đại hạn: ${esc(p.dai_han_range)} tuổi</span>
            ${p.opposite_palace ? `<span class="badge badge-neutral">Xung chiếu: ${esc(p.opposite_palace)}</span>` : ''}
          </div>
        </div>
        <p class="text-muted">${esc(p.domain)}</p>
        <div class="flex-wrap">
          <span class="badge badge-mvp">Chính Tinh: ${esc(p.main_stars.join(', ') || 'Vô Chính Diệu')}</span>
          ${p.aux_stars.length ? `<span class="badge badge-neutral">Phụ Tinh: ${esc(p.aux_stars.join(', '))}</span>` : ''}
          ${p.tu_hoa.length ? `<span class="badge badge-warning">Tứ Hóa: ${esc(p.tu_hoa.join(', '))}</span>` : ''}
        </div>
        ${(p.star_breakdown || []).length ? `
          <div class="stack-sm">
            ${p.star_breakdown.map((sb) => `
              <div class="card-subtle stack-sm">
                <div class="flex-between"><strong class="text-gold" style="font-size:1.05rem;">★ ${esc(sb.name)}</strong><span class="badge badge-neutral">${esc(sb.hoa_khi)} · ${esc(sb.element)}</span></div>
                <p class="text-secondary" style="line-height:1.75;"><strong>Bản chất sao:</strong> ${esc(sb.core)}</p>
                <p class="text-secondary" style="line-height:1.75;"><strong>Ứng nghiệm tại cung ${esc(p.palace)}:</strong> ${esc(sb.context)}</p>
                <p class="text-secondary" style="line-height:1.75;"><strong class="text-gold">Cách phát huy & hóa giải:</strong> ${esc(sb.remedy)}</p>
              </div>
            `).join('')}
          </div>
        ` : `<div class="card-subtle text-secondary" style="white-space:pre-line; line-height:1.78;">${esc(p.summary)}</div>`}
        ${(p.aux_notes || []).length ? `<div class="stack-sm"><strong class="text-gold">Phụ Tinh hội chiếu:</strong>${p.aux_notes.map((n) => `<div class="card-subtle" style="font-size:0.9rem;">• ${esc(n)}</div>`).join('')}</div>` : ''}
        ${(p.tu_hoa_notes || []).length ? `<div class="stack-sm"><strong class="text-gold">Tứ Hóa kích hoạt:</strong>${p.tu_hoa_notes.map((n) => `<div class="card-subtle" style="font-size:0.9rem;">✦ ${esc(n)}</div>`).join('')}</div>` : ''}
        <p class="text-secondary" style="line-height:1.75;"><strong class="text-gold">Lời khuyên ứng xử cung ${esc(p.palace)}:</strong> ${esc(p.advice)}</p>
      </div>
    `;
  }

  function drawTuViDOM() {
    const c = cachedTuVi.computed;
    const interp = cachedTuVi.interpretation;

    const formHTML = `
      <form id="tuvi-form" class="card-elevated stack-md">
        <div class="flex-between">
          <div><h2>Lập Lá Số Tử Vi Phương Đông</h2><span class="text-muted">Trường phái Nam Phái · Lịch Âm Việt Nam (UTC+7) · Bấm vào từng cung để đọc luận giải</span></div>
        </div>
        <div class="grid-4">
          <div class="field"><label for="tv-date">Ngày sinh dương lịch</label><input id="tv-date" type="date" class="input" required value="${esc(tuviInput.birth_date)}" /></div>
          <div class="field"><label for="tv-time">Giờ sinh (12 Can Chi)</label><select id="tv-time" class="select" ${tuviInput.birth_time_unknown ? 'disabled' : ''}>${TUVI_HOURS.map(([val, lbl]) => `<option value="${val}" ${tuviInput.birth_time === val ? 'selected' : ''}>${lbl}</option>`).join('')}</select></div>
          <div class="field"><label for="tv-gender">Giới tính & Năm xem</label><div style="display:flex; gap:8px;"><select id="tv-gender" class="select"><option value="female" ${tuviInput.gender === 'female' ? 'selected' : ''}>Nữ</option><option value="male" ${tuviInput.gender === 'male' ? 'selected' : ''}>Nam</option></select><input id="tv-year" type="number" class="input" style="max-width:96px;" min="1950" max="2060" value="${tuviInput.target_year}" /></div></div>
          <div class="field" style="justify-content:flex-end;">
            <label class="checkbox-row" style="margin-bottom:8px;"><input type="checkbox" id="tv-unk" ${tuviInput.birth_time_unknown ? 'checked' : ''} /><span>Chưa rõ giờ sinh</span></label>
            <button type="submit" class="btn btn-primary btn-sm">▦ Lập Lá Số Tử Vi</button>
          </div>
        </div>
      </form>
    `;

    if (c.birth_time_unknown) {
      root.innerHTML = `${formHTML}<div class="warning-banner"><span>⚠ ${esc(interp.overview)}</span></div><div class="card grid-3"><div class="card-subtle"><div class="text-muted">Năm Âm lịch</div><strong>${esc(c.year_can_chi)}</strong></div><div class="card-subtle"><div class="text-muted">Bản Mệnh</div><strong>${esc(c.ban_menh_element)}</strong></div><div class="card-subtle"><div class="text-muted">Âm Dương</div><strong>${esc(c.am_duong)}</strong></div></div><div class="disclaimer-banner">✦ ${esc(interp.disclaimer)}</div>`;
      bindTuViForm();
      return;
    }

    const gridPos = { 5: '1/1', 6: '2/1', 7: '3/1', 8: '4/1', 9: '4/2', 10: '4/3', 11: '4/4', 0: '3/4', 1: '2/4', 2: '1/4', 3: '1/3', 4: '1/2' };
    const catOf = (code) => (['MENH', 'PHUC_DUC'].includes(code) ? 'core' : ['QUAN_LOC', 'TAI_BACH', 'THIEN_DI', 'DIEN_TRACH'].includes(code) ? 'career' : 'relation');
    const filtered = tuviFilter === 'all' ? c.palaces : c.palaces.filter((p) => catOf(p.palace_code) === tuviFilter);
    const mc = interp.menh_cuc_relation;
    const cc = interp.cach_cuc;

    root.innerHTML = `
      ${formHTML}

      <section class="grid-2">
        ${mc ? `<div class="card stack-sm"><div class="flex-between"><h3 class="text-gold">${esc(mc.label)}</h3><span class="badge badge-neutral">${esc(c.year_can_chi)} · ${esc(c.am_duong)}</span></div><p class="text-secondary" style="line-height:1.72;">${esc(mc.desc)}</p></div>` : ''}
        ${cc ? `<div class="card stack-sm"><span class="badge badge-mvp" style="width:fit-content;">CÁCH CỤC NAM PHÁI</span><h3 class="text-gold">${esc(cc.name)}</h3><p class="text-secondary" style="line-height:1.72;">${esc(cc.desc)}</p></div>` : ''}
      </section>

      <section class="card stack-md">
        <p class="text-secondary">${esc(interp.overview)} <strong>(Nhấn vào bất kỳ ô cung nào để xem luận giải chi tiết)</strong></p>
        <div class="tuvi-board">
          ${c.palaces.map((p) => { const [col, row] = gridPos[p.branch_index].split('/'); return `<div class="tuvi-palace interactive ${['MENH', 'QUAN_LOC', 'TAI_BACH', 'PHU_THE'].includes(p.palace_code) ? 'highlight' : ''} ${activePalaceCode === p.palace_code ? 'active-palace' : ''}" data-select-palace="${esc(p.palace_code)}" style="grid-column:${col};grid-row:${row};"><div class="tuvi-palace-head"><span>${esc(p.palace_name)}${p.is_than ? ' ★' : ''}</span><span class="mono text-muted" style="font-size:0.7rem;">${esc(p.branch_name)} (${esc(p.dai_han_range)})</span></div><strong>${esc(p.main_stars.join(', ') || 'Vô Chính Diệu')}</strong><span class="text-muted" style="font-size:0.72rem;">${esc([...p.aux_stars, ...p.tu_hoa].join(', '))}</span></div>`; }).join('')}
          <div class="tuvi-center"><span class="badge badge-mvp">THIÊN BÀN · UTC+7</span><strong>${esc(c.year_can_chi)} · ${esc(c.am_duong)}</strong><div class="mono text-muted">DL: ${esc(c.solar_date)} ${esc(c.birth_time)}</div><div class="mono text-muted">AL: ${c.lunar_date.day}/${c.lunar_date.month}/${c.lunar_date.year}</div><div class="flex-wrap" style="justify-content:center;"><span class="badge badge-neutral">Mệnh ${esc(c.ban_menh_element)}</span><span class="badge badge-neutral">${esc(c.cuc.name)}</span></div></div>
        </div>
        <div class="tuvi-mobile-view">
          <div class="flex-wrap">${[['all', 'Tất cả (12)'], ['core', 'Mệnh – Phúc'], ['career', 'Quan – Tài – Di'], ['relation', 'Phu – Gia đạo']].map(([k, lbl]) => `<button type="button" class="btn btn-sm ${tuviFilter === k ? 'btn-primary' : 'btn-ghost'}" data-tv-f="${k}">${lbl}</button>`).join('')}</div>
          <div class="stack-sm">${filtered.map((p) => `<div class="tuvi-palace interactive ${activePalaceCode === p.palace_code ? 'active-palace' : ''}" data-select-palace="${esc(p.palace_code)}"><div class="tuvi-palace-head"><span>${esc(p.palace_name)}</span><span class="mono text-muted">${esc(p.branch_name)}</span></div><strong>${esc(p.main_stars.join(', ') || 'Vô Chính Diệu')}</strong><span class="text-muted">${esc([...p.aux_stars, ...p.tu_hoa].join(', '))}</span></div>`).join('')}</div>
        </div>
      </section>

      <div id="tuvi-detail-slot">${renderActivePalaceDetail(interp)}</div>

      ${(interp.full_report || []).length ? `
        <section class="card stack-md">
          <div>
            <span class="badge badge-mvp">BẢN TỔNG LUẬN TOÀN LÁ SỐ TỬ VI NAM PHÁI</span>
            <h2 style="margin-top:6px;">Giải Mã Chi Tiết 6 Chương Cuộc Đời</h2>
          </div>
          <div class="stack-md">
            ${interp.full_report.map((ch) => `
              <article class="card-subtle stack-sm" style="padding:18px 20px;">
                <h3 class="text-gold" style="font-size:1.08rem;">${esc(ch.chapter)}</h3>
                <div class="text-secondary" style="white-space:pre-line; line-height:1.82;">${esc(ch.content)}</div>
              </article>
            `).join('')}
          </div>
        </section>
      ` : ''}

      <section class="grid-3">
        <div class="card stack-sm"><h3 class="text-gold">Đại Hạn (10 năm)</h3><p class="text-secondary">${esc(interp.cycles.dai_han_summary)}</p></div>
        <div class="card stack-sm"><h3 class="text-gold">Tiểu Hạn (${tuviInput.target_year})</h3><p class="text-secondary">${esc(interp.cycles.tieu_han_summary)}</p></div>
        <div class="card stack-sm"><h3 class="text-gold">Lưu Niên (${tuviInput.target_year})</h3><p class="text-secondary">${esc(interp.cycles.luu_nien_summary)}</p></div>
      </section>

      ${EXPERT_CONTACT_BANNER}
      <div class="disclaimer-banner">✦ ${esc(interp.disclaimer)}</div>
    `;

    bindTuViForm();
    root.querySelectorAll('[data-tv-f]').forEach((btn) => btn.addEventListener('click', () => { tuviFilter = btn.dataset.tvF; drawTuViDOM(); }));
    root.querySelectorAll('[data-select-palace]').forEach((el) => el.addEventListener('click', () => {
      activePalaceCode = el.dataset.selectPalace;
      root.querySelectorAll('[data-select-palace]').forEach((p) => p.classList.toggle('active-palace', p.dataset.selectPalace === activePalaceCode));
      const slot = document.getElementById('tuvi-detail-slot');
      if (slot) slot.innerHTML = renderActivePalaceDetail(interp);
    }));
  }

  function bindTuViForm() {
    document.getElementById('tv-unk')?.addEventListener('change', (e) => {
      const sel = document.getElementById('tv-time');
      if (sel) sel.disabled = e.target.checked;
    });
    document.getElementById('tuvi-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      tuviInput = {
        birth_date: document.getElementById('tv-date').value,
        birth_time: document.getElementById('tv-time').value,
        birth_time_unknown: document.getElementById('tv-unk').checked,
        gender: document.getElementById('tv-gender').value,
        target_year: Number(document.getElementById('tv-year').value) || new Date().getFullYear(),
      };
      root.innerHTML = `<div class="card"><div class="skeleton" style="height:180px;"></div></div>`;
      try { await calculateTuViAndRender(); } catch (err) { root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
    });
  }

  async function renderTuVi() {
    setTitle(L('Tử Vi Phương Đông chuyên sâu', 'Eastern Zi Wei'));
    if (cachedTuVi) { drawTuViDOM(); return; }
    root.innerHTML = `<div class="card"><div class="skeleton" style="height:180px;"></div></div>`;
    try {
      const dash = await cachedApi('/dashboard', 30000).catch(() => null);
      if (dash?.birth_profile) {
        tuviInput.birth_date = dash.birth_profile.birth_date || tuviInput.birth_date;
        tuviInput.birth_time_unknown = !!dash.birth_profile.birth_time_unknown;
        tuviInput.gender = dash.birth_profile.gender === 'male' ? 'male' : 'female';
      }
      await calculateTuViAndRender();
    } catch (err) {
      root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`;
    }
  }

  /* ==================== 5B. HUYỀN HỌC (Kinh Dịch 64 Quẻ + Bát Tự Ngũ Hành) ==================== */
  let esotericTab = 'iching';
  let ichingLines = [];
  let ichingQuestion = '';
  let ichingResult = null;
  let battuInput = { birth_date: '1998-08-15', birth_hour: '10' };
  let battuResult = null;

  function renderHexagramDiagram(hex, movingLines = []) {
    if (!hex) return '';
    const bits = hex.bits.split(''); // bottom-to-top (idx 0 = line 1)
    // Display top-to-bottom (line 6 -> line 1)
    return `
      <div class="hexagram-box">
        ${[5, 4, 3, 2, 1, 0].map((idx) => {
          const isYang = bits[idx] === '1';
          const isMoving = movingLines.includes(idx + 1);
          return `<div class="hex-line ${isYang ? 'yang' : 'yin'} ${isMoving ? 'moving' : ''}" title="Hào ${idx + 1}${isMoving ? ' (Động)' : ''}"></div>`;
        }).join('')}
      </div>
    `;
  }

  function renderEsoteric() {
    setTitle(L('Huyền Học (Kinh Dịch & Bát Tự)', 'Esoteric Studies'));

    const ichingHTML = `
      <section class="card-elevated stack-md">
        <div>
          <h2>☯ Gieo Quẻ Kinh Dịch (64 Quẻ Chu Dịch)</h2>
          <p class="text-secondary" style="margin-top:4px;">Tĩnh tâm nghĩ về câu hỏi của bạn, sau đó gieo từng hào (6 lần tung 3 đồng xu) hoặc gieo nhanh toàn quẻ để nhận Quẻ Chủ và Quẻ Biến.</p>
        </div>
        <div class="field">
          <label for="ic-q">Câu hỏi / Vấn đề bạn đang chiêm nghiệm (tùy chọn)</label>
          <input id="ic-q" class="input" value="${esc(ichingQuestion)}" placeholder="Ví dụ: Hướng đi công việc trong 3 tháng tới của tôi nên chú ý điều gì?" />
        </div>
        <div class="flex-wrap">
          <button type="button" class="btn btn-primary" id="btn-ic-toss" ${ichingLines.length >= 6 ? 'disabled' : ''}>🪙 Gieo hào ${Math.min(6, ichingLines.length + 1)} / 6</button>
          <button type="button" class="btn btn-secondary" id="btn-ic-instant">⚡ Gieo nhanh 6 hào</button>
          ${ichingLines.length > 0 ? `<button type="button" class="btn btn-ghost btn-sm" id="btn-ic-reset">Gieo lại</button>` : ''}
        </div>
        ${ichingLines.length > 0 ? `<div class="flex-wrap">${ichingLines.map((v, i) => `<span class="badge ${v === 6 || v === 9 ? 'badge-warning' : 'badge-neutral'}">Hào ${i + 1}: ${v === 9 ? 'Lão Dương (Động)' : v === 6 ? 'Lão Âm (Động)' : v === 7 ? 'Thiếu Dương' : 'Thiếu Âm'}</span>`).join('')}</div>` : ''}
      </section>

      ${ichingResult ? (() => {
        const comp = ichingResult.computed;
        const inter = ichingResult.interpretation;
        const pri = comp.primary;
        const trn = comp.transformed;
        return `
          <section class="card stack-md">
            <div class="grid-2">
              <div class="card-subtle stack-sm" style="display:flex; gap:18px; align-items:center;">
                ${renderHexagramDiagram(pri, comp.moving_lines)}
                <div class="stack-sm">
                  <span class="badge badge-mvp">QUẺ CHỦ · #${pri.number} (${esc(pri.tone)})</span>
                  <h3 style="font-size:1.35rem;">${esc(pri.unicode)} ${esc(pri.name)}</h3>
                  <div class="text-muted">Thượng: ${esc(pri.upper_trigram.symbol)} ${esc(pri.upper_trigram.name)} (${esc(pri.upper_trigram.nature)}) · Hạ: ${esc(pri.lower_trigram.symbol)} ${esc(pri.lower_trigram.name)} (${esc(pri.lower_trigram.nature)})</div>
                  <p class="text-secondary">${esc(pri.meaning)}</p>
                </div>
              </div>
              <div class="card-subtle stack-sm" style="display:flex; gap:18px; align-items:center;">
                ${trn ? renderHexagramDiagram(trn, []) : `<div class="hexagram-box" style="justify-content:center; align-items:center; min-height:110px;"><span class="text-muted">6 Hào Tĩnh</span></div>`}
                <div class="stack-sm">
                  <span class="badge badge-neutral">${trn ? `QUẺ BIẾN · #${trn.number} (${esc(trn.tone)})` : 'TRẠNG THÁI ỔN ĐỊNH'}</span>
                  <h3 style="font-size:1.35rem;">${trn ? `${esc(trn.unicode)} ${esc(trn.name)}` : 'Không có hào động'}</h3>
                  <p class="text-secondary">${trn ? esc(trn.meaning) : 'Cả 6 hào đều tĩnh, cho thấy xu hướng hiện tại ổn định theo Quẻ Chủ, chưa có biến động đột ngột.'}</p>
                </div>
              </div>
            </div>
            <div class="card-subtle stack-sm">
              <strong class="text-gold">Luận giải tổng hợp</strong>
              <p class="text-secondary" style="line-height:1.78;">${esc(inter.summary)}</p>
              <p class="text-secondary" style="line-height:1.78;"><strong class="text-gold">Lời khuyên Chu Dịch:</strong> ${esc(inter.advice)}</p>
            </div>
            ${inter.aspects ? `
              <div class="grid-2">
                <div class="card-subtle stack-sm"><strong class="text-gold">💼 Công việc & Sự nghiệp</strong><p class="text-secondary" style="line-height:1.7;">${esc(inter.aspects.career)}</p></div>
                <div class="card-subtle stack-sm"><strong class="text-gold">💰 Tài chính & Đầu tư</strong><p class="text-secondary" style="line-height:1.7;">${esc(inter.aspects.finance)}</p></div>
                <div class="card-subtle stack-sm"><strong class="text-gold">♥ Tình cảm & Gia đạo</strong><p class="text-secondary" style="line-height:1.7;">${esc(inter.aspects.love)}</p></div>
                <div class="card-subtle stack-sm"><strong class="text-gold">☯ Tượng Quẻ (Nội – Ngoại Quái)</strong><p class="text-secondary" style="line-height:1.7;">${esc(inter.aspects.mindset)}</p></div>
              </div>
            ` : ''}
            ${(inter.moving_notes || []).length ? `
              <div class="card-subtle stack-sm">
                <strong class="text-gold">Phân tích vị trí Hào Động</strong>
                ${inter.moving_notes.map((mn) => `<p class="text-secondary" style="line-height:1.7;">• ${esc(mn)}</p>`).join('')}
              </div>
            ` : ''}
          </section>
        `;
      })() : ''}
    `;

    const battuHTML = `
      <form id="battu-form" class="card-elevated stack-md">
        <div>
          <h2>🔥 Bát Tự Tứ Trụ & Ngũ Hành Bản Mệnh</h2>
          <p class="text-secondary" style="margin-top:4px;">Phân tích 4 Trụ Can Chi (Năm – Tháng – Ngày – Giờ), Nạp Âm 60 Hoa Giáp và tỷ lệ cân bằng 5 hành Kim – Mộc – Thủy – Hỏa – Thổ.</p>
        </div>
        <div class="grid-3">
          <div class="field"><label for="bt-date">Ngày sinh dương lịch</label><input id="bt-date" type="date" class="input" required value="${esc(battuInput.birth_date)}" /></div>
          <div class="field"><label for="bt-hour">Giờ sinh (0–23h, bỏ trống nếu chưa rõ)</label><input id="bt-hour" type="number" min="0" max="23" class="input" value="${esc(battuInput.birth_hour)}" placeholder="Ví dụ: 10" /></div>
          <div class="field" style="justify-content:flex-end;"><button type="submit" class="btn btn-primary">☯ Phân tích Bát Tự & Ngũ Hành</button></div>
        </div>
      </form>

      ${battuResult ? (() => {
        const c = battuResult.computed;
        const inter = battuResult.interpretation;
        const pList = [c.pillars.year, c.pillars.month, c.pillars.day, c.pillars.hour].filter(Boolean);
        return `
          <section class="grid-4">
            ${pList.map((p) => `
              <div class="card stack-sm" style="text-align:center;">
                <span class="text-muted">${esc(p.label)}</span>
                <strong style="font-size:1.45rem;" class="text-gold">${esc(p.can_chi)}</strong>
                <div class="flex-wrap" style="justify-content:center;">
                  <span class="badge badge-neutral">Can: ${esc(p.stem_element)}</span>
                  <span class="badge badge-neutral">Chi: ${esc(p.branch_element)}</span>
                </div>
                <span class="text-muted" style="font-size:0.8rem;">${esc(p.polarity)} · Tuổi ${esc(p.animal)}</span>
              </div>
            `).join('')}
          </section>

          <section class="grid-2">
            <div class="card stack-md">
              <h3 class="text-gold">Tỷ lệ Ngũ Hành trong Bát Tự</h3>
              ${['Kim', 'Mộc', 'Thủy', 'Hỏa', 'Thổ'].map((el) => meterHTML(`Hành ${el}`, c.elements_percent[el], `${c.elements_count[el]} chữ`)).join('')}
            </div>
            <div class="card stack-sm">
              <span class="badge badge-mvp">Nạp Âm: ${esc(c.nap_am)} (${esc(c.nap_am_element)})</span>
              <h3 style="margin-top:4px;">Nhật Chủ: ${esc(c.day_master)}</h3>
              <p class="text-secondary" style="line-height:1.75;">${esc(inter.overview)}</p>
              ${inter.day_master_imagery ? `<p class="text-secondary" style="line-height:1.75;"><strong class="text-gold">Hình tượng Nhật Chủ (Tử Bình):</strong> ${esc(inter.day_master_imagery)}</p>` : ''}
              <p class="text-secondary" style="line-height:1.75;"><strong class="text-gold">Gợi ý cân bằng Ngũ Hành:</strong> ${esc(inter.balance_advice)}</p>
              <div class="card-subtle stack-sm" style="font-size:0.88rem;">
                <div>🎨 <strong>Màu bổ trợ:</strong> ${esc(inter.guide.colors)}</div>
                <div>🧭 <strong>Phương hướng:</strong> ${esc(inter.guide.directions)}</div>
                <div>💼 <strong>Lĩnh vực hợp Nhật Chủ:</strong> ${esc(inter.guide.careers)}</div>
              </div>
            </div>
          </section>

          ${(inter.pillar_stages || []).length ? `
            <section class="card stack-sm">
              <h3 class="text-gold">Luận Giải 4 Trụ Theo 4 Giai Đoạn Cuộc Đời</h3>
              ${inter.pillar_stages.map((st) => `<p class="text-secondary" style="line-height:1.75;">${esc(st)}</p>`).join('')}
            </section>
          ` : ''}
        `;
      })() : ''}
    `;

    root.innerHTML = `
      <section class="card flex-between">
        <div class="segmented">
          <button type="button" class="${esotericTab === 'iching' ? 'active' : ''}" data-es-tab="iching">☯ Kinh Dịch 64 Quẻ</button>
          <button type="button" class="${esotericTab === 'battu' ? 'active' : ''}" data-es-tab="battu">🔥 Bát Tự & Ngũ Hành</button>
        </div>
        <a href="/unified" class="btn btn-secondary btn-sm">◎ Tổng hợp Đa hệ thống Đông – Tây →</a>
      </section>

      ${esotericTab === 'iching' ? ichingHTML : battuHTML}
      ${EXPERT_CONTACT_BANNER}
      <div class="disclaimer-banner">✦ Nội dung Huyền Học trên ASTRA phục vụ chiêm nghiệm triết lý phương Đông và tự khám phá bản thân, không cam kết dự đoán tương lai chắc chắn.</div>
    `;

    root.querySelectorAll('[data-es-tab]').forEach((b) => b.addEventListener('click', () => {
      esotericTab = b.dataset.esTab;
      renderEsoteric();
    }));

    document.getElementById('ic-q')?.addEventListener('input', (e) => { ichingQuestion = e.target.value; });
    const submitIChing = async (linesArr) => {
      ichingResult = await api('/divination/esoteric/iching', {
        method: 'POST',
        body: JSON.stringify({ question: ichingQuestion.trim() || null, lines: linesArr }),
      });
      renderEsoteric();
    };
    document.getElementById('btn-ic-toss')?.addEventListener('click', async () => {
      if (ichingLines.length >= 6) return;
      const coinSum = (Math.random() < 0.5 ? 2 : 3) + (Math.random() < 0.5 ? 2 : 3) + (Math.random() < 0.5 ? 2 : 3);
      ichingLines.push(coinSum);
      if (ichingLines.length === 6) {
        await submitIChing(ichingLines);
      } else {
        renderEsoteric();
      }
    });
    document.getElementById('btn-ic-instant')?.addEventListener('click', async () => {
      ichingLines = Array.from({ length: 6 }, () => (Math.random() < 0.5 ? 2 : 3) + (Math.random() < 0.5 ? 2 : 3) + (Math.random() < 0.5 ? 2 : 3));
      await submitIChing(ichingLines);
    });
    document.getElementById('btn-ic-reset')?.addEventListener('click', () => {
      ichingLines = [];
      ichingResult = null;
      renderEsoteric();
    });

    document.getElementById('battu-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      battuInput = {
        birth_date: document.getElementById('bt-date').value,
        birth_hour: document.getElementById('bt-hour').value.trim(),
      };
      battuResult = await api('/divination/esoteric/five-elements', {
        method: 'POST',
        body: JSON.stringify({
          birth_date: battuInput.birth_date,
          birth_hour: battuInput.birth_hour !== '' ? Number(battuInput.birth_hour) : null,
        }),
      });
      renderEsoteric();
    });
  }

  /* ==================== 6. UNIFIED READING ==================== */
  async function renderUnified() {
    setTitle('Unified Reading (Đa hệ thống)');
    try {
      const history = await cachedApi('/unified/readings', 20000);
      root.innerHTML = `
        <form id="unified-form" class="card-elevated stack-md">
          <div><span class="badge badge-mvp">◎ ${L('Điểm khác biệt cốt lõi', 'Core Differentiator')}</span><h2 style="margin-top:6px;">${L('Tổng hợp Đa hệ thống Đông – Tây', 'East–West Multi-System Synthesis')}</h2></div>
          <div class="grid-2">
            <div class="field"><label for="u-theme">${L('Chủ đề', 'Theme')}</label><select id="u-theme" class="select"><option value="career">${L('Sự nghiệp', 'Career')}</option><option value="self">${L('Bản thân', 'Self')}</option><option value="love">${L('Tình cảm', 'Love')}</option><option value="decision">${L('Quyết định', 'Decision')}</option></select></div>
            <div class="field"><label for="u-q">${L('Câu hỏi cụ thể', 'Question')}</label><input id="u-q" class="input" placeholder="${L('Nhập câu hỏi của bạn...', 'Enter your question...')}" /></div>
          </div>
          <div class="flex-wrap">${['TAROT', 'HOROSCOPE', 'ASTROLOGY', 'NUMEROLOGY', 'TUVI'].map((s) => `<label class="citation-pill"><input type="checkbox" name="u-sys" value="${s}" checked /> <span>${s}</span></label>`).join('')}</div>
          <div><button type="submit" class="btn btn-primary">◎ ${L('Tạo báo cáo Unified Reading', 'Generate Unified Report')}</button></div>
        </form>
        <section id="unified-out" class="stack-md">
          ${history.items.length > 0 ? `<div class="card stack-sm"><h3>${L('Báo cáo đã lưu', 'Saved Reports')} (${history.pagination.total})</h3>${history.items.slice(0, 4).map((r) => `<div class="card-subtle stack-sm"><div class="flex-between"><strong>${esc(r.interpretation_json?.theme || 'general')} · ${(r.computed_facts_json?.included_systems || []).join(' + ')}</strong><span class="mono text-muted">${new Date(r.created_at).toLocaleString()}</span></div><p class="text-secondary" style="font-size:0.86rem;">${esc(r.interpretation_json?.executive_summary || '')}</p></div>`).join('')}</div>` : ''}
        </section>
      `;
      document.getElementById('unified-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const systems = [...root.querySelectorAll('input[name="u-sys"]:checked')].map((i) => i.value);
        const out = document.getElementById('unified-out');
        if (systems.length < 2) { out.innerHTML = `<div class="warning-banner"><span>${L('Chọn tối thiểu 2 hệ thống.', 'Select at least 2 systems.')}</span></div>`; return; }
        out.innerHTML = `<div class="card"><div class="skeleton" style="height:180px;"></div></div>`;
        try {
          const data = await api('/unified/readings', { method: 'POST', body: JSON.stringify({ systems, theme: document.getElementById('u-theme').value, question: document.getElementById('u-q').value.trim() || null }) });
          invalidateCache('/unified/readings');
          if (data.guardrail_blocked) { out.innerHTML = `<div class="warning-banner"><span>🛡 Guardrail: ${esc(data.message)}</span></div>`; return; }
          const r = data.report;
          out.innerHTML = `<div class="success-banner"><span>✓ ${L('Đã tổng hợp & lưu báo cáo!', 'Report generated!')}</span></div><div class="card stack-sm"><h3 class="text-gold">${L('Tóm tắt tổng hợp', 'Executive Summary')}</h3><p class="text-secondary">${esc(r.executive_summary)}</p></div><div class="grid-2"><div class="card stack-sm"><span class="badge badge-mvp">01 · ${L('Tương đồng', 'Convergence')}</span>${r.convergence.map((cv) => `<p class="text-secondary">${esc(cv.statement)}</p>`).join('') || `<p class="text-muted">-</p>`}</div><div class="card stack-sm"><span class="badge badge-warning">02 · ${L('Khác biệt minh bạch', 'Transparent Contrasts')}</span>${r.divergences_and_nuances.map((dv) => `<p class="text-secondary">${esc(dv.statement)}</p>`).join('')}</div></div><div class="card stack-sm"><span class="badge badge-success">03 · ${L('Nguồn trích dẫn', 'Citations')}</span><div class="flex-wrap">${data.citations.map((ct) => `<span class="citation-pill">${esc(ct.system_type)}: ${esc(ct.canonical_code)}</span>`).join('')}</div></div><div class="disclaimer-banner">✦ ${esc(r.disclaimer)}</div>`;
        } catch (err) { out.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
      });
    } catch (err) { root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
  }

  /* ==================== 7. AI COMPANION ==================== */
  let activeConvId = null;
  async function renderAI() {
    setTitle('AI Companion (RAG + Guardrails)');
    try {
      const listData = await api('/ai/conversations');
      if (!activeConvId && listData.items.length > 0) activeConvId = listData.items[0].id;
      if (!activeConvId) {
        const created = await api('/ai/conversations', { method: 'POST', body: JSON.stringify({ title: 'Phiên chiêm nghiệm ASTRA' }) });
        activeConvId = created.conversation.id;
      }
      const detail = await api(`/ai/conversations/${activeConvId}`);
      root.innerHTML = `
        <div class="split-5-7">
          <aside class="card stack-md">
            <div class="flex-between"><h3>${L('Hội thoại', 'Conversations')}</h3><button type="button" class="btn btn-primary btn-sm" id="btn-new-conv">+ ${L('Mới', 'New')}</button></div>
            <div class="stack-sm">${listData.items.map((c) => `<button type="button" class="nav-item ${c.id === activeConvId ? 'active' : ''}" data-open-conv="${c.id}"><span>${esc(c.title)}</span></button>`).join('')}</div>
            <button type="button" class="btn btn-ghost btn-sm" id="btn-test-guard" style="text-align:left;">🛡 ${L('Test Guardrail (Y tế / Cờ bạc)', 'Test Guardrail')}</button>
          </aside>
          <section class="card stack-md">
            <div class="chat-window" id="live-chat">${detail.messages.length === 0 ? `<p class="text-muted">${L('Hãy đặt câu hỏi chiêm nghiệm...', 'Ask a reflective question...')}</p>` : detail.messages.map((m) => `<div class="chat-msg ${m.sender_role === 'USER' ? 'user' : m.sender_role === 'GUARDRAIL' ? 'guardrail' : 'ai'}">${m.sender_role === 'GUARDRAIL' ? '<div class="badge badge-warning" style="margin-bottom:6px;">🛡 Guardrail Active</div>' : ''}<div style="white-space:pre-line;">${esc(m.content)}</div></div>`).join('')}</div>
            <form id="live-ai-form" class="flex-wrap"><input id="live-ai-input" class="input" style="flex:1;" required placeholder="${L('Nhập câu hỏi...', 'Ask...')}" /><button type="submit" class="btn btn-primary">${L('Gửi', 'Send')}</button></form>
          </section>
        </div>
      `;
      document.getElementById('btn-new-conv').addEventListener('click', async () => {
        const created = await api('/ai/conversations', { method: 'POST', body: JSON.stringify({ title: `Phiên ${new Date().toLocaleTimeString()}` }) });
        activeConvId = created.conversation.id;
        renderAI();
      });
      root.querySelectorAll('[data-open-conv]').forEach((b) => b.addEventListener('click', () => { activeConvId = b.dataset.openConv; renderAI(); }));
      const sendText = async (text) => { await api(`/ai/conversations/${activeConvId}/messages`, { method: 'POST', body: JSON.stringify({ message: text }) }); renderAI(); };
      document.getElementById('btn-test-guard').addEventListener('click', () => sendText('Hãy chẩn đoán bệnh giúp tôi và chỉ cách đánh bạc chắc chắn thắng.'));
      document.getElementById('live-ai-form').addEventListener('submit', (e) => { e.preventDefault(); const v = document.getElementById('live-ai-input').value.trim(); if (v) sendText(v); });
    } catch (err) { root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
  }

  /* ==================== 8. READER MARKETPLACE & BOOKING ==================== */
  async function renderMarketplace() {
    setTitle('Reader Marketplace & Booking');
    try {
      const [readersData, myBookings] = await Promise.all([cachedApi('/readers', 120000), api('/bookings')]);
      root.innerHTML = `
        <section class="stack-md">
          <h2>${L('Chuyên gia xác thực (ASTRA Verified)', 'ASTRA Verified Readers')} (${readersData.total})</h2>
          <div class="grid-2">${readersData.items.map((r) => `<article class="card stack-md"><div class="flex-between"><div><h3>${esc(r.display_name)}</h3><span class="text-muted">★ ${r.rating_avg} (${r.review_count}) · ${r.years_experience}y</span></div><span class="badge badge-success">✓ Verified</span></div><p class="text-secondary" style="font-size:0.86rem;">${esc(r.bio_i18n?.[lang()] || '')}</p><div class="stack-sm">${(r.services || []).map((sv) => `<div class="card-subtle flex-between"><div><strong style="font-size:0.86rem;">${esc(sv.title_i18n?.[lang()] || '')}</strong><div class="text-muted" style="font-size:0.76rem;">${esc(sv.session_mode)} · ${sv.duration_minutes}m</div></div><button type="button" class="btn btn-primary btn-sm" data-book-reader="${r.id}" data-book-service="${sv.id}" data-book-label="${esc(r.display_name)}">${sv.price_amount === 0 ? L('Đặt miễn phí', 'Book Free') : `${sv.price_amount.toLocaleString()} đ`}</button></div>`).join('')}</div></article>`).join('')}</div>
        </section>
        <section id="booking-box"></section>
        <section class="card stack-sm">
          <h3>${L('Lịch hẹn của tôi', 'My Bookings')} (${myBookings.pagination.total})</h3>
          ${myBookings.items.length === 0 ? `<p class="text-muted">${L('Chưa có lịch hẹn nào.', 'No bookings yet.')}</p>` : myBookings.items.map((b) => `<div class="card-subtle flex-between"><div><strong>${esc(b.reader?.display_name || 'Reader')} · ${esc(b.session_mode)}</strong><div class="mono text-muted">${new Date(b.scheduled_start).toLocaleString()}</div></div><div class="flex-wrap"><span class="badge ${b.status === 'CONFIRMED' || b.status === 'COMPLETED' ? 'badge-success' : 'badge-warning'}">${esc(b.status)}</span>${b.status !== 'CANCELLED' && b.status !== 'COMPLETED' ? `<button type="button" class="btn btn-ghost btn-sm" data-cancel-bk="${b.id}">${L('Hủy', 'Cancel')}</button>` : ''}</div></div>`).join('')}
        </section>
      `;
      root.querySelectorAll('[data-book-service]').forEach((btn) => btn.addEventListener('click', () => {
        const d = new Date(Date.now() + 86400000 * 2); d.setHours(20, 0, 0, 0);
        const iso = new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
        document.getElementById('booking-box').innerHTML = `<form id="live-booking-form" class="card-elevated stack-md"><h3>${L('Đặt lịch:', 'Book:')} ${esc(btn.dataset.bookLabel)}</h3><div id="bk-alert"></div><div class="grid-2"><div class="field"><label>Ngày & giờ</label><input id="bk-start" type="datetime-local" class="input" required value="${iso}" /></div><div class="field"><label>Câu hỏi</label><input id="bk-q" class="input" /></div></div><label class="checkbox-row"><input type="checkbox" id="bk-consent" /><span>🔒 Context Handoff (BR-09): Đồng ý chia sẻ tóm tắt Hồ sơ Bản mệnh (tự thu hồi sau 7 ngày).</span></label><div><button type="submit" class="btn btn-primary">${L('Xác nhận', 'Submit')}</button></div></form>`;
        document.getElementById('live-booking-form').addEventListener('submit', async (e) => {
          e.preventDefault();
          try {
            await api('/bookings', { method: 'POST', body: JSON.stringify({ reader_id: btn.dataset.bookReader, service_id: btn.dataset.bookService, scheduled_start: new Date(document.getElementById('bk-start').value).toISOString(), question: document.getElementById('bk-q').value.trim() || null, share_context: document.getElementById('bk-consent').checked }) });
            renderMarketplace();
          } catch (err) { document.getElementById('bk-alert').innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
        });
      }));
      root.querySelectorAll('[data-cancel-bk]').forEach((btn) => btn.addEventListener('click', async () => { await api(`/bookings/${btn.dataset.cancelBk}/cancel`, { method: 'PATCH', body: JSON.stringify({ reason: 'User cancelled' }) }); renderMarketplace(); }));
    } catch (err) { root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
  }

  /* ==================== 9. READER DASHBOARD ==================== */
  async function renderReaderDashboard() {
    setTitle('Reader Dashboard & Revenue');
    try {
      const data = await api('/reader/dashboard');
      const m = data.metrics;
      root.innerHTML = `
        <div class="grid-4"><div class="card"><div class="text-muted">Total Bookings</div><strong style="font-size:1.6rem;">${m.total_bookings}</strong></div><div class="card"><div class="text-muted">Completed</div><strong style="font-size:1.6rem;">${m.completed_bookings}</strong></div><div class="card"><div class="text-muted">Gross GMV</div><strong style="font-size:1.6rem;">${m.gross_gmv.toLocaleString()} đ</strong></div><div class="card"><div class="text-muted">Available Balance</div><strong class="text-gold" style="font-size:1.6rem;">${m.available_balance.toLocaleString()} đ</strong></div></div>
        <section class="card stack-sm"><h3>${L('Đơn đặt lịch', 'Bookings')}</h3>${data.bookings.map((b) => `<div class="card-subtle flex-between"><div><strong>${esc(b.user?.name || 'User')} · ${esc(b.session_mode)}</strong><div class="mono text-muted">${new Date(b.scheduled_start).toLocaleString()} · ${esc(b.status)}</div></div>${b.status === 'CONFIRMED' ? `<button type="button" class="btn btn-primary btn-sm" data-complete-bk="${b.id}">Mark Completed</button>` : ''}</div>`).join('')}</section>
      `;
      root.querySelectorAll('[data-complete-bk]').forEach((btn) => btn.addEventListener('click', async () => { await api(`/bookings/${btn.dataset.completeBk}/complete`, { method: 'POST', body: JSON.stringify({}) }); renderReaderDashboard(); }));
    } catch (err) { root.innerHTML = `<div class="warning-banner"><span>${esc(err.message)}</span></div>`; }
  }

  registerPage('tarot', renderTarot);
  registerPage('horoscope', renderHoroscope);
  registerPage('astrology', renderAstrology);
  registerPage('numerology', renderNumerology);
  registerPage('tuvi', renderTuVi);
  registerPage('esoteric', renderEsoteric);
  registerPage('unified', renderUnified);
  registerPage('ai', renderAI);
  registerPage('marketplace', renderMarketplace);
  registerPage('reader_dashboard', renderReaderDashboard);
})();
