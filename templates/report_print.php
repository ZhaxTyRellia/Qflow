<?php
$meta = $report['meta'];
$summary = $report['summary'];
$perService = $report['per_service'];
$daily = $report['daily_breakdown'];
$tickets = $report['tickets'];
$transfers = $report['transfers'];

$statusText = static function (string $s): string {
    return match ($s) {
        'completed' => 'Selesai',
        'serving'   => 'Sedang Dilayani',
        'waiting'   => 'Menunggu',
        'skipped'   => 'Dilewati',
        default     => $s,
    };
};

$logoSrc = !empty($settings['org_logo']) ? $url('/' . $settings['org_logo']) : $url('/assets/brand/qflow.png');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $e($meta['period_label']) ?> · Qflow</title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/report_print.css')) ?>">
</head>
<body>
  <div class="rp-toolbar">
    <div class="rp-toolbar-left">
      <img src="<?= $e($url('/assets/brand/favicon.png')) ?>" alt="Qflow">
      <span>Pratinjau Dokumen Laporan · <?= $e($meta['period_label']) ?></span>
    </div>
    <div class="rp-toolbar-actions">
      <button type="button" class="rp-btn rp-btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
      <button type="button" class="rp-btn rp-btn-ghost" onclick="window.close()">Tutup</button>
    </div>
  </div>

  <div class="rp-sheet">
    <header class="rp-letterhead">
      <img src="<?= $e($logoSrc) ?>" alt="Logo Instansi" class="rp-logo">
      <div>
        <div class="rp-org-name"><?= $e($settings['org_name'] ?? 'Nama Instansi Anda') ?></div>
        <div class="rp-org-sub"><?= $e($settings['org_subtitle'] ?? 'Antrian Digital untuk Instansi Layanan Publik') ?></div>
        <div class="rp-org-addr"><?= $e($settings['org_address'] ?? '') ?></div>
      </div>
    </header>

    <div class="rp-doc-head">
      <h1><?= $e($meta['period_label']) ?> Antrian Layanan</h1>
      <p>Periode <?= $e($meta['start']) ?> sampai <?= $e($meta['end']) ?> (<?= (int) $meta['days'] ?> hari)</p>
    </div>

    <div class="rp-meta-grid">
      <div>
        <div class="rp-meta-lbl">Jenis Laporan</div>
        <div class="rp-meta-val"><?= $e($meta['period_label']) ?></div>
      </div>
      <div>
        <div class="rp-meta-lbl">Rentang Tanggal</div>
        <div class="rp-meta-val mono"><?= $e($meta['start']) ?> s/d <?= $e($meta['end']) ?></div>
      </div>
      <div>
        <div class="rp-meta-lbl">Cakupan Layanan</div>
        <div class="rp-meta-val"><?= $e($meta['service_filter']) ?></div>
      </div>
      <div>
        <div class="rp-meta-lbl">Durasi</div>
        <div class="rp-meta-val"><?= (int) $meta['days'] ?> Hari</div>
      </div>
      <div>
        <div class="rp-meta-lbl">Dicetak Oleh</div>
        <div class="rp-meta-val"><?= $e($user['full_name'] ?? 'Administrator') ?></div>
      </div>
      <div>
        <div class="rp-meta-lbl">Waktu Cetak</div>
        <div class="rp-meta-val mono"><?= $e($meta['generated_at']) ?></div>
      </div>
    </div>

    <div class="rp-kpi-row">
      <div class="rp-kpi">
        <div class="rp-kpi-lbl">Total Tiket</div>
        <div class="rp-kpi-val mono"><?= (int) $summary['total_tickets'] ?></div>
      </div>
      <div class="rp-kpi">
        <div class="rp-kpi-lbl">Selesai</div>
        <div class="rp-kpi-val mono"><?= (int) $summary['completed'] ?></div>
      </div>
      <div class="rp-kpi">
        <div class="rp-kpi-lbl">Menunggu / Aktif</div>
        <div class="rp-kpi-val mono"><?= (int) $summary['waiting'] + (int) $summary['serving'] ?></div>
      </div>
      <div class="rp-kpi">
        <div class="rp-kpi-lbl">Pengalihan</div>
        <div class="rp-kpi-val mono"><?= (int) $summary['transfers'] ?></div>
      </div>
      <div class="rp-kpi">
        <div class="rp-kpi-lbl">Rata-Rata Tunggu</div>
        <div class="rp-kpi-val mono"><?= number_format((float) $summary['avg_wait_minutes'], 1) ?> mnt</div>
      </div>
    </div>

    <h2 class="rp-sec-title">1. Rekapitulasi Per Layanan</h2>
    <table class="rp-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Layanan</th>
          <th>Total Tiket</th>
          <th>Selesai</th>
          <th>Sedang Dilayani</th>
          <th>Menunggu</th>
          <th>Rata-Rata Tunggu</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($perService)): ?>
          <tr><td colspan="7" class="rp-empty">Tidak ada data layanan.</td></tr>
        <?php else: ?>
          <?php foreach ($perService as $sv): ?>
            <tr>
              <td class="mono"><strong><?= $e($sv['code']) ?></strong></td>
              <td><?= $e($sv['name']) ?></td>
              <td class="mono"><?= (int) $sv['total'] ?></td>
              <td class="mono"><?= (int) $sv['completed'] ?></td>
              <td class="mono"><?= (int) $sv['serving'] ?></td>
              <td class="mono"><?= (int) $sv['waiting'] ?></td>
              <td class="mono"><?= $sv['avg_wait_minutes'] !== null ? number_format((float) $sv['avg_wait_minutes'], 1) . ' mnt' : '-' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ((int) $meta['days'] > 1): ?>
      <h2 class="rp-sec-title">2. Rekapitulasi Harian</h2>
      <table class="rp-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Total Tiket</th>
            <th>Selesai</th>
            <th>Menunggu</th>
            <th>Alih Layanan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daily)): ?>
            <tr><td colspan="5" class="rp-empty">Belum ada transaksi antrian pada rentang tanggal ini.</td></tr>
          <?php else: ?>
            <?php foreach ($daily as $d): ?>
              <tr>
                <td class="mono"><?= $e($d['queue_date']) ?></td>
                <td class="mono"><?= (int) $d['total'] ?></td>
                <td class="mono"><?= (int) $d['completed'] ?></td>
                <td class="mono"><?= (int) $d['waiting'] ?></td>
                <td class="mono"><?= (int) $d['transferred'] ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <h2 class="rp-sec-title"><?= (int) $meta['days'] > 1 ? '3.' : '2.' ?> Rincian Data Antrian</h2>
    <table class="rp-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Tanggal</th>
          <th>Nomor Tiket</th>
          <th>Layanan</th>
          <th>Loket / Tujuan</th>
          <th>Petugas</th>
          <th>Jam Ambil</th>
          <th>Jam Panggil</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tickets)): ?>
          <tr><td colspan="9" class="rp-empty">Tidak ada data antrian pada periode ini.</td></tr>
        <?php else: ?>
          <?php foreach ($tickets as $idx => $t): ?>
            <tr>
              <td class="mono"><?= $idx + 1 ?></td>
              <td class="mono"><?= $e($t['queue_date']) ?></td>
              <td class="mono"><strong><?= $e($t['ticket_code']) ?></strong></td>
              <td>
                <?= $e($t['service_name']) ?>
                <?php if (!empty($t['is_transferred']) && !empty($t['transferred_from_name'])): ?>
                  <br><small>(Alih dari <?= $e($t['transferred_from_name']) ?>)</small>
                <?php endif; ?>
              </td>
              <td><?= $e($t['counter_label'] ?: '-') ?></td>
              <td><?= $e($t['staff_name'] ?: '-') ?></td>
              <td class="mono"><?= $e(substr((string) $t['created_at'], 11, 8)) ?></td>
              <td class="mono"><?= !empty($t['called_at']) ? $e(substr((string) $t['called_at'], 11, 8)) : '-' ?></td>
              <td><?= $e($statusText((string) $t['status'])) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if (!empty($transfers)): ?>
      <h2 class="rp-sec-title"><?= (int) $meta['days'] > 1 ? '4.' : '3.' ?> Riwayat Pengalihan Antar Layanan</h2>
      <table class="rp-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Waktu</th>
            <th>Nomor Tiket</th>
            <th>Dari Layanan</th>
            <th>Ke Layanan</th>
            <th>Petugas</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transfers as $idx => $tr): ?>
            <tr>
              <td class="mono"><?= $idx + 1 ?></td>
              <td class="mono"><?= $e($tr['created_at']) ?></td>
              <td class="mono"><strong><?= $e($tr['ticket_code']) ?></strong></td>
              <td><?= $e($tr['from_service']) ?></td>
              <td><?= $e($tr['to_service']) ?></td>
              <td><?= $e($tr['staff_name'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <div class="rp-sign-wrap">
      <div class="rp-sign-box">
        <div>Mengetahui,</div>
        <div>Penanggung Jawab Layanan</div>
        <div class="rp-sign-space"></div>
        <div class="rp-sign-name"><?= $e($user['full_name'] ?? 'Administrator') ?></div>
      </div>
    </div>

    <footer class="rp-footer">
      <span><?= $e($settings['org_name'] ?? 'Nama Instansi Anda') ?></span>
      <span>Dicetak melalui Qflow</span>
    </footer>
  </div>
</body>
</html>
