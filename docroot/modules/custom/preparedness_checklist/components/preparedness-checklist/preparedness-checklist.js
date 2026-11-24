/**
 * @file
 * Preparedness checklist: remembers checks in localStorage, keeps the count
 * up to date (announced politely), prints just this checklist (from its own
 * small print document, or on iPhone and iPad by swapping the page for a
 * clean copy while printing), clears all.
 */
((Drupal, once) => {
  const read = (key) => {
    try {
      const v = JSON.parse(window.localStorage.getItem(key) || '{}');
      return v && typeof v === 'object' ? v : {};
    }
    catch (e) {
      return {};
    }
  };
  const write = (key, data) => {
    try {
      window.localStorage.setItem(key, JSON.stringify(data));
      return true;
    }
    catch (e) {
      return false;
    }
  };

  /**
   * Print stylesheet for the print copy, written once with "§" in front of
   * every selector: "" for the print frame, "#prep-print-root " for the page
   * swap (an id, so theme and module rules can't win). Black and white: a
   * black box, ticked when checked.
   */
  const PRINT_RULES = `
§.prep, §.prep * { color: #000 !important; background: transparent !important; box-shadow: none !important; text-shadow: none !important; }
§.prep { display: block !important; margin: 0 !important; padding: 0 !important; container-type: normal; }
§.prep__wrap { margin: 0 !important; padding: 0 !important; max-width: none !important; }
§.prep-vh { position: absolute !important; width: 1px !important; height: 1px !important; overflow: hidden !important; clip: rect(0 0 0 0) !important; clip-path: inset(50%) !important; white-space: nowrap !important; }
§.prep__head { margin: 0 0 .25rem; }
§.prep__head--center, §.prep__head--center + .prep__intro { text-align: center; }
§.prep__title { margin: 0 !important; font-size: 20pt !important; line-height: 1.2 !important; font-weight: 700 !important; text-transform: none !important; letter-spacing: 0 !important; break-after: avoid; page-break-after: avoid; }
§.prep__title::before, §.prep__title::after { content: none !important; }
§.prep__intro { margin: .25rem 0 .5rem !important; font-size: 12pt !important; max-width: none !important; }
§.prep__top { display: block !important; margin: 0 0 .5rem !important; }
§.prep__count { margin: 0 !important; font-weight: 700 !important; font-size: 12pt !important; }
§.prep__groups { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: .5rem .75rem !important; }
§.prep--cols-1 .prep__groups { grid-template-columns: minmax(0, 1fr) !important; }
§.prep__group { min-width: 0; margin: 0 !important; padding: .5rem .75rem !important; border: 1px solid #000 !important; border-radius: 4px !important; break-inside: avoid; page-break-inside: avoid; }
§.prep__group-title { margin: 0 !important; font-size: 13pt !important; line-height: 1.3 !important; font-weight: 700 !important; text-transform: none !important; break-after: avoid; page-break-after: avoid; }
§.prep__fieldset { margin: 0 !important; padding: 0 !important; border: 0 !important; min-width: 0; }
§.prep__gcount { display: block !important; margin: 0 0 .25rem !important; font-size: 10pt !important; }
§.prep__items { list-style: none !important; margin: .25rem 0 0 !important; padding: 0 !important; }
§.prep__item { display: block !important; position: relative !important; margin: 0 !important; padding: .125rem 0 .125rem 1.6rem !important; border: 0 !important; font-size: 12pt !important; line-height: 1.4 !important; break-inside: avoid; page-break-inside: avoid; }
§.prep__item::before, §.prep__item::marker { content: none !important; }
§.prep__box { display: block !important; position: absolute !important; left: 0; top: .3em; width: 1em; height: 1em; box-sizing: border-box; border: 2px solid #000 !important; border-radius: 2px; }
§.prep__box--on::after { content: ""; position: absolute; left: .26em; top: .02em; width: .32em; height: .62em; box-sizing: border-box; border: solid #000; border-width: 0 .16em .16em 0; transform: rotate(45deg); }
§.prep__note { display: block !important; margin: .75rem 0 0 !important; padding: .25rem 0 .25rem .75rem !important; border: 0 !important; border-left: 3px solid #000 !important; font-size: 11pt !important; }
`;
  const printCss = (scope) => PRINT_RULES.replace(/§/g, scope);
  const FRAME_CSS = `@page { margin: .5in; }
html { background: #fff; color: #000; -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }
body { margin: 0; padding: 0; font-size: 12pt; line-height: 1.4; color: #000; background: #fff; }
*, *::before, *::after { box-sizing: border-box; }
${printCss('')}`;
  const SWAP_CSS = `@page { margin: .5in; }
#prep-print-root { display: block !important; position: static !important; visibility: visible !important; opacity: 1 !important; float: none !important; transform: none !important; width: auto !important; max-width: none !important; height: auto !important; min-height: 0 !important; overflow: visible !important; margin: 0 !important; padding: 1rem !important; background: #fff !important; color: #000 !important; font-size: 12pt; line-height: 1.4; text-align: left; }
#prep-print-root, #prep-print-root *, #prep-print-root *::before, #prep-print-root *::after { box-sizing: border-box; }
#prep-print-root .prep-print-back { display: inline-block !important; margin: 0 0 1rem !important; }
@media print {
  #prep-print-root { padding: 0 !important; }
  #prep-print-root .prep-print-back { display: none !important; }
}
${printCss('#prep-print-root ')}`;

  /**
   * Copies one checklist, as it is right now, into print-ready markup.
   *
   * Checkboxes become drawn boxes (ticked when checked), because a copied
   * checkbox doesn't keep its checked state. Buttons, the progress bar, the
   * status line, hidden parts, contextual links and Editoria11y marks are
   * left out, and ids are dropped so nothing is duplicated on the page.
   */
  const printCopy = (root, doc) => {
    const copy = root.cloneNode(true);
    copy.querySelectorAll([
      'script', 'style', 'link', 'noscript', 'button', '.prep__buttons', '.prep__bar',
      '[data-prep-say]', '[hidden]', '.contextual', '.layout-builder__link',
      'ed11y-element-result', 'ed11y-element-tip', 'ed11y-element-heading-label',
      'ed11y-element-alt', 'ed11y-element-link-text', '[data-ed11y-result]',
    ].join(',')).forEach((el) => el.remove());
    const live = [...root.querySelectorAll('[data-prep-key]')];
    copy.querySelectorAll('[data-prep-key]').forEach((input, i) => {
      const on = !!(live[i] && live[i].checked);
      const box = document.createElement('span');
      box.className = on ? 'prep__box prep__box--on' : 'prep__box';
      box.setAttribute('aria-hidden', 'true');
      const state = document.createElement('span');
      state.className = 'prep-vh';
      state.textContent = on ? Drupal.t('Checked: ') : Drupal.t('Not checked: ');
      const label = input.nextElementSibling;
      if (label && label.tagName === 'LABEL') {
        const text = document.createElement('span');
        text.className = 'prep__text';
        text.append(state, ...label.childNodes);
        label.replaceWith(text);
      }
      input.replaceWith(box);
    });
    const heading = root.querySelector('.prep__title');
    [copy, ...copy.querySelectorAll('*')].forEach((el) => {
      ['id', 'style', 'aria-labelledby', 'aria-live', 'data-once'].forEach((a) => el.removeAttribute(a));
      if (el.getAttribute('role') === 'status') {
        el.removeAttribute('role');
      }
    });
    copy.removeAttribute('data-prep');
    copy.setAttribute('aria-label', (heading && heading.textContent.trim()) || Drupal.t('Checklist'));
    return doc === document ? copy : doc.importNode(copy, true);
  };

  /**
   * Safari on iPhone and iPad (iPadOS reports itself as a Mac with touch).
   * ?prep_print=swap or ?prep_print=frame forces a method, for testing.
   */
  const IOS = /iP(hone|od|ad)/.test(navigator.userAgent || '')
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const printMethod = () => {
    const force = /[?&]prep_print=(swap|frame)\b/.exec(window.location.search);
    if (force) {
      return force[1];
    }
    return IOS ? 'swap' : 'frame';
  };

  // Only one print copy at a time: pressing Print again ends the last one.
  let active = null;
  const endActive = () => {
    if (active) {
      active();
    }
  };

  /**
   * Page swap (Safari on iPhone and iPad): the page itself becomes just the
   * checklist while printing.
   *
   * A clean copy goes into a new element right under <body>, every other
   * child of <body> is hidden with an inline style, and window.print() is
   * called straight away in the click. Everything is put back on afterprint
   * (Safari on iPhone may send it too early, so not in the first second),
   * on the next tap or key press after one second, with the copy's "Back to
   * page" button, or when Print is pressed again. Focus returns to the
   * Print button.
   */
  const printSwap = (root, button) => {
    endActive();
    const body = document.body;
    const scroll = [window.scrollX, window.scrollY];
    const holder = document.createElement('div');
    holder.id = 'prep-print-root';
    holder.className = 'prep-print-root';
    const style = document.createElement('style');
    style.textContent = SWAP_CSS;
    const back = document.createElement('button');
    back.type = 'button';
    back.className = 'usa-button usa-button--outline prep-print-back';
    back.textContent = Drupal.t('Back to page');
    holder.append(style, back, printCopy(root, document));
    holder.style.fontFamily = window.getComputedStyle(root).fontFamily;
    const saved = [];
    [...body.children].forEach((el) => {
      saved.push([el, el.getAttribute('style')]);
      el.style.setProperty('display', 'none', 'important');
    });
    saved.push([body, body.getAttribute('style')]);
    ['margin', 'padding'].forEach((p) => body.style.setProperty(p, '0', 'important'));
    body.style.setProperty('background', '#fff', 'important');
    body.appendChild(holder);
    window.scrollTo(0, 0);
    const started = Date.now();
    let armed = false;
    const restore = () => {
      if (active !== restore) {
        return;
      }
      active = null;
      window.removeEventListener('afterprint', onAfter);
      ['pointerdown', 'keydown', 'touchstart'].forEach((type) => document.removeEventListener(type, onInteract, true));
      if (holder.parentNode) {
        holder.parentNode.removeChild(holder);
      }
      saved.forEach(([el, value]) => {
        if (value === null) {
          el.removeAttribute('style');
        }
        else {
          el.setAttribute('style', value);
        }
      });
      const finish = () => {
        window.scrollTo(scroll[0], scroll[1]);
        if (document.contains(button)) {
          button.focus({ preventScroll: true });
        }
      };
      // If the page is still laid out for print, wait until it isn't, or
      // the scroll position and focus won't stick.
      const media = window.matchMedia ? window.matchMedia('print') : null;
      if (media && media.matches) {
        let done = false;
        const once = () => {
          if (!done && !media.matches) {
            done = true;
            media.removeEventListener('change', once);
            finish();
          }
        };
        media.addEventListener('change', once);
        const poll = window.setInterval(() => {
          once();
          if (done) {
            window.clearInterval(poll);
          }
        }, 250);
      }
      else {
        finish();
      }
    };
    const onAfter = () => {
      if (!IOS || Date.now() - started > 1000) {
        window.setTimeout(restore, 0);
      }
    };
    const onInteract = (event) => {
      if (armed || event.target === back) {
        // Let the tap finish first, so it doesn't land on the page behind.
        window.setTimeout(restore, 0);
      }
    };
    back.addEventListener('click', restore);
    active = restore;
    window.addEventListener('afterprint', onAfter);
    ['pointerdown', 'keydown', 'touchstart'].forEach((type) => document.addEventListener(type, onInteract, true));
    window.print();
    window.setTimeout(() => { armed = true; }, 1000);
    if (active === restore) {
      back.focus({ preventScroll: true });
    }
  };

  /**
   * Print frame (all other browsers): the copy goes into its own small
   * same-origin document, which is printed. The frame has real Letter-page
   * dimensions and sits off screen (a 0 × 0 or see-through frame can print
   * blank). It is removed after printing (afterprint), on the next tap or
   * key press, or when Print is pressed again, and focus goes back to the
   * button. Returns false if the frame couldn't be made.
   */
  const printFramed = (root, button) => {
    endActive();
    let frame;
    let win;
    let doc;
    try {
      frame = document.createElement('iframe');
      frame.setAttribute('aria-hidden', 'true');
      frame.setAttribute('tabindex', '-1');
      frame.setAttribute('title', Drupal.t('Print'));
      frame.className = 'prep-print-frame';
      frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:816px;height:1056px;border:0;margin:0;padding:0;';
      document.body.appendChild(frame);
      win = frame.contentWindow;
      doc = win && win.document;
      if (!doc || typeof win.print !== 'function') {
        throw new Error('no frame');
      }
      doc.open();
      doc.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title></title></head><body></body></html>');
      doc.close();
      const html = document.documentElement;
      doc.documentElement.setAttribute('lang', html.getAttribute('lang') || 'en');
      if (html.getAttribute('dir')) {
        doc.documentElement.setAttribute('dir', html.getAttribute('dir'));
      }
      const heading = root.querySelector('.prep__title');
      doc.title = (heading && heading.textContent.trim()) || document.title || Drupal.t('Checklist');
      const style = doc.createElement('style');
      style.textContent = FRAME_CSS;
      doc.head.appendChild(style);
      doc.body.style.fontFamily = window.getComputedStyle(root).fontFamily;
      doc.body.appendChild(printCopy(root, doc));
    }
    catch (e) {
      if (frame && frame.parentNode) {
        frame.parentNode.removeChild(frame);
      }
      return false;
    }
    let armed = false;
    const onInteract = () => {
      if (armed) {
        cleanup();
      }
    };
    const onAfter = () => window.setTimeout(cleanup, 0);
    const cleanup = () => {
      if (active !== cleanup) {
        return;
      }
      active = null;
      try {
        win.removeEventListener('afterprint', onAfter);
      }
      catch (e) {
        // The frame is already gone.
      }
      ['pointerdown', 'keydown', 'touchstart'].forEach((type) => document.removeEventListener(type, onInteract, true));
      if (frame.parentNode) {
        frame.parentNode.removeChild(frame);
      }
    };
    active = cleanup;
    win.addEventListener('afterprint', onAfter);
    ['pointerdown', 'keydown', 'touchstart'].forEach((type) => document.addEventListener(type, onInteract, true));
    let printed = false;
    const go = () => {
      if (printed || active !== cleanup) {
        return;
      }
      printed = true;
      win.focus();
      win.print();
      window.setTimeout(() => { armed = true; }, 1000);
      if (document.contains(button)) {
        button.focus({ preventScroll: true });
      }
    };
    if (doc.readyState === 'complete') {
      go();
    }
    else {
      frame.addEventListener('load', go, { once: true });
      window.setTimeout(go, 1000);
    }
    return true;
  };

  const printOnly = (root, button) => {
    if (printMethod() === 'swap') {
      printSwap(root, button);
    }
    else if (!printFramed(root, button)) {
      printInPage(root, button);
    }
  };

  /**
   * Fallback (1.0.1 method), used only if the print frame can't be made.
   *
   * Prints only one checklist in the page itself.
   *
   * Marks <html>, the checklist and each of its ancestors, so the print
   * stylesheet can hide every other element on the page (siblings along the
   * ancestor chain get display: none, so no blank pages are left behind).
   * The marks are removed after printing, so the browser's own Print
   * (Ctrl+P) still prints the whole page. Focus goes back to the button.
   */
  let printing = null;
  const printInPage = (root, button) => {
    endActive();
    if (printing) {
      printing();
    }
    const html = document.documentElement;
    const chain = [];
    for (let el = root.parentElement; el && el !== html; el = el.parentElement) {
      chain.push(el);
    }
    const mql = window.matchMedia ? window.matchMedia('print') : null;
    let seenPrint = false;
    let armed = false;
    const onMedia = (event) => {
      if (event.matches) {
        seenPrint = true;
      }
      else if (seenPrint) {
        cleanup();
      }
    };
    const onInteract = () => {
      if (armed) {
        cleanup();
      }
    };
    const cleanup = () => {
      if (printing !== cleanup) {
        return;
      }
      printing = null;
      html.classList.remove('prep-printing');
      root.classList.remove('prep--print-target');
      chain.forEach((el) => el.classList.remove('prep--print-ancestor'));
      window.removeEventListener('afterprint', cleanup);
      if (mql) {
        if (mql.removeEventListener) {
          mql.removeEventListener('change', onMedia);
        }
        else if (mql.removeListener) {
          mql.removeListener(onMedia);
        }
      }
      ['pointerdown', 'keydown', 'touchstart'].forEach((type) => document.removeEventListener(type, onInteract, true));
      if (document.activeElement !== button && document.contains(button)) {
        button.focus({ preventScroll: true });
      }
    };
    printing = cleanup;
    html.classList.add('prep-printing');
    root.classList.add('prep--print-target');
    chain.forEach((el) => el.classList.add('prep--print-ancestor'));
    window.addEventListener('afterprint', cleanup);
    if (mql) {
      if (mql.addEventListener) {
        mql.addEventListener('change', onMedia);
      }
      else if (mql.addListener) {
        mql.addListener(onMedia);
      }
    }
    // Safari on iPhone and iPad opens the print sheet without blocking and
    // may never send afterprint: clean up on the next tap or key press after
    // the sheet has closed instead of on a timer, so the page cannot switch
    // back to "whole page" while the sheet is still building its preview.
    ['pointerdown', 'keydown', 'touchstart'].forEach((type) => document.addEventListener(type, onInteract, true));
    window.print();
    window.setTimeout(() => { armed = true; }, 500);
  };

  Drupal.behaviors.preparednessChecklist = {
    attach(context) {
      once('preparedness-checklist', '[data-prep]', context).forEach((root) => {
        const store = root.getAttribute('data-prep-store');
        const boxes = [...root.querySelectorAll('[data-prep-key]')];
        const count = root.querySelector('[data-prep-count]');
        const bar = root.querySelector('[data-prep-bar]');
        const say = root.querySelector('[data-prep-say]');
        const top = root.querySelector('[data-prep-top]');
        const note = root.querySelector('[data-prep-note]');
        let saved = store ? read(store) : {};
        if (store) {
          boxes.forEach((box) => { box.checked = saved[box.getAttribute('data-prep-key')] === 1; });
          if (note && write(store, saved)) {
            note.hidden = false;
          }
        }
        const update = () => {
          const done = boxes.filter((b) => b.checked).length;
          const text = boxes.length === 1
            ? Drupal.t('@done of 1 item checked', { '@done': done })
            : Drupal.t('@done of @total items checked', { '@done': done, '@total': boxes.length });
          if (count) {
            count.textContent = text;
          }
          if (bar) {
            bar.style.width = `${boxes.length ? Math.round((done / boxes.length) * 100) : 0}%`;
          }
          root.querySelectorAll('.prep__fieldset').forEach((set) => {
            const mine = [...set.querySelectorAll('[data-prep-key]')];
            const gc = set.querySelector('[data-prep-gcount]');
            if (gc) {
              gc.textContent = Drupal.t('@done of @total', { '@done': mine.filter((b) => b.checked).length, '@total': mine.length });
              gc.hidden = false;
            }
          });
          return text;
        };
        update();
        if (top) {
          top.hidden = false;
        }
        const save = () => {
          if (!store) {
            return;
          }
          saved = {};
          boxes.forEach((b) => {
            if (b.checked) {
              saved[b.getAttribute('data-prep-key')] = 1;
            }
          });
          write(store, saved);
        };
        root.addEventListener('change', (event) => {
          if (!event.target.matches('[data-prep-key]')) {
            return;
          }
          save();
          const text = update();
          if (say && count) {
            // A separate status line, so the first update on load is silent.
            say.textContent = text;
          }
        });
        const printBtn = root.querySelector('[data-prep-print]');
        if (printBtn) {
          printBtn.addEventListener('click', () => printOnly(root, printBtn));
        }
        const clearBtn = root.querySelector('[data-prep-clear]');
        if (clearBtn) {
          clearBtn.addEventListener('click', () => {
            const done = boxes.filter((b) => b.checked).length;
            if (!done) {
              if (say) {
                say.textContent = Drupal.t('Nothing is checked.');
              }
              return;
            }
            if (!window.confirm(Drupal.formatPlural(done, 'Clear 1 checked item?', 'Clear all @count checked items?'))) {
              return;
            }
            boxes.forEach((b) => { b.checked = false; });
            save();
            const text = update();
            if (say) {
              say.textContent = `${Drupal.t('All checks cleared.')} ${text}`;
            }
          });
        }
      });
    },
  };
})(Drupal, once);
