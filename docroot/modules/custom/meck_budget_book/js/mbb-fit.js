/**
 * @file
 * Meck budget book (1.4.2): a table turns into stacked cards whenever it
 * does not fit its column.
 *
 * 1.4.3: the meck theme wraps every table in div.text-editor-table-responsive
 * (overflow-x:auto; white-space:nowrap), so the wrapper scrolled and the
 * table never looked too wide. Budget tables carry data-once="article" so
 * the theme skips them; any wrapper that still turns up inside the book is
 * removed, and the fit is checked against the budget column (.mbb-table-wrap)
 * using the real table's width as well as the measured copy.
 *
 * Each table's narrowest table width (min-content) is measured once on a
 * hidden copy outside the book's query containers, so the copy is always a
 * table. When the wrapper is narrower than that, is-stacked is added and
 * css/mbb.css shows each row as a card. A ResizeObserver repeats the
 * comparison when the column changes (window size, Contents sidebar, zoom).
 * Without this file, css/mbb.css uses breakpoints by column count instead.
 */
(function (Drupal, once) {
  'use strict';

  const root = document.documentElement;
  root.classList.add('mbb-fit');

  // Removes a theme table wrapper between the budget wrapper and its table.
  function unwrap(wrap) {
    let moved = false;
    wrap.querySelectorAll('.text-editor-table-responsive').forEach((tw) => {
      while (tw.firstChild) {
        tw.parentNode.insertBefore(tw.firstChild, tw);
      }
      tw.remove();
      moved = true;
    });
    return moved;
  }

  function minWidth(wrap) {
    // 1.11.0: a wrap can hold one table per group (accordion parts); the
    // widest decides, so every part stacks or none does.
    const tables = Array.from(wrap.querySelectorAll('table.mbb-table'));
    if (tables.length > 1) {
      return Math.max(...tables.map((t) => minWidthOf(wrap, t)));
    }
    return tables.length ? minWidthOf(wrap, tables[0]) : 0;
  }
  function minWidthOf(wrap, table) {
    const cs = getComputedStyle(wrap);
    const box = document.createElement('div');
    // Not a query container, no size: the copy lays out at min-content.
    box.className = 'mbb';
    box.setAttribute('aria-hidden', 'true');
    box.style.cssText = 'position:absolute;left:-10000px;top:0;width:1px;visibility:hidden;contain:none;container-type:normal;white-space:normal;'
      + 'font-family:' + cs.fontFamily + ';font-size:' + cs.fontSize + ';line-height:' + cs.lineHeight + ';';
    const inner = document.createElement('div');
    // 1.4.3: same wrapper classes (column count), so the copy gets the
    // same cell padding as the real table.
    inner.className = wrap.className.replace(/\bis-stacked\b/g, '').trim();
    inner.style.cssText = 'overflow:visible;border:0;width:1px;';
    const copy = table.cloneNode(true);
    copy.removeAttribute('id');
    copy.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
    // 1.8.6: measure accordion tables open, so opening a group never
    // pushes the table past its width.
    copy.querySelectorAll('.is-closed').forEach((el) => el.classList.remove('is-closed'));
    copy.classList.remove('is-closed');
    // 1.11.0: parts use fixed column widths on wide screens; measure the
    // content's own width.
    copy.style.tableLayout = 'auto';
    inner.append(copy);
    box.append(inner);
    document.body.append(box);
    const w = Math.ceil(copy.getBoundingClientRect().width);
    box.remove();
    return w;
  }

  // 1.11.0: one table per group (accordion parts) share column widths. Lay
  // every part out once, open, as one table at the wrap's width (natural
  // column widths for all the content), then give each part's <col> those
  // widths as percentages: the parts line up and opening one moves nothing.
  function alignCols(wrap) {
    const parts = Array.from(wrap.querySelectorAll('table.mbb-table--part'));
    if (parts.length < 2) {
      return;
    }
    const box = document.createElement('div');
    box.className = 'mbb';
    box.setAttribute('aria-hidden', 'true');
    box.style.cssText = 'position:absolute;left:-10000px;top:0;visibility:hidden;contain:none;container-type:normal;width:' + wrap.clientWidth + 'px;';
    const inner = document.createElement('div');
    inner.className = wrap.className.replace(/\bis-stacked\b/g, '').trim();
    inner.style.cssText = 'overflow:visible;border:0;width:100%;';
    const copy = parts[0].cloneNode(true);
    copy.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
    copy.querySelector('caption')?.remove();
    copy.querySelector('colgroup')?.remove();
    copy.classList.remove('is-closed');
    copy.style.cssText = 'table-layout:auto;width:100%;';
    const body = copy.tBodies[0];
    parts.slice(1).forEach((t) => Array.from(t.tBodies[0].rows).forEach((r) => body.append(r.cloneNode(true))));
    copy.querySelectorAll('.is-closed').forEach((el) => el.classList.remove('is-closed'));
    copy.querySelectorAll('tr').forEach((r) => { r.style.display = 'table-row'; });
    inner.append(copy);
    box.append(inner);
    document.body.append(box);
    const head = copy.tHead ? Array.from(copy.tHead.rows[0].cells) : [];
    const total = copy.getBoundingClientRect().width || 1;
    const widths = head.map((th) => th.getBoundingClientRect().width / total * 100);
    box.remove();
    if (!widths.length) {
      return;
    }
    parts.forEach((t) => {
      const cols = t.querySelectorAll(':scope > colgroup > col');
      widths.forEach((w, i) => { if (cols[i]) { cols[i].style.width = w.toFixed(3) + '%'; } });
    });
  }

  function check(wrap) {
    if (unwrap(wrap)) {
      wrap.mbbMin = 0;
    }
    if (!wrap.mbbMin) {
      wrap.mbbMin = minWidth(wrap);
    }
    let stack = wrap.mbbMin > 0 && wrap.clientWidth < wrap.mbbMin;
    // 1.8.6: css/mbb.css makes every table cards in a column under 36rem
    // (@container mbb), whatever its width; mark those too, so the phone
    // folding (js/mbb.js) applies to every card table.
    const box = wrap.closest('.mbb__main, .mbb');
    if (box) {
      const rem = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
      const cs = getComputedStyle(box);
      const inner = box.clientWidth - (parseFloat(cs.paddingLeft) || 0) - (parseFloat(cs.paddingRight) || 0);
      if (inner > 0 && inner <= 36 * rem) {
        stack = true;
      }
    }
    wrap.classList.toggle('is-stacked', stack);
    // The real table, in the budget column: if it is still wider (rounding,
    // or a theme rule the copy does not see), stack it.
    if (!stack) {
      alignCols(wrap);
      const table = wrap.querySelector('table.mbb-table');
      const tw = table ? Math.ceil(table.getBoundingClientRect().width) : 0;
      if (wrap.scrollWidth > wrap.clientWidth + 1 || tw > wrap.clientWidth + 1) {
        wrap.classList.add('is-stacked');
      }
    }
  }

  const ro = 'ResizeObserver' in window ? new ResizeObserver((entries) => {
    entries.forEach((e) => {
      // The parent is observed: the wrapper's own width does not change
      // when it stacks, but this avoids loops on height changes.
      e.target.querySelectorAll(':scope > .mbb-table-wrap').forEach(check);
    });
  }) : null;

  // 1.8.6: js/mbb.js calls this after an accordion group opens or closes.
  Drupal.mbbFit = check;

  Drupal.behaviors.mbbFit = {
    attach(context) {
      const wraps = once('mbb-fit', '.mbb .mbb-table-wrap', context);
      wraps.forEach((wrap) => {
        check(wrap);
        if (ro && wrap.parentElement) {
          ro.observe(wrap.parentElement);
        }
      });
      // A theme behavior that attaches after this one: check again.
      if (wraps.length) {
        setTimeout(() => wraps.forEach(check), 0);
        window.addEventListener('load', () => wraps.forEach(check), { once: true });
      }
      // Web fonts change widths: measure again once they are in.
      if (wraps.length && document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => wraps.forEach((wrap) => {
          wrap.mbbMin = 0;
          check(wrap);
        }));
      }
    },
  };
})(Drupal, once);
