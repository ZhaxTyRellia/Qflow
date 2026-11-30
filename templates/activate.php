<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aktivasi Lisensi · Qflow</title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="apple-touch-icon" href="<?= $e($url('/assets/brand/qflow.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/qflow.css')) ?>">
  <script src="<?= $e($url('/assets/vendor/lucide/lucide.min.js')) ?>"></script>
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/activate.css')) ?>">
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

  <div class="act-bg" aria-hidden="true">
    <div class="act-orb act-orb-1"></div>
    <div class="act-orb act-orb-2"></div>
    <div class="act-orb act-orb-3"></div>
    <div class="act-particles">
      <span></span><span></span><span></span><span></span><span></span>
    </div>
  </div>

  <div class="act-shell" id="actShell">
    <div class="act-laser"></div>

    <div class="act-layout">
      <section class="act-hero">
        <div class="act-hero-top">
          <div class="act-emblem-stage">
            <div class="act-emblem-pulse"></div>
            <div class="act-emblem-ring-outer"></div>
            <div class="act-emblem-ring-inner"></div>
            <div class="act-emblem-core">
              <img src="<?= $e($url('/assets/brand/qflow.png')) ?>" alt="Qflow">
            </div>
          </div>
          <div>
            <h1 class="act-hero-title">Aktivasi Qflow</h1>
            <p class="act-hero-sub">
              Antrian Digital untuk Instansi Layanan Publik siap diaktifkan pada perangkat ini melalui verifikasi lisensi resmi tanpa koneksi internet.
            </p>
          </div>
        </div>

        <div class="act-steps">
          <div class="act-step">
            <div class="act-step-num">1</div>
            <div>
              <div class="act-step-title">Salin ID Perangkat</div>
              <div class="act-step-desc">Gunakan tombol salin untuk mengambil identitas unik perangkat ini.</div>
            </div>
          </div>
          <div class="act-step">
            <div class="act-step-num">2</div>
            <div>
              <div class="act-step-title">Terbitkan Kode Aktivasi</div>
              <div class="act-step-desc">Masukkan ID Perangkat pada layanan penerbit lisensi resmi Qflow.</div>
            </div>
          </div>
          <div class="act-step">
            <div class="act-step-num">3</div>
            <div>
              <div class="act-step-title">Verifikasi &amp; Mulai</div>
              <div class="act-step-desc">Tempel kode aktivasi untuk membuka seluruh fitur aplikasi secara permanen.</div>
            </div>
          </div>
        </div>

        <div class="act-hero-foot">
          <span>Gautavaris DigiSoft HUB</span>
          <span>Lisensi Resmi Perangkat</span>
        </div>
      </section>

      <section class="act-panel">
        <div class="act-panel-head">
          <h2 class="act-panel-title">Verifikasi Lisensi</h2>
          <div class="act-status-pill" id="actStatusPill">
            <span class="act-status-dot"></span>
            <span id="actStatusText">Menunggu Aktivasi</span>
          </div>
        </div>

        <label class="qf-label">ID Perangkat Ini</label>
        <div class="device-box">
          <span class="mono device-id-text" id="deviceIdText"><?= $e($deviceId) ?></span>
          <button type="button" class="qf-btn qf-btn-ghost qf-btn-sm copy-btn" id="copyDeviceBtn">
            <i data-lucide="copy" style="width:14px;height:14px;"></i>
            <span>Salin ID</span>
          </button>
        </div>

        <form id="activateForm">
          <div class="key-header">
            <label class="qf-label" for="activateKey">Kode Aktivasi</label>
            <div class="key-tools">
              <button type="button" class="key-tool-btn" id="pasteKeyBtn">
                <i data-lucide="clipboard-paste" style="width:12px;height:12px;"></i>
                <span>Tempel</span>
              </button>
              <button type="button" class="key-tool-btn hidden" id="clearKeyBtn">
                <i data-lucide="x" style="width:12px;height:12px;"></i>
                <span>Bersihkan</span>
              </button>
            </div>
          </div>
          <textarea id="activateKey" name="activate_key" rows="3" class="qf-textarea mono act-textarea" placeholder="Tempel Kode Aktivasi perangkat Anda di sini..." required></textarea>
          <button type="submit" class="qf-btn qf-btn-primary act-submit" id="submitBtn">
            <span class="act-spinner"></span>
            <i data-lucide="shield-check" class="act-btn-icon" style="width:18px;height:18px;"></i>
            <span id="submitBtnText">Verifikasi &amp; Aktifkan Qflow</span>
          </button>
        </form>

        <div class="act-panel-note">
          <span>Aktivasi disimpan secara aman pada perangkat ini.</span>
          <span>Qflow</span>
        </div>
      </section>
    </div>

    <div class="act-success-overlay" id="actSuccessOverlay" aria-hidden="true">
      <div class="act-check-circle">
        <svg class="act-check-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
          <polyline class="act-check-path" points="20 6 9 17 4 12"></polyline>
        </svg>
      </div>
      <div class="act-success-title">Qflow Berhasil Diaktifkan</div>
      <p class="act-success-msg" id="actSuccessMsg">Lisensi perangkat telah terverifikasi. Mengalihkan ke halaman masuk...</p>
    </div>
  </div>

  <script>window.QFLOW_BASE_PATH = <?= json_encode($basePath) ?>;</script>
  <script src="<?= $e($url('/assets/js/qflow-common.js')) ?>"></script>
  <script>
    if (window.lucide) lucide.createIcons();

    const actShell = document.getElementById('actShell');
    const copyDeviceBtn = document.getElementById('copyDeviceBtn');
    const keyInput = document.getElementById('activateKey');
    const pasteKeyBtn = document.getElementById('pasteKeyBtn');
    const clearKeyBtn = document.getElementById('clearKeyBtn');
    const submitBtn = document.getElementById('submitBtn');
    const submitBtnText = document.getElementById('submitBtnText');
    const statusText = document.getElementById('actStatusText');
    const successOverlay = document.getElementById('actSuccessOverlay');
    const successMsg = document.getElementById('actSuccessMsg');

    function syncClearBtn() {
      clearKeyBtn.classList.toggle('hidden', keyInput.value.trim().length === 0);
    }

    keyInput.addEventListener('input', syncClearBtn);

    copyDeviceBtn.addEventListener('click', async () => {
      const id = document.getElementById('deviceIdText').textContent.trim();
      await Qflow.copyText(id);
      const label = copyDeviceBtn.querySelector('span');
      copyDeviceBtn.classList.add('copied');
      if (label) label.textContent = 'Tersalin';
      Qflow.toast('success', 'ID Perangkat Disalin', id);
      setTimeout(() => {
        copyDeviceBtn.classList.remove('copied');
        if (label) label.textContent = 'Salin ID';
      }, 1600);
    });

    pasteKeyBtn.addEventListener('click', async () => {
      try {
        if (!navigator.clipboard || !navigator.clipboard.readText) {
          throw new Error('unsupported');
        }
        const text = await navigator.clipboard.readText();
        if (!text.trim()) {
          Qflow.toast('info', 'Papan Klip Kosong', 'Belum ada kode aktivasi yang tersalin.');
          return;
        }
        keyInput.value = text.trim();
        syncClearBtn();
        keyInput.focus();
      } catch (_) {
        keyInput.focus();
        Qflow.toast('info', 'Tempel Manual', 'Silakan tempel kode aktivasi langsung ke kotak input.');
      }
    });

    clearKeyBtn.addEventListener('click', () => {
      keyInput.value = '';
      syncClearBtn();
      keyInput.focus();
    });

    document.getElementById('activateForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const key = keyInput.value.trim();
      if (!key) return;

      document.body.classList.add('is-verifying');
      actShell.classList.remove('is-error');
      submitBtn.disabled = true;
      submitBtnText.textContent = 'Memverifikasi Lisensi...';
      statusText.textContent = 'Memeriksa Lisensi...';

      await new Promise((r) => setTimeout(r, 380));

      try {
        const res = await Qflow.api('/api/activate', {
          method: 'POST',
          body: { activate_key: key },
        });
        document.body.classList.remove('is-verifying');
        document.body.classList.add('is-activated');
        statusText.textContent = 'Lisensi Aktif';
        successMsg.textContent = res.message || 'Lisensi perangkat telah terverifikasi. Mengalihkan ke halaman masuk...';
        successOverlay.classList.add('show');
        successOverlay.setAttribute('aria-hidden', 'false');
        Qflow.toast('success', 'Aktivasi Berhasil', res.message);
        setTimeout(() => { window.location.href = Qflow.url('/login'); }, 1400);
      } catch (err) {
        document.body.classList.remove('is-verifying');
        actShell.classList.remove('is-error');
        void actShell.offsetWidth;
        actShell.classList.add('is-error');
        statusText.textContent = 'Menunggu Aktivasi';
        Qflow.toast('error', 'Aktivasi Gagal', err.message);
        submitBtn.disabled = false;
        submitBtnText.textContent = 'Verifikasi & Aktifkan Qflow';
        setTimeout(() => actShell.classList.remove('is-error'), 500);
      }
    });
  </script>
</body>
</html>
