/**
 * @file
 * Meck hero: "Photo focus" in the block form.
 *
 * The dot marks what must stay in view when the hero photo is cropped. When
 * a photo is picked or changed, face detection (MediaPipe Tasks Vision,
 * BlazeFace short range and full range, bundled with this module in
 * js/vendor/mediapipe) runs here, in the editor's browser, and puts the dot
 * in the middle of all the faces it finds (the middle of the box around
 * them). No face: the middle of the photo. The photo is never sent anywhere:
 * it comes from this site (the meck_hero.focus_image route) and is read in
 * the browser. The detector is loaded with import() only when this form
 * needs it; site visitors never load any of it.
 *
 * Adapted from staff_directory 1.2.0 (js/face-focus.js).
 */
((Drupal, once) => {
  'use strict';

  const detectors = {};
  const results = new Map();

  /**
   * Loads one face detector once (WebAssembly SIMD build only).
   *
   * @param {string} vendor
   *   The js/vendor/mediapipe URL.
   * @param {string} model
   *   "short_range" (faces near the camera) or "full_range" (faces up to
   *   about 5 meters away: small faces in group and event photos).
   */
  function detector(vendor, model) {
    const key = `${vendor}|${model}`;
    if (!detectors[key]) {
      detectors[key] = import(`${vendor}/vision_bundle.mjs`)
        .then((vision) => vision.FaceDetector.createFromOptions(
          {
            wasmLoaderPath: `${vendor}/vision_wasm_internal.js`,
            wasmBinaryPath: `${vendor}/vision_wasm_internal.wasm`,
          },
          {
            baseOptions: {
              modelAssetPath: `${vendor}/blaze_face_${model}.tflite`,
              delegate: 'CPU',
            },
            runningMode: 'IMAGE',
            minDetectionConfidence: 0.5,
          },
        ))
        .catch((error) => {
          delete detectors[key];
          throw error;
        });
    }
    return detectors[key];
  }

  /**
   * Face boxes in an image or canvas: {x, y, w, h, score} in its pixels.
   */
  function boxes(det, source) {
    return (det.detect(source).detections || [])
      .filter((d) => d.boundingBox && d.boundingBox.width > 0 && d.boundingBox.height > 0)
      .map((d) => ({
        x: d.boundingBox.originX,
        y: d.boundingBox.originY,
        w: d.boundingBox.width,
        h: d.boundingBox.height,
        score: d.categories && d.categories[0] ? d.categories[0].score : 0.5,
      }));
  }

  /**
   * Overlap of two boxes (intersection over the smaller box).
   */
  function overlap(a, b) {
    const ix = Math.max(0, Math.min(a.x + a.w, b.x + b.w) - Math.max(a.x, b.x));
    const iy = Math.max(0, Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y));
    return (ix * iy) / Math.min(a.w * a.h, b.w * b.h);
  }

  /**
   * Square tiles over the photo: [sx, sy, side]. Two sizes: the photo's
   * short side (3 along the long side) and half of it (a grid that overlaps
   * by a third), so faces that are small in a wide photo get big enough for
   * the detector.
   */
  function tiles(w, h) {
    const list = [];
    const short = Math.min(w, h);
    const add = (side, overlapBy) => {
      const step = side * (1 - overlapBy);
      const nx = Math.max(1, Math.ceil((w - side) / step) + 1);
      const ny = Math.max(1, Math.ceil((h - side) / step) + 1);
      for (let i = 0; i < nx; i++) {
        for (let j = 0; j < ny; j++) {
          const sx = nx === 1 ? (w - side) / 2 : ((w - side) * i) / (nx - 1);
          const sy = ny === 1 ? (h - side) / 2 : ((h - side) * j) / (ny - 1);
          list.push([sx, sy, side]);
        }
      }
    };
    if (Math.max(w, h) / short > 1.15) {
      add(short, 0.5);
    }
    if (short >= 480) {
      add(short / 2, 1 / 3);
    }
    return list;
  }

  /**
   * Finds the faces; resolves to {x, y, count, faces} (percent), or null.
   */
  async function findFaces(vendor, img) {
    const key = img.currentSrc || img.src;
    if (results.has(key)) {
      return results.get(key);
    }
    const [shortRange, fullRange] = await Promise.all([
      detector(vendor, 'short_range'),
      detector(vendor, 'full_range').catch(() => null),
    ]);
    const w = img.naturalWidth;
    const h = img.naturalHeight;
    let found = boxes(shortRange, img);
    if (fullRange) {
      found = found.concat(boxes(fullRange, img));
    }
    // Small faces: look again in square tiles (higher bar: 0.65).
    const canvas = document.createElement('canvas');
    canvas.width = 640;
    canvas.height = 640;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    tiles(w, h).forEach(([sx, sy, side]) => {
      const scale = 640 / side;
      ctx.clearRect(0, 0, 640, 640);
      ctx.drawImage(img, sx, sy, side, side, 0, 0, 640, 640);
      [shortRange, fullRange].filter(Boolean).forEach((det) => {
        boxes(det, canvas).forEach((b) => {
          if (b.score >= 0.65) {
            found.push({
              x: sx + b.x / scale,
              y: sy + b.y / scale,
              w: b.w / scale,
              h: b.h / scale,
              score: b.score,
            });
          }
        });
      });
    });
    // The same face found more than once (two models, overlapping tiles):
    // keep the surest box and count how often it was found. A box found only
    // once with a middling score is usually a hand or a pattern, so a face
    // must be found at least twice, or once with a score of 0.85 or more.
    found.sort((a, b) => b.score - a.score);
    const same = (a, b) => {
      const ax = a.x + a.w / 2;
      const ay = a.y + a.h / 2;
      const bx = b.x + b.w / 2;
      const by = b.y + b.h / 2;
      return overlap(a, b) > 0.3
        || (bx > a.x && bx < a.x + a.w && by > a.y && by < a.y + a.h)
        || (ax > b.x && ax < b.x + b.w && ay > b.y && ay < b.y + b.h);
    };
    const groups = [];
    found.forEach((b) => {
      const g = groups.find((f) => same(f, b));
      if (g) {
        g.hits += 1;
      }
      else {
        groups.push({ ...b, hits: 1 });
      }
    });
    const faces = groups.filter((f) => f.hits >= 2 || f.score >= 0.85);
    // Faces far smaller than the biggest one are in the background (a crowd
    // behind the speaker): leave them out of the focus.
    const biggest = Math.max(0, ...faces.map((f) => f.w));
    const kept = faces.filter((f) => f.w >= biggest * 0.25);
    let result = null;
    if (kept.length) {
      // The middle of the box around all faces.
      const left = Math.min(...kept.map((f) => f.x));
      const top = Math.min(...kept.map((f) => f.y));
      const right = Math.max(...kept.map((f) => f.x + f.w));
      const bottom = Math.max(...kept.map((f) => f.y + f.h));
      result = {
        x: (((left + right) / 2) / w) * 100,
        y: (((top + bottom) / 2) / h) * 100,
        count: kept.length,
        faces: kept.map((f) => ({
          x: (f.x / w) * 100,
          y: (f.y / h) * 100,
          w: (f.w / w) * 100,
          h: (f.h / h) * 100,
        })),
      };
    }
    results.set(key, result);
    return result;
  }

  const clamp = (n) => Math.round(Math.max(0, Math.min(100, n)) * 10) / 10;
  const pct = (n) => String(Math.round(n * 10) / 10);

  /**
   * About where the text box covers the hero, in percent of the hero.
   *
   * Only the wide (desktop) preview has a box: phones show the photo above
   * the text band (1.3.0; no photo from 1.0.1 to 1.2.0). The phone sizes
   * are kept for tablets.
   *
   * Same sizes as the meck theme's hero text box: desktop (a 1248 x 552
   * hero) max 49% wide, 2.63rem from the right, 1.25rem from the bottom,
   * 1.5rem x 1.875rem padding; phone (375 x 552) 1rem from the sides,
   * 1.75rem from the bottom, 1.5rem x 0.63rem padding. Heading 2rem, line
   * height 1.2; text 1.12rem, line height 1.5; buttons about 3rem tall.
   */
  function textBox(kind, title, text, buttons) {
    const desktop = kind === 'wide';
    const W = desktop ? 1248 : 375;
    const H = 552;
    const right = desktop ? 42 : 16;
    const bottom = desktop ? 20 : 28;
    const padX = desktop ? 30 : 10;
    const maxW = desktop ? W * 0.49 : W - 32;
    const inner = maxW - padX * 2;
    const headW = Math.min(inner, 467);
    const headChars = Math.max(1, Math.floor(headW / 17));
    const textChars = Math.max(1, Math.floor(inner / 8.6));
    const lines = (s, n) => (s ? s.split(/\n/).reduce((sum, line) => sum + Math.max(1, Math.ceil(line.length / n)), 0) : 0);
    const headLines = lines(title || ' ', headChars);
    const textLines = lines(text, textChars);
    let width = Math.max(
      Math.min(headW, (title || ' ').length * 17),
      Math.min(inner, (text || '').length * 8.6),
      buttons * 170 + (buttons > 1 ? 8 : 0),
    ) + padX * 2;
    width = Math.min(maxW, width);
    const btnRows = buttons ? (!desktop && buttons > 1 && inner < 340 ? buttons : 1) : 0;
    const height = 48 + headLines * 38.4 + (textLines ? 18 + textLines * 27 : 0) + btnRows * 56;
    return {
      right: (right / W) * 100,
      bottom: (bottom / H) * 100,
      width: (width / W) * 100,
      height: (Math.min(H - bottom - 8, height) / H) * 100,
    };
  }

  function init(fs) {
    const $ = (sel) => fs.querySelector(sel);
    const id = fs.dataset.mhFf;
    const img = $('[data-mh-ff-img]');
    const stage = $('[data-mh-ff-stage]');
    const dot = $('[data-mh-ff-dot]');
    const previews = fs.querySelectorAll('[data-mh-ff-pv]');
    const status = $('[data-mh-ff-status]');
    const coords = $('[data-mh-ff-coords]');
    const reset = $('[data-mh-ff-reset]');
    const form = fs.closest('form');
    const inputs = {
      x: fs.querySelector(`[data-mh-ff-x="${id}"]`),
      y: fs.querySelector(`[data-mh-ff-y="${id}"]`),
      mode: fs.querySelector(`[data-mh-ff-mode="${id}"]`),
    };
    const messages = JSON.parse(fs.dataset.messages);
    const icons = JSON.parse(fs.dataset.icons);
    const where = fs.dataset.where;
    const vendor = fs.dataset.vendor;
    const num = (v, d) => (Number.isNaN(parseFloat(v)) ? d : parseFloat(v));
    const state = {
      x: num(fs.dataset.x, 50),
      y: num(fs.dataset.y, 50),
      mode: inputs.mode ? inputs.mode.value : fs.dataset.mode,
      // What the status line says: a mode, "face", "group", "legacy",
      // "detect" or "error".
      status: '',
      count: 0,
      faces: [],
    };
    if (!['auto', 'manual', 'none', 'detect'].includes(state.mode)) {
      state.mode = '';
    }
    state.status = state.mode || 'legacy';

    function text(x, y) {
      return where.replace('@x', Math.round(x)).replace('@y', Math.round(y));
    }

    // The text box in the previews follows the title, text and buttons.
    function field(name) {
      return form ? form.querySelector(`[name$="[${name}]"]`) : null;
    }
    function drawBoxes() {
      const title = field('title');
      const body = field('text');
      let buttons = 0;
      ['primary', 'secondary'].forEach((which) => {
        const t = field(`${which}_text`);
        if (t && t.value.trim()) {
          buttons += 1;
        }
      });
      // Phones show the photo above the text band (1.3.0).
      const bandTitle = fs.querySelector('[data-mh-ff-band-title]');
      if (bandTitle) {
        bandTitle.textContent = title ? title.value.trim() : '';
      }
      const bandBtn = fs.querySelector('[data-mh-ff-band-btn]');
      if (bandBtn) {
        bandBtn.hidden = buttons === 0;
      }
      fs.querySelectorAll('[data-mh-ff-box]').forEach((box) => {
        const b = textBox(box.dataset.mhFfBox, title ? title.value.trim() : '', body ? body.value.trim() : '', buttons);
        box.style.right = `${b.right}%`;
        box.style.bottom = `${b.bottom}%`;
        box.style.width = `${b.width}%`;
        box.style.height = `${b.height}%`;
      });
    }

    function drawFaces() {
      stage.querySelectorAll('.mh-ff__face').forEach((el) => el.remove());
      if (state.mode !== 'auto') {
        return;
      }
      state.faces.forEach((f) => {
        const el = document.createElement('div');
        el.className = 'mh-ff__face';
        el.setAttribute('aria-hidden', 'true');
        el.style.left = `${f.x}%`;
        el.style.top = `${f.y}%`;
        el.style.width = `${f.w}%`;
        el.style.height = `${f.h}%`;
        stage.insertBefore(el, dot);
      });
    }

    function draw() {
      const { x, y } = state;
      dot.style.left = `${x}%`;
      dot.style.top = `${y}%`;
      dot.setAttribute('aria-valuenow', Math.round(x));
      dot.setAttribute('aria-valuetext', text(x, y));
      previews.forEach((p) => {
        p.style.objectPosition = `${pct(x)}% ${pct(y)}%`;
      });
      coords.textContent = `${Drupal.t('Focus:')} ${text(x, y)}`;
      const m = messages[state.status] || messages.legacy;
      const key = `${state.status}:${state.count}`;
      if (status.dataset.state !== key) {
        status.dataset.state = key;
        status.className = `mh-ff__status mh-ff__status--${m[0]}`;
        // Icons are this module's own markup (data-icons); the text is
        // set as text.
        status.innerHTML = icons[m[1]] || '';
        const span = document.createElement('span');
        span.textContent = m[2].replace('@count', state.count);
        status.appendChild(span);
      }
      const legacy = state.mode === '';
      reset.hidden = !(state.mode === 'manual' || state.mode === 'none' || legacy);
      reset.querySelector('span').textContent = legacy ? fs.dataset.find : fs.dataset.reset;
      if (inputs.mode) {
        inputs.mode.value = state.mode === 'detect' ? '' : state.mode;
        inputs.x.value = legacy || state.mode === 'detect' ? '' : pct(x);
        inputs.y.value = legacy || state.mode === 'detect' ? '' : pct(y);
      }
      drawFaces();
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
      state.faces = [];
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
        const found = await findFaces(vendor, img);
        if (state.mode !== 'detect') {
          // The editor moved the dot while the detector was loading.
          return;
        }
        if (found) {
          state.x = clamp(found.x);
          state.y = clamp(found.y);
          state.mode = 'auto';
          state.count = found.count;
          state.faces = found.faces;
          state.status = found.count > 1 ? 'group' : 'face';
        }
        else {
          state.x = 50;
          state.y = 50;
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
        state.y = 50;
        state.mode = 'none';
        state.status = 'error';
        if (window.console) {
          window.console.warn('Meck hero photo focus:', error && error.message ? error.message : error);
        }
      }
      draw();
    }

    // The stage is as wide as the photo shown at most 280px tall (480px wide
    // at most), so the dot and face boxes line up with the photo.
    function fit() {
      if (img.naturalWidth && img.naturalHeight) {
        stage.style.maxWidth = `${Math.round(Math.min(480, (280 * img.naturalWidth) / img.naturalHeight))}px`;
      }
    }
    img.addEventListener('load', fit);
    fit();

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

    ['title', 'text', 'primary_text', 'secondary_text'].forEach((name) => {
      const el = field(name);
      if (el) {
        el.addEventListener('input', drawBoxes);
      }
    });

    if (img.complete && !img.naturalWidth) {
      stage.classList.add('is-broken');
      if (state.mode !== 'detect' && state.mode !== 'manual') {
        state.status = 'error';
      }
    }
    drawBoxes();
    draw();
    if (state.mode === 'detect') {
      detect();
    }
  }

  Drupal.behaviors.meckHeroFaceFocus = {
    attach(context) {
      once('mh-ff', '[data-mh-ff]', context).forEach(init);
    },
  };
})(Drupal, once);
