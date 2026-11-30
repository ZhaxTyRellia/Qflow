<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>try{document.documentElement.setAttribute('data-theme',localStorage.getItem('qflow_theme')||'light');}catch(_){}</script>
  <title>Panel Petugas · Qflow</title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/qflow.css')) ?>">
  <script src="<?= $e($url('/assets/vendor/lucide/lucide.min.js')) ?>"></script>
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/dashboard_staff.css')) ?>">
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

  <header class="staff-header">
    <div class="brand-bar">
      <img src="<?= $e($url('/assets/brand/qflow.png')) ?>" alt="Qflow">
      <div>
        <div style="font-size:17px;font-weight:800;">Qflow · Panel Petugas</div>
        <div style="font-size:12px;color:var(--qf-muted);">
          <?= $e($user['full_name']) ?> &bull;
          <strong class="staff-service-label">
            <?= $e($user['service_name'] ?? 'Belum ada layanan') ?>
            <?php if (!empty($user['counter_number'])): ?>
              (<?= $e(($user['service_audio_counter'] ?? 'Loket') . ' ' . $user['counter_number']) ?>)
            <?php endif; ?>
          </strong>
        </div>
      </div>
    </div>

    <div class="staff-actions">
      <button type="button" id="staffClockBtn" class="qf-clock-pill" title="Buka Tampilan Jam">
        <span class="qf-clock-dot"></span>
        <i data-lucide="clock"></i>
        <span class="mono qf-clock-time" id="staffClock">--:--:--</span>
        <span class="qf-clock-date" id="staffClockDate"></span>
      </button>
      <button type="button" id="themeToggleBtn" class="qf-theme-btn" title="Ubah Tema Tampilan">
        <i data-lucide="moon"></i>
        <span class="qf-theme-label">Mode Gelap</span>
      </button>
      <a href="<?= $e($url('/display')) ?>" target="_blank" class="qf-btn qf-btn-ghost qf-btn-sm">
        <i data-lucide="monitor-play" style="width:14px;height:14px;"></i>
        <span>Layar Antrian</span>
      </a>
      <a href="<?= $e($url('/kiosk')) ?>" target="_blank" class="qf-btn qf-btn-ghost qf-btn-sm">
        <i data-lucide="ticket" style="width:14px;height:14px;"></i>
        <span>Anjungan Tiket</span>
      </a>
      <a href="<?= $e($url('/logout')) ?>" class="qf-btn qf-btn-danger qf-btn-sm">
        <i data-lucide="log-out" style="width:14px;height:14px;"></i>
        <span>Keluar</span>
      </a>
    </div>
  </header>

  <main class="staff-main">
    <section class="qf-card serving-card">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
        <span class="qf-badge qf-badge-indigo">ANTRIAN SEDANG DILAYANI</span>
        <span class="qf-badge qf-badge-cyan mono" id="callCountBadge">Panggilan: 0x</span>
      </div>

      <div class="mono serving-num" id="curCode">---</div>
      <div id="curMeta" style="font-size:13.5px;color:var(--qf-muted);min-height:22px;">
        Tekan tombol Panggil Berikutnya untuk memanggil nomor antrian selanjutnya
      </div>

      <div class="action-row">
        <button type="button" class="qf-btn qf-btn-primary big-btn" id="btnCall">
          <i data-lucide="megaphone" style="width:20px;height:20px;"></i>
          <span>Panggil Berikutnya</span>
        </button>
        <button type="button" class="qf-btn qf-btn-warning big-btn" id="btnRecall" disabled>
          <i data-lucide="repeat" style="width:20px;height:20px;"></i>
          <span>Panggil Ulang</span>
        </button>
      </div>

      <div class="transfer-box">
        <label class="qf-label" for="transferTarget">Alihkan Antrian Aktif ke Layanan Lain</label>
        <div class="transfer-row">
          <select id="transferTarget" class="qf-select" disabled>
            <option value="">-- Pilih layanan tujuan --</option>
          </select>
          <button type="button" class="qf-btn qf-btn-success" id="btnTransfer" disabled style="white-space:nowrap;">
            <i data-lucide="arrow-right-left" style="width:16px;height:16px;"></i>
            <span>Alihkan</span>
          </button>
        </div>
        <div style="font-size:11.5px;color:var(--qf-muted);margin-top:8px;">
          Nomor tiket tetap sama dan langsung masuk urutan prioritas di layanan tujuan.
        </div>
      </div>

      <div class="mini-stats">
        <div class="mini-stat">
          <div style="font-size:11px;color:var(--qf-muted);font-weight:700;text-transform:uppercase;">Dilayani Hari Ini</div>
          <div class="mono" style="font-size:24px;font-weight:800;color:#34d399;margin-top:4px;" id="statServed">0</div>
        </div>
        <div class="mini-stat">
          <div style="font-size:11px;color:var(--qf-muted);font-weight:700;text-transform:uppercase;">Dialihkan Hari Ini</div>
          <div class="mono" style="font-size:24px;font-weight:800;color:#fbbf24;margin-top:4px;" id="statTransferred">0</div>
        </div>
      </div>
    </section>

    <section class="qf-card wait-card">
      <div style="display:flex;align-items:center;justify-content:space-between;">
        <h2 style="font-size:16px;font-weight:800;">Antrian Menunggu</h2>
        <span class="qf-badge qf-badge-cyan mono" id="waitBadge">0 Menunggu</span>
      </div>
      <div class="wait-list" id="waitList">
        <div style="text-align:center;padding:30px;color:var(--qf-muted);font-size:13px;">Memuat daftar antrian...</div>
      </div>
    </section>
  </main>

  <script>window.QFLOW_BASE_PATH = <?= json_encode($basePath) ?>;</script>
  <script src="<?= $e($url('/assets/js/qflow-common.js')) ?>"></script>
  <script>    if (window.lucide) lucide.createIcons();
    Qflow.initTheme('themeToggleBtn');
    Qflow.startClock('staffClock', 'staffClockDate');

    let busy = false;
    let currentTicket = null;
    let lastWaitingCount = 0;
    let targetsLoaded = false;

    document.getElementById('staffClockBtn').addEventListener('click', () => {
      if (currentTicket || lastWaitingCount > 0) {
        Qflow.toast('info', 'Antrian Masih Aktif', 'Tampilan jam hanya dapat dibuka ketika antrian pada layanan ini sedang kosong.');
        return;
      }
      Qflow.openClockModal({
        subtitle: <?= json_encode((string)($user['service_name'] ?? 'Layanan Petugas')) ?>,
        note: 'Tampilan jam akan tertutup otomatis saat ada pengunjung antrian baru.'
      });
    });

    async function refreshState() {
      try {
        const res = await Qflow.api('/api/staff/state');
        const d = res.data;
        currentTicket = d.current_ticket;
        const list = d.waiting_list || [];
        lastWaitingCount = list.length;

        if (Qflow.isClockModalOpen() && (currentTicket || list.length > 0)) {
          Qflow.closeClockModal();
          Qflow.toast('info', 'Pengunjung Baru Tiba', 'Tampilan jam ditutup otomatis karena terdapat antrian pada layanan Anda.');
        }

        const curCode = document.getElementById('curCode');
        const curMeta = document.getElementById('curMeta');
        const callBadge = document.getElementById('callCountBadge');
        const btnRecall = document.getElementById('btnRecall');
        const selTransfer = document.getElementById('transferTarget');
        const btnTransfer = document.getElementById('btnTransfer');

        if (currentTicket) {
          curCode.textContent = currentTicket.ticket_code;
          callBadge.textContent = 'Panggilan: ' + (currentTicket.call_count || 1) + 'x';
          let metaTxt = (currentTicket.counter_label || currentTicket.service_name) + ' · Dipanggil ' + (currentTicket.called_at || '').slice(11, 19);
          if (Number(currentTicket.is_transferred) && currentTicket.transferred_from_name) {
            metaTxt += ' · Alih layanan dari ' + currentTicket.transferred_from_name;
          }
          curMeta.textContent = metaTxt;
          btnRecall.disabled = false;
          selTransfer.disabled = false;
          btnTransfer.disabled = !selTransfer.value;
        } else {
          curCode.textContent = '---';
          callBadge.textContent = 'Panggilan: 0x';
          curMeta.textContent = 'Tekan tombol Panggil Berikutnya untuk memanggil nomor antrian selanjutnya';
          btnRecall.disabled = true;
          selTransfer.disabled = true;
          btnTransfer.disabled = true;
        }

        if (!targetsLoaded && Array.isArray(d.transfer_targets)) {
          targetsLoaded = true;
          const prev = selTransfer.value;
          selTransfer.innerHTML = '<option value="">-- Pilih layanan tujuan --</option>' +
            d.transfer_targets.map((t) => `<option value="${t.id}">[${Qflow.esc(t.code)}] ${Qflow.esc(t.name)}</option>`).join('');
          selTransfer.value = prev;
        }

        document.getElementById('statServed').textContent = d.served_today ?? 0;
        document.getElementById('statTransferred').textContent = d.transferred_today ?? 0;

        document.getElementById('waitBadge').textContent = list.length + ' Menunggu';
        const waitEl = document.getElementById('waitList');
        if (list.length === 0) {
          waitEl.innerHTML = '<div style="text-align:center;padding:34px 16px;color:var(--qf-muted);font-size:13px;">Tidak ada antrian menunggu saat ini.</div>';
        } else {
          waitEl.innerHTML = list.map((w, idx) => `
            <div class="wait-item ${Number(w.is_transferred) ? 'is-transfer' : ''}">
              <div style="display:flex;align-items:center;gap:12px;">
                <span class="mono" style="font-size:12px;color:var(--qf-muted);width:22px;">#${idx + 1}</span>
                <div>
                  <div class="mono" style="font-size:18px;font-weight:800;">${Qflow.esc(w.ticket_code)}</div>
                  ${Number(w.is_transferred) ? `<div class="wait-transfer-note">Alih layanan dari ${Qflow.esc(w.transferred_from_name || 'Layanan lain')}</div>` : ''}
                </div>
              </div>
              <div style="text-align:right;">
                ${Number(w.is_transferred) ? '<span class="qf-badge qf-badge-amber">PRIORITAS</span>' : '<span class="qf-badge qf-badge-indigo">MENUNGGU</span>'}
                <div style="font-size:11px;color:var(--qf-muted);margin-top:4px;">${Qflow.esc((w.created_at || '').slice(11, 19))}</div>
              </div>
            </div>
          `).join('');
        }
      } catch (_) {}
    }

    document.getElementById('transferTarget').addEventListener('change', (e) => {
      document.getElementById('btnTransfer').disabled = !currentTicket || !e.target.value;
    });

    document.getElementById('btnCall').addEventListener('click', async () => {
      if (busy) return;
      busy = true;
      try {
        const res = await Qflow.api('/api/staff/call', { method: 'POST' });
        Qflow.toast(res.ticket ? 'success' : 'info', res.ticket ? 'Memanggil ' + res.ticket.ticket_code : 'Info Antrian', res.message);
        await refreshState();
      } catch (err) {
        Qflow.toast('error', 'Gagal Memanggil', err.message);
      } finally {
        busy = false;
      }
    });

    document.getElementById('btnRecall').addEventListener('click', async () => {
      if (busy || !currentTicket) return;
      busy = true;
      try {
        const res = await Qflow.api('/api/staff/recall', { method: 'POST' });
        Qflow.toast('info', 'Panggil Ulang ' + currentTicket.ticket_code, res.message);
        await refreshState();
      } catch (err) {
        Qflow.toast('error', 'Gagal Memanggil Ulang', err.message);
      } finally {
        busy = false;
      }
    });

    document.getElementById('btnTransfer').addEventListener('click', async () => {
      const targetId = Number(document.getElementById('transferTarget').value || 0);
      if (busy || !currentTicket || !targetId) return;
      busy = true;
      try {
        const res = await Qflow.api('/api/staff/transfer', {
          method: 'POST',
          body: { target_service_id: targetId },
        });
        Qflow.toast('success', 'Pengalihan Berhasil', res.message);
        document.getElementById('transferTarget').value = '';
        await refreshState();
      } catch (err) {
        Qflow.toast('error', 'Gagal Mengalihkan', err.message);
      } finally {
        busy = false;
      }
    });

    refreshState();
    setInterval(refreshState, 2500);
  </script>
</body>
</html>
