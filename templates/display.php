<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Layar Antrian · <?= $e($settings['org_name'] ?? 'Qflow') ?></title>
  <link rel="icon" type="image/png" href="<?= $e($url('/assets/brand/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= $e($url('/assets/css/qflow.css')) ?>">
  <script src="<?= $e($url('/assets/vendor/lucide/lucide.min.js')) ?>"></script>
  <link rel="stylesheet" href="<?= $e($url('/assets/css/pages/display.css')) ?>">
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

  <div id="audioUnlockBar">
    <div class="qf-card unlock-box">
      <img src="<?= $e(!empty($settings['org_logo']) ? $url('/' . $settings['org_logo']) : $url('/assets/brand/qflow.png')) ?>" alt="Logo Instansi" style="width:68px;height:68px;object-fit:contain;margin-bottom:14px;">
      <h2 style="font-size:21px;font-weight:800;">Aktifkan Suara Layar Antrian</h2>
      <p style="font-size:13.5px;color:var(--qf-muted);margin:10px 0 22px;line-height:1.55;">
        Klik tombol di bawah untuk memulai tampilan layar sekaligus mengaktifkan <strong>suara panggilan antrian</strong> dan <strong>suara video informasi</strong>.
      </p>
      <button type="button" class="qf-btn qf-btn-primary" id="startDisplayBtn" style="width:100%;padding:14px;font-size:15px;">
        <i data-lucide="volume-2" style="width:19px;height:19px;"></i>
        <span>Mulai Layar Antrian &amp; Aktifkan Suara</span>
      </button>
    </div>
  </div>

  <div id="callSplash" aria-hidden="true">
    <div class="splash-inner" id="splashInner">
      <div class="splash-label" id="splashLabel">Nomor Antrian</div>
      <div class="mono splash-code" id="splashCode">---</div>
      <div class="splash-counter" id="splashCounter">-</div>
      <div class="splash-service" id="splashService"></div>
    </div>
  </div>

  <div class="disp-shell">
    <header class="disp-header">
      <div class="disp-org">
        <div class="disp-org-logo" id="orgLogoBox">
          <?php if (!empty($settings['org_logo'])): ?>
            <img src="<?= $e($url('/' . $settings['org_logo'])) ?>" alt="Logo Instansi">
          <?php else: ?>
            <img src="<?= $e($url('/assets/brand/qflow.png')) ?>" alt="Logo Instansi">
          <?php endif; ?>
        </div>
        <div>
          <div style="font-size:21px;font-weight:800;" id="orgName"><?= $e($settings['org_name'] ?? 'Instansi') ?></div>
          <div style="font-size:12.5px;color:var(--qf-muted);" id="orgSubtitle"><?= $e($settings['org_subtitle'] ?? '') ?></div>
        </div>
      </div>

      <div class="disp-right">
        <button type="button" class="qf-btn qf-btn-ghost qf-btn-sm" onclick="toggleFullscreen()" title="Layar Penuh">
          <i data-lucide="maximize" style="width:15px;height:15px;"></i>
          <span>Layar Penuh</span>
        </button>
        <div class="disp-clock">
          <div class="mono disp-time" id="dispTime">--:--:--</div>
          <div class="disp-date" id="dispDate">...</div>
        </div>
      </div>
    </header>

    <main class="disp-main">
      <div class="disp-top">
        <div class="col-left">
          <div class="now-card" id="nowCard">
            <div class="now-label">Nomor Antrian Dipanggil</div>
            <div class="mono now-code" id="nowCode">---</div>
            <div class="now-counter" id="nowCounter">Menunggu Panggilan</div>
            <div class="now-service" id="nowService">Silakan menunggu nomor antrian Anda</div>
          </div>

          <div class="qf-card panel-box">
            <div class="panel-title">
              <span>Sedang Dilayani</span>
              <span class="qf-badge qf-badge-green" id="activeCountBadge">0 Aktif</span>
            </div>
            <div class="active-grid" id="activeGrid"></div>
          </div>
        </div>

        <div class="col-right">
          <div class="video-card" id="videoCard">
            <video id="adVideoPlayer" playsinline style="display:none;"></video>
            <div class="video-badge" id="videoBadge" style="display:none;">Media Informasi</div>
            <div class="video-placeholder" id="videoPlaceholder">
              <img id="videoPlaceholderLogo" src="<?= $e(!empty($settings['org_logo']) ? $url('/' . $settings['org_logo']) : $url('/assets/brand/qflow.png')) ?>" alt="Logo Instansi">
              <h3 style="font-size:18px;font-weight:800;color:#e2e8f0;">Layar Informasi</h3>
              <p style="font-size:13px;margin-top:5px;">Unggah video informasi melalui Panel Administrator untuk diputar secara otomatis pada layar ini.</p>
            </div>
          </div>

          <div class="wait-strip" id="waitStrip"></div>
        </div>
      </div>

      <section class="hist-panel" aria-label="Riwayat Panggilan Terbaru">
        <div class="hist-head">
          <span>Riwayat Panggilan Terbaru</span>
          <span class="qf-badge qf-badge-indigo mono" id="histCountBadge">0 / 5</span>
        </div>
        <div class="hist-grid" id="histList"></div>
      </section>
    </main>

    <footer class="disp-footer">
      <span class="qf-badge qf-badge-indigo">INFO</span>
      <div class="marquee-wrap">
        <div class="marquee-text" id="runningText"><?= $e($settings['running_text'] ?? '') ?></div>
      </div>
    </footer>
  </div>

  <script>window.QFLOW_BASE_PATH = <?= json_encode($basePath) ?>;</script>
  <script src="<?= $e($url('/assets/js/qflow-common.js')) ?>"></script>
  <script src="<?= $e($url('/assets/js/audio-engine.js')) ?>"></script>
  <script>    if (window.lucide) lucide.createIcons();
    Qflow.startClock('dispTime', 'dispDate');
    Qflow.setMarquee('runningText', <?= json_encode((string) ($settings['running_text'] ?? '')) ?>);

    let lastEventId = 0;
    let lastQueueDate = '';
    let lastOrgLogo = <?= json_encode((string) ($settings['org_logo'] ?? '')) ?>;
    let initialized = false;
    let adPlaylist = [];
    let adSignature = '';
    let adIndex = 0;
    let normalAdVol = 0.65;
    let duckAdVol = 0.08;
    let isAnnouncing = false;
    const activeRecallUntil = new Map();

    const videoEl = document.getElementById('adVideoPlayer');
    const videoPlaceholder = document.getElementById('videoPlaceholder');
    const videoBadge = document.getElementById('videoBadge');
    const nowCard = document.getElementById('nowCard');

    const splashEl = document.getElementById('callSplash');
    const splashInner = document.getElementById('splashInner');
    let splashHideTimer = null;
    let lastSplashKey = '';

    function showSplash(meta) {
      if (!meta || !meta.ticket_code) return;
      clearTimeout(splashHideTimer);
      document.getElementById('splashLabel').textContent = meta.event_type === 'recall' ? 'Panggilan Ulang' : 'Nomor Antrian';
      document.getElementById('splashCode').textContent = meta.ticket_code;
      document.getElementById('splashCounter').textContent = meta.counter_label || meta.service_name || '';
      document.getElementById('splashService').textContent = meta.service_name || '';
      splashEl.classList.add('show');

      const key = String(meta.id || '') + ':' + meta.ticket_code;
      if (key !== lastSplashKey) {
        lastSplashKey = key;
        splashInner.classList.remove('blink');
        void splashInner.offsetWidth;
        splashInner.classList.add('blink');
      }
    }

    function hideSplashSoon() {
      clearTimeout(splashHideTimer);
      splashHideTimer = setTimeout(() => {
        splashEl.classList.remove('show');
        lastSplashKey = '';
      }, 3000);
    }

    QflowAudioEngine.setOptions({
      voiceVolume: 1.0,
      onStateChange: (playing, meta) => {
        isAnnouncing = playing;
        nowCard.classList.toggle('ringing', playing);
        applyVideoVolume();
        if (playing) {
          showSplash(meta);
        } else {
          hideSplashSoon();
        }
      },
    });

    function applyVideoVolume() {
      if (!videoEl) return;
      videoEl.volume = isAnnouncing ? duckAdVol : normalAdVol;
    }

    function playAdAt(idx) {
      if (!adPlaylist.length) {
        videoEl.pause();
        videoEl.removeAttribute('src');
        videoEl.style.display = 'none';
        videoBadge.style.display = 'none';
        videoPlaceholder.style.display = 'block';
        return;
      }
      adIndex = idx % adPlaylist.length;
      const vid = adPlaylist[adIndex];
      const src = Qflow.url('/assets/uploads/ads/' + encodeURIComponent(vid.filename));
      videoPlaceholder.style.display = 'none';
      videoEl.style.display = 'block';
      videoBadge.style.display = 'inline-block';
      videoBadge.textContent = vid.title || 'Media Informasi';
      videoEl.src = src;
      videoEl.muted = false;
      applyVideoVolume();
      videoEl.play().catch(() => {

        videoEl.muted = true;
        videoEl.play().catch(() => {});
      });
    }

    videoEl.addEventListener('ended', () => {
      if (adPlaylist.length === 1) {
        videoEl.currentTime = 0;
        videoEl.play().catch(() => {});
      } else if (adPlaylist.length > 1) {
        playAdAt(adIndex + 1);
      }
    });

    videoEl.addEventListener('error', () => {
      if (adPlaylist.length > 1) {
        setTimeout(() => playAdAt(adIndex + 1), 1500);
      }
    });

    document.getElementById('startDisplayBtn').addEventListener('click', () => {
      QflowAudioEngine.unlock();
      document.getElementById('audioUnlockBar').style.display = 'none';
      if (adPlaylist.length > 0) {
        videoEl.muted = false;
        applyVideoVolume();
        videoEl.play().catch(() => {});
      }
    });

    function toggleFullscreen() {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(() => {});
      } else {
        document.exitFullscreen().catch(() => {});
      }
    }

    async function pollDisplay() {
      try {
        const pollUrl = initialized
          ? ('/api/display/state?after_event_id=' + lastEventId + '&queue_date=' + encodeURIComponent(lastQueueDate))
          : '/api/display/state';
        const res = await Qflow.api(pollUrl);
        const d = res.data;

        if (d.settings) {
          normalAdVol = Math.max(0, Math.min(1, Number(d.settings.ad_volume ?? 0.65)));
          duckAdVol = Math.max(0, Math.min(1, Number(d.settings.ad_duck_volume ?? 0.08)));
          QflowAudioEngine.setOptions({ voiceVolume: Number(d.settings.audio_volume ?? 1.0) });
          applyVideoVolume();

          Qflow.setMarquee('runningText', d.settings.running_text || '');
          document.getElementById('orgName').textContent = d.settings.org_name || 'Instansi';
          document.getElementById('orgSubtitle').textContent = d.settings.org_subtitle || '';

          const newLogo = d.settings.org_logo || '';
          if (newLogo !== lastOrgLogo) {
            lastOrgLogo = newLogo;
            const logoSrc = newLogo ? Qflow.url('/' + newLogo) : Qflow.url('/assets/brand/qflow.png');
            const logoBox = document.getElementById('orgLogoBox');
            if (logoBox) {
              logoBox.innerHTML = `<img src="${Qflow.esc(logoSrc)}" alt="Logo Instansi">`;
            }
            const phLogo = document.getElementById('videoPlaceholderLogo');
            if (phLogo) {
              phLogo.src = logoSrc;
            }
          }
        }

        const serverLatestId = Number(d.latest_event_id || 0);
        const serverDate = d.queue_date || '';

        if (!initialized) {
          lastEventId = serverLatestId;
          lastQueueDate = serverDate;
          initialized = true;
        } else {
          if ((serverDate && serverDate !== lastQueueDate) || serverLatestId < lastEventId) {
            lastEventId = 0;
            activeRecallUntil.clear();
          }
          if (serverDate) {
            lastQueueDate = serverDate;
          }

          if (Array.isArray(d.new_events) && d.new_events.length > 0) {
            for (const ev of d.new_events) {
              lastEventId = Math.max(lastEventId, Number(ev.id));
              if (ev.event_type === 'recall' && ev.ticket_id) {
                activeRecallUntil.set(String(ev.ticket_id), Date.now() + 15000);
              }
              if (Array.isArray(ev.playlist) && ev.playlist.length > 0) {
                QflowAudioEngine.enqueue(ev.playlist, ev);
              }
            }
          } else if (serverLatestId === 0) {
            lastEventId = 0;
          }
        }

        const nowMs = Date.now();
        for (const [k, exp] of activeRecallUntil.entries()) {
          if (exp <= nowMs) activeRecallUntil.delete(k);
        }

        const cur = d.current_call;
        if (cur) {
          document.getElementById('nowCode').textContent = cur.ticket_code;
          document.getElementById('nowCounter').textContent = cur.counter_label || cur.service_name;
          document.getElementById('nowService').textContent = cur.service_name + (Number(cur.is_transferred) ? ' · Alih Layanan' : '');
          nowCard.classList.toggle('is-recall', Number(cur.call_count || 1) > 1);
        } else {
          document.getElementById('nowCode').textContent = '---';
          document.getElementById('nowCounter').textContent = 'Menunggu Panggilan';
          document.getElementById('nowService').textContent = 'Silakan ambil nomor antrian pada anjungan tiket';
          nowCard.classList.remove('is-recall');
        }

        const active = d.active_serving || [];
        document.getElementById('activeCountBadge').textContent = active.length + ' Aktif';
        const activeGrid = document.getElementById('activeGrid');
        if (active.length === 0) {
          activeGrid.innerHTML = '<div class="active-empty">Belum ada loket yang sedang melayani</div>';
        } else {
          activeGrid.innerHTML = active.slice(0, 6).map((a) => {
            const isRecalling = Number(a.call_count || 1) > 1 || (activeRecallUntil.get(String(a.id)) || 0) > nowMs;
            return `
              <div class="active-tile ${isRecalling ? 'is-recalling' : ''}" style="--tile-color:${Qflow.esc(a.service_color || '#6366f1')}">
                <div class="mono active-tile-code">${Qflow.esc(a.ticket_code)}</div>
                <div>
                  <div class="active-tile-loc">${Qflow.esc(a.counter_label || a.service_name)}</div>
                  <div class="active-tile-svc">${Qflow.esc(a.service_name)}</div>
                </div>
              </div>
            `;
          }).join('');
        }

        const hist = (d.recent_calls || []).slice(0, 5);
        const histList = document.getElementById('histList');
        const histCountBadge = document.getElementById('histCountBadge');
        if (histCountBadge) histCountBadge.textContent = hist.length + ' / 5';
        const histSlots = [];
        for (let i = 0; i < 5; i++) {
          const h = hist[i];
          if (!h) {
            histSlots.push(`
              <div class="hist-card is-empty">
                <div class="hist-card-top">
                  <span class="mono hist-code-empty">---</span>
                  <span class="hist-slot-idx">#${i + 1}</span>
                </div>
                <div class="hist-card-bot">
                  <span class="hist-empty-lbl">Belum ada panggilan</span>
                </div>
              </div>
            `);
            continue;
          }
          const isRecall = h.event_type === 'recall';
          const recallTimes = Math.max(1, Number(h.attempt_count || 2) - 1);
          const isRecallingNow = isRecall && (h.ticket_status === 'serving' || (activeRecallUntil.get(String(h.ticket_id)) || 0) > nowMs);
          const badgeText = isRecall ? ('ULANG ' + recallTimes + 'x') : 'DIPANGGIL';
          histSlots.push(`
            <div class="hist-card${i === 0 ? ' is-latest' : ''}${isRecallingNow ? ' is-recalling' : ''}">
              <div class="hist-card-top">
                <span class="mono hist-code">${Qflow.esc(h.ticket_code)}</span>
                <span class="qf-badge ${isRecall ? 'qf-badge-amber' : 'qf-badge-cyan'} hist-badge">${badgeText}</span>
              </div>
              <div class="hist-card-bot">
                <span class="hist-loc">${Qflow.esc(h.counter_label)}</span>
                <span class="mono hist-time">${Qflow.esc((h.created_at || '').slice(11, 19))}</span>
              </div>
            </div>
          `);
        }
        histList.innerHTML = histSlots.join('');

        const svcs = d.services || [];
        document.getElementById('waitStrip').innerHTML = svcs.map((s) => `
          <div class="wait-pill" style="border-top:3px solid ${Qflow.esc(s.color || '#6366f1')}">
            <div>
              <div style="font-size:12px;font-weight:700;color:#e2e8f0;">${Qflow.esc(s.name)}</div>
              <div style="font-size:11px;color:var(--qf-muted);">Kode ${Qflow.esc(s.code)}</div>
            </div>
            <div class="mono" style="font-size:20px;font-weight:800;color:#38bdf8;">${Number(s.waiting_count || 0)}</div>
          </div>
        `).join('');

        const newAds = d.ad_videos || [];
        const sig = newAds.map((v) => v.id + ':' + v.filename).join('|');
        if (sig !== adSignature) {
          adSignature = sig;
          adPlaylist = newAds;
          playAdAt(0);
        }
      } catch (_) {}
    }

    pollDisplay();
    setInterval(pollDisplay, 1500);
  </script>
</body>
</html>
