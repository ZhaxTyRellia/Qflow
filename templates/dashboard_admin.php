<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>try{document.documentElement.setAttribute('data-theme',localStorage.getItem('qflow_theme')||'light');}catch(_){}</script>
  <title>Panel Administrator · Qflow</title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/qflow.css')) ?>">
  <script src="<?= $e($url('/assets/vendor/lucide/lucide.min.js')) ?>"></script>
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/dashboard_admin.css')) ?>">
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

  <div class="admin-layout">
    <button type="button" class="menu-fab" id="menuFab" aria-label="Buka menu">
      <i data-lucide="menu" style="width:22px;height:22px;"></i>
    </button>
    <div class="side-backdrop" id="sideBackdrop"></div>
    <aside class="sidebar" id="sidebar">
      <div class="side-brand">
        <img src="<?= $e($url('/assets/brand/qflow.png')) ?>" alt="Qflow">
        <div>
          <div style="font-size:18px;font-weight:800;letter-spacing:-0.02em;">Qflow</div>
          <div style="font-size:11px;color:var(--qf-muted);">Panel Administrator</div>
        </div>
      </div>

      <div class="side-section-label">Menu Utama</div>
      <nav class="side-nav" aria-label="Menu Utama">
        <button class="nav-item active" data-tab="overview">
          <i data-lucide="layout-dashboard" style="width:17px;height:17px;"></i>
          <span>Ringkasan</span>
        </button>
        <button class="nav-item" data-tab="caller">
          <i data-lucide="megaphone" style="width:17px;height:17px;"></i>
          <span>Panggil Antrian</span>
        </button>
        <button class="nav-item" data-tab="reports">
          <i data-lucide="file-bar-chart" style="width:17px;height:17px;"></i>
          <span>Laporan &amp; Ekspor</span>
        </button>
        <button class="nav-item" data-tab="services">
          <i data-lucide="layers" style="width:17px;height:17px;"></i>
          <span>Layanan &amp; Tujuan</span>
        </button>
        <button class="nav-item" data-tab="users">
          <i data-lucide="users" style="width:17px;height:17px;"></i>
          <span>Petugas &amp; Nomor Loket</span>
        </button>
        <button class="nav-item" data-tab="ads">
          <i data-lucide="film" style="width:17px;height:17px;"></i>
          <span>Video Iklan Layar</span>
        </button>
        <button class="nav-item" data-tab="settings">
          <i data-lucide="building-2" style="width:17px;height:17px;"></i>
          <span>Profil Instansi &amp; Suara</span>
        </button>
        <button class="nav-item" data-tab="system">
          <i data-lucide="shield-check" style="width:17px;height:17px;"></i>
          <span>Lisensi &amp; Pengaturan Ulang</span>
        </button>
      </nav>

      <div class="side-footer">
        <div class="side-section-label">Akses Cepat</div>
        <a href="<?= $e($url('/kiosk')) ?>" target="_blank" class="nav-item">
          <i data-lucide="ticket" style="width:16px;height:16px;"></i>
          <span>Buka Anjungan Tiket</span>
        </a>
        <a href="<?= $e($url('/display')) ?>" target="_blank" class="nav-item">
          <i data-lucide="monitor-play" style="width:16px;height:16px;"></i>
          <span>Buka Layar Antrian</span>
        </a>
        <a href="<?= $e($url('/logout')) ?>" class="nav-item nav-item-logout">
          <i data-lucide="log-out" style="width:16px;height:16px;"></i>
          <span>Keluar (<?= $e($user['username']) ?>)</span>
        </a>
      </div>
    </aside>

    <main class="main-area">
      <div class="top-bar">
        <div>
          <h1 style="font-size:22px;font-weight:800;" id="pageTitle">Ringkasan Antrian</h1>
          <div style="font-size:12.5px;color:var(--qf-muted);" id="pageSub"><?= $e($settings['org_name'] ?? 'Instansi') ?> &bull; Sistem Manajemen Antrian</div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
          <button type="button" id="adminClockBtn" class="qf-clock-pill" title="Buka Tampilan Jam">
            <span class="qf-clock-dot"></span>
            <i data-lucide="clock"></i>
            <span class="mono qf-clock-time" id="adminClock">--:--:--</span>
            <span class="qf-clock-date" id="adminClockDate"></span>
          </button>
          <button type="button" id="themeToggleBtn" class="qf-theme-btn" title="Ubah Tema Tampilan">
            <i data-lucide="moon"></i>
            <span class="qf-theme-label">Mode Gelap</span>
          </button>
          <span class="qf-badge qf-badge-green">Lisensi Aktif</span>
        </div>
      </div>

      <section class="section active" id="tab-overview">
        <div class="kpi-grid">
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Total Tiket Hari Ini</div>
            <div class="mono kpi-val" style="color:#818cf8;" id="kTotal">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Menunggu</div>
            <div class="mono kpi-val" style="color:#38bdf8;" id="kWaiting">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Sedang Dilayani</div>
            <div class="mono kpi-val" style="color:#fbbf24;" id="kServing">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Selesai</div>
            <div class="mono kpi-val" style="color:#34d399;" id="kCompleted">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Pengalihan Layanan</div>
            <div class="mono kpi-val" style="color:#f472b6;" id="kTransfers">0</div>
          </div>
        </div>

        <div class="grid-2">
          <div class="qf-card panel">
            <div class="panel-head">
              <h3>Statistik Per Layanan (Hari Ini)</h3>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="qf-btn qf-btn-primary qf-btn-sm" onclick="switchTab('caller')">
                  <i data-lucide="megaphone" style="width:14px;height:14px;"></i>
                  <span>Panggil Antrian</span>
                </button>
                <button type="button" class="qf-btn qf-btn-ghost qf-btn-sm" onclick="switchTab('reports')">
                  <i data-lucide="file-bar-chart" style="width:14px;height:14px;"></i>
                  <span>Ekspor Laporan</span>
                </button>
                <button type="button" class="qf-btn qf-btn-danger qf-btn-sm" onclick="resetTodayQueue()">
                  <i data-lucide="rotate-ccw" style="width:14px;height:14px;"></i>
                  <span>Atur Ulang Hari Ini</span>
                </button>
              </div>
            </div>
            <div class="qf-table-wrap">
              <table class="qf-table">
                <thead>
                  <tr><th>Layanan</th><th>Menunggu</th><th>Dilayani</th><th>Selesai</th></tr>
                </thead>
                <tbody id="ovServiceTable"></tbody>
              </table>
            </div>
          </div>

          <div class="qf-card panel">
            <div class="panel-head">
              <h3>Riwayat Pengalihan Antar Layanan</h3>
            </div>
            <div class="qf-table-wrap">
              <table class="qf-table">
                <thead>
                  <tr><th>Tiket</th><th>Alur Pengalihan</th><th>Petugas</th><th>Jam</th></tr>
                </thead>
                <tbody id="ovTransferTable"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <section class="section" id="tab-caller">
        <div class="caller-grid">
          <div class="qf-card panel">
            <div class="panel-head">
              <div>
                <h3>Panggil Antrian Langsung</h3>
                <div style="font-size:12px;color:var(--qf-muted);margin-top:2px;">Pilih layanan antrian, tujuan panggilan, serta nomor loket atau ruang sesuai kebutuhan.</div>
              </div>
              <span class="qf-badge qf-badge-cyan mono" id="acCallBadge">Panggilan: 0x</span>
            </div>

            <div class="form-grid" style="margin-bottom:18px;padding:15px;border-radius:14px;background:rgba(255,255,255,0.03);border:1px solid var(--qf-border);">
              <div>
                <label class="qf-label" for="acService">Antrian Layanan</label>
                <select id="acService" class="qf-select"></select>
              </div>
              <div>
                <label class="qf-label" for="acCounterAudio">Tujuan Panggilan</label>
                <select id="acCounterAudio" class="qf-select">
                  <?php foreach ($counterVoices as $cv): ?>
                    <option value="<?= $e($cv) ?>"><?= $e($cv) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="qf-label" for="acCounterNumber">Nomor Loket / Ruang (Opsional)</label>
                <input type="number" min="1" max="999" id="acCounterNumber" class="qf-input mono" placeholder="Kosongkan jika tanpa nomor">
              </div>
            </div>

            <div class="caller-display-box">
              <div style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:var(--qf-muted);">Nomor Antrian Aktif</div>
              <div class="mono caller-num" id="acCurCode">---</div>
              <div id="acCurMeta" style="font-size:13px;color:var(--qf-muted);min-height:20px;">
                Klik tombol Panggil Berikutnya untuk memanggil antrian dari layanan terpilih
              </div>
            </div>

            <div class="caller-actions">
              <button type="button" class="qf-btn qf-btn-primary" id="acBtnCall" style="padding:15px;font-size:15px;">
                <i data-lucide="megaphone" style="width:18px;height:18px;"></i>
                <span>Panggil Berikutnya</span>
              </button>
              <button type="button" class="qf-btn qf-btn-warning" id="acBtnRecall" style="padding:15px;font-size:15px;" disabled>
                <i data-lucide="repeat" style="width:18px;height:18px;"></i>
                <span>Panggil Ulang</span>
              </button>
            </div>

            <div class="caller-sub-box">
              <label class="qf-label" for="acTransferTarget">Alihkan Nomor Aktif ke Layanan Lain</label>
              <div style="display:flex;gap:10px;margin-top:6px;">
                <select id="acTransferTarget" class="qf-select" disabled>
                  <option value="">-- Pilih layanan tujuan --</option>
                </select>
                <button type="button" class="qf-btn qf-btn-success" id="acBtnTransfer" disabled style="white-space:nowrap;">
                  <i data-lucide="arrow-right-left" style="width:16px;height:16px;"></i>
                  <span>Alihkan</span>
                </button>
              </div>
              <div id="acRecallLimitNotice" style="display:none;margin-top:10px;padding:10px 12px;border-radius:10px;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.38);color:#fca5a5;font-size:12px;font-weight:600;line-height:1.45;">
                Batas toleransi panggil ulang (3x) telah tercapai. Panggil Ulang &amp; Alih Layanan dikunci — silakan tekan <strong>Panggil Berikutnya</strong> untuk melewati antrian ini.
              </div>
            </div>
          </div>

          <div class="qf-card panel" style="display:flex;flex-direction:column;">
            <div class="panel-head">
              <h3>Daftar Antrian Menunggu</h3>
              <span class="qf-badge qf-badge-cyan mono" id="acWaitBadge">0 Menunggu</span>
            </div>
            <div class="wait-list" id="acWaitList">
              <div style="text-align:center;padding:30px;color:var(--qf-muted);font-size:13px;">Memuat daftar antrian...</div>
            </div>
          </div>
        </div>
      </section>

      <section class="section" id="tab-reports">
        <div class="qf-card panel">
          <div class="panel-head">
            <div>
              <h3>Filter Periode Laporan Antrian</h3>
              <div style="font-size:12px;color:var(--qf-muted);margin-top:2px;">Rentang pengambilan data minimal 1 hari (24 jam) dan maksimal 1 bulan (31 hari).</div>
            </div>
            <span class="qf-badge qf-badge-cyan mono" id="rpRangeBadge">1 Hari</span>
          </div>

          <div class="period-pills" id="rpPeriodPills">
            <button type="button" class="period-pill active" data-period="daily">Harian</button>
            <button type="button" class="period-pill" data-period="weekly">Mingguan (7 Hari)</button>
            <button type="button" class="period-pill" data-period="monthly">Bulanan</button>
            <button type="button" class="period-pill" data-period="custom">Rentang Khusus</button>
          </div>

          <div class="report-filter-row">
            <div id="rpDateBox">
              <label class="qf-label" for="rpDate" id="rpDateLabel">Pilih Tanggal</label>
              <input type="date" id="rpDate" class="qf-input mono">
            </div>
            <div id="rpMonthBox" style="display:none;">
              <label class="qf-label" for="rpMonth">Pilih Bulan</label>
              <input type="month" id="rpMonth" class="qf-input mono">
            </div>
            <div id="rpStartBox" style="display:none;">
              <label class="qf-label" for="rpStart">Tanggal Mulai</label>
              <input type="date" id="rpStart" class="qf-input mono">
            </div>
            <div id="rpEndBox" style="display:none;">
              <label class="qf-label" for="rpEnd">Tanggal Selesai</label>
              <input type="date" id="rpEnd" class="qf-input mono">
            </div>
            <div>
              <label class="qf-label" for="rpService">Cakupan Layanan</label>
              <select id="rpService" class="qf-select">
                <option value="0">Semua Layanan</option>
              </select>
            </div>
            <div class="report-filter-actions">
              <button type="button" class="qf-btn qf-btn-ghost" onclick="loadReportPreview()">
                <i data-lucide="search" style="width:16px;height:16px;"></i>
                <span>Pratinjau</span>
              </button>
              <button type="button" class="qf-btn qf-btn-primary" onclick="openPrintReport()">
                <i data-lucide="printer" style="width:16px;height:16px;"></i>
                <span>Cetak / Simpan PDF</span>
              </button>
            </div>
          </div>
        </div>

        <div class="kpi-grid">
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Total Tiket</div>
            <div class="mono kpi-val" style="color:#818cf8;" id="rpTotal">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Selesai</div>
            <div class="mono kpi-val" style="color:#34d399;" id="rpCompleted">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Menunggu / Aktif</div>
            <div class="mono kpi-val" style="color:#38bdf8;" id="rpWaiting">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Pengalihan</div>
            <div class="mono kpi-val" style="color:#f472b6;" id="rpTransfers">0</div>
          </div>
          <div class="qf-card kpi-card">
            <div class="kpi-lbl">Rata-Rata Tunggu</div>
            <div class="mono kpi-val" style="color:#fbbf24;" id="rpAvgWait">0 mnt</div>
          </div>
        </div>

        <div class="grid-2">
          <div class="qf-card panel">
            <div class="panel-head">
              <h3>Rekapitulasi Per Layanan</h3>
            </div>
            <div class="qf-table-wrap">
              <table class="qf-table">
                <thead>
                  <tr><th>Layanan</th><th>Total</th><th>Selesai</th><th>Menunggu</th><th>Rata Tunggu</th></tr>
                </thead>
                <tbody id="rpServiceTable"></tbody>
              </table>
            </div>
          </div>

          <div class="qf-card panel">
            <div class="panel-head">
              <h3>Rincian Antrian (Pratinjau)</h3>
              <span class="qf-badge qf-badge-indigo mono" id="rpRowCount">0 Data</span>
            </div>
            <div class="qf-table-wrap" style="max-height:360px;overflow-y:auto;">
              <table class="qf-table">
                <thead>
                  <tr><th>Tanggal</th><th>Tiket</th><th>Layanan</th><th>Loket / Tujuan</th><th>Status</th></tr>
                </thead>
                <tbody id="rpTicketTable"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <section class="section" id="tab-services">
        <div class="qf-card panel">
          <div class="panel-head">
            <h3>Daftar Layanan &amp; Suara Tujuan</h3>
            <button type="button" class="qf-btn qf-btn-primary qf-btn-sm" onclick="openServiceModal()">
              <i data-lucide="plus" style="width:15px;height:15px;"></i>
              <span>Tambah Layanan</span>
            </button>
          </div>
          <div class="qf-table-wrap">
            <table class="qf-table">
              <thead>
                <tr><th>Kode</th><th>Nama Layanan</th><th>Suara Tujuan</th><th>Status</th><th>Aksi</th></tr>
              </thead>
              <tbody id="servicesTable"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section class="section" id="tab-users">
        <div class="qf-card panel">
          <div class="panel-head">
            <div>
              <h3>Kelola Akun Administrator &amp; Petugas</h3>
              <div style="font-size:12px;color:var(--qf-muted);margin-top:2px;">Atur penugasan layanan dan nomor loket yang disebutkan saat panggilan untuk setiap petugas.</div>
            </div>
            <button type="button" class="qf-btn qf-btn-primary qf-btn-sm" onclick="openUserModal()">
              <i data-lucide="user-plus" style="width:15px;height:15px;"></i>
              <span>Tambah Petugas / Administrator</span>
            </button>
          </div>
          <div class="qf-table-wrap">
            <table class="qf-table">
              <thead>
                <tr><th>Nama Pengguna</th><th>Nama Lengkap</th><th>Peran</th><th>Layanan</th><th>Nomor Loket</th><th>Aksi</th></tr>
              </thead>
              <tbody id="usersTable"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section class="section" id="tab-ads">
        <div class="qf-card panel">
          <div class="panel-head">
            <h3>Unggah Video Iklan &amp; Informasi Layar</h3>
          </div>
          <form id="adUploadForm" class="form-grid" style="align-items:end;">
            <div>
              <label class="qf-label">Judul Video</label>
              <input type="text" id="adTitle" class="qf-input" placeholder="Contoh: Profil Layanan 2026">
            </div>
            <div>
              <label class="qf-label">Pilih Berkas Video</label>
              <input type="file" id="adFile" class="qf-input" accept="video/mp4,video/webm,video/ogg,video/quicktime" required>
            </div>
            <div>
              <button type="submit" class="qf-btn qf-btn-primary" id="adUploadBtn" style="width:100%;">
                <i data-lucide="upload" style="width:16px;height:16px;"></i>
                <span>Unggah Video</span>
              </button>
            </div>
          </form>
        </div>

        <div class="qf-card panel">
          <div class="panel-head">
            <h3>Daftar Video Aktif (Diputar Berulang dengan Suara pada Layar Antrian)</h3>
          </div>
          <div class="ad-grid" id="adsGrid"></div>
        </div>
      </section>

      <section class="section" id="tab-settings">
        <div class="grid-2">
          <div class="qf-card panel">
            <div class="panel-head"><h3>Identitas Profil Instansi</h3></div>
            <form id="settingsForm" style="display:flex;flex-direction:column;gap:14px;">
              <div>
                <label class="qf-label">Nama Instansi / Perusahaan</label>
                <input type="text" id="sOrgName" class="qf-input" required>
              </div>
              <div>
                <label class="qf-label">Keterangan / Slogan</label>
                <input type="text" id="sOrgSub" class="qf-input">
              </div>
              <div>
                <label class="qf-label">Alamat Instansi</label>
                <input type="text" id="sOrgAddr" class="qf-input">
              </div>
              <div>
                <label class="qf-label">Teks Berjalan (Layar Antrian &amp; Anjungan Tiket)</label>
                <textarea id="sRunning" rows="2" class="qf-textarea"></textarea>
              </div>
              <div>
                <label class="qf-label">Catatan Bawah Tiket</label>
                <input type="text" id="sTicketFoot" class="qf-input">
              </div>
              <div class="form-grid">
                <div>
                  <label class="qf-label">Volume Suara Panggilan (0 - 100%)</label>
                  <input type="number" step="5" min="0" max="100" id="sAudioVol" class="qf-input mono">
                </div>
                <div>
                  <label class="qf-label">Volume Video Iklan (0 - 100%)</label>
                  <input type="number" step="5" min="0" max="100" id="sAdVol" class="qf-input mono">
                </div>
                <div>
                  <label class="qf-label">Volume Video Saat Panggilan (0 - 100%)</label>
                  <input type="number" step="2" min="0" max="100" id="sAdDuckVol" class="qf-input mono">
                </div>
              </div>
              <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
                <input type="checkbox" id="sAutoPrint">
                <span>Otomatis cetak tiket saat pengunjung memilih layanan</span>
              </label>
              <button type="submit" class="qf-btn qf-btn-primary">
                <i data-lucide="save" style="width:16px;height:16px;"></i>
                <span>Simpan Pengaturan</span>
              </button>
            </form>
          </div>

          <div class="qf-card panel">
            <div class="panel-head"><h3>Logo Instansi</h3></div>
            <p style="font-size:13px;color:var(--qf-muted);line-height:1.55;margin-bottom:16px;">
              Logo ini ditampilkan sebagai identitas instansi pada <strong>Anjungan Tiket</strong> dan <strong>Layar Antrian</strong>. Ikon aplikasi tetap menggunakan logo resmi <strong>Qflow</strong>.
            </p>
            <div style="display:flex;align-items:center;gap:16px;padding:16px;border-radius:14px;background:rgba(255,255,255,0.03);border:1px solid var(--qf-border);margin-bottom:16px;">
              <img id="corpLogoPreview" src="<?= $e(!empty($settings['org_logo']) ? $url('/' . $settings['org_logo']) : $url('/assets/brand/qflow.png')) ?>" alt="Logo" style="width:74px;height:74px;object-fit:contain;border-radius:12px;background:rgba(255,255,255,0.05);padding:6px;">
              <div style="font-size:12.5px;color:var(--qf-muted);">
                Gunakan gambar berlatar transparan agar tampilan logo terlihat paling rapi pada Anjungan Tiket dan Layar Antrian.
              </div>
            </div>
            <form id="logoUploadForm" style="display:flex;flex-direction:column;gap:10px;">
              <input type="file" id="corpLogoFile" class="qf-input" accept="image/*" required>
              <div style="display:flex;gap:10px;">
                <button type="submit" class="qf-btn qf-btn-primary" style="flex:1;">Unggah Logo Instansi</button>
                <button type="button" class="qf-btn qf-btn-ghost" onclick="deleteCorporateLogo()">Hapus Logo</button>
              </div>
            </form>
          </div>
        </div>
      </section>

      <section class="section" id="tab-system">
        <div class="grid-2">
          <div class="qf-card panel">
            <div class="panel-head"><h3>Informasi Lisensi Perangkat</h3></div>
            <div class="sys-info-grid">
              <div class="sys-info-full">
                <div class="qf-label">ID Perangkat</div>
                <div class="mono sys-device-box"><?= $e($license['device_id'] ?? '-') ?></div>
              </div>
              <div>
                <div class="qf-label">Status Lisensi</div>
                <div class="sys-status-ok">Aktif &amp; Terverifikasi</div>
              </div>
              <div>
                <div class="qf-label">Waktu Aktivasi</div>
                <div class="mono sys-info-val" style="font-weight:600;"><?= $e($license['activated_at'] ?? '-') ?></div>
              </div>
              <div class="sys-info-full">
                <div class="qf-label">Penyimpanan Data</div>
                <div class="sys-info-val">Penyimpanan Lokal Perangkat (Aktif)</div>
              </div>
              <div>
                <div class="qf-label">Pengembang</div>
                <div class="sys-info-strong"><?= $e($license['developer'] ?? '-') ?></div>
              </div>
              <div>
                <div class="qf-label">Instansi Pengembang</div>
                <div class="sys-info-strong"><?= $e($license['company'] ?? '-') ?></div>
              </div>
              <div>
                <div class="qf-label">Situs Web</div>
                <?php if (!empty($license['website'])): ?>
                  <a href="<?= $e($license['website']) ?>" target="_blank" rel="noopener noreferrer" class="sys-info-link"><?= $e(preg_replace('#^https?://#', '', $license['website'])) ?></a>
                <?php else: ?>
                  <div class="sys-info-val">-</div>
                <?php endif; ?>
              </div>
              <div>
                <div class="qf-label">Versi Aplikasi</div>
                <div class="mono sys-info-val">Qflow <?= $e($license['version'] ?? '') ?></div>
              </div>
            </div>
          </div>

          <div class="qf-card panel warn-zone">
            <div class="panel-head"><h3 class="warn-title">Bersihkan Seluruh Riwayat Antrian</h3></div>
            <p class="warn-desc">
              Menghapus seluruh catatan antrian yang tersimpan sejak awal pemakaian hingga hari ini serta memadatkan ruang penyimpanan agar sistem tetap ringan dan aman. Layanan, petugas, profil instansi, video iklan, dan lisensi tidak akan terhapus.
            </p>
            <div class="sys-stat-grid">
              <div class="sys-stat-box">
                <div class="qf-label">Total Riwayat Tiket</div>
                <div class="mono sys-stat-val" style="color:#38bdf8;" id="sysTotalTickets">0</div>
              </div>
              <div class="sys-stat-box">
                <div class="qf-label">Panggilan &amp; Pengalihan</div>
                <div class="mono sys-stat-val" style="color:#fbbf24;" id="sysTotalLogs">0</div>
              </div>
              <div class="sys-stat-box">
                <div class="qf-label">Rentang Catatan</div>
                <div class="mono sys-stat-val" style="font-size:13px;" id="sysDateRange">Belum ada</div>
              </div>
              <div class="sys-stat-box">
                <div class="qf-label">Ukuran Penyimpanan</div>
                <div class="mono sys-stat-val" style="color:#34d399;" id="sysStorageSize">0 KB</div>
              </div>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
              <button type="button" class="qf-btn qf-btn-ghost" onclick="switchTab('reports')" style="flex:1;">
                <i data-lucide="file-bar-chart" style="width:16px;height:16px;"></i>
                <span>Cetak Laporan Dulu</span>
              </button>
              <button type="button" class="qf-btn qf-btn-warning" onclick="doPurgeAllHistory()" style="flex:1.2;">
                <i data-lucide="trash-2" style="width:16px;height:16px;"></i>
                <span>Bersihkan dari Nol</span>
              </button>
            </div>
          </div>
        </div>

        <div class="qf-card panel danger-zone">
          <div class="panel-head"><h3 class="danger-title">Pengaturan Ulang Pabrik</h3></div>
          <p class="danger-desc">
            Menghapus seluruh data antrian, riwayat pengalihan, layanan tambahan, akun petugas tambahan, video iklan, dan pengaturan instansi, lalu mengembalikannya ke pengaturan awal.
          </p>
          <div style="margin-bottom:12px;">
            <label class="qf-label">Ketik RESET untuk konfirmasi</label>
            <input type="text" id="factoryConfirm" class="qf-input mono" placeholder="Ketik RESET">
          </div>
          <label class="danger-check">
            <input type="checkbox" id="wipeLicenseCheck">
            <span>Ikut hapus aktivasi lisensi perangkat (harus memasukkan Kode Aktivasi ulang)</span>
          </label>
          <button type="button" class="qf-btn qf-btn-danger" onclick="doFactoryReset()" style="width:100%;">
            <i data-lucide="triangle-alert" style="width:16px;height:16px;"></i>
            <span>Jalankan Pengaturan Ulang Pabrik</span>
          </button>
        </div>
      </section>
    </main>
  </div>

  <div class="qf-modal-backdrop" id="serviceModal">
    <div class="qf-modal">
      <h3 style="font-size:18px;font-weight:800;margin-bottom:16px;" id="svcModalTitle">Tambah Layanan</h3>
      <form id="serviceForm" style="display:flex;flex-direction:column;gap:12px;">
        <input type="hidden" id="svcId">
        <div class="form-grid">
          <div>
            <label class="qf-label">Kode Huruf (A-Z)</label>
            <input type="text" id="svcCode" maxlength="1" class="qf-input mono" placeholder="A" required style="text-transform:uppercase;">
          </div>
          <div>
            <label class="qf-label">Warna Tampilan</label>
            <input type="color" id="svcColor" class="qf-input" value="#6366f1" style="height:44px;padding:4px;">
          </div>
        </div>
        <div>
          <label class="qf-label">Nama Layanan</label>
          <input type="text" id="svcName" class="qf-input" placeholder="Contoh: Poli Umum" required>
        </div>
        <div>
          <label class="qf-label">Deskripsi Singkat (Kiosk)</label>
          <input type="text" id="svcDesc" class="qf-input" placeholder="Layanan pemeriksaan dokter umum">
        </div>
        <div class="form-grid">
          <div>
            <label class="qf-label">Suara Tujuan Panggilan</label>
            <select id="svcAudio" class="qf-select">
              <?php foreach ($counterVoices as $cv): ?>
                <option value="<?= $e($cv) ?>"><?= $e($cv) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="qf-label">Urutan Tampil</label>
            <input type="number" id="svcOrder" class="qf-input mono" value="1">
          </div>
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
          <input type="checkbox" id="svcActive" checked>
          <span>Layanan Aktif</span>
        </label>
        <div style="display:flex;gap:10px;margin-top:8px;">
          <button type="submit" class="qf-btn qf-btn-primary" style="flex:1;">Simpan Layanan</button>
          <button type="button" class="qf-btn qf-btn-ghost" onclick="closeModal('serviceModal')">Batal</button>
        </div>
      </form>
    </div>
  </div>

  <div class="qf-modal-backdrop" id="userModal">
    <div class="qf-modal">
      <h3 style="font-size:18px;font-weight:800;margin-bottom:16px;" id="userModalTitle">Tambah Pengguna</h3>
      <form id="userForm" style="display:flex;flex-direction:column;gap:12px;">
        <input type="hidden" id="uId">
        <div class="form-grid">
          <div>
            <label class="qf-label">Nama Pengguna</label>
            <input type="text" id="uUsername" class="qf-input" required>
          </div>
          <div>
            <label class="qf-label">Peran</label>
            <select id="uRole" class="qf-select" onchange="toggleStaffFields()">
              <option value="staff">Petugas Loket</option>
              <option value="admin">Administrator</option>
            </select>
          </div>
        </div>
        <div>
          <label class="qf-label">Nama Lengkap</label>
          <input type="text" id="uFullName" class="qf-input" required>
        </div>
        <div>
          <label class="qf-label">Kata Sandi <span id="uPassHint" style="font-weight:400;text-transform:none;">(wajib untuk akun baru)</span></label>
          <input type="password" id="uPassword" class="qf-input" placeholder="Kosongkan jika tidak ingin mengubah kata sandi">
        </div>
        <div id="staffFields" class="form-grid">
          <div>
            <label class="qf-label">Ditugaskan ke Layanan</label>
            <select id="uServiceId" class="qf-select"></select>
          </div>
          <div>
            <label class="qf-label">Nomor Loket (Opsional)</label>
            <input type="number" min="1" max="999" id="uCounterNum" class="qf-input mono" placeholder="Kosongkan jika tanpa nomor">
          </div>
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
          <input type="checkbox" id="uActive" checked>
          <span>Akun Aktif</span>
        </label>
        <div style="display:flex;gap:10px;margin-top:8px;">
          <button type="submit" class="qf-btn qf-btn-primary" style="flex:1;">Simpan Pengguna</button>
          <button type="button" class="qf-btn qf-btn-ghost" onclick="closeModal('userModal')">Batal</button>
        </div>
      </form>
    </div>
  </div>

  <script>window.QFLOW_BASE_PATH = <?= json_encode($basePath) ?>;</script>
  <script src="<?= $e($url('/assets/js/qflow-common.js')) ?>"></script>
  <script src="<?= $e($url('/assets/js/audio-engine.js')) ?>"></script>
  <script>    if (window.lucide) lucide.createIcons();
    Qflow.initTheme('themeToggleBtn');
    Qflow.startClock('adminClock', 'adminClockDate');

    document.getElementById('adminClockBtn').addEventListener('click', () => {
      Qflow.openClockModal({
        subtitle: 'Panel Administrator',
        note: 'Tekan tombol Tutup atau klik area luar untuk kembali mengelola antrian.'
      });
    });

    let cachedServices = [];
    let cachedUsers = [];
    let acCurrentTicket = null;
    let acServicesList = [];
    let acBusy = false;

    const tabTitles = {
      overview: 'Ringkasan Antrian',
      caller: 'Panggil Antrian',
      reports: 'Laporan & Ekspor Antrian',
      services: 'Layanan & Tujuan',
      users: 'Petugas & Nomor Loket',
      ads: 'Video Iklan Layar',
      settings: 'Profil Instansi & Suara',
      system: 'Lisensi & Pengaturan Ulang',
    };

    function switchTab(tab) {
      document.querySelectorAll('.nav-item[data-tab]').forEach((b) => {
        b.classList.toggle('active', b.dataset.tab === tab);
      });
      document.querySelectorAll('.section').forEach((s) => s.classList.remove('active'));
      const target = document.getElementById('tab-' + tab);
      if (target) target.classList.add('active');
      document.getElementById('pageTitle').textContent = tabTitles[tab] || 'Panel Administrator';
      window.scrollTo(0, 0);

      try { localStorage.setItem('qflow_admin_tab', tab); } catch (_) {}
      if (window.history && history.replaceState) history.replaceState(null, '', '#' + tab);

      if (tab === 'overview') loadOverview();
      if (tab === 'caller') loadAdminCaller(true);
      if (tab === 'reports') initReportsTab();
      if (tab === 'services') loadServices();
      if (tab === 'users') loadUsers();
      if (tab === 'ads') loadAds();
      if (tab === 'settings') loadSettings();
      if (tab === 'system') loadSystemStorageInfo();
    }

    document.querySelectorAll('.nav-item[data-tab]').forEach((btn) => {
      btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });

    function closeModal(id) { document.getElementById(id).classList.remove('open'); }

    const sidebarEl = document.getElementById('sidebar');
    const sideBackdropEl = document.getElementById('sideBackdrop');
    function openDrawer() { sidebarEl.classList.add('open'); sideBackdropEl.classList.add('open'); }
    function closeDrawer() { sidebarEl.classList.remove('open'); sideBackdropEl.classList.remove('open'); }
    document.getElementById('menuFab').addEventListener('click', openDrawer);
    sideBackdropEl.addEventListener('click', closeDrawer);
    document.querySelectorAll('.sidebar .nav-item').forEach((b) => b.addEventListener('click', closeDrawer));
    window.addEventListener('resize', () => { if (window.innerWidth > 960) closeDrawer(); });

    async function loadOverview() {
      try {
        const res = await Qflow.api('/api/admin/overview');
        const d = res.data;
        document.getElementById('kTotal').textContent = d.stats.total_tickets;
        document.getElementById('kWaiting').textContent = d.stats.waiting;
        document.getElementById('kServing').textContent = d.stats.serving;
        document.getElementById('kCompleted').textContent = d.stats.completed;
        document.getElementById('kTransfers').textContent = d.stats.transfers;

        document.getElementById('ovServiceTable').innerHTML = (d.per_service || []).map((s) => `
          <tr>
            <td>
              <span class="qf-badge mono" style="background:${Qflow.esc(s.color)}22;color:${Qflow.esc(s.color)};border:1px solid ${Qflow.esc(s.color)}55;">${Qflow.esc(s.code)}</span>
              <strong style="margin-left:6px;">${Qflow.esc(s.name)}</strong>
            </td>
            <td class="mono" style="color:#38bdf8;font-weight:700;">${s.waiting}</td>
            <td class="mono" style="color:#fbbf24;font-weight:700;">${s.serving}</td>
            <td class="mono" style="color:#34d399;font-weight:700;">${s.completed}</td>
          </tr>
        `).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--qf-muted);">Belum ada layanan.</td></tr>';

        document.getElementById('ovTransferTable').innerHTML = (d.recent_transfers || []).map((tr) => `
          <tr>
            <td class="mono" style="font-weight:800;color:#fbbf24;">${Qflow.esc(tr.ticket_code)}</td>
            <td>${Qflow.esc(tr.from_service)} &rarr; <strong>${Qflow.esc(tr.to_service)}</strong></td>
            <td>${Qflow.esc(tr.staff_name || '-')}</td>
            <td class="mono" style="font-size:12px;color:var(--qf-muted);">${Qflow.esc((tr.created_at || '').slice(11, 19))}</td>
          </tr>
        `).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--qf-muted);">Belum ada pengalihan hari ini.</td></tr>';
      } catch (_) {}
    }

    async function resetTodayQueue() {
      const ok = await Qflow.confirm({
        title: 'Atur Ulang Antrian Hari Ini',
        message: 'Seluruh nomor antrian hari ini akan diatur ulang ke nol. Apakah Anda yakin ingin melanjutkan?',
        confirmText: 'Ya, Atur Ulang',
        variant: 'danger',
      });
      if (!ok) return;
      try {
        const res = await Qflow.api('/api/admin/queue/reset-today', { method: 'POST' });
        Qflow.toast('success', 'Berhasil', res.message);
        loadOverview();
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    }

    async function loadAdminCaller(syncAudioDefault = false) {
      try {
        const selSvcEl = document.getElementById('acService');
        const chosenId = Number(selSvcEl.value || 0);
        const res = await Qflow.api('/api/admin/caller/state?service_id=' + chosenId);
        const d = res.data;

        acCurrentTicket = d.current_ticket;
        acServicesList = d.services || [];

        const activeSvcId = Number(d.selected_service_id || 0);
        selSvcEl.innerHTML = acServicesList.map((s) =>
          `<option value="${s.id}" ${Number(s.id) === activeSvcId ? 'selected' : ''}>[${Qflow.esc(s.code)}] ${Qflow.esc(s.name)} (${Number(s.waiting_count || 0)} menunggu)</option>`
        ).join('');

        if (syncAudioDefault) {
          const svcObj = acServicesList.find((x) => Number(x.id) === activeSvcId);
          if (svcObj && svcObj.audio_counter) {
            document.getElementById('acCounterAudio').value = svcObj.audio_counter;
          }
        }

        const curCode = document.getElementById('acCurCode');
        const curMeta = document.getElementById('acCurMeta');
        const callBadge = document.getElementById('acCallBadge');
        const btnRecall = document.getElementById('acBtnRecall');
        const selTransfer = document.getElementById('acTransferTarget');
        const btnTransfer = document.getElementById('acBtnTransfer');
        const recallNotice = document.getElementById('acRecallLimitNotice');

        const maxRecall = Number(d.max_recall ?? 3);
        const recallCount = acCurrentTicket
          ? Number(acCurrentTicket.recall_count ?? Math.max(0, Number(acCurrentTicket.call_count || 1) - 1))
          : 0;
        const recallBlocked = Boolean(acCurrentTicket && (acCurrentTicket.recall_limit_reached || recallCount >= maxRecall));

        if (acCurrentTicket) {
          curCode.textContent = acCurrentTicket.ticket_code;
          if (recallBlocked) {
            callBadge.className = 'qf-badge qf-badge-red mono';
            callBadge.textContent = `Batas Recall ${recallCount}/${maxRecall}`;
          } else if (recallCount > 0) {
            callBadge.className = 'qf-badge qf-badge-amber mono';
            callBadge.textContent = `Recall: ${recallCount}/${maxRecall}`;
          } else {
            callBadge.className = 'qf-badge qf-badge-cyan mono';
            callBadge.textContent = 'Panggilan: 1x';
          }

          let meta = (acCurrentTicket.counter_label || acCurrentTicket.service_name) + ' · Dipanggil ' + (acCurrentTicket.called_at || '').slice(11, 19);
          if (Number(acCurrentTicket.is_transferred) && acCurrentTicket.transferred_from_name) {
            meta += ' · Alih layanan dari ' + acCurrentTicket.transferred_from_name;
          }
          curMeta.textContent = meta;

          const prevTarget = selTransfer.value;
          selTransfer.innerHTML = '<option value="">-- Pilih layanan tujuan --</option>' +
            (d.transfer_targets || []).map((t) => `<option value="${t.id}">[${Qflow.esc(t.code)}] ${Qflow.esc(t.name)}</option>`).join('');
          if (prevTarget && !recallBlocked) selTransfer.value = prevTarget;

          btnRecall.disabled = recallBlocked;
          selTransfer.disabled = recallBlocked;
          if (recallBlocked) {
            selTransfer.value = '';
            btnTransfer.disabled = true;
            recallNotice.style.display = 'block';
          } else {
            btnTransfer.disabled = !selTransfer.value;
            recallNotice.style.display = 'none';
          }
        } else {
          curCode.textContent = '---';
          callBadge.className = 'qf-badge qf-badge-cyan mono';
          callBadge.textContent = 'Panggilan: 0x';
          curMeta.textContent = 'Klik tombol Panggil Berikutnya untuk memanggil antrian dari layanan terpilih';
          btnRecall.disabled = true;
          selTransfer.disabled = true;
          btnTransfer.disabled = true;
          recallNotice.style.display = 'none';
        }

        const list = d.waiting_list || [];
        const totalWaiting = Number(d.waiting_count ?? list.length);
        document.getElementById('acWaitBadge').textContent = totalWaiting + ' Menunggu';
        const waitEl = document.getElementById('acWaitList');
        if (totalWaiting === 0 || !list.length) {
          waitEl.innerHTML = '<div style="text-align:center;padding:34px 16px;color:var(--qf-muted);font-size:13px;">Tidak ada antrian menunggu untuk layanan ini.</div>';
        } else {
          let html = list.map((w, idx) => `
            <div class="wait-item ${Number(w.is_transferred) ? 'is-transfer' : ''}">
              <div style="display:flex;align-items:center;gap:12px;">
                <span class="mono" style="font-size:12px;color:var(--qf-muted);width:22px;">#${idx + 1}</span>
                <div>
                  <div class="mono" style="font-size:18px;font-weight:800;">${Qflow.esc(w.ticket_code)}</div>
                  ${Number(w.is_transferred) ? `<div style="font-size:11px;color:#fcd34d;font-weight:600;">Alih layanan dari ${Qflow.esc(w.transferred_from_name || 'Layanan lain')}</div>` : ''}
                </div>
              </div>
              <div style="text-align:right;">
                ${Number(w.is_transferred) ? '<span class="qf-badge qf-badge-amber">PRIORITAS</span>' : '<span class="qf-badge qf-badge-indigo">MENUNGGU</span>'}
                <div style="font-size:11px;color:var(--qf-muted);margin-top:4px;">${Qflow.esc((w.created_at || '').slice(11, 19))}</div>
              </div>
            </div>
          `).join('');
          if (totalWaiting > list.length) {
            html += `<div style="text-align:center;padding:10px 12px;font-size:12px;color:var(--qf-muted);border-top:1px dashed var(--qf-border);">Menampilkan ${list.length} antrian terdepan dari total ${totalWaiting} menunggu (+${totalWaiting - list.length} lainnya)</div>`;
          }
          waitEl.innerHTML = html;
        }
      } catch (_) {}
    }

    document.getElementById('acService').addEventListener('change', () => {
      const chosenId = Number(document.getElementById('acService').value || 0);
      const svcObj = acServicesList.find((x) => Number(x.id) === chosenId);
      if (svcObj && svcObj.audio_counter) {
        document.getElementById('acCounterAudio').value = svcObj.audio_counter;
      }
      loadAdminCaller(false);
    });

    document.getElementById('acTransferTarget').addEventListener('change', (e) => {
      const recallBlocked = Boolean(acCurrentTicket && acCurrentTicket.recall_limit_reached);
      document.getElementById('acBtnTransfer').disabled = !acCurrentTicket || recallBlocked || !e.target.value;
    });

    document.getElementById('acBtnCall').addEventListener('click', async () => {
      if (acBusy) return;
      acBusy = true;
      try {
        const res = await Qflow.api('/api/admin/caller/call', {
          method: 'POST',
          body: {
            service_id: Number(document.getElementById('acService').value || 0),
            counter_audio: document.getElementById('acCounterAudio').value,
            counter_number: document.getElementById('acCounterNumber').value || null,
          },
        });
        Qflow.toast(res.ticket ? 'success' : 'info', res.ticket ? 'Memanggil ' + res.ticket.ticket_code : 'Info Antrian', res.message);
        await loadAdminCaller(false);
      } catch (err) {
        Qflow.toast('error', 'Gagal Memanggil', err.message);
      } finally {
        acBusy = false;
      }
    });

    document.getElementById('acBtnRecall').addEventListener('click', async () => {
      if (acBusy || !acCurrentTicket || acCurrentTicket.recall_limit_reached) return;
      acBusy = true;
      try {
        const res = await Qflow.api('/api/admin/caller/recall', {
          method: 'POST',
          body: {
            counter_audio: document.getElementById('acCounterAudio').value,
            counter_number: document.getElementById('acCounterNumber').value || null,
          },
        });
        if (res.ticket && res.ticket.recall_limit_reached) {
          Qflow.toast('warning', 'Batas Recall Tercapai (3/3)', 'Recall & Alih Layanan dikunci. Gunakan Panggil Berikutnya jika pengunjung belum hadir.');
        } else {
          Qflow.toast('info', 'Panggil Ulang ' + acCurrentTicket.ticket_code, res.message);
        }
        await loadAdminCaller(false);
      } catch (err) {
        Qflow.toast('error', 'Gagal Panggil Ulang', err.message);
        await loadAdminCaller(false);
      } finally {
        acBusy = false;
      }
    });

    document.getElementById('acBtnTransfer').addEventListener('click', async () => {
      const targetId = Number(document.getElementById('acTransferTarget').value || 0);
      if (acBusy || !acCurrentTicket || acCurrentTicket.recall_limit_reached || !targetId) return;
      acBusy = true;
      try {
        const res = await Qflow.api('/api/admin/caller/transfer', {
          method: 'POST',
          body: { target_service_id: targetId },
        });
        Qflow.toast('success', 'Pengalihan Berhasil', res.message);
        document.getElementById('acTransferTarget').value = '';
        await loadAdminCaller(false);
      } catch (err) {
        Qflow.toast('error', 'Gagal Mengalihkan', err.message);
        await loadAdminCaller(false);
      } finally {
        acBusy = false;
      }
    });

    async function loadServices() {
      const res = await Qflow.api('/api/admin/services');
      cachedServices = res.services || [];
      document.getElementById('servicesTable').innerHTML = cachedServices.map((s) => `
        <tr>
          <td><span class="qf-badge mono" style="background:${Qflow.esc(s.color)}22;color:${Qflow.esc(s.color)};border:1px solid ${Qflow.esc(s.color)}55;font-size:13px;">${Qflow.esc(s.code)}</span></td>
          <td>
            <strong>${Qflow.esc(s.name)}</strong>
            <div style="font-size:11.5px;color:var(--qf-muted);">${Qflow.esc(s.description || '')}</div>
          </td>
          <td>
            <span class="qf-badge qf-badge-cyan">${Qflow.esc(s.audio_counter)}</span>
            <button type="button" class="qf-btn qf-btn-ghost qf-btn-sm" style="margin-left:6px;padding:4px 8px;" onclick="testVoice('${Qflow.esc(s.code)}','${Qflow.esc(s.audio_counter)}')" title="Uji Suara">Uji Suara</button>
          </td>
          <td>${Number(s.is_active) ? '<span class="qf-badge qf-badge-green">Aktif</span>' : '<span class="qf-badge qf-badge-red">Nonaktif</span>'}</td>
          <td>
            <button type="button" class="qf-btn qf-btn-ghost qf-btn-sm" onclick="openServiceModal(${s.id})">Ubah</button>
            <button type="button" class="qf-btn qf-btn-danger qf-btn-sm" onclick="deleteService(${s.id})">Hapus</button>
          </td>
        </tr>
      `).join('');
    }

    function testVoice(code, counterAudio) {
      QflowAudioEngine.unlock();
      QflowAudioEngine.enqueue([
        'assets/audio/no_antrian.wav',
        'assets/audio/prefix/' + code + '.wav',
        'assets/audio/numbers/1.wav',
        'assets/audio/counters/' + encodeURIComponent(counterAudio + '.wav'),
      ]);
      Qflow.toast('info', 'Uji Suara', `Memutar contoh panggilan: ${code}-001 menuju ${counterAudio}`);
    }

    function openServiceModal(id = 0) {
      const s = cachedServices.find((x) => Number(x.id) === Number(id));
      document.getElementById('svcModalTitle').textContent = s ? 'Ubah Layanan' : 'Tambah Layanan Baru';
      document.getElementById('svcId').value = s ? s.id : '';
      document.getElementById('svcCode').value = s ? s.code : '';
      document.getElementById('svcName').value = s ? s.name : '';
      document.getElementById('svcDesc').value = s ? (s.description || '') : '';
      document.getElementById('svcAudio').value = s ? s.audio_counter : 'Loket';
      document.getElementById('svcColor').value = s ? s.color : '#6366f1';
      document.getElementById('svcOrder').value = s ? s.sort_order : (cachedServices.length + 1);
      document.getElementById('svcActive').checked = s ? Boolean(Number(s.is_active)) : true;
      document.getElementById('serviceModal').classList.add('open');
    }

    document.getElementById('serviceForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await Qflow.api('/api/admin/services', {
          method: 'POST',
          body: {
            id: Number(document.getElementById('svcId').value || 0),
            code: document.getElementById('svcCode').value.trim().toUpperCase(),
            name: document.getElementById('svcName').value.trim(),
            description: document.getElementById('svcDesc').value.trim(),
            audio_counter: document.getElementById('svcAudio').value,
            color: document.getElementById('svcColor').value,
            sort_order: Number(document.getElementById('svcOrder').value || 0),
            is_active: document.getElementById('svcActive').checked ? 1 : 0,
          },
        });
        Qflow.toast('success', 'Berhasil', res.message);
        closeModal('serviceModal');
        loadServices();
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    });

    async function deleteService(id) {
      const ok = await Qflow.confirm({
        title: 'Hapus Layanan',
        message: 'Layanan ini beserta seluruh data antrian yang terkait akan dihapus. Lanjutkan?',
        confirmText: 'Ya, Hapus',
        variant: 'danger',
      });
      if (!ok) return;
      try {
        const res = await Qflow.api('/api/admin/services/' + id, { method: 'DELETE' });
        Qflow.toast('success', 'Berhasil', res.message);
        loadServices();
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    }

    async function loadUsers() {
      if (!cachedServices.length) {
        const sr = await Qflow.api('/api/admin/services');
        cachedServices = sr.services || [];
      }
      const res = await Qflow.api('/api/admin/users');
      cachedUsers = res.users || [];
      document.getElementById('usersTable').innerHTML = cachedUsers.map((u) => `
        <tr>
          <td class="mono" style="font-weight:700;">${Qflow.esc(u.username)}</td>
          <td>${Qflow.esc(u.full_name)}</td>
          <td><span class="qf-badge ${u.role === 'admin' ? 'qf-badge-indigo' : 'qf-badge-cyan'}">${u.role === 'admin' ? 'ADMINISTRATOR' : 'PETUGAS'}</span></td>
          <td>${u.service_name ? `[${Qflow.esc(u.service_code)}] ${Qflow.esc(u.service_name)}` : '<span style="color:var(--qf-muted);">-</span>'}</td>
          <td>${u.counter_number ? `<span class="qf-badge qf-badge-amber mono">${Qflow.esc(u.audio_counter || 'Loket')} ${u.counter_number}</span>` : '<span style="color:var(--qf-muted);">Tanpa nomor</span>'}</td>
          <td>
            <button type="button" class="qf-btn qf-btn-ghost qf-btn-sm" onclick="openUserModal(${u.id})">Ubah</button>
            <button type="button" class="qf-btn qf-btn-danger qf-btn-sm" onclick="deleteUser(${u.id})">Hapus</button>
          </td>
        </tr>
      `).join('');
    }

    function toggleStaffFields() {
      const isStaff = document.getElementById('uRole').value === 'staff';
      document.getElementById('staffFields').style.display = isStaff ? 'grid' : 'none';
    }

    async function openUserModal(id = 0) {
      if (!cachedServices.length) {
        const sr = await Qflow.api('/api/admin/services');
        cachedServices = sr.services || [];
      }
      document.getElementById('uServiceId').innerHTML = cachedServices.map((s) =>
        `<option value="${s.id}">[${Qflow.esc(s.code)}] ${Qflow.esc(s.name)} (${Qflow.esc(s.audio_counter)})</option>`
      ).join('');

      const u = cachedUsers.find((x) => Number(x.id) === Number(id));
      document.getElementById('userModalTitle').textContent = u ? 'Ubah Pengguna' : 'Tambah Petugas / Administrator';
      document.getElementById('uId').value = u ? u.id : '';
      document.getElementById('uUsername').value = u ? u.username : '';
      document.getElementById('uFullName').value = u ? u.full_name : '';
      document.getElementById('uPassword').value = '';
      document.getElementById('uRole').value = u ? u.role : 'staff';
      document.getElementById('uServiceId').value = u && u.service_id ? u.service_id : (cachedServices[0]?.id || '');
      document.getElementById('uCounterNum').value = (u && u.counter_number !== null) ? u.counter_number : '';
      document.getElementById('uActive').checked = u ? Boolean(Number(u.is_active)) : true;
      toggleStaffFields();
      document.getElementById('userModal').classList.add('open');
    }

    document.getElementById('userForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await Qflow.api('/api/admin/users', {
          method: 'POST',
          body: {
            id: Number(document.getElementById('uId').value || 0),
            username: document.getElementById('uUsername').value.trim(),
            full_name: document.getElementById('uFullName').value.trim(),
            password: document.getElementById('uPassword').value,
            role: document.getElementById('uRole').value,
            service_id: document.getElementById('uServiceId').value || null,
            counter_number: document.getElementById('uCounterNum').value || null,
            is_active: document.getElementById('uActive').checked ? 1 : 0,
          },
        });
        Qflow.toast('success', 'Berhasil', res.message);
        closeModal('userModal');
        loadUsers();
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    });

    async function deleteUser(id) {
      const ok = await Qflow.confirm({
        title: 'Hapus Pengguna',
        message: 'Akun pengguna ini akan dihapus secara permanen. Lanjutkan?',
        confirmText: 'Ya, Hapus',
        variant: 'danger',
      });
      if (!ok) return;
      try {
        const res = await Qflow.api('/api/admin/users/' + id, { method: 'DELETE' });
        Qflow.toast('success', 'Berhasil', res.message);
        loadUsers();
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    }

    async function loadAds() {
      const res = await Qflow.api('/api/admin/ads');
      const grid = document.getElementById('adsGrid');
      const list = res.videos || [];
      if (!list.length) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:30px;color:var(--qf-muted);font-size:13px;">Belum ada video iklan yang diunggah.</div>';
        return;
      }
      grid.innerHTML = list.map((v) => `
        <div class="ad-item">
          <video src="${Qflow.url('/assets/uploads/ads/' + encodeURIComponent(v.filename))}" controls preload="metadata"></video>
          <div class="ad-item-body">
            <div style="min-width:0;">
              <div style="font-weight:700;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${Qflow.esc(v.title)}</div>
              <div class="mono" style="font-size:11px;color:var(--qf-muted);">${Qflow.formatBytes(v.file_size)}</div>
            </div>
            <button type="button" class="qf-btn qf-btn-danger qf-btn-sm" onclick="deleteAd(${v.id})">Hapus</button>
          </div>
        </div>
      `).join('');
    }

    document.getElementById('adUploadForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fileInput = document.getElementById('adFile');
      if (!fileInput.files.length) return;
      const btn = document.getElementById('adUploadBtn');
      btn.disabled = true;
      btn.querySelector('span').textContent = 'Mengunggah...';
      try {
        const fd = new FormData();
        fd.append('title', document.getElementById('adTitle').value.trim());
        fd.append('video', fileInput.files[0]);
        const res = await Qflow.api('/api/admin/ads', { method: 'POST', body: fd });
        Qflow.toast('success', 'Berhasil', res.message);
        document.getElementById('adUploadForm').reset();
        loadAds();
      } catch (err) {
        Qflow.toast('error', 'Unggah Gagal', err.message);
      } finally {
        btn.disabled = false;
        btn.querySelector('span').textContent = 'Unggah Video';
      }
    });

    async function deleteAd(id) {
      const ok = await Qflow.confirm({
        title: 'Hapus Video Iklan',
        message: 'Video iklan ini akan dihapus secara permanen dari layar antrian. Lanjutkan?',
        confirmText: 'Ya, Hapus',
        variant: 'danger',
      });
      if (!ok) return;
      try {
        const res = await Qflow.api('/api/admin/ads/' + id, { method: 'DELETE' });
        Qflow.toast('success', 'Berhasil', res.message);
        loadAds();
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    }

    async function loadSettings() {
      const res = await Qflow.api('/api/admin/settings');
      const s = res.settings || {};
      document.getElementById('sOrgName').value = s.org_name || '';
      document.getElementById('sOrgSub').value = s.org_subtitle || '';
      document.getElementById('sOrgAddr').value = s.org_address || '';
      document.getElementById('sRunning').value = s.running_text || '';
      document.getElementById('sTicketFoot').value = s.ticket_footer || '';
      document.getElementById('sAudioVol').value = Math.round(Number(s.audio_volume || 1) * 100);
      document.getElementById('sAdVol').value = Math.round(Number(s.ad_volume || 0.65) * 100);
      document.getElementById('sAdDuckVol').value = Math.round(Number(s.ad_duck_volume || 0.08) * 100);
      document.getElementById('sAutoPrint').checked = s.auto_print === '1';
      document.getElementById('corpLogoPreview').src = s.org_logo ? Qflow.url('/' + s.org_logo) : Qflow.url('/assets/brand/qflow.png');
    }

    document.getElementById('settingsForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const clamp01 = (v) => Math.max(0, Math.min(1, Number(v || 0) / 100)).toFixed(2);
      try {
        const res = await Qflow.api('/api/admin/settings', {
          method: 'POST',
          body: {
            org_name: document.getElementById('sOrgName').value.trim(),
            org_subtitle: document.getElementById('sOrgSub').value.trim(),
            org_address: document.getElementById('sOrgAddr').value.trim(),
            running_text: document.getElementById('sRunning').value.trim(),
            ticket_footer: document.getElementById('sTicketFoot').value.trim(),
            audio_volume: clamp01(document.getElementById('sAudioVol').value),
            ad_volume: clamp01(document.getElementById('sAdVol').value),
            ad_duck_volume: clamp01(document.getElementById('sAdDuckVol').value),
            auto_print: document.getElementById('sAutoPrint').checked ? '1' : '0',
          },
        });
        Qflow.toast('success', 'Tersimpan', res.message);
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    });

    document.getElementById('logoUploadForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const f = document.getElementById('corpLogoFile');
      if (!f.files.length) return;
      try {
        const fd = new FormData();
        fd.append('logo', f.files[0]);
        const res = await Qflow.api('/api/admin/settings/logo', { method: 'POST', body: fd });
        Qflow.toast('success', 'Berhasil', res.message);
        document.getElementById('corpLogoPreview').src = Qflow.url('/' + res.logo);
        f.value = '';
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    });

    async function deleteCorporateLogo() {
      const ok = await Qflow.confirm({
        title: 'Hapus Logo Instansi',
        message: 'Logo instansi akan dihapus dan tampilan akan kembali menggunakan logo standar. Lanjutkan?',
        confirmText: 'Ya, Hapus',
        variant: 'warning',
      });
      if (!ok) return;
      try {
        const res = await Qflow.api('/api/admin/settings/logo', { method: 'DELETE' });
        Qflow.toast('success', 'Berhasil', res.message);
        document.getElementById('corpLogoPreview').src = Qflow.url('/assets/brand/qflow.png');
      } catch (err) {
        Qflow.toast('error', 'Gagal', err.message);
      }
    }

    let rpInitialized = false;
    let rpPeriod = 'daily';

    function syncReportInputs() {
      document.querySelectorAll('#rpPeriodPills .period-pill').forEach((b) => {
        b.classList.toggle('active', b.dataset.period === rpPeriod);
      });
      document.getElementById('rpDateBox').style.display = (rpPeriod === 'daily' || rpPeriod === 'weekly') ? 'block' : 'none';
      document.getElementById('rpDateLabel').textContent = rpPeriod === 'weekly' ? 'Tanggal Akhir (7 Hari)' : 'Pilih Tanggal';
      document.getElementById('rpMonthBox').style.display = rpPeriod === 'monthly' ? 'block' : 'none';
      document.getElementById('rpStartBox').style.display = rpPeriod === 'custom' ? 'block' : 'none';
      document.getElementById('rpEndBox').style.display = rpPeriod === 'custom' ? 'block' : 'none';
    }

    function buildReportQuery() {
      const dateVal = document.getElementById('rpDate').value;
      const monthVal = document.getElementById('rpMonth').value;
      const startVal = document.getElementById('rpStart').value;
      const endVal = document.getElementById('rpEnd').value;
      const svcId = document.getElementById('rpService').value || '0';

      if (rpPeriod === 'custom') {
        if (!startVal || !endVal) {
          throw new Error('Tanggal mulai dan tanggal selesai wajib diisi.');
        }
        const d1 = new Date(startVal + 'T00:00:00');
        const d2 = new Date(endVal + 'T00:00:00');
        if (d2 < d1) {
          throw new Error('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }
        const days = Math.round((d2 - d1) / 86400000) + 1;
        if (days < 1 || days > 31) {
          throw new Error('Rentang laporan minimal 1 hari (24 jam) dan maksimal 1 bulan (31 hari).');
        }
      }

      const qs = new URLSearchParams({
        period: rpPeriod,
        date: dateVal,
        month: monthVal,
        start: startVal,
        end: endVal,
        service_id: svcId,
      });
      return qs.toString();
    }

    async function initReportsTab() {
      if (!rpInitialized) {
        rpInitialized = true;
        const now = new Date();
        const yyyy = now.getFullYear();
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');
        const todayStr = `${yyyy}-${mm}-${dd}`;
        document.getElementById('rpDate').value = todayStr;
        document.getElementById('rpMonth').value = `${yyyy}-${mm}`;
        document.getElementById('rpStart').value = todayStr;
        document.getElementById('rpEnd').value = todayStr;

        if (!cachedServices.length) {
          try {
            const sr = await Qflow.api('/api/admin/services');
            cachedServices = sr.services || [];
          } catch (_) {}
        }
        const sel = document.getElementById('rpService');
        sel.innerHTML = '<option value="0">Semua Layanan</option>' + cachedServices.map((s) =>
          `<option value="${s.id}">[${Qflow.esc(s.code)}] ${Qflow.esc(s.name)}</option>`
        ).join('');

        document.querySelectorAll('#rpPeriodPills .period-pill').forEach((btn) => {
          btn.addEventListener('click', () => {
            rpPeriod = btn.dataset.period;
            syncReportInputs();
            if (rpPeriod !== 'custom') {
              loadReportPreview();
            }
          });
        });
      }
      syncReportInputs();
      loadReportPreview();
    }

    async function loadReportPreview() {
      let query = '';
      try {
        query = buildReportQuery();
      } catch (err) {
        Qflow.toast('error', 'Rentang Tidak Sesuai', err.message);
        return;
      }

      try {
        const res = await Qflow.api('/api/admin/reports/preview?' + query);
        const d = res.data;
        const m = d.meta;
        const sum = d.summary;

        document.getElementById('rpRangeBadge').textContent = `${m.start} s/d ${m.end} (${m.days} Hari)`;
        document.getElementById('rpTotal').textContent = sum.total_tickets;
        document.getElementById('rpCompleted').textContent = sum.completed;
        document.getElementById('rpWaiting').textContent = Number(sum.waiting) + Number(sum.serving);
        document.getElementById('rpTransfers').textContent = sum.transfers;
        document.getElementById('rpAvgWait').textContent = Number(sum.avg_wait_minutes || 0).toFixed(1) + ' mnt';

        document.getElementById('rpServiceTable').innerHTML = (d.per_service || []).map((s) => `
          <tr>
            <td><strong>[${Qflow.esc(s.code)}] ${Qflow.esc(s.name)}</strong></td>
            <td class="mono">${s.total}</td>
            <td class="mono" style="color:#34d399;">${s.completed}</td>
            <td class="mono" style="color:#38bdf8;">${s.waiting}</td>
            <td class="mono">${s.avg_wait_minutes !== null ? Number(s.avg_wait_minutes).toFixed(1) + ' mnt' : '-'}</td>
          </tr>
        `).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--qf-muted);">Tidak ada data layanan.</td></tr>';

        const statusLabel = { completed: 'Selesai', serving: 'Dilayani', waiting: 'Menunggu' };
        const statusCls = { completed: 'qf-badge-green', serving: 'qf-badge-amber', waiting: 'qf-badge-cyan' };
        const rows = d.tickets || [];
        document.getElementById('rpRowCount').textContent = rows.length + ' Data';
        document.getElementById('rpTicketTable').innerHTML = rows.slice(0, 150).map((t) => `
          <tr>
            <td class="mono" style="font-size:12px;">${Qflow.esc(t.queue_date)}</td>
            <td class="mono" style="font-weight:800;">${Qflow.esc(t.ticket_code)}</td>
            <td>${Qflow.esc(t.service_name)}</td>
            <td>${Qflow.esc(t.counter_label || '-')}</td>
            <td><span class="qf-badge ${statusCls[t.status] || 'qf-badge-indigo'}">${statusLabel[t.status] || Qflow.esc(t.status)}</span></td>
          </tr>
        `).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--qf-muted);">Belum ada data antrian pada periode ini.</td></tr>';
      } catch (err) {
        Qflow.toast('error', 'Gagal Memuat Laporan', err.message);
      }
    }

    function openPrintReport() {
      try {
        const query = buildReportQuery();
        window.open(Qflow.url('/reports/print?' + query), '_blank');
      } catch (err) {
        Qflow.toast('error', 'Rentang Tidak Sesuai', err.message);
      }
    }

    async function loadSystemStorageInfo() {
      try {
        const res = await Qflow.api('/api/admin/queue/storage-info');
        const d = res.data || {};
        document.getElementById('sysTotalTickets').textContent = d.total_tickets ?? 0;
        document.getElementById('sysTotalLogs').textContent = Number(d.total_calls || 0) + Number(d.total_transfers || 0);
        document.getElementById('sysDateRange').textContent = d.first_date
          ? (d.first_date === d.last_date ? d.first_date : `${d.first_date} s/d ${d.last_date}`)
          : 'Belum ada catatan';
        document.getElementById('sysStorageSize').textContent = Qflow.formatBytes(d.storage_bytes || 0);
      } catch (_) {}
    }

    async function doPurgeAllHistory() {
      const ok = await Qflow.confirm({
        title: 'Bersihkan Seluruh Riwayat Antrian',
        message: 'Seluruh catatan nomor antrian dari awal hingga hari ini akan dihapus dan penomoran dimulai kembali dari nol. Layanan, petugas, video iklan, profil instansi, dan lisensi tetap aman. Lanjutkan?',
        confirmText: 'Ya, Bersihkan Semua',
        variant: 'warning',
      });
      if (!ok) return;
      try {
        const res = await Qflow.api('/api/admin/queue/purge-all', { method: 'POST' });
        Qflow.toast('success', 'Pembersihan Selesai', res.message);
        await loadSystemStorageInfo();
      } catch (err) {
        Qflow.toast('error', 'Pembersihan Gagal', err.message);
      }
    }

    async function doFactoryReset() {
      const confirmTxt = document.getElementById('factoryConfirm').value.trim();
      const wipeLicense = document.getElementById('wipeLicenseCheck').checked;
      if (confirmTxt.toUpperCase() !== 'RESET') {
        Qflow.toast('error', 'Konfirmasi Salah', 'Ketik RESET untuk melanjutkan.');
        return;
      }
      const ok = await Qflow.confirm({
        title: 'Konfirmasi Pengaturan Ulang Pabrik',
        message: 'Seluruh data antrian, layanan, petugas, video iklan, dan pengaturan instansi akan dikembalikan ke kondisi awal. Tindakan ini tidak dapat dibatalkan.',
        confirmText: 'Ya, Atur Ulang Pabrik',
        variant: 'danger',
      });
      if (!ok) return;
      try {
        const res = await Qflow.api('/api/admin/factory-reset', {
          method: 'POST',
          body: { confirm: confirmTxt, wipe_license: wipeLicense },
        });
        Qflow.toast('success', 'Pengaturan Ulang Selesai', res.message);
        setTimeout(() => {
          window.location.href = wipeLicense ? Qflow.url('/activate') : Qflow.url('/logout');
        }, 1200);
      } catch (err) {
        Qflow.toast('error', 'Pengaturan Ulang Gagal', err.message);
      }
    }

    (function restoreLastTab() {
      let tab = (location.hash || '').replace('#', '');
      if (!tabTitles[tab]) {
        try { tab = localStorage.getItem('qflow_admin_tab') || ''; } catch (_) { tab = ''; }
      }
      if (tabTitles[tab] && tab !== 'overview') {
        switchTab(tab);
      } else {
        loadOverview();
      }
    })();
    setInterval(() => {
      if (document.getElementById('tab-overview').classList.contains('active')) {
        loadOverview();
      } else if (document.getElementById('tab-caller').classList.contains('active')) {
        loadAdminCaller(false);
      }
    }, 3000);
  </script>
</body>
</html>
