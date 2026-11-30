window.QflowAudioEngine = (function () {
  const queue = [];
  let isPlaying = false;
  let unlocked = false;
  let voiceVolume = 1.0;
  let onStateChange = null;
  let sharedAudioCtx = null;

  function setOptions(opts = {}) {
    if (typeof opts.voiceVolume === 'number' && !Number.isNaN(opts.voiceVolume)) {
      voiceVolume = Math.max(0, Math.min(1, opts.voiceVolume));
    }
    if (typeof opts.onStateChange === 'function') {
      onStateChange = opts.onStateChange;
    }
  }

  function unlock() {
    unlocked = true;
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (AudioCtx) {
        if (!sharedAudioCtx) {
          sharedAudioCtx = new AudioCtx();
        }
        if (sharedAudioCtx.state === 'suspended') {
          sharedAudioCtx.resume();
        }
      }
    } catch (_) {}
    if (!isPlaying && queue.length > 0) {
      processNext();
    }
  }

  function isUnlocked() {
    return unlocked;
  }

  function enqueue(playlist, meta = {}) {
    if (!Array.isArray(playlist) || playlist.length === 0) return;
    queue.push({ playlist, meta });
    if (!isPlaying) {
      processNext();
    }
  }

  function playSingleFile(src) {
    return new Promise((resolve) => {
      const audio = new Audio(Qflow.url(src));
      audio.volume = voiceVolume;
      audio.preload = 'auto';

      let settled = false;
      const done = () => {
        if (settled) return;
        settled = true;
        audio.onended = null;
        audio.onerror = null;
        resolve();
      };

      audio.onended = done;
      audio.onerror = done;

      const p = audio.play();
      if (p && typeof p.catch === 'function') {
        p.catch(() => done());
      }

      setTimeout(done, 10000);
    });
  }

  async function processNext() {
    if (isPlaying || queue.length === 0) return;
    isPlaying = true;

    if (onStateChange) onStateChange(true, queue[0].meta);

    while (queue.length > 0) {
      const item = queue.shift();
      if (onStateChange) onStateChange(true, item.meta);

      for (const file of item.playlist) {
        await playSingleFile(file);
      }

      await new Promise((r) => setTimeout(r, 450));
    }

    isPlaying = false;
    if (onStateChange) onStateChange(false, null);
  }

  return { setOptions, unlock, isUnlocked, enqueue };
})();
