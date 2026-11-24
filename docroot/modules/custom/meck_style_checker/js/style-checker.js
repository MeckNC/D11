/**
 * @file
 * County style checker: CKEditor 5 plugin (hand-written, no build step).
 *
 * Exposes CKEditor5.meckStyleChecker.StyleChecker for Drupal's
 * ckeditor5.yml plugin loader. Every check runs in this browser. Nothing is
 * sent anywhere. Underlines are editing-view markers only, so they never
 * reach the saved HTML.
 */
(function (Drupal, drupalSettings, $) {
  'use strict';

  const { Plugin } = CKEditor5.dll('./src/core.js');
  const { ButtonView } = CKEditor5.dll('./src/ui.js');

  const ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M2.2 11 4.6 3h1.6l2.4 8H7.1l-.5-1.8H4.2L3.7 11H2.2Zm2.3-3.1h1.8l-.9-3.2-.9 3.2ZM9.6 11V3h2.8c1.6 0 2.4.7 2.4 1.9 0 .7-.4 1.3-1 1.5.8.2 1.3.8 1.3 1.7 0 1.3-.9 2.1-2.6 2.1H9.6Zm1.5-4.8h1.2c.7 0 1-.3 1-.9s-.4-.9-1-.9h-1.2v1.8Zm0 3.5h1.3c.8 0 1.2-.3 1.2-.9 0-.7-.4-1-1.2-1h-1.3v1.9ZM7.5 15.3l1.1-1.1 2.2 2.2 5.6-5.6 1.1 1.1-6.7 6.7-3.3-3.3Z"/></svg>';
  const GROUPS = { ap: 'AP Style', county: 'Mecklenburg County' };
  // ---------------------------------------------------------------------
  // Rules. Each returns issues: {start, end, text, fix, rule, group, why}.
  // Offsets are string offsets inside one block of text.
  // ---------------------------------------------------------------------
  const MONTH_RE = '(January|February|March|April|May|June|July|August|September|October|November|December|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sept|Sep|Oct|Nov|Dec)';
  const NUM_WORDS = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
  const STATES = { AL: 'Alabama', AK: 'Alaska', AZ: 'Arizona', AR: 'Arkansas', CA: 'California', CO: 'Colorado', CT: 'Connecticut', DE: 'Delaware', FL: 'Florida', GA: 'Georgia', HI: 'Hawaii', ID: 'Idaho', IL: 'Illinois', IN: 'Indiana', IA: 'Iowa', KS: 'Kansas', KY: 'Kentucky', LA: 'Louisiana', ME: 'Maine', MD: 'Maryland', MA: 'Massachusetts', MI: 'Michigan', MN: 'Minnesota', MS: 'Mississippi', MO: 'Missouri', MT: 'Montana', NE: 'Nebraska', NV: 'Nevada', NH: 'New Hampshire', NJ: 'New Jersey', NM: 'New Mexico', NY: 'New York', NC: 'North Carolina', ND: 'North Dakota', OH: 'Ohio', OK: 'Oklahoma', OR: 'Oregon', PA: 'Pennsylvania', RI: 'Rhode Island', SC: 'South Carolina', SD: 'South Dakota', TN: 'Tennessee', TX: 'Texas', UT: 'Utah', VT: 'Vermont', VA: 'Virginia', WA: 'Washington', WV: 'West Virginia', WI: 'Wisconsin', WY: 'Wyoming' };
  const OLD_STATES = { 'N.C.': 'North Carolina', 'S.C.': 'South Carolina', 'Ga.': 'Georgia', 'Va.': 'Virginia', 'Tenn.': 'Tennessee', 'Fla.': 'Florida', 'Calif.': 'California', 'N.Y.': 'New York' };

  function apPercent(text) {
    const out = [];
    const re = /(\d(?:[\d,]*\d)?(?:\.\d+)?)\s?%/g;
    let m;
    while ((m = re.exec(text))) {
      out.push({ start: m.index, end: m.index + m[0].length, text: m[0], fix: m[1] + ' percent', rule: 'ap_percent', name: 'AP Style: Percent', group: 'ap', why: 'Spell out percent after the number.' });
    }
    return out;
  }

  const NUM_SKIP_BEFORE = /(\$|#|No\.|Nos\.|Sec\.|Sections?|§|Chapter|Article|Room|Suite|Ste\.|Unit|Floor|Building|Bldg\.|District|Precinct|Ward|Route|Highway|Hwy\.|Interstate|I-|US|NC|Exit|Station|Phase|Step|Level|Grade|Table|Figure|Fig\.|Appendix|Item|Page|page|pages|p\.|Tier|Zone|Region|Area|Lot|Gate|Court|Field|Lane|Pier|Option|Version|ages?|aged|vote[sd]?|score[sd]?|Category|Type|Class|Stage|Part|Volume|Vol\.|Title|Line|Bus|Unit)\s*$/;
  const NUM_SKIP_AFTER = /^\s*(-|–|—|to\s+\d|or\s+\d|and\s+\d|percent|per\s*cent|%|a\.?m|p\.?m|o'clock|years?[- ]old|-year|months?[- ]old|million|billion|trillion|feet|foot|ft\.?|inch|inches|in\.|miles?|mph|pounds?|lbs?\.?|ounces?|oz\.?|degrees?|°|acres?|square|sq\.?|gallons?|cents?|dollars?|times|x\b|[A-Z])/;
  function apNumbers(text) {
    const out = [];
    const re = /(^|[^\w.,:$#/\-–\u2010-\u2015])([1-9])(?![\w.,:%/\u00b0\-–])/g;
    let m;
    while ((m = re.exec(text))) {
      const start = m.index + m[1].length;
      const before = text.slice(Math.max(0, start - 40), start);
      const after = text.slice(start + 1, start + 30);
      if (NUM_SKIP_BEFORE.test(before)) continue;
      if (new RegExp(MONTH_RE + '\\.?\\s*$').test(before)) continue;
      if (/\d\s*(-|–|to|or|and|through)\s*$/.test(before)) continue;
      if (NUM_SKIP_AFTER.test(after)) continue;
      // A capitalized word right before (not starting a sentence) is a name: District 5, Phase 2.
      const pw = before.match(/(?:^|[\s(])([A-Z][\w.]*)\s+$/);
      if (pw) {
        const pre = before.slice(0, before.length - pw[0].length + (pw[0].match(/^[\s(]/) ? 1 : 0)).trimEnd();
        const sentenceStart = pre === '' || /[.!?:]["')\]]?$/.test(pre);
        if (!sentenceStart) continue;
      }
      // Tables of figures or lists like "1)" are left alone.
      if (/^\)/.test(after)) continue;
      const fix = NUM_WORDS[parseInt(m[2], 10)];
      const pre = text.slice(0, start).trimEnd();
      const cap = pre === '' || /[.!?]["')\]]?$/.test(pre);
      out.push({ start, end: start + 1, text: m[2], fix: cap ? fix[0].toUpperCase() + fix.slice(1) : fix, rule: 'ap_numbers', name: 'AP Style: Numbers', group: 'ap', why: 'Spell out one through nine. Use figures for 10 and up, ages, times, dates, money and percentages.' });
    }
    return out;
  }

  function apStates(text) {
    const out = [];
    const re = /([A-Z][a-z]+(?:\s[A-Z][a-z]+)*),\s(A[LKZR]|C[AOT]|DE|FL|GA|HI|I[DLNA]|K[SY]|LA|M[EDAINSOT]|N[EVHJMYCD]|O[HKR]|PA|RI|S[CD]|T[NX]|UT|V[TA]|W[AVIY])(?!\w)(?!\.\w)(?!\s*\d{5})/g;
    let m;
    while ((m = re.exec(text))) {
      const s = m.index + m[1].length + 2;
      out.push({ start: s, end: s + m[2].length, text: m[2], fix: STATES[m[2]], rule: 'ap_states', name: 'AP Style: States', group: 'ap', why: 'Spell out state names in body text. Postal codes are fine in full mailing addresses with a ZIP code.' });
    }
    const re2 = /([A-Z][a-z]+),\s(N\.C\.|S\.C\.|Ga\.|Va\.|Tenn\.|Fla\.|Calif\.|N\.Y\.)(?!\s*\d{5})/g;
    while ((m = re2.exec(text))) {
      const s = m.index + m[1].length + 2;
      out.push({ start: s, end: s + m[2].length, text: m[2], fix: OLD_STATES[m[2]], rule: 'ap_states', name: 'AP Style: States', group: 'ap', why: 'Spell out state names in body text.' });
    }
    return out;
  }

  function escapeRe(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
  function ruleRegex(rule) {
    let src = escapeRe(rule.find).replace(/\s+/g, '\\s+');
    if (rule.whole_word) src = '(?<![\\p{L}\\p{N}_])' + src + '(?![\\p{L}\\p{N}_])';
    // City, ST rules skip mailing addresses (state followed by a ZIP code).
    if (/,\s*[A-Za-z]{2}$/.test(rule.find)) src += '(?!\\s*\\d{5})';
    return new RegExp(src, rule.match_case ? 'gu' : 'giu');
  }
  // Long form for first-reference rules: "Board of County Commissioners (BOCC)" -> "Board of County Commissioners".
  function longForm(rule) {
    const f = escapeRe(rule.find);
    const s = rule.replace.replace(new RegExp('\\s*[(\\[]\\s*' + f + '\\s*[)\\]]\\s*', rule.match_case ? '' : 'i'), ' ').trim();
    return s || rule.replace;
  }
  function keepCase(found, fix, rule) {
    if (rule.match_case) return fix;
    if (found === found.toUpperCase() && found !== found.toLowerCase() && found.length > 1 && fix === fix.toLowerCase()) return fix.toUpperCase();
    if (found[0] && found[0] === found[0].toUpperCase() && found[0] !== found[0].toLowerCase()) return fix[0].toUpperCase() + fix.slice(1);
    return fix;
  }

  // ---------------------------------------------------------------------
  // Page-wide state shared by every editor on the page.
  // ---------------------------------------------------------------------
  const REG = new Set();
  let uid = 0;
  const STORE_KEY = 'meckStyleChecker:ignored:' + location.pathname;
  const pageIgnored = new Set((() => { try { return JSON.parse(sessionStorage.getItem(STORE_KEY) || '[]'); } catch (e) { return []; } })());
  function savePageIgnored() { try { sessionStorage.setItem(STORE_KEY, JSON.stringify([...pageIgnored])); } catch (e) { /* private mode */ } }

  let liveEl = null;
  function announce(msg) {
    if (!liveEl) {
      liveEl = document.createElement('div');
      liveEl.id = 'meck-sc-live';
      liveEl.className = 'visually-hidden';
      liveEl.setAttribute('role', 'status');
      liveEl.setAttribute('aria-live', 'polite');
      document.body.appendChild(liveEl);
    }
    liveEl.textContent = '';
    setTimeout(() => { liveEl.textContent = msg; }, 120);
  }
  const plural = (n, one, many) => n + ' ' + (n === 1 ? one : many);

  function sorted() {
    return [...REG].filter((i) => i.anchor() && document.contains(i.anchor())).sort((a, b) => (a.anchor().compareDocumentPosition(b.anchor()) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
  }
  let allTimer = null;
  function scheduleAll(delay) {
    clearTimeout(allTimer);
    allTimer = setTimeout(() => sorted().forEach((i) => i.check()), delay || 500);
  }
  // Page title and summary count toward "first reference".
  function headText() {
    const parts = [];
    document.querySelectorAll('[data-drupal-selector="edit-title-0-value"], textarea[data-drupal-selector$="-summary"]').forEach((e) => parts.push(e.value || ''));
    return parts.join('\n');
  }
  document.addEventListener('input', (e) => {
    if (e.target.matches && e.target.matches('[data-drupal-selector="edit-title-0-value"], textarea[data-drupal-selector$="-summary"]')) scheduleAll(600);
  });

  function esc(s) { return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

  // ---------------------------------------------------------------------
  // Save reminder (never blocks saving).
  // ---------------------------------------------------------------------
  const SUBMIT_SEL = 'input[type="submit"], button[type="submit"], button:not([type])';
  const PRIMARY = /^edit-(actions-)?submit(--\w+)?$/;
  let bypass = false;
  let dlg = null;
  function isPrimary(btn) {
    const sel = btn.getAttribute('data-drupal-selector') || btn.id || '';
    return PRIMARY.test(sel);
  }
  function openIn(form) {
    return sorted().filter((i) => form.contains(i.anchor()) && i.reminder);
  }
  function reminderDialog(form, btn, kind) {
    const list = openIn(form);
    const total = list.reduce((n, i) => n + i.issues.length, 0);
    if (!total) return false;
    const ap = list.reduce((n, i) => n + i.issues.filter((x) => x.group === 'ap').length, 0);
    const co = total - ap;
    if (!dlg) {
      dlg = document.createElement('dialog');
      dlg.className = 'meck-sc meck-sc-dialog';
      dlg.setAttribute('aria-labelledby', 'meck-sc-dlg-title');
      dlg.setAttribute('aria-describedby', 'meck-sc-dlg-desc');
      dlg.innerHTML = '<h2 id="meck-sc-dlg-title" class="meck-sc-dialog__title">Style issues are still open</h2><p id="meck-sc-dlg-desc"></p><p class="meck-sc-dialog__note">Saving is always allowed. You can fix these later.</p><div class="meck-sc-dialog__actions"><button type="button" class="usa-button usa-button--secondary" data-act="review">Review issues</button><button type="button" class="usa-button usa-button--outline" data-act="save">Save anyway</button></div>';
      document.body.appendChild(dlg);
    }
    const parts = [];
    if (ap) parts.push(plural(ap, 'AP Style issue', 'AP Style issues'));
    if (co) parts.push(plural(co, 'Mecklenburg County issue', 'Mecklenburg County issues'));
    dlg.querySelector('#meck-sc-dlg-desc').textContent = plural(total, 'style issue is', 'style issues are') + ' left on this page: ' + parts.join(' and ') + '.';
    const done = (act) => {
      dlg.close();
      dlg.onclick = null;
      dlg.oncancel = null;
      if (act === 'save') {
        bypass = true;
        setTimeout(() => { bypass = false; }, 1500);
        if (kind === 'ajax' && $) $(btn).trigger('mousedown');
        else if (btn && form.requestSubmit) form.requestSubmit(btn);
        else if (btn) btn.click();
        else form.submit();
      }
      else if (act === 'review') {
        const first = list.find((i) => i.issues.length);
        if (first) first.showPanel(true);
      }
      else if (btn) btn.focus();
    };
    dlg.onclick = (e) => { const b = e.target.closest('[data-act]'); if (b) done(b.getAttribute('data-act')); };
    dlg.oncancel = (e) => { e.preventDefault(); done('cancel'); };
    if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
    dlg.querySelector('[data-act="review"]').focus();
    return true;
  }
  function onTrigger(e) {
    if (bypass || (dlg && dlg.open)) return;
    let btn = null;
    let form = null;
    if (e.type === 'submit') {
      form = e.target;
      btn = e.submitter || null;
      if (btn && !isPrimary(btn)) return;
    }
    else {
      btn = e.target.closest && e.target.closest(SUBMIT_SEL);
      if (!btn || !isPrimary(btn)) return;
      if (e.type === 'keypress' && !(e.key === 'Enter' || e.key === ' ')) return;
      if (e.type === 'mousedown' && e.button !== 0) return;
      form = btn.form;
    }
    if (!form) return;
    const ajax = !!(btn && Drupal.ajax && Drupal.ajax.instances && Drupal.ajax.instances.some((a) => a && a.element === btn));
    // Ajax buttons fire on mousedown/keypress; normal buttons on click/submit.
    if (ajax && (e.type === 'click' || e.type === 'submit')) return;
    if (!ajax && (e.type === 'mousedown' || e.type === 'keypress')) return;
    // Check the latest text right now.
    openIn(form).forEach((i) => i.check());
    if (reminderDialog(form, btn, ajax ? 'ajax' : 'native')) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  }
  ['mousedown', 'keypress', 'click', 'submit'].forEach((t) => document.addEventListener(t, onTrigger, true));

  // ---------------------------------------------------------------------
  // The CKEditor 5 plugin.
  // ---------------------------------------------------------------------
  class StyleChecker extends Plugin {
    static get pluginName() { return 'StyleChecker'; }

    init() {
      const editor = this.editor;
      const cfg = editor.config.get('meckStyleChecker') || {};
      this.groups = cfg.groups || {};
      this.rules = (cfg.rules || []).filter((r) => r && r.find && r.replace);
      this.reminder = cfg.reminder !== false;
      this.apNames = {
        year: cfg.year,
        monthsWithDay: cfg.monthsWithDay,
        months: cfg.months,
        days: cfg.days,
      };
      this.issues = [];
      this.byId = new Map();
      this.ignored = new Set();
      this.uid = 'meck-sc-' + (++uid);
      this.paused = false;
      this.lastCount = -1;

      editor.conversion.for('editingDowncast').markerToHighlight({
        model: 'meckStyle',
        view: (data) => {
          const id = data.markerName.split(':')[1];
          const is = this.byId.get(id);
          const g = is ? is.group : 'ap';
          return { classes: ['meck-sc-issue', 'meck-sc-issue--' + g], attributes: { 'data-meck-sc-id': id, 'data-meck-sc-n': is ? String(is.n) : '' }, priority: 5 };
        },
      });

      editor.ui.componentFactory.add('checkStyle', (locale) => {
        const b = new ButtonView(locale);
        b.set({ label: 'Check style', icon: ICON, withText: true, tooltip: 'Check AP Style and County style', class: 'meck-sc-button' });
        b.on('execute', () => {
          this.check();
          this.showPanel(true);
          announce(this.issues.length ? 'Style check: ' + plural(this.issues.length, 'issue', 'issues') + ' found.' : 'Style check: no issues found.');
        });
        b.on('render', () => this.updateBadge());
        this.button = b;
        return b;
      });

      editor.keystrokes.set('Alt+Enter', (data, cancel) => {
        const id = this.issueAtSelection();
        if (id) { this.openPopover(id, true); cancel(); }
      });
      if (editor.accessibility && editor.accessibility.addKeystrokeInfos) {
        try { editor.accessibility.addKeystrokeInfos({ keystrokes: [{ label: 'Open the style suggestion for underlined text', keystroke: 'Alt+Enter' }] }); } catch (e) { /* older CKEditor */ }
      }

      this.listenTo(editor.model.document, 'change:data', () => { this.closePopover(false); this.schedule(); scheduleAll(900); });
      this.listenTo(editor.editing.view.document, 'click', (evt, data) => {
        const span = data.domTarget && data.domTarget.closest && data.domTarget.closest('[data-meck-sc-id]');
        if (span) this.openPopover(span.getAttribute('data-meck-sc-id'), false);
        else this.closePopover(false);
      });

      editor.ui.on('ready', () => {
        this.buildPanel();
        REG.add(this);
        scheduleAll(50);
        if (editor.plugins.has('SourceEditing')) {
          const se = editor.plugins.get('SourceEditing');
          this.listenTo(se, 'change:isSourceEditingMode', (evt, name, on) => {
            this.paused = on;
            if (on) { this.clearMarkers(); this.issues = []; this.render(); }
            else this.check();
          });
        }
      });
    }

    destroy() {
      REG.delete(this);
      clearTimeout(this.timer);
      clearTimeout(this.sayTimer);
      if (this.fence) this.fence.remove();
      if (this.pop) this.pop.remove();
      super.destroy();
    }

    anchor() { return this.editor.ui.view && this.editor.ui.view.element; }

    schedule() {
      clearTimeout(this.timer);
      this.timer = setTimeout(() => this.check(), 400);
    }

    fieldLabel() {
      const src = this.editor.sourceElement;
      const lab = src && src.id && document.querySelector('label[for="' + src.id + '"]');
      return lab ? lab.textContent.replace(/\s+/g, ' ').trim() : 'Text';
    }

    // Text blocks of the model with their string, offsets match the model.
    blocks() {
      const model = this.editor.model;
      const out = [];
      for (const root of model.document.getRoots()) {
        if (root.rootName === '$graveyard') continue;
        for (const { item } of model.createRangeIn(root).getWalker({ ignoreElementEnd: true })) {
          if (!item.is('element') || item.name === 'codeBlock' || !model.schema.checkChild(item, '$text')) continue;
          let s = '';
          for (const ch of item.getChildren()) {
            s += ch.is('$text') ? ch.data : '\uFFFC'.repeat(ch.offsetSize);
          }
          if (s.trim()) out.push({ el: item, text: s });
        }
      }
      return out;
    }

    plainText() { return this.blocks().map((b) => b.text).join('\n'); }

    findIssues() {
      const blocks = this.blocks();
      const found = [];
      const g = this.groups;
      blocks.forEach((b, bi) => {
        const t = b.text;
        // Mask inline code while keeping model offsets for the issue markers.
        const prose = Array.from(b.el.getChildren(), (child) =>
          child.is('$text') && !child.hasAttribute('code') ? child.data : '\uFFFC'.repeat(child.offsetSize)
        ).join('');
        let list = window.meckStyleCheckerAp.edits(prose, {
          ...this.apNames,
          dates: g.dates,
          times: g.times,
          dropCurrentYear: b.el.name === 'paragraph',
        }).map((edit) => ({
          start: edit.start,
          end: edit.end,
          text: t.slice(edit.start, edit.end),
          fix: edit.text,
          rule: 'ap_' + edit.group,
          name: edit.group === 'times' ? 'AP Style: Times' : 'AP Style: Days and dates',
          group: 'ap',
          why: edit.group === 'times' ? 'Use AP times and hyphenated time ranges.' : 'Use AP weekday and date forms.',
        }));
        if (g.percent !== false) list = list.concat(apPercent(t));
        if (g.numbers !== false) list = list.concat(apNumbers(t));
        if (g.states) list = list.concat(apStates(t));
        list.forEach((x) => { x.block = bi; });
        found.push(...list);
      });
      // County rules.
      const others = sorted();
      const me = others.indexOf(this);
      const before = others.slice(0, Math.max(0, me)).map((i) => i.plainText()).join('\n');
      const head = headText();
      const lb = (drupalSettings.meckStyleChecker && drupalSettings.meckStyleChecker.pageContext) || '';
      this.rules.forEach((rule, ri) => {
        let re;
        try { re = ruleRegex(rule); } catch (e) { return; }
        const why = rule.why || 'Mecklenburg County style.';
        const name = 'County style: ' + rule.find;
        const mk = (bi, m) => ({ block: bi, start: m.index, end: m.index + m[0].length, text: m[0], fix: keepCase(m[0], rule.replace, rule), rule: 'county_' + ri, name, group: 'county', why, sample: /^\s*SAMPLE/i.test(why) });
        // Spots already written the right way (do not flag "BOCC" inside "(BOCC)").
        const repRe = new RegExp(escapeRe(rule.replace).replace(/\s+/g, '\\s+'), rule.match_case ? 'g' : 'gi');
        const inside = (t, m) => { repRe.lastIndex = 0; let r; while ((r = repRe.exec(t))) { if (m.index >= r.index && m.index < r.index + r[0].length) return true; } return false; };
        if (!rule.first_reference) {
          blocks.forEach((b, bi) => { re.lastIndex = 0; let m; while ((m = re.exec(b.text))) { if (!inside(b.text, m)) found.push(mk(bi, m)); if (m[0] === '') re.lastIndex++; } });
          return;
        }
        const lf = longForm(rule);
        const lfRe = new RegExp(escapeRe(lf).replace(/\s+/g, '\\s+'), rule.match_case ? '' : 'i');
        // Spelled out earlier on the page, or anywhere else in a Layout Builder page.
        if (lfRe.test(head) || lfRe.test(before) || lfRe.test(lb)) return;
        re.lastIndex = 0;
        if (re.test(before)) return; // An earlier field owns the first reference.
        for (let bi = 0; bi < blocks.length; bi++) {
          const t = blocks[bi].text;
          const lm = lfRe.exec(t);
          re.lastIndex = 0;
          let m; let first = null;
          while ((m = re.exec(t))) { if (!inside(t, m)) { first = m; break; } }
          if (first && (!lm || first.index < lm.index)) { found.push(Object.assign(mk(bi, first), { why: why + ' This is the first time it appears on the page.' })); return; }
          if (lm) return;
        }
      });
      // Order, drop overlaps, drop ignored.
      found.sort((a, b) => a.block - b.block || a.start - b.start || b.end - a.end);
      const out = [];
      const seen = {};
      let last = null;
      for (const x of found) {
        if (last && last.block === x.block && x.start < last.end) continue;
        const key = x.rule + '|' + x.text;
        seen[key] = (seen[key] || 0) + 1;
        x.key = key + '|' + seen[key];
        if (this.ignored.has(x.key) || pageIgnored.has(x.rule + '|' + x.text.toLowerCase())) continue;
        out.push(x);
        last = x;
      }
      return { blocks, issues: out };
    }

    clearMarkers() {
      const model = this.editor.model;
      const names = [...model.markers.getMarkersGroup('meckStyle')].map((m) => m.name);
      if (!names.length) return;
      model.enqueueChange({ isUndoable: false }, (w) => names.forEach((n) => w.removeMarker(n)));
    }

    check() {
      if (this.paused || this.editor.state === 'destroyed') return;
      clearTimeout(this.timer);
      const model = this.editor.model;
      const { blocks, issues } = this.findIssues();
      this.byId.clear();
      issues.forEach((x, i) => { x.n = i + 1; x.id = this.uid + '-' + (++uid); this.byId.set(x.id, x); });
      this.issues = issues;
      model.enqueueChange({ isUndoable: false }, (w) => {
        for (const m of [...model.markers.getMarkersGroup('meckStyle')]) w.removeMarker(m.name);
        for (const x of issues) {
          const el = blocks[x.block].el;
          const range = w.createRange(w.createPositionAt(el, x.start), w.createPositionAt(el, x.end));
          w.addMarker('meckStyle:' + x.id, { range, usingOperation: false, affectsData: false });
        }
      });
      this.render();
      // Announce count changes while typing, after a pause.
      if (this.issues.length !== this.lastCount) {
        const n = this.issues.length;
        const first = this.lastCount === -1;
        this.lastCount = n;
        clearTimeout(this.sayTimer);
        if (!first && this.editor.editing.view.document.isFocused) {
          this.sayTimer = setTimeout(() => announce('Style check: ' + plural(n, 'issue', 'issues') + '.'), 1500);
        }
      }
    }

    updateBadge() {
      const b = this.button;
      if (!b) return;
      const n = this.issues.length;
      if (!b.element) return;
      let badge = b.element.querySelector('.meck-sc-badge');
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'meck-sc-badge';
        badge.id = this.uid + '-badge';
        b.element.appendChild(badge);
        // Name = visible label + badge, e.g. "Check style 4 issues" (WCAG 2.5.3).
        b.element.setAttribute('aria-labelledby', b.labelView.element.id + ' ' + badge.id);
      }
      badge.innerHTML = n ? ' ' + n + '<span class="visually-hidden"> ' + (n === 1 ? 'issue' : 'issues') + '</span>' : '<span class="visually-hidden">no issues</span>';
      badge.hidden = !n;
    }

    buildPanel() {
      const p = document.createElement('div');
      p.className = 'meck-sc meck-sc-panel';
      p.setAttribute('role', 'region');
      p.setAttribute('aria-label', 'Style check: ' + this.fieldLabel());
      p.innerHTML = '<div class="meck-sc-bar"><button type="button" class="meck-sc-toggle" aria-expanded="false" aria-controls="' + this.uid + '-list"><span class="meck-sc-chev" aria-hidden="true"></span><span class="meck-sc-summary">Style check</span></button><span class="meck-sc-bar__note">Runs in your browser</span></div><div class="meck-sc-list" id="' + this.uid + '-list" hidden></div>';
      // The fence keeps the off-canvas (Layout Builder tray) CSS reset off the panel.
      const fence = document.createElement('div');
      fence.className = 'meck-sc-fence';
      fence.setAttribute('data-drupal-ck-style-fence', '');
      fence.appendChild(p);
      this.anchor().insertAdjacentElement('afterend', fence);
      this.fence = fence;
      this.panel = p;
      p.addEventListener('click', (e) => {
        const t = e.target.closest('button');
        if (!t) return;
        if (t.classList.contains('meck-sc-toggle')) this.showPanel(t.getAttribute('aria-expanded') !== 'true', false);
        else if (t.dataset.fixall) this.fixAll(t.dataset.fixall);
        else if (t.dataset.id) this.openPopover(t.dataset.id, true, t);
      });
      this.render();
    }

    showPanel(open, focusFirst = true) {
      if (!this.panel) return;
      const t = this.panel.querySelector('.meck-sc-toggle');
      const l = this.panel.querySelector('.meck-sc-list');
      t.setAttribute('aria-expanded', open ? 'true' : 'false');
      l.hidden = !open;
      if (open && focusFirst) {
        this.panel.scrollIntoView({ block: 'nearest' });
        (l.querySelector('[data-id]') || t).focus();
      }
    }

    render() {
      this.updateBadge();
      if (!this.panel) return;
      const n = this.issues.length;
      const sum = this.panel.querySelector('.meck-sc-summary');
      sum.innerHTML = this.paused ? 'Style check paused in Source mode' : (n ? 'Style check: <strong>' + plural(n, 'issue', 'issues') + '</strong>' : 'Style check: no issues');
      this.panel.classList.toggle('meck-sc-panel--clean', !n);
      const list = this.panel.querySelector('.meck-sc-list');
      const active = document.activeElement;
      const keep = list.contains(active) ? (active.dataset.fixall ? 'fixall:' + active.dataset.fixall : 'n:' + (active.dataset.n || '')) : null;
      let html = '';
      for (const g of ['ap', 'county']) {
        const items = this.issues.filter((x) => x.group === g);
        if (!items.length) continue;
        const hid = this.uid + '-' + g;
        html += '<section class="meck-sc-group meck-sc-group--' + g + '" aria-labelledby="' + hid + '"><div class="meck-sc-group__head"><h3 id="' + hid + '" class="meck-sc-group__title">' + GROUPS[g] + ' (' + items.length + ')</h3>' +
          '<button type="button" class="usa-button usa-button--outline meck-sc-small" data-fixall="' + g + '">Fix all ' + GROUPS[g] + '</button></div><ol class="meck-sc-items">';
        for (const x of items) {
          html += '<li><button type="button" class="meck-sc-item" data-id="' + x.id + '" data-n="' + x.n + '"><span class="meck-sc-num meck-sc-num--' + g + '" aria-hidden="true">' + x.n + '</span><span class="visually-hidden">Issue ' + x.n + ': </span><span class="meck-sc-item__text">' + (x.group === 'ap' ? esc(x.name.replace(/^AP Style: /, '')) + ': ' : '') + (x.sample ? '<span class="meck-sc-tag">SAMPLE</span> ' : '') + '<span class="meck-sc-was">' + esc(x.text) + '</span> <span aria-hidden="true">→</span><span class="visually-hidden"> change to </span> <strong>' + esc(x.fix) + '</strong></span></button></li>';
        }
        html += '</ol></section>';
      }
      if (n) html += '<p class="meck-sc-tip">Select an issue to see the fix. In the text, put the cursor in underlined words and press Alt+Enter.</p>';
      else html = '<p class="meck-sc-tip">No AP Style or County style issues found.</p>';
      list.innerHTML = html;
      if (keep) {
        const el = keep.startsWith('fixall:') ? list.querySelector('[data-fixall="' + keep.slice(7) + '"]') : (list.querySelector('[data-n="' + keep.slice(2) + '"]') || list.querySelector('[data-id]'));
        (el || this.panel.querySelector('.meck-sc-toggle')).focus();
      }
    }

    issueAtSelection() {
      const model = this.editor.model;
      const pos = model.document.selection.getFirstPosition();
      for (const m of model.markers.getMarkersAtPosition(pos)) {
        if (m.name.startsWith('meckStyle:')) return m.name.slice(10);
      }
      // Cursor right after the issue.
      for (const m of model.markers.getMarkersGroup('meckStyle')) {
        if (m.getRange().end.isEqual(pos)) return m.name.slice(10);
      }
      return null;
    }

    openPopover(id, focus, opener) {
      const x = this.byId.get(id);
      if (!x) return;
      if (!this.pop) {
        const p = document.createElement('div');
        p.className = 'meck-sc meck-sc-pop';
        p.setAttribute('role', 'dialog');
        p.setAttribute('aria-labelledby', this.uid + '-pt');
        p.setAttribute('aria-describedby', this.uid + '-pw');
        p.hidden = true;
        document.body.appendChild(p);
        p.addEventListener('click', (e) => {
          const b = e.target.closest('[data-act]');
          if (!b) return;
          const act = b.getAttribute('data-act');
          const cur = this.byId.get(p.dataset.id);
          if (act === 'close' || !cur) return this.closePopover(true);
          if (act === 'accept') this.accept(cur);
          else this.ignore(cur, act === 'ignore-page');
        });
        p.addEventListener('keydown', (e) => {
          if (e.key === 'Escape') { e.preventDefault(); this.closePopover(true); }
          if (e.key === 'Tab') {
            const f = [...p.querySelectorAll('button')];
            if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
            else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
          }
        });
        this.pop = p;
      }
      const p = this.pop;
      p.dataset.id = id;
      this.opener = opener || null;
      p.innerHTML = '<button type="button" class="meck-sc-pop__close" data-act="close" aria-label="Close suggestion"><span aria-hidden="true">×</span></button>' +
        '<p class="meck-sc-pop__rule" id="' + this.uid + '-pt"><span class="meck-sc-num meck-sc-num--' + x.group + '" aria-hidden="true">' + x.n + '</span> ' + esc(x.name) + (x.sample ? ' <span class="meck-sc-tag">SAMPLE</span>' : '') + '</p>' +
        '<p class="meck-sc-pop__why" id="' + this.uid + '-pw">' + esc(x.why.replace(/^\s*SAMPLE rule:\s*/i, '')) + '</p>' +
        '<dl class="meck-sc-pop__fix"><dt>Now</dt><dd class="meck-sc-was">' + esc(x.text) + '</dd><dt>Fix</dt><dd class="meck-sc-new">' + esc(x.fix) + '</dd></dl>' +
        '<div class="meck-sc-pop__actions"><button type="button" class="usa-button usa-button--secondary" data-act="accept">Accept fix</button><button type="button" class="usa-button usa-button--outline" data-act="ignore">Ignore</button></div>' +
        '<button type="button" class="meck-sc-link" data-act="ignore-page">Ignore everywhere on this page</button>';
      p.hidden = false;
      this.positionPopover();
      if (focus) p.querySelector('[data-act="accept"]').focus();
      if (!this.onScroll) {
        this.onScroll = () => this.positionPopover();
        window.addEventListener('scroll', this.onScroll, true);
        window.addEventListener('resize', this.onScroll);
      }
      this.onDocDown = this.onDocDown || ((e) => { if (this.pop && !this.pop.hidden && !this.pop.contains(e.target) && !e.target.closest('[data-meck-sc-id], .meck-sc-item')) this.closePopover(false); });
      document.addEventListener('mousedown', this.onDocDown, true);
    }

    positionPopover() {
      const p = this.pop;
      if (!p || p.hidden) return;
      const span = this.anchor() && this.anchor().querySelector('[data-meck-sc-id="' + p.dataset.id + '"]');
      if (!span) return this.closePopover(false);
      const r = span.getBoundingClientRect();
      const w = Math.min(380, window.innerWidth - 16);
      p.style.width = w + 'px';
      let left = Math.max(8, Math.min(r.left - 16, window.innerWidth - w - 8));
      let top = r.bottom + 10;
      const h = p.offsetHeight;
      if (top + h > window.innerHeight - 8 && r.top - h - 10 > 8) { top = r.top - h - 10; p.classList.add('meck-sc-pop--above'); }
      else p.classList.remove('meck-sc-pop--above');
      p.style.left = left + 'px';
      p.style.top = top + 'px';
      p.style.setProperty('--meck-sc-arrow', Math.max(12, Math.min(r.left - left + 8, w - 28)) + 'px');
    }

    closePopover(returnFocus) {
      if (!this.pop || this.pop.hidden) return;
      this.pop.hidden = true;
      document.removeEventListener('mousedown', this.onDocDown, true);
      if (this.onScroll) {
        window.removeEventListener('scroll', this.onScroll, true);
        window.removeEventListener('resize', this.onScroll);
        this.onScroll = null;
      }
      if (returnFocus) {
        if (this.opener && document.contains(this.opener)) this.opener.focus();
        else this.editor.editing.view.focus();
      }
    }

    // Replace one issue's text, keeping bold/links. Returns the end position.
    replace(writer, x) {
      const marker = this.editor.model.markers.get('meckStyle:' + x.id);
      if (!marker) return null;
      const range = marker.getRange();
      let attrs = {};
      for (const item of range.getItems()) { if (item.is('$textProxy')) { attrs = Object.fromEntries(item.getAttributes()); break; } }
      const start = range.start;
      writer.remove(range);
      writer.insertText(x.fix, attrs, start);
      return start.getShiftedBy(x.fix.length);
    }

    afterChange(msg, focusEditor) {
      this.check();
      scheduleAll(100);
      announce(msg + ' ' + plural(this.issues.length, 'issue', 'issues') + ' left.');
      if (focusEditor) this.editor.editing.view.focus();
    }

    accept(x) {
      const model = this.editor.model;
      const fromPanel = this.opener && this.panel && this.panel.contains(this.opener);
      model.change((w) => { const end = this.replace(w, x); if (end) w.setSelection(end); });
      this.pop.hidden = true;
      this.afterChange('Fixed: ' + x.text + ' changed to ' + x.fix + '.', !fromPanel);
      if (fromPanel) this.showPanel(true);
    }

    ignore(x, page) {
      const fromPanel = this.opener && this.panel && this.panel.contains(this.opener);
      if (page) { pageIgnored.add(x.rule + '|' + x.text.toLowerCase()); savePageIgnored(); }
      else this.ignored.add(x.key);
      this.pop.hidden = true;
      if (page) sorted().forEach((i) => i !== this && i.check());
      this.afterChange(page ? 'Ignoring ' + x.text + ' everywhere on this page.' : 'Ignored.', !fromPanel);
      if (fromPanel) this.showPanel(true);
    }

    fixAll(group) {
      const list = this.issues.filter((x) => x.group === group);
      if (!list.length) return;
      const model = this.editor.model;
      // One undo step. Work from the end so earlier ranges stay put.
      model.change((w) => {
        list.slice().sort((a, b) => b.block - a.block || b.start - a.start).forEach((x) => this.replace(w, x));
      });
      this.check();
      scheduleAll(100);
      announce('Fixed ' + plural(list.length, GROUPS[group] + ' issue', GROUPS[group] + ' issues') + '. ' + plural(this.issues.length, 'issue', 'issues') + ' left. Use Undo to reverse.');
      const btn = this.panel.querySelector('[data-fixall]') || this.panel.querySelector('.meck-sc-toggle');
      btn.focus();
    }
  }

  window.CKEditor5 = window.CKEditor5 || {};
  window.CKEditor5.meckStyleChecker = { StyleChecker };
  // Exposed for tests on the box only (no side effects).
  window.meckStyleCheckerRules = { apPercent, apNumbers, apStates };
})(Drupal, drupalSettings, window.jQuery);
