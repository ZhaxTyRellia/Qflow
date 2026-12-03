window.Qflow = (function () {
  const basePath = (window.QFLOW_BASE_PATH || '').replace(/\/+$/, '');

  function url(path) {
    const clean = '/' + String(path || '').replace(/^\/+/, '');
    return basePath + clean;
  }

  async function api(path, options = {}) {
    const opts = {
      credentials: 'same-origin',
      headers: { ...(options.headers || {}) },
      ...options,
    };

    if (opts.body && !(opts.body instanceof FormData) && typeof opts.body === 'object') {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(opts.body);
    }

    const res = await fetch(url(path), opts);
    let data = {};
    try {
      data = await res.json();
    } catch (_) {
      data = { ok: false, message: 'Terjadi kendala saat memproses permintaan.' };
    }

    if (res.status === 403 && data.activated === false) {
      window.location.href = url('/activate');
      throw new Error(data.message || 'Belum teraktivasi');
    }
    if (res.status === 401 && path !== '/api/login') {
      const suffix = data.session_revoked ? '?reason=switched' : '';
      window.location.href = url('/login' + suffix);
      throw new Error(data.message || 'Sesi berakhir');
    }
    if (!res.ok || data.ok === false) {
      const err = new Error(data.message || 'Permintaan gagal diproses.');
      err.status = res.status;
      err.payload = data;
      throw err;
    }
    return data;
  }

  function toast(type, title, message) {
    let container = document.getElementById('qf-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'qf-toast-container';
      document.body.appendChild(container);
    }

    const el = document.createElement('div');
    el.className = 'qf-toast ' + (type || 'info');
    el.innerHTML =
      '<div>' +
        '<div class="qf-toast-title">' + esc(title) + '</div>' +
        '<div>' + esc(message) + '</div>' +
      '</div>';

    container.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => {
      el.classList.remove('show');
      setTimeout(() => el.remove(), 340);
    }, 3600);
  }

  function dialogIconSvg(variant) {
    if (variant === 'danger') {
      return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
    }
    if (variant === 'warning') {
      return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
    }
    if (variant === 'success') {
      return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
    }
    return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>';
  }

  function showDialog(opts, isConfirm) {
    const cfg = typeof opts === 'string' ? { message: opts } : (opts || {});
    const variant = cfg.variant || (isConfirm ? 'warning' : 'info');
    const title = cfg.title || (isConfirm ? 'Konfirmasi Tindakan' : 'Informasi');
    const message = cfg.message || '';
    const confirmText = cfg.confirmText || (isConfirm ? 'Ya, Lanjutkan' : 'Mengerti');
    const cancelText = cfg.cancelText || 'Batal';
    const btnClass = variant === 'danger'
      ? 'qf-btn-danger'
      : (variant === 'warning' ? 'qf-btn-warning' : (variant === 'success' ? 'qf-btn-success' : 'qf-btn-primary'));

    return new Promise((resolve) => {
      const backdrop = document.createElement('div');
      backdrop.className = 'qf-modal-backdrop qf-dialog-backdrop';
      backdrop.setAttribute('role', 'dialog');
      backdrop.setAttribute('aria-modal', 'true');

      backdrop.innerHTML =
        '<div class="qf-modal qf-dialog">' +
          '<div class="qf-dialog-icon ' + esc(variant) + '">' + dialogIconSvg(variant) + '</div>' +
          '<h3 class="qf-dialog-title">' + esc(title) + '</h3>' +
          '<p class="qf-dialog-message">' + esc(message) + '</p>' +
          '<div class="qf-dialog-actions' + (isConfirm ? '' : ' single') + '">' +
            (isConfirm ? '<button type="button" class="qf-btn qf-btn-ghost" data-qf-act="cancel">' + esc(cancelText) + '</button>' : '') +
            '<button type="button" class="qf-btn ' + btnClass + '" data-qf-act="ok">' + esc(confirmText) + '</button>' +
          '</div>' +
        '</div>';

      document.body.appendChild(backdrop);
      requestAnimationFrame(() => backdrop.classList.add('open'));

      const okBtn = backdrop.querySelector('[data-qf-act="ok"]');
      const cancelBtn = backdrop.querySelector('[data-qf-act="cancel"]');
      if (okBtn) okBtn.focus();

      let closed = false;
      function close(result) {
        if (closed) return;
        closed = true;
        document.removeEventListener('keydown', onKey);
        backdrop.classList.remove('open');
        setTimeout(() => {
          backdrop.remove();
          resolve(result);
        }, 240);
      }

      function onKey(e) {
        if (e.key === 'Escape') {
          close(isConfirm ? false : undefined);
        }
      }

      document.addEventListener('keydown', onKey);
      if (okBtn) okBtn.addEventListener('click', () => close(isConfirm ? true : undefined));
      if (cancelBtn) cancelBtn.addEventListener('click', () => close(false));
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) close(isConfirm ? false : undefined);
      });
    });
  }

  function confirm(options) {
    return showDialog(options, true);
  }

  function alert(options) {
    return showDialog(options, false);
  }

  function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[c]));
  }

  function formatBytes(bytes) {
    const n = Number(bytes || 0);
    if (n < 1024) return n + ' B';
    if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
    return (n / 1048576).toFixed(2) + ' MB';
  }

  function startClock(timeElId, dateElId) {
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function tick() {
      const now = new Date();
      const hh = String(now.getHours()).padStart(2, '0');
      const mm = String(now.getMinutes()).padStart(2, '0');
      const ss = String(now.getSeconds()).padStart(2, '0');
      const tEl = document.getElementById(timeElId);
      const dEl = document.getElementById(dateElId);
      if (tEl) tEl.textContent = `${hh}:${mm}:${ss}`;
      if (dEl) dEl.textContent = `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
    }
    tick();
    return setInterval(tick, 1000);
  }

  async function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      await navigator.clipboard.writeText(text);
      return true;
    }
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    const ok = document.execCommand('copy');
    document.body.removeChild(ta);
    return ok;
  }

  function initPreloader() {
    let pre = document.getElementById('qf-preloader');
    if (!pre && document.body) {
      pre = document.createElement('div');
      pre.id = 'qf-preloader';
      pre.setAttribute('aria-hidden', 'true');
      pre.innerHTML =
        '<div class="qf-pre-aurora"></div>' +
        '<div class="qf-pre-content">' +
          '<div class="qf-pre-stage">' +
            '<div class="qf-pre-pulse"></div>' +
            '<div class="qf-pre-ring-outer"></div>' +
            '<div class="qf-pre-ring-mid"></div>' +
            '<div class="qf-pre-emblem"><img src="' + url('/assets/brand/qflow.png') + '" alt="Qflow"></div>' +
          '</div>' +
          '<div class="qf-pre-brand">Qflow</div>' +
          '<div class="qf-pre-status">' +
            '<span id="qfPreText">Memuat Sistem Antrian</span>' +
            '<span class="mono qf-pre-pct" id="qfPrePct">0%</span>' +
          '</div>' +
          '<div class="qf-pre-track"><div class="qf-pre-bar" id="qfPreBar"></div></div>' +
        '</div>';
      document.body.insertBefore(pre, document.body.firstChild);
    }
    if (!pre) return;

    const pctEl = document.getElementById('qfPrePct');
    const barEl = document.getElementById('qfPreBar');
    const txtEl = document.getElementById('qfPreText');
    let pct = 12;
    let finished = false;
    const startAt = Date.now();

    function renderPct(v) {
      if (pctEl) pctEl.textContent = v + '%';
      if (barEl) barEl.style.width = v + '%';
    }
    renderPct(pct);

    const timer = setInterval(() => {
      if (finished) return;
      const ready = document.readyState === 'complete';
      const elapsed = Date.now() - startAt;
      if ((ready && elapsed >= 380) || elapsed >= 900) {
        finished = true;
        clearInterval(timer);
        renderPct(100);
        if (txtEl) txtEl.textContent = 'Siap Digunakan';
        setTimeout(() => {
          pre.classList.add('hide');
          setTimeout(() => pre.remove(), 550);
        }, 220);
        return;
      }
      pct = Math.min(92, pct + Math.floor(Math.random() * 16) + 9);
      renderPct(pct);
    }, 65);
  }

  function applyTheme(theme, btnId) {
    const t = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
    try { localStorage.setItem('qflow_theme', t); } catch (_) {}
    const btn = btnId ? document.getElementById(btnId) : document.querySelector('.qf-theme-btn');
    if (btn) {
      const nextIsDark = t === 'light';
      const iconName = nextIsDark ? 'moon' : 'sun';
      const labelText = nextIsDark ? 'Mode Gelap' : 'Mode Terang';
      btn.setAttribute('aria-pressed', t === 'dark' ? 'true' : 'false');
      btn.setAttribute('title', nextIsDark ? 'Ubah ke Mode Gelap' : 'Ubah ke Mode Terang');
      btn.innerHTML = '<i data-lucide="' + iconName + '"></i><span class="qf-theme-label">' + labelText + '</span>';
      if (window.lucide) lucide.createIcons();
    }
    return t;
  }

  function initTheme(btnId) {
    let saved = 'light';
    try { saved = localStorage.getItem('qflow_theme') || 'light'; } catch (_) { saved = 'light'; }
    applyTheme(saved, btnId);
    const btn = btnId ? document.getElementById(btnId) : document.querySelector('.qf-theme-btn');
    if (btn && !btn.dataset.themeBound) {
      btn.dataset.themeBound = '1';
      btn.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark', btnId);
      });
    }
  }

  let clockModalRaf = 0;
  let clockModalOpen = false;
  let clockModalEscBound = false;

  function buildAnalogMarksSvg() {
    let ticks = '';
    for (let i = 0; i < 60; i++) {
      const ang = i * 6;
      const major = i % 5 === 0;
      const y1 = major ? 16 : 20;
      const y2 = 28;
      const cls = major ? 'qf-clk-tick-major' : 'qf-clk-tick-minor';
      ticks += '<line x1="130" y1="' + y1 + '" x2="130" y2="' + y2 + '" class="' + cls + '" transform="rotate(' + ang + ' 130 130)"/>';
    }
    return (
      '<svg class="qf-clk-analog-svg" viewBox="0 0 260 260" aria-hidden="true">' +
        '<circle cx="130" cy="130" r="120" class="qf-clk-dial-orbit"/>' +
        '<circle cx="130" cy="130" r="112" class="qf-clk-dial-face"/>' +
        ticks +
        '<text x="130" y="47" class="qf-clk-num">12</text>' +
        '<text x="214" y="135" class="qf-clk-num">3</text>' +
        '<text x="130" y="222" class="qf-clk-num">6</text>' +
        '<text x="46" y="135" class="qf-clk-num">9</text>' +
        '<g id="qfClkHandH"><line x1="130" y1="138" x2="130" y2="74" class="qf-clk-hand-h"/></g>' +
        '<g id="qfClkHandM"><line x1="130" y1="142" x2="130" y2="50" class="qf-clk-hand-m"/></g>' +
        '<g id="qfClkHandS"><line x1="130" y1="152" x2="130" y2="38" class="qf-clk-hand-s"/><circle cx="130" cy="152" r="3" class="qf-clk-hand-s-tail"/></g>' +
        '<circle cx="130" cy="130" r="6" class="qf-clk-pin-outer"/>' +
        '<circle cx="130" cy="130" r="2.5" class="qf-clk-pin-inner"/>' +
      '</svg>'
    );
  }

  function ensureClockModal() {
    let backdrop = document.getElementById('qf-clock-backdrop');
    if (backdrop) return backdrop;

    backdrop = document.createElement('div');
    backdrop.id = 'qf-clock-backdrop';
    backdrop.className = 'qf-clock-backdrop';
    backdrop.setAttribute('aria-hidden', 'true');
    backdrop.innerHTML =
      '<div class="qf-clock-modal" role="dialog" aria-modal="true" aria-labelledby="qfClkGreeting">' +
        '<div class="qf-clk-bg" aria-hidden="true">' +
          '<span class="qf-clk-orb a"></span>' +
          '<span class="qf-clk-orb b"></span>' +
          '<span class="qf-clk-orb c"></span>' +
          '<div class="qf-clk-particles">' +
            '<span></span><span></span><span></span><span></span><span></span><span></span>' +
          '</div>' +
        '</div>' +
        '<div class="qf-clk-inner">' +
          '<div class="qf-clk-head">' +
            '<div>' +
              '<div class="qf-clk-greeting" id="qfClkGreeting">Selamat Pagi</div>' +
              '<div class="qf-clk-sub" id="qfClkSub">Waktu Setempat</div>' +
            '</div>' +
            '<div class="qf-clk-head-actions">' +
              '<div class="qf-clk-switch" role="tablist">' +
                '<button type="button" class="qf-clk-mode-btn" data-clk-mode="digital">Digital</button>' +
                '<button type="button" class="qf-clk-mode-btn" data-clk-mode="analog">Analog</button>' +
              '</div>' +
              '<button type="button" class="qf-clk-close" id="qfClkCloseBtn" title="Tutup">' +
                '<i data-lucide="x"></i>' +
              '</button>' +
            '</div>' +
          '</div>' +
          '<div class="qf-clk-stage">' +
            '<div class="qf-clk-panel" id="qfClkDigitalPanel">' +
              '<div class="qf-clk-ring-wrap">' +
                '<svg class="qf-clk-ring-svg" viewBox="0 0 240 240" aria-hidden="true">' +
                  '<circle cx="120" cy="120" r="108" class="qf-clk-ring-halo"/>' +
                  '<circle cx="120" cy="120" r="98" class="qf-clk-ring-track"/>' +
                  '<circle cx="120" cy="120" r="98" class="qf-clk-ring-prog" id="qfClkRingProg" transform="rotate(-90 120 120)"/>' +
                '</svg>' +
                '<div class="qf-clk-digital-core">' +
                  '<div class="qf-clk-hm-row">' +
                    '<span class="mono qf-clk-hm" id="qfClkDigHM">00:00</span>' +
                    '<span class="mono qf-clk-sec" id="qfClkDigSec">00</span>' +
                  '</div>' +
                  '<div class="qf-clk-date" id="qfClkDigDate">-</div>' +
                '</div>' +
              '</div>' +
            '</div>' +
            '<div class="qf-clk-panel" id="qfClkAnalogPanel">' +
              '<div class="qf-clk-analog-wrap">' +
                buildAnalogMarksSvg() +
                '<div class="qf-clk-analog-readout">' +
                  '<span class="mono qf-clk-analog-time" id="qfClkAnaTime">00:00:00</span>' +
                  '<span class="qf-clk-analog-date" id="qfClkAnaDate">-</span>' +
                '</div>' +
              '</div>' +
            '</div>' +
          '</div>' +
          '<div class="qf-clk-foot">' +
            '<span class="qf-clk-live-badge"><span class="qf-clock-dot"></span><span id="qfClkNote">Waktu berjalan langsung</span></span>' +
          '</div>' +
        '</div>' +
      '</div>';

    document.body.appendChild(backdrop);
    if (window.lucide) lucide.createIcons();

    backdrop.querySelectorAll('.qf-clk-mode-btn').forEach((btn) => {
      btn.addEventListener('click', () => setClockMode(btn.getAttribute('data-clk-mode')));
    });

    document.getElementById('qfClkCloseBtn').addEventListener('click', () => closeClockModal());
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) closeClockModal();
    });

    if (!clockModalEscBound) {
      clockModalEscBound = true;
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && clockModalOpen) closeClockModal();
      });
    }

    return backdrop;
  }

  function setClockMode(mode) {
    const m = mode === 'analog' ? 'analog' : 'digital';
    try { localStorage.setItem('qflow_clock_mode', m); } catch (_) {}
    document.querySelectorAll('.qf-clk-mode-btn').forEach((b) => {
      b.classList.toggle('active', b.getAttribute('data-clk-mode') === m);
    });
    const dig = document.getElementById('qfClkDigitalPanel');
    const ana = document.getElementById('qfClkAnalogPanel');
    if (dig) dig.classList.toggle('active', m === 'digital');
    if (ana) ana.classList.toggle('active', m === 'analog');
  }

  function tickClockModal() {
    if (!clockModalOpen) return;
    const now = new Date();
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const h = now.getHours();
    const m = now.getMinutes();
    const s = now.getSeconds();
    const ms = now.getMilliseconds();

    let greet = 'Selamat Malam';
    if (h >= 4 && h < 11) greet = 'Selamat Pagi';
    else if (h >= 11 && h < 15) greet = 'Selamat Siang';
    else if (h >= 15 && h < 18) greet = 'Selamat Sore';

    const gEl = document.getElementById('qfClkGreeting');
    if (gEl && gEl.textContent !== greet) gEl.textContent = greet;

    const hh = String(h).padStart(2, '0');
    const mm = String(m).padStart(2, '0');
    const ss = String(s).padStart(2, '0');
    const dateStr = days[now.getDay()] + ', ' + now.getDate() + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();

    const digHM = document.getElementById('qfClkDigHM');
    const digSec = document.getElementById('qfClkDigSec');
    const digDate = document.getElementById('qfClkDigDate');
    const anaTime = document.getElementById('qfClkAnaTime');
    const anaDate = document.getElementById('qfClkAnaDate');

    if (digHM) digHM.textContent = hh + ':' + mm;
    if (digSec) digSec.textContent = ss;
    if (digDate) digDate.textContent = dateStr;
    if (anaTime) anaTime.textContent = hh + ':' + mm + ':' + ss;
    if (anaDate) anaDate.textContent = dateStr;

    const secFrac = s + ms / 1000;
    const prog = document.getElementById('qfClkRingProg');
    if (prog) {
      const circ = 2 * Math.PI * 98;
      prog.style.strokeDasharray = String(circ);
      prog.style.strokeDashoffset = String(circ * (1 - secFrac / 60));
    }

    const sDeg = secFrac * 6;
    const mDeg = (m + secFrac / 60) * 6;
    const hDeg = ((h % 12) + m / 60 + secFrac / 3600) * 30;

    const hEl = document.getElementById('qfClkHandH');
    const mEl = document.getElementById('qfClkHandM');
    const sEl = document.getElementById('qfClkHandS');
    if (hEl) hEl.setAttribute('transform', 'rotate(' + hDeg.toFixed(2) + ' 130 130)');
    if (mEl) mEl.setAttribute('transform', 'rotate(' + mDeg.toFixed(2) + ' 130 130)');
    if (sEl) sEl.setAttribute('transform', 'rotate(' + sDeg.toFixed(2) + ' 130 130)');

    clockModalRaf = requestAnimationFrame(tickClockModal);
  }

  function openClockModal(opts) {
    const o = opts || {};
    const backdrop = ensureClockModal();
    const subEl = document.getElementById('qfClkSub');
    const noteEl = document.getElementById('qfClkNote');
    if (subEl) subEl.textContent = o.subtitle || 'Penunjuk Waktu';
    if (noteEl) noteEl.textContent = o.note || 'Klik area luar atau tekan tombol Tutup untuk kembali.';

    let savedMode = 'digital';
    try { savedMode = localStorage.getItem('qflow_clock_mode') || 'digital'; } catch (_) { savedMode = 'digital'; }
    setClockMode(savedMode);

    clockModalOpen = true;
    backdrop.setAttribute('aria-hidden', 'false');
    backdrop.classList.add('open');
    if (clockModalRaf) cancelAnimationFrame(clockModalRaf);
    tickClockModal();
  }

  function closeClockModal() {
    clockModalOpen = false;
    if (clockModalRaf) {
      cancelAnimationFrame(clockModalRaf);
      clockModalRaf = 0;
    }
    const backdrop = document.getElementById('qf-clock-backdrop');
    if (backdrop) {
      backdrop.classList.remove('open');
      backdrop.setAttribute('aria-hidden', 'true');
    }
  }

  function isClockModalOpen() {
    return clockModalOpen;
  }

  const marqueeRegistry = new Map();
  let marqueeListenersBound = false;

  function remeasureAllMarquees() {
    marqueeRegistry.forEach((cfg, el) => {
      if (el && el.isConnected) {
        setMarquee(el, cfg.text, cfg.speed, true);
      } else {
        marqueeRegistry.delete(el);
      }
    });
  }

  function bindMarqueeListeners() {
    if (marqueeListenersBound) return;
    marqueeListenersBound = true;
    let resizeTimer = null;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(remeasureAllMarquees, 220);
    });
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(remeasureAllMarquees).catch(() => {});
    }
  }

  function setMarquee(elOrId, rawText, speedPxPerSec = 88, force = false) {
    const el = typeof elOrId === 'string' ? document.getElementById(elOrId) : elOrId;
    if (!el) return;

    const text = String(rawText ?? '').trim();
    const speed = Math.max(30, Number(speedPxPerSec) || 88);
    if (!force && el.dataset.mqReady === '1' && el.dataset.mqText === text) {
      return;
    }

    el.dataset.mqText = text;
    marqueeRegistry.set(el, { text, speed });
    bindMarqueeListeners();

    if (text === '') {
      el.classList.remove('is-running');
      el.innerHTML = '';
      el.dataset.mqReady = '1';
      return;
    }

    const segHtml = '<span class="marquee-seg"><span>' + esc(text) + '</span><span class="marquee-sep" aria-hidden="true"></span></span>';
    el.classList.remove('is-running');
    el.innerHTML = segHtml;

    const wrapW = (el.parentElement ? el.parentElement.clientWidth : 1000) || 1000;
    const segW = el.firstElementChild ? el.firstElementChild.getBoundingClientRect().width : 0;
    const copiesPerHalf = segW > 0 ? Math.max(1, Math.ceil(wrapW / segW)) : 1;

    el.innerHTML = segHtml.repeat(copiesPerHalf * 2);
    const halfW = el.scrollWidth / 2;
    const dur = Math.max(6, halfW / speed);
    el.style.setProperty('--mq-duration', dur.toFixed(2) + 's');
    void el.offsetWidth;
    el.classList.add('is-running');
    el.dataset.mqReady = '1';
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPreloader);
  } else {
    initPreloader();
  }

  return {
    url, api, toast, confirm, alert, esc, formatBytes, startClock, copyText,
    applyTheme, initTheme, openClockModal, closeClockModal, isClockModalOpen, setMarquee
  };
})();
