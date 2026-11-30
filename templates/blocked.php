<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Akses Diblokir · Qflow</title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/qflow.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/blocked.css')) ?>">
</head>
<body>
  <div class="blk-bg" aria-hidden="true"></div>

  <div class="blk-card">
    <div class="blk-bar"></div>
    <div class="blk-body">
      <div class="blk-brand">
        <img src="<?= $e($url('/assets/brand/qflow.png')) ?>" alt="Qflow">
        <span>Qflow</span>
      </div>

      <div class="blk-icon" aria-hidden="true">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          <line x1="15" y1="9" x2="9" y2="15"/>
          <line x1="9" y1="9" x2="15" y2="15"/>
        </svg>
      </div>

      <h1 class="blk-title">Akses Aplikasi Diblokir</h1>
      <p class="blk-desc">
        Sistem keamanan Qflow mendeteksi bahwa berkas keaslian lisensi resmi tidak ditemukan atau telah mengalami perubahan. Demi keamanan dan perlindungan hak cipta, seluruh layanan aplikasi dihentikan sementara.
      </p>

      <div class="blk-notice">
        Kembalikan berkas lisensi resmi yang asli atau hubungi pengembang resmi untuk memulihkan akses aplikasi.
      </div>

      <div class="blk-foot">
        <span><?= $e($company ?? 'Gautavaris DigiSoft HUB') ?></span>
        <?php if (!empty($website)): ?>
          <a href="<?= $e($website) ?>" target="_blank" rel="noopener noreferrer"><?= $e(preg_replace('#^https?://#', '', $website)) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
