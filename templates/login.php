<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk · Qflow</title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/qflow.css')) ?>">
  <script src="<?= $e($url('/assets/vendor/lucide/lucide.min.js')) ?>"></script>
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/login.css')) ?>">
</head>
<body>
  <div id="qf-preloader" aria-hidden="true">
    <div class="qf-pre-aurora"></div>
    <div class="qf-pre-content">
      <div class="qf-pre-stage">
        <div class="qf-pre-pulse"></div>
        <div class="qf-pre-ring-outer"></div>
        <div class="qf-pre-ring-mid"></div>
        <div class="qf-pre-emblem"><img src="<?= $e($url('/assets/brand/qflow.png')) ?>" alt="Qflow"></div>
      </div>
      <div class="qf-pre-brand">Qflow</div>
      <div class="qf-pre-status">
        <span id="qfPreText">Memuat Sistem Antrian</span>
        <span class="mono qf-pre-pct" id="qfPrePct">0%</span>
      </div>
      <div class="qf-pre-track"><div class="qf-pre-bar" id="qfPreBar"></div></div>
    </div>
  </div>

  <div class="log-bg" aria-hidden="true">
    <div class="log-orb log-orb-1"></div>
    <div class="log-orb log-orb-2"></div>
    <div class="log-orb log-orb-3"></div>
    <div class="log-particles">
      <span></span><span></span><span></span><span></span><span></span>
    </div>
  </div>

  <div class="log-shell" id="logShell">
    <div class="log-laser"></div>

    <div class="log-layout">
      <section class="log-hero">
        <div class="log-hero-brand">
          <div class="log-emblem-stage">
            <div class="log-emblem-pulse"></div>
            <div class="log-emblem-ring-outer"></div>
            <div class="log-emblem-ring-inner"></div>
            <div class="log-emblem-core">
              <img src="<?= $e($url('/assets/brand/qflow.png')) ?>" alt="Qflow">
            </div>
          </div>
          <div>
            <h1 class="log-title">Qflow</h1>
            <div class="log-org">Antrian Digital untuk Instansi Layanan Publik</div>
            <?php if (!empty($settings['org_name']) && !in_array($settings['org_name'], ['Instansi Layanan Publik', 'Nama Instansi Anda'], true)): ?>
              <div class="log-sub"><?= $e($settings['org_name']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="log-clock-box">
          <div>
            <div class="mono log-clock-time" id="loginTime">--:--:--</div>
            <div class="log-clock-date" id="loginDate">...</div>
          </div>
          <div class="log-clock-badge">
            <i data-lucide="clock" style="width:20px;height:20px;"></i>
          </div>
        </div>

        <div class="log-quick-grid">
          <a href="<?= $e($url('/kiosk')) ?>" class="log-quick-card" target="_blank">
            <div class="log-quick-left">
              <div class="log-quick-ico">
                <i data-lucide="ticket" style="width:17px;height:17px;"></i>
              </div>
              <div>
                <div class="log-quick-title">Anjungan Tiket</div>
                <div class="log-quick-sub">Ambil nomor antrian</div>
              </div>
            </div>
            <i data-lucide="chevron-right" class="log-quick-arrow" style="width:16px;height:16px;"></i>
          </a>

          <a href="<?= $e($url('/display')) ?>" class="log-quick-card" target="_blank">
            <div class="log-quick-left">
              <div class="log-quick-ico cyan">
                <i data-lucide="monitor-play" style="width:17px;height:17px;"></i>
              </div>
              <div>
                <div class="log-quick-title">Layar Antrian</div>
                <div class="log-quick-sub">Pantau panggilan</div>
              </div>
            </div>
            <i data-lucide="chevron-right" class="log-quick-arrow" style="width:16px;height:16px;"></i>
          </a>
        </div>

        <div class="log-hero-foot">
          <span>Gautavaris DigiSoft HUB</span>
          <span>Lisensi Aktif</span>
        </div>
      </section>

      <section class="log-panel">
        <div class="log-panel-head">
          <div>
            <h2 class="log-panel-title">Selamat Datang</h2>
            <div class="log-panel-sub">Masuk untuk mengakses panel kendali layanan</div>
          </div>
          <div class="log-status-pill">
            <span class="log-status-dot"></span>
            <span id="logStatusText">Siap Masuk</span>
          </div>
        </div>

        <?php if (!empty($reason) && $reason === 'switched'): ?>
          <div class="notice-banner">
            <i data-lucide="info" style="width:18px;height:18px;flex-shrink:0;margin-top:1px;"></i>
            <span>Sesi Anda sebelumnya telah dialihkan karena akun ini masuk di perangkat lain. Silakan masuk kembali jika ingin menggunakannya di sini.</span>
          </div>
        <?php endif; ?>

        <form id="loginForm">
          <div class="field">
            <label class="qf-label" for="username">Nama Pengguna</label>
            <div class="log-input-wrap">
              <span class="log-input-icon"><i data-lucide="user" style="width:17px;height:17px;"></i></span>
              <input type="text" id="username" name="username" class="qf-input log-input" placeholder="Masukkan nama pengguna" required autofocus autocomplete="username">
            </div>
          </div>

          <div class="field">
            <label class="qf-label" for="password">Kata Sandi</label>
            <div class="log-input-wrap">
              <span class="log-input-icon"><i data-lucide="lock" style="width:17px;height:17px;"></i></span>
              <input type="password" id="password" name="password" class="qf-input log-input" placeholder="Masukkan kata sandi" required autocomplete="current-password">
              <button type="button" class="log-eye-btn" id="togglePassBtn" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                <i data-lucide="eye" style="width:16px;height:16px;"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="qf-btn qf-btn-primary log-submit" id="loginBtn">
            <span class="log-spinner"></span>
            <i data-lucide="log-in" class="log-btn-icon" style="width:17px;height:17px;"></i>
            <span id="loginBtnText">Masuk</span>
          </button>
        </form>

        <div class="log-panel-note">
          <span>Gunakan akun Administrator atau Petugas Loket.</span>
          <span>Qflow</span>
        </div>
      </section>
    </div>

    <div class="log-success-overlay" id="logSuccessOverlay" aria-hidden="true">
      <div class="log-check-circle">
        <svg class="log-check-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
          <polyline class="log-check-path" points="20 6 9 17 4 12"></polyline>
        </svg>
      </div>
      <div class="log-success-title">Berhasil Masuk</div>
      <p class="log-success-msg" id="logSuccessMsg">Selamat bertugas. Mengalihkan ke panel kendali...</p>
    </div>
  </div>

  <div class="qf-modal-backdrop" id="takeoverModal" aria-hidden="true">
    <div class="qf-modal" style="max-width:440px;">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
        <div style="width:42px;height:42px;border-radius:12px;background:rgba(245,158,11,0.16);border:1px solid rgba(245,158,11,0.35);display:flex;align-items:center;justify-content:center;color:#fbbf24;flex-shrink:0;">
          <i data-lucide="smartphone" style="width:20px;height:20px;"></i>
        </div>
        <div>
          <h3 style="font-size:17px;font-weight:800;">Akun Sedang Aktif di Perangkat Lain</h3>
          <div style="font-size:12px;color:var(--qf-muted);">Konfirmasi pengalihan sesi petugas</div>
        </div>
      </div>

      <p style="font-size:13.5px;color:#cbd5e1;line-height:1.55;">
        Akun petugas ini saat ini masih digunakan di perangkat lain. Jika Anda melanjutkan, sesi di perangkat sebelumnya akan otomatis keluar dan dialihkan ke perangkat ini.
      </p>

      <div class="takeover-info">
        <div class="takeover-row">
          <span>Perangkat Aktif</span>
          <strong id="tkDevice">-</strong>
        </div>
        <div class="takeover-row">
          <span>Terakhir Aktif</span>
          <strong class="mono" id="tkTime">-</strong>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:10px;">
        <button type="button" class="qf-btn qf-btn-ghost" id="tkCancelBtn">Batal</button>
        <button type="button" class="qf-btn qf-btn-warning" id="tkConfirmBtn">
          <i data-lucide="arrow-right-left" style="width:16px;height:16px;"></i>
          <span>Alihkan ke Sini</span>
        </button>
      </div>
    </div>
  </div>

  <script>window.QFLOW_BASE_PATH = <?= json_encode($basePath) ?>;</script>
  <script src="<?= $e($url('/assets/js/qflow-common.js')) ?>"></script>
  <script>
    if (window.lucide) lucide.createIcons();
    Qflow.startClock('loginTime', 'loginDate');

    const logShell = document.getElementById('logShell');
    const loginBtn = document.getElementById('loginBtn');
    const loginBtnText = document.getElementById('loginBtnText');
    const logStatusText = document.getElementById('logStatusText');
    const passInput = document.getElementById('password');
    const togglePassBtn = document.getElementById('togglePassBtn');
    const takeoverModal = document.getElementById('takeoverModal');
    const tkConfirmBtn = document.getElementById('tkConfirmBtn');
    const tkCancelBtn = document.getElementById('tkCancelBtn');
    const successOverlay = document.getElementById('logSuccessOverlay');
    const successMsg = document.getElementById('logSuccessMsg');

    togglePassBtn.addEventListener('click', () => {
      const show = passInput.type === 'password';
      passInput.type = show ? 'text' : 'password';
      togglePassBtn.innerHTML = show
        ? '<i data-lucide="eye-off" style="width:16px;height:16px;"></i>'
        : '<i data-lucide="eye" style="width:16px;height:16px;"></i>';
      if (window.lucide) lucide.createIcons({ nodes: [togglePassBtn] });
      passInput.focus();
    });

    function openTakeoverModal(info) {
      document.getElementById('tkDevice').textContent = (info && info.device_label) ? info.device_label : 'Perangkat lain';
      document.getElementById('tkTime').textContent = (info && info.last_seen_at) ? info.last_seen_at : '-';
      takeoverModal.classList.add('open');
      takeoverModal.setAttribute('aria-hidden', 'false');
    }

    function closeTakeoverModal() {
      takeoverModal.classList.remove('open');
      takeoverModal.setAttribute('aria-hidden', 'true');
    }

    async function performLogin(forceTakeover = false) {
      const username = document.getElementById('username').value.trim();
      const password = passInput.value;
      if (!username || !password) return;

      document.body.classList.add('is-signing-in');
      logShell.classList.remove('is-error');
      loginBtn.disabled = true;
      tkConfirmBtn.disabled = true;
      loginBtnText.textContent = forceTakeover ? 'Mengalihkan Sesi...' : 'Memeriksa Akun...';
      logStatusText.textContent = forceTakeover ? 'Mengalihkan Sesi...' : 'Memverifikasi...';

      await new Promise((r) => setTimeout(r, 280));

      try {
        const res = await Qflow.api('/api/login', {
          method: 'POST',
          body: { username, password, force_takeover: forceTakeover },
        });
        document.body.classList.remove('is-signing-in');
        document.body.classList.add('is-signed-in');
        closeTakeoverModal();
        logStatusText.textContent = 'Terverifikasi';
        if (res.user && res.user.full_name) {
          successMsg.textContent = 'Selamat datang, ' + res.user.full_name + '. Mengalihkan ke panel kendali...';
        }
        successOverlay.classList.add('show');
        successOverlay.setAttribute('aria-hidden', 'false');
        Qflow.toast('success', 'Berhasil Masuk', 'Mengalihkan ke halaman utama...');
        setTimeout(() => { window.location.href = res.redirect || Qflow.url('/dashboard'); }, 950);
      } catch (err) {
        document.body.classList.remove('is-signing-in');
        logStatusText.textContent = 'Siap Masuk';
        if (err.status === 409 && err.payload && err.payload.require_takeover) {
          openTakeoverModal(err.payload.active_session);
        } else {
          closeTakeoverModal();
          logShell.classList.remove('is-error');
          void logShell.offsetWidth;
          logShell.classList.add('is-error');
          Qflow.toast('error', 'Gagal Masuk', err.message);
          setTimeout(() => logShell.classList.remove('is-error'), 500);
        }
        loginBtn.disabled = false;
        tkConfirmBtn.disabled = false;
        loginBtnText.textContent = 'Masuk';
      }
    }

    document.getElementById('loginForm').addEventListener('submit', (e) => {
      e.preventDefault();
      performLogin(false);
    });

    tkCancelBtn.addEventListener('click', closeTakeoverModal);
    tkConfirmBtn.addEventListener('click', () => performLogin(true));
    takeoverModal.addEventListener('click', (e) => {
      if (e.target === takeoverModal) closeTakeoverModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && takeoverModal.classList.contains('open')) closeTakeoverModal();
    });
  </script>
</body>
</html>
