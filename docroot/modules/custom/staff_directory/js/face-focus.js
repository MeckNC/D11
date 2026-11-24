/**
 * @file
 * Staff directory 1.2.0: "Photo focus" in the block form.
 *
 * The dot marks the center of the round card photo. When a photo is picked
 * or changed, face detection (MediaPipe Tasks Vision, BlazeFace short range,
 * bundled with this module in js/vendor/mediapipe) runs here, in the
 * editor's browser, and puts the dot on the largest face. The photo is never
 * sent anywhere: it comes from this site (the staff_directory.focus_image
 * route) and is read in the browser. The detector is loaded with import()
 * only when this form needs it; site visitors never load any of it.
 */
((Drupal, once) => {
  'use strict';

  const detectors = {};
  const results = new Map();

  /**
   * Loads the face detector once (WebAssembly SIMD build only).
   */
  function detector(vendor) {
    if (!detectors[vendor]) {
      detectors[vendor] = import(`${vendor}/vision_bundle.mjs`)
        .then((vision) => vision.FaceDetector.createFromOptions(
          {
            wasmLoaderPath: `${vendor}/vision_wasm_internal.js`,
            wasmBinaryPath: `${vendor}/vision_wasm_internal.wasm`,
          },
          {
            baseOptions: {
              modelAssetPath: `${vendor}/blaze_face_short_range.tflite`,
              delegate: 'CPU',
            },
            runningMode: 'IMAGE',
            minDetectionConfidence: 0.5,
          },
        ))
        .catch((error) => {
          delete detectors[vendor];
          throw error;
        });
    }
    return detectors[vendor];
  }

  /**
   * Face boxes in an image or canvas, in its own pixels.
   */
  function boxes(det, source) {
    return (det.detect(source).detections || [])
      .map((d) => d.boundingBox)
      .filter((b) => b && b.width > 0 && b.height > 0);
  }

  /**
   * Finds the largest face; resolves to {x, y} in percent, or null.
   */
  async function findFace(vendor, img) {
    const key = img.currentSrc || img.src;
    if (results.has(key)) {
      return results.get(key);
    }
    const det = await detector(vendor);
    const w = img.naturalWidth;
    const h = img.naturalHeight;
    let found = boxes(det, img);
    // Wide (or tall) photos: the detector squeezes the whole photo into a
    // small square, so small faces get lost. Try square parts too.
    if (!found.length && Math.max(w, h) / Math.min(w, h) > 1.15) {
      const side = Math.min(w, h);
      const long = Math.max(w, h);
      const scale = Math.min(1, 640 / side);
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(side * scale);
      canvas.height = canvas.width;
      const ctx = canvas.getContext('2d');
      const steps = [0, (long - side) / 2, long - side];
      steps.forEach((offset) => {
        const sx = w > h ? offset : 0;
        const sy = w > h ? 0 : offset;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, sx, sy, side, side, 0, 0, canvas.width, canvas.height);
        boxes(det, canvas).forEach((b) => {
          found.push({
            originX: sx + b.originX / scale,
            originY: sy + b.originY / scale,
            width: b.width / scale,
            height: b.height / scale,
          });
        });
      });
    }
    let result = null;
    if (found.length) {
      found = found.sort((a, b) => b.width * b.height - a.width * a.height);
      const b = found[0];
      result = {
        x: ((b.originX + b.width / 2) / w) * 100,
        y: ((b.originY + b.height / 2) / h) * 100,
      };
    }
    results.set(key, result);
    return result;
  }

  const clamp = (n) => Math.round(Math.max(0, Math.min(100, n)) * 10) / 10;
  const pct = (n) => String(Math.round(n * 10) / 10);

  function init(fs) {
    const $ = (sel) => fs.querySelector(sel);
    const id = fs.dataset.sdirFf;
    const img = $('[data-sdir-ff-img]');
    const stage = $('[data-sdir-ff-stage]');
    const dot = $('[data-sdir-ff-dot]');
    const round = $('[data-sdir-ff-round]');
    const status = $('[data-sdir-ff-status]');
    const coords = $('[data-sdir-ff-coords]');
    const reset = $('[data-sdir-ff-reset]');
    const inputs = {
      x: fs.querySelector(`[data-sdir-ff-x="${id}"]`),
      y: fs.querySelector(`[data-sdir-ff-y="${id}"]`),
      mode: fs.querySelector(`[data-sdir-ff-mode="${id}"]`),
    };
    const messages = JSON.parse(fs.dataset.messages);
    const icons = JSON.parse(fs.dataset.icons);
    const where = fs.dataset.where;
    const vendor = fs.dataset.vendor;
    const state = {
      x: parseFloat(fs.dataset.x) || 50,
      y: Number.isNaN(parseFloat(fs.dataset.y)) ? 20 : parseFloat(fs.dataset.y),
      mode: inputs.mode ? inputs.mode.value : fs.dataset.mode,
      // What the status line says: a mode, "legacy", "detect" or "error".
      status: '',
    };
    if (!['auto', 'manual', 'none', 'detect'].includes(state.mode)) {
      state.mode = '';
    }
    state.status = state.mode || 'legacy';

    function text(x, y) {
      return where.replace('@x', Math.round(x)).replace('@y', Math.round(y));
    }

    function draw() {
      const { x, y } = state;
      dot.style.left = `${x}%`;
      dot.style.top = `${y}%`;
      dot.setAttribute('aria-valuenow', Math.round(x));
      dot.setAttribute('aria-valuetext', text(x, y));
      round.style.objectPosition = `${pct(x)}% ${pct(y)}%`;
      coords.textContent = `${Drupal.t('Focus:')} ${text(x, y)}`;
      const m = messages[state.status] || messages.legacy;
      const cls = `sdir-ff__status sdir-ff__status--${m[0]}`;
      if (status.dataset.state !== state.status) {
        status.dataset.state = state.status;
        status.className = cls;
        // Icons are this module's own markup (data-icons); the text is
        // set as text.
        status.innerHTML = icons[m[1]] || '';
        const span = document.createElement('span');
        span.textContent = m[2];
        status.appendChild(span);
      }
      const legacy = state.mode === '';
      reset.hidden = !(state.mode === 'manual' || legacy);
      reset.querySelector('span').textContent = legacy ? fs.dataset.find : fs.dataset.reset;
      if (inputs.mode) {
        inputs.mode.value = state.mode;
        inputs.x.value = legacy ? '' : pct(x);
        inputs.y.value = legacy ? '' : pct(y);
      }
    }

    function setManual(x, y) {
      state.x = clamp(x);
      state.y = clamp(y);
      state.mode = 'manual';
      state.status = 'manual';
      draw();
    }

    async function detect() {
      state.mode = 'detect';
      state.status = 'detect';
      draw();
      try {
        if (!img.complete || !img.naturalWidth) {
          await new Promise((resolve, reject) => {
            img.addEventListener('load', resolve, { once: true });
            img.addEventListener('error', reject, { once: true });
          });
        }
        if (!img.naturalWidth) {
          throw new Error('The photo did not load.');
        }
        const face = await findFace(vendor, img);
        if (state.mode !== 'detect') {
          // The editor moved the dot while the detector was loading.
          return;
        }
        if (face) {
          state.x = clamp(face.x);
          state.y = clamp(face.y);
          state.mode = 'auto';
          state.status = 'auto';
        }
        else {
          state.x = 50;
          state.y = 20;
          state.mode = 'none';
          state.status = 'none';
        }
      }
      catch (error) {
        if (state.mode !== 'detect') {
          return;
        }
        // Could not read the photo (or the browser cannot run the detector).
        state.x = 50;
        state.y = 20;
        state.mode = 'none';
        state.status = 'error';
        if (window.console) {
          window.console.warn('Staff directory photo focus:', error && error.message ? error.message : error);
        }
      }
      draw();
    }

    img.addEventListener('error', () => {
      stage.classList.add('is-broken');
      if (state.mode !== 'detect' && state.mode !== 'manual') {
        state.status = 'error';
        draw();
      }
    });

    dot.addEventListener('keydown', (e) => {
      const step = e.shiftKey ? 10 : 1;
      const moves = {
        ArrowLeft: [-step, 0],
        ArrowRight: [step, 0],
        ArrowUp: [0, -step],
        ArrowDown: [0, step],
        Home: [-100, 0],
        End: [100, 0],
        PageUp: [0, -10],
        PageDown: [0, 10],
      };
      const move = moves[e.key];
      if (!move) {
        return;
      }
      e.preventDefault();
      setManual(state.x + move[0], state.y + move[1]);
    });

    stage.addEventListener('pointerdown', (e) => {
      if (e.button !== 0) {
        return;
      }
      e.preventDefault();
      const rect = stage.getBoundingClientRect();
      const move = (ev) => setManual(((ev.clientX - rect.left) / rect.width) * 100, ((ev.clientY - rect.top) / rect.height) * 100);
      move(e);
      dot.focus({ preventScroll: true });
      stage.setPointerCapture(e.pointerId);
      const up = () => {
        stage.removeEventListener('pointermove', move);
        stage.removeEventListener('pointerup', up);
        stage.removeEventListener('pointercancel', up);
      };
      stage.addEventListener('pointermove', move);
      stage.addEventListener('pointerup', up);
      stage.addEventListener('pointercancel', up);
    });

    reset.addEventListener('click', () => {
      detect();
      dot.focus({ preventScroll: true });
    });

    // Keep the card preview's name and job title in step with the form.
    const item = fs.closest('.mk-builder__item');
    if (item) {
      const field = (name) => item.querySelector(`input[name$="[${name}]"]`);
      const first = field('first');
      const last = field('last');
      const title = field('title');
      const nameEl = $('[data-sdir-ff-name]');
      const titleEl = $('[data-sdir-ff-title]');
      const sync = () => {
        if (first && last) {
          nameEl.textContent = `${first.value} ${last.value}`.trim();
        }
        if (title) {
          titleEl.textContent = title.value.trim();
        }
      };
      [first, last, title].forEach((el) => el && el.addEventListener('input', sync));
    }

    if (img.complete && !img.naturalWidth) {
      stage.classList.add('is-broken');
      if (state.mode !== 'detect' && state.mode !== 'manual') {
        state.status = 'error';
      }
    }
    draw();
    if (state.mode === 'detect') {
      detect();
    }
  }

  Drupal.behaviors.staffDirectoryFaceFocus = {
    attach(context) {
      once('sdir-ff', '[data-sdir-ff]', context).forEach(init);
    },
  };
})(Drupal, once);
