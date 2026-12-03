<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Anjungan Tiket · <?= $e($settings['org_name'] ?? 'Qflow') ?></title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/qflow.css')) ?>">
  <script src="<?= $e($url('/assets/vendor/lucide/lucide.min.js')) ?>"></script>
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/kiosk.css')) ?>">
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
  <div class="qf-aurora"></div>

  <header class="kiosk-header">
    <div class="org-wrap">
      <div class="org-logo" id="kioskOrgLogoBox"<?= empty($settings['org_logo']) ? ' style="display:none;"' : '' ?>>
        <?php if (!empty($settings['org_logo'])): ?>
          <img src="<?= $e($url('/' . $settings['org_logo'])) ?>" alt="Logo Instansi">
        <?php endif; ?>
      </div>
      <div>
        <div id="kioskOrgName" style="font-size:20px;font-weight:800;letter-spacing:-0.01em;"><?= $e($settings['org_name'] ?? 'Instansi') ?></div>
        <div id="kioskOrgAddress" style="font-size:12.5px;color:var(--qf-muted);"><?= $e($settings['org_address'] ?? '') ?></div>
      </div>
    </div>
    <div class="clock-box">
      <div class="mono clock-time" id="kioskTime">--:--:--</div>
      <div class="clock-date" id="kioskDate">...</div>
    </div>
  </header>

  <main class="kiosk-main">
    <div class="kiosk-intro">
      <h2>Silakan Pilih Layanan Antrian</h2>
      <p>Sentuh salah satu tombol layanan di bawah ini untuk mengambil nomor antrian Anda</p>
    </div>

    <div class="service-grid" id="serviceGrid"></div>
  </main>

  <footer class="kiosk-footer">
    <span class="qf-badge qf-badge-indigo">INFO</span>
    <div class="marquee-wrap">
      <div class="marquee-text" id="kioskRunningText"><?= $e($settings['running_text'] ?? '') ?></div>
    </div>
  </footer>

  <div class="qf-modal-backdrop" id="ticketModal">
    <div class="qf-modal" style="max-width:400px;">
      <div class="ticket-paper" id="printArea">
        <div class="ticket-org"><?= $e($settings['org_name'] ?? 'Instansi') ?></div>
        <div class="ticket-sub"><?= $e($settings['org_address'] ?? '') ?></div>
        <div style="margin-top:12px;font-size:11px;font-weight:700;letter-spacing:0.12em;color:#64748b;">NOMOR ANTRIAN ANDA</div>
        <div class="mono ticket-num" id="mTicketCode">A-001</div>
        <div class="ticket-svc" id="mServiceName">Layanan</div>
        <div class="ticket-meta">
          <div id="mAhead">Menunggu di depan: 0 orang</div>
          <div id="mTime" style="margin-top:3px;">-</div>
        </div>
        <div class="ticket-foot"><?= $e($settings['ticket_footer'] ?? 'Harap menunggu hingga nomor Anda dipanggil.') ?></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px;">
        <button type="button" class="qf-btn qf-btn-primary" onclick="window.print()">
          <i data-lucide="printer" style="width:16px;height:16px;"></i>
          <span>Cetak Tiket</span>
        </button>
        <button type="button" class="qf-btn qf-btn-ghost" onclick="closeTicketModal()">
          <span>Selesai</span>
        </button>
      </div>
    </div>
  </div>

  <script>    window.QFLOW_BASE_PATH = <?= json_encode($basePath) ?>;
    const AUTO_PRINT = <?= json_encode(($settings['auto_print'] ?? '0') === '1') ?>;
  </script>
  <script src="<?= $e($url('/assets/js/qflow-common.js')) ?>"></script>
  <script>    if (window.lucide) lucide.createIcons();
    Qflow.startClock('kioskTime', 'kioskDate');
    Qflow.setMarquee('kioskRunningText', <?= json_encode((string) ($settings['running_text'] ?? '')) ?>);

    let autoCloseTimer = null;
    let isTaking = false;
    let lastKioskOrgLogo = <?= json_encode((string) ($settings['org_logo'] ?? '')) ?>;

    async function loadServices() {
      try {
        const res = await Qflow.api('/api/kiosk/services');
        if (res.settings) {
          Qflow.setMarquee('kioskRunningText', res.settings.running_text || '');
          const nameEl = document.getElementById('kioskOrgName');
          if (nameEl) nameEl.textContent = res.settings.org_name || 'Instansi';
          const addrEl = document.getElementById('kioskOrgAddress');
          if (addrEl) addrEl.textContent = res.settings.org_address || '';

          const newLogo = res.settings.org_logo || '';
          if (newLogo !== lastKioskOrgLogo) {
            lastKioskOrgLogo = newLogo;
            const logoBox = document.getElementById('kioskOrgLogoBox');
            if (logoBox) {
              if (newLogo) {
                logoBox.innerHTML = `<img src="${Qflow.esc(Qflow.url('/' + newLogo))}" alt="Logo Instansi">`;
                logoBox.style.display = '';
              } else {
                logoBox.innerHTML = '';
                logoBox.style.display = 'none';
              }
            }
          }
        }
        const grid = document.getElementById('serviceGrid');
        if (!res.services || res.services.length === 0) {
          grid.innerHTML = '<div class="qf-card" style="padding:40px;text-align:center;color:var(--qf-muted);">Belum ada layanan aktif yang tersedia.</div>';
          return;
        }
        grid.innerHTML = res.services.map((s) => `
          <button type="button" class="svc-btn" style="--svc-color:${Qflow.esc(s.color || '#6366f1')}" onclick="takeTicket(${s.id})">
            <div class="svc-accent"></div>
            <div class="svc-top">
              <div class="svc-code mono">${Qflow.esc(s.code)}</div>
              <div class="svc-wait">Menunggu: <strong>${Number(s.waiting_count || 0)}</strong></div>
            </div>
            <div>
              <div class="svc-name">${Qflow.esc(s.name)}</div>
              <div class="svc-desc">${Qflow.esc(s.description || 'Ambil nomor antrian layanan ini')}</div>
            </div>
          </button>
        `).join('');
      } catch (_) {}
    }

    async function takeTicket(serviceId) {
      if (isTaking) return;
      isTaking = true;
      try {
        const res = await Qflow.api('/api/kiosk/ticket', {
          method: 'POST',
          body: { service_id: serviceId },
        });
        const t = res.ticket;
        document.getElementById('mTicketCode').textContent = t.ticket_code;
        document.getElementById('mServiceName').textContent = t.service_name;
        document.getElementById('mAhead').textContent = 'Antrian di depan Anda: ' + t.ahead_count + ' orang';
        document.getElementById('mTime').textContent = t.created_at;
        document.getElementById('ticketModal').classList.add('open');

        if (AUTO_PRINT) {
          setTimeout(() => window.print(), 250);
        }
        clearTimeout(autoCloseTimer);
        autoCloseTimer = setTimeout(closeTicketModal, 7000);
        loadServices();
      } catch (err) {
        Qflow.toast('error', 'Gagal Mengambil Tiket', err.message);
      } finally {
        isTaking = false;
      }
    }

    function closeTicketModal() {
      clearTimeout(autoCloseTimer);
      document.getElementById('ticketModal').classList.remove('open');
    }

    loadServices();
    setInterval(loadServices, 5000);
  </script>
</body>
</html>
