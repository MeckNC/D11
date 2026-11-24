/**
 * @file
 * TEST ONLY: native HLS player (hls.js, or Safari's own HLS) next to the
 * current Ravnur embed. One click plays with sound; if the browser refuses,
 * it retries muted and says so.
 */
((Drupal, drupalSettings, once) => {
  'use strict';

  const MPEGURL = 'application/vnd.apple.mpegurl';

  Drupal.behaviors.ravnurHlsTest = {
    attach(context) {
      once('rht', '[data-rht]', context).forEach((root) => {
        const cfg = drupalSettings.ravnurHlsTest || {};
        const channels = cfg.channels || {};
        const $ = (s) => root.querySelector(s);
        const video = $('[data-rht-video]');
        const poster = $('[data-rht-poster]');
        const play = $('[data-rht-play]');
        const playLabel = $('[data-rht-play-label]');
        const message = $('[data-rht-message]');
        const chStatus = $('[data-rht-channel-status]');
        const diag = $('[data-rht-diag-hls]');
        const iframe = $('[data-rht-iframe]');
        const iframeDiag = $('[data-rht-diag-iframe-text]');
        // Safari (iPhone/iPad/Mac) uses its own HLS; everything else uses
        // hls.js (Chrome 142+ also says it can play HLS natively, but then
        // hls.js caption rendering would not be exercised). ?engine=native
        // or ?engine=hlsjs forces one for testing.
        const force = new URLSearchParams(location.search).get('engine');
        const canNative = !!video.canPlayType(MPEGURL);
        const canHlsjs = !!(window.Hls && window.Hls.isSupported());
        const apple = /Apple/.test(navigator.vendor || '');
        const native = canNative && (force === 'native' || (force !== 'hlsjs' && (apple || !canHlsjs)));
        const hlsjs = !native && canHlsjs;
        let hls = null;
        let current = (root.querySelector('input[name="rht-channel"]:checked') || {}).value || 'ny1WRe';
        const live = {};
        let lastMsg = '';
        let level = '';

        const say = (el, text) => { el.textContent = text || ''; };

        // Live lookup through Drupal (Ravnur's API sends no CORS header).
        const lookup = (id) => {
          const url = (cfg.liveUrl || '').replace('CHANNEL', encodeURIComponent(id));
          live[id] = fetch(url, { headers: { Accept: 'application/json' } })
            .then((r) => r.json())
            .catch(() => ({ error: 'Lookup failed', source: null }));
          return live[id];
        };
        const sourceFor = (id) => {
          const c = channels[id] || {};
          if (!c.lookup) return Promise.resolve({ url: c.hls });
          return (live[id] || lookup(id)).then((j) => ({ url: j.source || null, json: j }));
        };

        const stop = () => {
          if (hls) { hls.destroy(); hls = null; }
          video.pause();
          video.removeAttribute('src');
          video.load();
          poster.hidden = false;
          say(message, '');
          level = '';
        };

        const tryPlay = () => {
          video.muted = false;
          const p = video.play();
          if (!p || !p.catch) return;
          p.then(() => say(message, '')).catch((e) => {
            if (e && e.name === 'NotAllowedError') {
              video.muted = true;
              video.play().then(() => say(message, 'Playing muted, use the volume to unmute.')).catch(() => {
                say(message, 'The browser blocked playback. Use the player controls to play.');
              });
            }
          });
        };

        const start = (url) => {
          poster.hidden = true;
          if (native) {
            video.src = url;
            tryPlay();
          }
          else if (hlsjs) {
            hls = new window.Hls({
              renderTextTrack: true,
              enableCEA708Captions: true,
              enableWebVTT: true,
              captionsTextTrack1Label: 'English (CC1)',
              captionsTextTrack1LanguageCode: 'en',
            });
            hls.on(window.Hls.Events.LEVEL_SWITCHED, (ev, d) => {
              const l = hls.levels[d.level];
              level = l ? `${l.height || '?'}p` : '';
            });
            hls.on(window.Hls.Events.ERROR, (ev, d) => {
              if (d.fatal) say(message, `Stream error: ${d.details}.`);
            });
            hls.loadSource(url);
            hls.attachMedia(video);
            // Called inside the click so the user gesture counts.
            tryPlay();
          }
          else {
            say(message, 'This browser cannot play HLS.');
            poster.hidden = false;
          }
          video.focus({ preventScroll: true });
        };

        play.addEventListener('click', () => {
          const c = channels[current] || {};
          if (!c.lookup) { start(c.hls); return; }
          sourceFor(current).then(({ url }) => {
            if (!url) { say(chStatus, `${c.label}: Not live right now.`); return; }
            start(url);
          });
        });

        const setChannel = (id) => {
          current = id;
          const c = channels[id] || {};
          stop();
          say(playLabel, `Play ${c.label}`);
          video.setAttribute('aria-label', `HLS test player: ${c.label}`);
          if (iframe) {
            iframe.src = c.embed;
            iframe.title = `Current Ravnur player: ${c.label}`;
          }
          lastMsg = '';
          say(chStatus, '');
          play.disabled = false;
          if (c.lookup) {
            say(chStatus, `${c.label}: checking whether it is live…`);
            lookup(id).then((j) => {
              if (current !== id) return;
              if (j.source) { say(chStatus, `${c.label}: Live now.`); }
              else {
                say(chStatus, `${c.label}: Not live right now.${j.error ? ' (' + j.error + ')' : ''}`);
                play.disabled = true;
              }
            });
          }
          updateIframeDiag();
        };

        root.querySelectorAll('input[name="rht-channel"]').forEach((r) => {
          r.addEventListener('change', () => { if (r.checked) setChannel(r.value); });
        });

        const tracks = () => {
          const out = [];
          for (let i = 0; i < video.textTracks.length; i++) {
            const t = video.textTracks[i];
            out.push(`${t.label || t.language || t.kind || 'track'} [${t.kind}, ${t.mode}, ${t.cues ? t.cues.length : 0} cues]`);
          }
          return out.length ? out.join('; ') : 'none';
        };
        const updateDiag = () => {
          const state = poster.hidden ? (video.paused ? 'paused' : (video.readyState < 3 ? 'buffering' : 'playing')) : 'not started';
          diag.textContent = `${state} · ${video.muted ? 'muted' : 'sound on'} (volume ${Math.round(video.volume * 100)}%) · text tracks: ${tracks()} · engine: ${native ? 'Safari native HLS' : (hlsjs ? 'hls.js ' + window.Hls.version : 'none')}${level ? ' · ' + level : ''} · channel ${current}`;
          root.dataset.rhtState = state;
          root.dataset.rhtMuted = String(video.muted);
        };
        const updateIframeDiag = () => {
          iframeDiag.textContent = `channel ${current} · autostart=1, mute=1 (Ravnur starts muted) · playing/muted/text tracks can't be read from this page (cross-origin)${lastMsg ? ' · last player message: ' + lastMsg : ''}`;
        };
        window.addEventListener('message', (e) => {
          if (!/\.ravnur\.com$/.test(new URL(e.origin, location.href).hostname || '')) return;
          lastMsg = (typeof e.data === 'string' ? e.data : JSON.stringify(e.data) || '').slice(0, 80);
          updateIframeDiag();
        });
        ['play', 'pause', 'playing', 'waiting', 'volumechange', 'loadedmetadata', 'canplay'].forEach((ev) => video.addEventListener(ev, updateDiag));
        video.textTracks.addEventListener('addtrack', updateDiag);
        video.textTracks.addEventListener('change', updateDiag);
        setInterval(updateDiag, 1000);
        updateDiag();
        updateIframeDiag();
        if ((channels[current] || {}).lookup) setChannel(current);
      });
    },
  };
})(Drupal, drupalSettings, once);
