/**
 * @file
 * Office hours status, worked out in the visitor's browser.
 *
 * The page is cached, so the server never decides "now". Here the current
 * time in America/New_York (the offices' time zone, whatever the visitor's
 * own zone) gives each location a state: Open now, Closing soon, Closed now
 * or Closed today (holiday / special closure). Each state is words plus an
 * icon. Today's row in the hours table is marked. Closed days (holidays and
 * special closures) are not listed on the card; they only switch the badge
 * to "Closed today". In the grid,
 * the Town filter and "Open now only" checkbox filter the cards and the
 * visible count is announced in a polite status region (only after the
 * visitor changes a filter). Everything refreshes each minute; refreshes
 * are not announced.
 */
((Drupal, once) => {
  const TZ = 'America/New_York';
  const WD = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 };
  let dtf;
  const now = () => {
    dtf = dtf || new Intl.DateTimeFormat('en-US', { timeZone: TZ, weekday: 'short', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
    const p = {};
    dtf.formatToParts(new Date()).forEach((x) => { p[x.type] = x.value; });
    return { y: +p.year, m: +p.month, d: +p.day, dow: WD[p.weekday], min: (+p.hour % 24) * 60 + +p.minute };
  };
  const ymd = (n, k) => new Date(Date.UTC(n.y, n.m - 1, n.d + k)).toISOString().slice(0, 10);
  const dowAt = (n, k) => (((n.dow - 1 + k) % 7) + 7) % 7 + 1;
  // AP Style, matching ApDate.php: "9 a.m.", "4:30 p.m.", "noon", "midnight".
  const AP_MONTHS = ['Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];
  const fmt = (m) => {
    m = ((m % 1440) + 1440) % 1440;
    if (m === 0) { return Drupal.t('midnight', {}, { context: 'AP style' }); }
    if (m === 720) { return Drupal.t('noon', {}, { context: 'AP style' }); }
    const h = Math.floor(m / 60);
    const mm = m % 60;
    return `${h % 12 || 12}${mm ? `:${String(mm).padStart(2, '0')}` : ''} ${Drupal.t(h < 12 ? 'a.m.' : 'p.m.', {}, { context: 'AP style' })}`;
  };
  // "Thursday, Nov. 5, 2026" from Y-m-d (year always shown).
  const apDate = (s) => {
    const [y, mo, d] = s.split('-').map(Number);
    const dow = new Date(Date.UTC(y, mo - 1, d)).getUTCDay() || 7;
    return `${dayNames()[dow]}, ${Drupal.t(AP_MONTHS[mo - 1], {}, { context: 'AP style' })} ${d}, ${y}`;
  };
  const dayNames = () => [null, Drupal.t('Monday'), Drupal.t('Tuesday'), Drupal.t('Wednesday'), Drupal.t('Thursday'), Drupal.t('Friday'), Drupal.t('Saturday'), Drupal.t('Sunday')];
  const parseJson = (s, d) => { try { return JSON.parse(s || ''); } catch (e) { return d; } };
  const closedOn = (list, day) => list.find((c) => c[0] <= day && day <= c[1]);

  // The next opening at or after day k (and after minute `after` on day 0).
  const nextOpen = (week, closed, n, after) => {
    for (let k = 0; k <= 21; k++) {
      if (closedOn(closed, ymd(n, k))) { continue; }
      const r = (week[dowAt(n, k)] || []).find((x) => k > 0 || x[0] > after);
      if (r) { return { k, t: r[0] }; }
    }
    return null;
  };
  const whenText = (o, n, reopen) => {
    const time = fmt(o.t);
    if (o.k === 0) { return reopen ? Drupal.t('Reopens today at @time.', { '@time': time }) : Drupal.t('Opens today at @time.', { '@time': time }); }
    if (o.k === 1) { return reopen ? Drupal.t('Reopens tomorrow at @time.', { '@time': time }) : Drupal.t('Opens tomorrow at @time.', { '@time': time }); }
    if (o.k < 7) {
      const day = dayNames()[dowAt(n, o.k)];
      return reopen ? Drupal.t('Reopens @day at @time.', { '@day': day, '@time': time }) : Drupal.t('Opens @day at @time.', { '@day': day, '@time': time });
    }
    const date = apDate(ymd(n, o.k));
    return reopen ? Drupal.t('Reopens @date at @time.', { '@date': date, '@time': time }) : Drupal.t('Opens @date at @time.', { '@date': date, '@time': time });
  };

  // A time that ends in "a.m." or "p.m." ends the sentence too (AP style):
  // no double period.
  const tidy = (s) => String(s || '').replace(/\.\.(?=\s|$)/g, '.');
  const compute = (...a) => { const r = computeRaw(...a); r.next = tidy(r.next); return r; };

  // State and sentence for one location.
  const computeRaw = (week, closed, n, soon) => {
    const today = ymd(n, 0);
    const c = closedOn(closed, today);
    if (c) {
      const o = nextOpen(week, closed, n, 1440);
      return { state: 'holiday', kind: c[3] === 'special' ? 'special' : 'holiday', next: `${c[2]}.${o ? ` ${whenText(o, n, true)}` : ''}` };
    }
    const ranges = week[n.dow] || [];
    const i = ranges.findIndex((r) => r[0] <= n.min && n.min < r[1]);
    if (i >= 0) {
      const r = ranges[i];
      const later = ranges[i + 1];
      if (r[0] === 0 && r[1] === 1440) {
        return { state: 'open', next: Drupal.t('Open 24 hours today.') };
      }
      const left = r[1] - n.min;
      const close = fmt(r[1]);
      if (left <= soon) {
        const s = Drupal.formatPlural(left, 'Closes at @time, in 1 minute.', 'Closes at @time, in @count minutes.', { '@time': close });
        return { state: 'soon', next: later ? `${s} ${Drupal.t('Reopens at @time.', { '@time': fmt(later[0]) })}` : s };
      }
      return { state: 'open', next: later ? Drupal.t('Closes at @time, reopens at @time2.', { '@time': close, '@time2': fmt(later[0]) }) : Drupal.t('Closes at @time today.', { '@time': close }) };
    }
    const o = nextOpen(week, closed, n, n.min);
    return { state: 'closed', next: o ? whenText(o, n, false) : '' };
  };

  Drupal.behaviors.officeHoursCard = {
    attach(context) {
      once('office-hours-card', '[data-ohc]', context).forEach((root) => {
        const soon = parseInt(root.dataset.ohcSoon, 10) || 30;
        const labels = parseJson(root.dataset.ohcLabels, {});
        const locs = [...root.querySelectorAll('[data-ohc-loc]')].map((el) => ({
          el,
          week: parseJson(el.dataset.ohcWeek, {}),
          closed: parseJson(el.dataset.ohcClosed, []),
          state: '',
        }));
        const tools = root.querySelector('[data-ohc-tools]');
        const town = root.querySelector('select[data-ohc-town]');
        const openOnly = root.querySelector('[data-ohc-openonly]');
        const count = root.querySelector('[data-ohc-count]');
        const asof = root.querySelector('[data-ohc-asof]');
        const none = root.querySelector('[data-ohc-none]');
        const reset = root.querySelector('[data-ohc-reset]');

        const filter = (announce) => {
          if (!count) { return; }
          const t = town ? town.value : '';
          const oo = openOnly ? openOnly.checked : false;
          let shown = 0;
          locs.forEach((l) => {
            const show = (!t || l.el.dataset.ohcTown === t) && (!oo || l.state === 'open' || l.state === 'soon');
            l.el.hidden = !show;
            shown += show ? 1 : 0;
          });
          if (none) { none.hidden = shown > 0; }
          const text = Drupal.formatPlural(locs.length, 'Showing @shown of 1 location.', 'Showing @shown of @count locations.', { '@shown': shown });
          // The status region only speaks when the visitor changed a filter.
          if (announce || !count.textContent) {
            if (count.textContent !== text) { count.textContent = text; }
          }
          else if (count.textContent !== text) {
            count.textContent = text;
          }
        };

        const update = () => {
          const n = now();
          locs.forEach((l) => {
            const s = compute(l.week, l.closed, n, soon);
            l.state = s.state;
            const st = l.el.querySelector('[data-ohc-status]');
            if (st) {
              st.className = `ohc__status ohc__status--${s.state}`;
              st.querySelector('[data-ohc-label]').textContent = s.state === 'holiday' ? labels[s.kind] || labels.holiday : labels[s.state];
              st.querySelector('[data-ohc-next]').textContent = s.next;
              st.hidden = false;
            }
            l.el.querySelectorAll('tr[data-ohc-days]').forEach((tr) => {
              const on = tr.dataset.ohcDays.split(',').includes(String(n.dow));
              tr.classList.toggle('ohc__row--today', on);
              tr.querySelector('[data-ohc-today]').hidden = !on;
            });
          });
          if (asof) {
            asof.textContent = Drupal.t('Open and closed status as of @day @time, Eastern time.', { '@day': dayNames()[n.dow], '@time': fmt(n.min) });
            asof.hidden = false;
          }
          filter(false);
        };

        if (tools) { tools.hidden = false; }
        if (town) { town.addEventListener('change', () => filter(true)); }
        if (openOnly) { openOnly.addEventListener('change', () => filter(true)); }
        if (reset) {
          reset.addEventListener('click', () => {
            if (town) { town.value = ''; }
            if (openOnly) { openOnly.checked = false; }
            filter(true);
            (town || openOnly || root).focus();
          });
        }
        update();
        // Refresh on the minute, and when the tab comes back.
        const tick = () => { update(); root.ohcTimer = setTimeout(tick, 60000 - (Date.now() % 60000) + 50); };
        root.ohcTimer = setTimeout(tick, 60000 - (Date.now() % 60000) + 50);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) { update(); } });
      });
    },
  };

  /**
   * Maps (Single card and Compact sidebar). Click to load shows the "Load
   * interactive map" button and, on click, swaps the placeholder for the
   * Google map and moves focus to it. Skip map moves focus to the map
   * description (its target has tabindex="-1").
   */
  Drupal.behaviors.officeHoursCardMap = {
    attach(context) {
      once('office-hours-card-map', '.ohc__map', context).forEach((figure) => {
        const frame = figure.querySelector('[data-ohc-map][data-src]');
        const button = frame ? frame.querySelector('[data-ohc-map-load]') : null;
        if (button) {
          button.hidden = false;
          button.addEventListener('click', () => {
            const iframe = document.createElement('iframe');
            iframe.className = 'ohc__iframe';
            iframe.src = frame.dataset.src;
            iframe.title = frame.dataset.title;
            iframe.width = '600';
            iframe.height = '450';
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            iframe.allowFullscreen = true;
            frame.replaceChildren(iframe);
            frame.removeAttribute('data-src');
            iframe.focus();
          });
        }
        const skip = figure.querySelector('.ohc__skip');
        if (skip) {
          skip.addEventListener('click', (event) => {
            const target = document.getElementById(skip.getAttribute('href').slice(1));
            if (target) {
              event.preventDefault();
              target.focus();
            }
          });
        }
      });
    },
  };
})(Drupal, once);
