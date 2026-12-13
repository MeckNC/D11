// PHPCS checks PHP literals by default; JavaScript requires lowercase.
// phpcs:disable Generic.PHP.UpperCaseConstant

/**
 * @file
 * Meck Events Listing: List/Grid toggle, desktop week grid (1.0.8: one week,
 * not the whole month), phone week strip.
 *
 * Ported from the approved behavior mockup (events-grid-mock/js/app.js):
 * - List (server-rendered) is the default; Grid is opt-in (aria-pressed).
 * - Week grid: a real <table role="grid">, one tab stop (roving tabindex),
 *   arrow keys, Home/End (week start/end) and PageUp/PageDown (week).
 *   Each day shows up to 3 capsules, or 2 and "+N more", which opens the
 *   day's full list below the grid and moves focus to its heading.
 * - Phones (48rem and below): a week strip with Previous/Next week buttons
 *   and swipe (never swipe only), the selected day's list below.
 * - The view, month, week, day and open day persist in localStorage and in
 *   the URL query (history.replaceState), so Back restores them.
 */
(function (Drupal, once, drupalSettings) {
  'use strict';

  var CELL_MAX = 3;
  var CELL_SHOW_WHEN_MORE = 2;
  var PHONE = window.matchMedia ? window.matchMedia('(max-width: 48rem)') : null;

  function pad(n) {
    return String(n).padStart(2, '0');
  }
  function toISO(d) {
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }
  function parseISO(iso) {
    var p = iso.split('-').map(Number);
    return new Date(p[0], p[1] - 1, p[2]);
  }
  function startOfWeek(iso) {
    var d = parseISO(iso);
    d.setDate(d.getDate() - d.getDay());
    return toISO(d);
  }
  function addDays(iso, n) {
    var d = parseISO(iso);
    d.setDate(d.getDate() + n);
    return toISO(d);
  }
  function addMonths(month, n) {
    var p = month.split('-').map(Number);
    var d = new Date(p[0], p[1] - 1 + n, 1);
    return d.getFullYear() + '-' + pad(d.getMonth() + 1);
  }
  function populate(pattern, values) {
    return pattern.replace(/\{(\w+)\}/g, function (match, key) {
      return values[key];
    });
  }
  function isMonth(s) {
    return typeof s === 'string' && /^\d{4}-\d{2}$/.test(s);
  }
  function isDay(s) {
    return typeof s === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(s);
  }

  function countPhrase(n) {
    if (n === 0) { return Drupal.t('no events'); }
    return Drupal.formatPlural(n, '1 event', '@count events');
  }

  function el(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) { node.className = cls; }
    if (text !== undefined && text !== null) { node.textContent = text; }
    return node;
  }

  function Listing(root, settings, index) {
    this.root = root;
    this.s = settings;
    this.today = settings.today;
    this.calendarLabels = settings.calendarLabels;
    this.events = settings.events || [];
    this.icons = settings.icons || {};
    this.cardLevel = settings.cardLevel || 4;
    this.storageKey = 'meck-events-listing:' + settings.id;
    // Not in the Layout Builder editor: never rewrite its URL or storage.
    this.persistOn = !root.closest('.layout-builder, .layout-builder-block');
    // The first listing on a page uses plain keys; any other gets a suffix.
    this.q = index === 0 ? 'events_' : 'events' + (index + 1) + '_';
    this.byDate = {};
    var self = this;
    this.events.forEach(function (ev) {
      (self.byDate[ev.date] = self.byDate[ev.date] || []).push(ev);
    });
    this.state = {view: 'list', month: this.today.slice(0, 7), week: startOfWeek(this.today), day: this.today, more: null};
    this.focusDate = this.today;
    this.$ = function (sel) {
      return root.querySelector(sel);
    };
    this.load();
    this.startOnEvents();
    this.bind();
    this.$('[data-mel-toolbar]').hidden = false;
    this.render(false);
  }

  /**
   * The first event date on or after a day, or null (1.0.9).
   */
  Listing.prototype.nextEventDate = function (from) {
    var dates = Object.keys(this.byDate).filter(function (d) { return d >= from; }).sort();
    return dates.length ? dates[0] : null;
  };

  Listing.prototype.weekHasEvents = function (week) {
    for (var i = 0; i < 7; i++) {
      if (this.eventsOn(addDays(week, i)).length) { return true; }
    }
    return false;
  };

  /**
   * 1.0.9: with no saved week, open on the first week that has events, so
   * an empty week (a holiday week) does not hide everything.
   */
  Listing.prototype.startOnEvents = function () {
    var st = this.state;
    if (this.savedWeek || this.weekHasEvents(st.week)) { return; }
    var next = this.nextEventDate(this.today);
    if (!next) { return; }
    st.week = startOfWeek(next);
    st.day = next;
    st.month = next.slice(0, 7);
    this.focusDate = next;
  };

  Listing.prototype.monthLabel = function (month) {
    var labels = this.calendarLabels;
    return populate(labels.monthPattern, {
      month: labels.months[Number(month.slice(5)) - 1],
      year: month.slice(0, 4)
    });
  };

  Listing.prototype.longDate = function (iso) {
    var labels = this.calendarLabels;
    var date = parseISO(iso);
    var year = iso.slice(0, 4);
    return populate(labels.datePattern + (year === labels.year ? '' : labels.yearSuffix), {
      weekday: labels.weekdays[date.getDay()],
      month: labels.monthsWithDay[date.getMonth()],
      day: date.getDate(),
      year: year
    });
  };

  Listing.prototype.dayContext = function (iso, count) {
    return el('span', 'visually-hidden', this.longDate(iso) + ', ' + countPhrase(count));
  };

  Listing.prototype.eventsOn = function (iso) {
    return this.byDate[iso] || [];
  };

  Listing.prototype.load = function () {
    if (!this.persistOn) { return; }
    var q = new URLSearchParams(window.location.search);
    var saved = {};
    try { saved = JSON.parse(window.localStorage.getItem(this.storageKey) || '{}') || {}; }
    catch (e) { saved = {}; }
    var get = function (k) {
      return q.get(this.q + k) || saved[k];
    }.bind(this);
    var st = this.state;
    st.view = get('view') === 'grid' ? 'grid' : 'list';
    var month = get('month');
    if (isMonth(month)) { st.month = month; }
    var week = get('week');
    this.savedWeek = isDay(week);
    if (isDay(week)) { st.week = startOfWeek(week); }
    else if (st.month !== this.today.slice(0, 7)) { st.week = startOfWeek(st.month + '-01'); }
    var day = get('day');
    st.day = isDay(day) ? day : (st.month === this.today.slice(0, 7) ? this.today : st.month + '-01');
    var more = get('more');
    st.more = isDay(more) ? more : null;
    this.focusDate = st.day.slice(0, 7) === st.month ? st.day : st.month + '-01';
  };

  Listing.prototype.persist = function () {
    if (!this.persistOn) { return; }
    var st = this.state;
    var data = {view: st.view, month: st.month, week: st.week, day: st.day, more: st.view === 'grid' ? st.more : null};
    try { window.localStorage.setItem(this.storageKey, JSON.stringify(data)); }
    catch (e) { /* Private mode: the URL still keeps the state. */ }
    var q = new URLSearchParams(window.location.search);
    var self = this;
    // 1.4.2: the List view (the default) keeps the address clean; only the
    // Grid view puts its week and day in the address.
    Object.keys(data).forEach(function (k) {
      if (data[k] && st.view === 'grid') { q.set(self.q + k, data[k]); }
      else { q.delete(self.q + k); }
    });
    var search = q.toString();
    var next = window.location.pathname + (search ? '?' + search : '') + window.location.hash;
    if (next !== window.location.pathname + window.location.search + window.location.hash) {
      try { window.history.replaceState(window.history.state, '', next); }
      catch (e) { /* Sandboxed frames. */ }
    }
  };

  Listing.prototype.icon = function (key) {
    var span = el('span');
    span.innerHTML = this.icons[key] || '';
    return span.firstElementChild || document.createTextNode('');
  };

  Listing.prototype.card = function (ev, level) {
    var art = el('article', 'event-card' + (ev.image ? ' event-card--has-image' : '') + (ev.status ? ' event-card--status event-card--' + ev.status.replace(/_/g, '-') : (ev.attendance ? ' event-card--' + ev.attendance.replace(/_/g, '-') : '')));
    // 1.6.4: "Will not be held" / "Postponed" takes the band's place.
    if (ev.status_text) {
      var sband = el('div', 'event-card__band');
      sband.appendChild(el('span', 'visually-hidden', Drupal.t('Status:') + ' '));
      sband.appendChild(document.createTextNode(ev.status_text));
      art.appendChild(sband);
    }
    // 1.4.2: no Attendance, no band.
    else if (ev.attendance_text) {
      var band = el('div', 'event-card__band');
      band.appendChild(el('span', 'visually-hidden', Drupal.t('Attendance:') + ' '));
      band.appendChild(document.createTextNode(ev.attendance_text));
      art.appendChild(band);
    }
    if (ev.image && ev.image.src) {
      // Existing Image field; alt is the media's alt text ('' = decorative).
      var fig = el('div', 'event-card__image');
      var img = el('img');
      img.src = ev.image.src;
      img.alt = ev.image.alt || '';
      img.loading = 'lazy';
      img.decoding = 'async';
      if (ev.image.width) { img.width = ev.image.width; }
      if (ev.image.height) { img.height = ev.image.height; }
      fig.appendChild(img);
      art.appendChild(fig);
    }
    var h = el('h' + Math.min(6, level), 'event-card__title');
    var a = el('a', null, ev.title);
    a.href = ev.url;
    h.appendChild(a);
    art.appendChild(h);
    var lines = [['calendar', 'event-card__date', ev.date_text], ['clock', 'event-card__time', ev.time_text]];
    var self = this;
    lines.forEach(function (line) {
      if (!line[2]) { return; }
      var p = el('p', 'event-card__meta ' + line[1]);
      p.appendChild(self.icon(line[0]));
      var span = el('span');
      if (line[0] === 'calendar' && ev.iso) {
        var t = el('time', null, line[2]);
        t.dateTime = ev.iso;
        span.appendChild(t);
      }
      else {
        span.textContent = line[2];
      }
      p.appendChild(span);
      art.appendChild(p);
    });
    if (ev.facilities.length || ev.address) {
      var location = el('p', 'event-card__meta event-card__location');
      location.appendChild(this.icon('location'));
      var content = el('span');
      var mapLink = function (text) {
        var link = el('a', 'event-card__map', text);
        link.href = ev.map_url;
        var hidden = el('span', 'visually-hidden', ' ' + Drupal.t('(map)'));
        link.appendChild(hidden);
        return link;
      };
      ev.facilities.forEach(function (facility, index) {
        if (facility.url) {
          var link = el('a', null, facility.title);
          link.href = facility.url;
          content.appendChild(link);
        }
        else if (!ev.address && ev.map_url) {
          content.appendChild(mapLink(facility.title));
        }
        else {
          content.appendChild(document.createTextNode(facility.title));
        }
        if (index < ev.facilities.length - 1 || ev.address) {
          content.appendChild(document.createTextNode(', '));
        }
      });
      if (ev.address) {
        content.appendChild(ev.map_url ? mapLink(ev.address) : document.createTextNode(ev.address));
      }
      location.appendChild(content);
      art.appendChild(location);
    }
    return art;
  };

  Listing.prototype.cardList = function (events, tag, level) {
    var list = el(tag, 'event-list event-list--stack');
    var self = this;
    events.forEach(function (ev) {
      var li = el('li');
      li.appendChild(self.card(ev, level));
      list.appendChild(li);
    });
    return list;
  };

  Listing.prototype.announce = function (text) {
    var status = this.$('[data-mel-status]');
    if (status) {
      status.textContent = '';
      window.setTimeout(function () {
        status.textContent = text;
      }, 50);
    }
  };

  Listing.prototype.setView = function (view) {
    this.state.view = view === 'grid' ? 'grid' : 'list';
    if (this.state.view === 'list') { this.state.more = null; }
    this.render(false);
  };

  Listing.prototype.goMonth = function (delta) {
    var st = this.state;
    st.month = addMonths(st.month, delta);
    var day = st.month === this.today.slice(0, 7) ? this.today : st.month + '-01';
    st.day = day;
    st.week = startOfWeek(day);
    st.more = null;
    this.focusDate = day;
    this.render(false);
    var n = 0;
    var self = this;
    Object.keys(this.byDate).forEach(function (d) {
      if (d.slice(0, 7) === st.month) { n += self.byDate[d].length;
    } });
    this.announce(this.monthLabel(st.month) + ', ' + countPhrase(n));
  };

  Listing.prototype.goWeek = function (delta) {
    var st = this.state;
    st.week = addDays(st.week, delta * 7);
    var end = addDays(st.week, 6);
    if (st.day < st.week || st.day > end) {
      st.day = (this.today >= st.week && this.today <= end) ? this.today : st.week;
    }
    st.month = st.day.slice(0, 7);
    st.more = null;
    this.focusDate = st.day;
    this.render(false);
    this.announce(Drupal.t('Week of @date', {'@date': this.longDate(st.week)}) + '. ' + Drupal.t('Events on @date', {'@date': this.longDate(st.day)}) + ', ' + countPhrase(this.eventsOn(st.day).length));
  };

  Listing.prototype.selectDay = function (iso, openMore, focusHeading) {
    var st = this.state;
    st.day = iso;
    st.month = iso.slice(0, 7);
    st.week = startOfWeek(iso);
    st.more = openMore ? iso : null;
    this.focusDate = iso;
    this.render(focusHeading);
  };

  Listing.prototype.renderToggle = function () {
    var st = this.state;
    this.root.setAttribute('data-view', st.view);
    this.root.querySelectorAll('[data-mel-view]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-mel-view') === st.view ? 'true' : 'false');
    });
    this.$('[data-mel-list]').hidden = st.view !== 'list';
    this.$('[data-mel-grid]').hidden = st.view !== 'grid';
    // 1.4.2: the week and month headings exist only in the Grid view.
    this.root.querySelectorAll('.month-nav, .week-nav').forEach(function (nav) {
      if (st.view === 'grid') { nav.removeAttribute('hidden'); }
      else { nav.setAttribute('hidden', ''); }
    });
  };

  Listing.prototype.monthCells = function (month) {
    var start = startOfWeek(month + '-01');
    var next = addMonths(month, 1) + '-01';
    var days = [];
    for (var d = start; d < next || days.length % 7 !== 0; d = addDays(d, 1)) {
      days.push(d);
    }
    return days;
  };

  Listing.prototype.weekCells = function (week) {
    var days = [];
    for (var i = 0; i < 7; i++) {
      days.push(addDays(week, i));
    }
    return days;
  };

  Listing.prototype.renderMonth = function () {
    var st = this.state;
    var self = this;
    var label = this.$('[data-mel-month-label]');
    // 1.0.8: the desktop grid shows one week (st.week), not the month.
    label.textContent = Drupal.t('Week of @date', {'@date': this.longDate(st.week)});
    var root = this.$('[data-mel-month-view]');
    root.textContent = '';
    var table = el('table', 'month-grid');
    table.setAttribute('role', 'grid');
    table.setAttribute('aria-labelledby', label.id);
    var thead = el('thead');
    var hr = el('tr');
    this.calendarLabels.weekdays.forEach(function (name) {
      var th = el('th', null, name);
      th.scope = 'col';
      hr.appendChild(th);
    });
    thead.appendChild(hr);
    table.appendChild(thead);
    var tbody = el('tbody');
    var row;
    this.weekCells(st.week).forEach(function (iso, i) {
      if (i % 7 === 0) {
        row = el('tr');
        tbody.appendChild(row);
      }
      var evs = self.eventsOn(iso);
      var td = el('td');
      td.setAttribute('data-date', iso);
      if (iso === self.today) {
        td.classList.add('today');
        td.setAttribute('aria-current', 'date');
      }
      var selected = iso === st.day;
      td.setAttribute('aria-selected', selected ? 'true' : 'false');
      if (selected) { td.classList.add('is-selected'); }
      if (st.more === iso) { td.classList.add('is-open'); }
      td.tabIndex = iso === self.focusDate ? 0 : -1;

      var num = el('div', 'day-num');
      var dayNumber = el('span', null, String(parseISO(iso).getDate()));
      dayNumber.setAttribute('aria-hidden', 'true');
      num.appendChild(dayNumber);
      if (iso === self.today) {
        num.appendChild(document.createTextNode(' '));
        num.appendChild(el('span', 'today-flag', Drupal.t('Today')));
      }
      num.appendChild(self.dayContext(iso, evs.length));
      td.appendChild(num);

      var show = evs.length > CELL_MAX ? evs.slice(0, CELL_SHOW_WHEN_MORE) : evs.slice(0, CELL_MAX);
      if (show.length) {
        var ul = el('ul', 'day-events');
        show.forEach(function (ev) {
          var li = el('li');
          var a = el('a', 'event-capsule', ev.title);
          a.href = ev.url;
          a.title = ev.title;
          a.tabIndex = iso === self.focusDate ? 0 : -1;
          li.appendChild(a);
          ul.appendChild(li);
        });
        td.appendChild(ul);
      }
      if (evs.length > CELL_MAX) {
        var more = el('button', 'more-btn', Drupal.t('+@n more', {'@n': evs.length - CELL_SHOW_WHEN_MORE}));
        more.type = 'button';
        more.setAttribute('data-more', iso);
        more.setAttribute('aria-expanded', st.more === iso ? 'true' : 'false');
        more.setAttribute('aria-controls', self.s.id + '-day');
        // "+3 more" is the visible text; the name adds the day after it.
        more.setAttribute('aria-label', more.textContent + ', ' + self.longDate(iso));
        more.tabIndex = iso === self.focusDate ? 0 : -1;
        td.appendChild(more);
      }
      row.appendChild(td);
    });
    table.appendChild(tbody);
    root.appendChild(table);
    // 1.0.9: an empty week says so and offers the next event.
    if (!this.weekHasEvents(st.week)) {
      var note = el('p', 'week-empty', Drupal.t('No events this week.'));
      var next = this.nextEventDate(addDays(st.week, 7));
      if (next) {
        note.appendChild(document.createTextNode(' '));
        var go = el('button', 'chrome-btn week-empty__next', Drupal.t('Next event: @date', {'@date': this.longDate(next)}));
        go.type = 'button';
        go.setAttribute('data-mel-next-event', next);
        note.appendChild(go);
      }
      root.appendChild(note);
    }
  };

  Listing.prototype.renderDayPanel = function (focusHeading) {
    var st = this.state;
    var panel = this.$('[data-mel-day-panel]');
    panel.textContent = '';
    if (st.view !== 'grid' || !st.more) {
      panel.hidden = true;
      return;
    }
    panel.hidden = false;
    var header = el('header');
    var h = el('h3', 'day-panel__title', Drupal.t('Events on @date', {'@date': this.longDate(st.more)}));
    h.id = this.s.id + '-day-title';
    h.tabIndex = -1;
    var close = el('button', 'chrome-btn', Drupal.t('Close'));
    close.type = 'button';
    close.setAttribute('data-mel-close', '');
    header.appendChild(h);
    header.appendChild(close);
    panel.setAttribute('aria-labelledby', h.id);
    panel.appendChild(header);
    panel.appendChild(this.cardList(this.eventsOn(st.more), 'ul', this.cardLevel));
    if (focusHeading && !(PHONE && PHONE.matches)) {
      window.requestAnimationFrame(function () {
        h.focus();
      });
    }
  };

  Listing.prototype.renderWeek = function () {
    var st = this.state;
    var self = this;
    this.$('[data-mel-week-label]').textContent = Drupal.t('Week of @date', {'@date': this.longDate(st.week)});
    var strip = this.$('[data-mel-week-strip]');
    strip.textContent = '';
    for (var i = 0; i < 7; i++) {
      var iso = addDays(st.week, i);
      var n = this.eventsOn(iso).length;
      var btn = el('button');
      btn.type = 'button';
      btn.setAttribute('data-date', iso);
      btn.setAttribute('aria-pressed', iso === st.day ? 'true' : 'false');
      if (iso === this.today) { btn.setAttribute('aria-current', 'date'); }
      // The narrow seven-column strip retains its compact visible weekdays.
      var weekday = el('span', 'dow', this.calendarLabels.weekdays[i].slice(0, 3));
      btn.appendChild(weekday);
      btn.appendChild(document.createTextNode(' '));
      var dayNumber = el('span', 'num', String(parseISO(iso).getDate()));
      btn.appendChild(dayNumber);
      // Dots under the date: one per event, up to 3. Visual only; the
      // hidden day context below gives screen readers the count.
      var dots = el('span', 'week-dots');
      dots.setAttribute('aria-hidden', 'true');
      for (var j = 0; j < Math.min(n, 3); j++) {
        dots.appendChild(el('span', 'week-dot'));
      }
      btn.appendChild(dots);
      if (n) { btn.classList.add('has-events'); }
      btn.appendChild(this.dayContext(iso, n));
      strip.appendChild(btn);
    }
    var list = this.$('[data-mel-week-list]');
    list.textContent = '';
    var h = el('h3', 'week-day-list__title', Drupal.t('Events on @date', {'@date': this.longDate(st.day)}));
    h.id = this.s.id + '-week-day-title';
    h.tabIndex = -1;
    list.appendChild(h);
    var evs = this.eventsOn(st.day);
    if (!evs.length) {
      list.appendChild(el('p', 'empty', Drupal.t('No events on this day.')));
      return;
    }
    list.appendChild(self.cardList(evs, 'ol', this.cardLevel));
  };

  Listing.prototype.focusCell = function (iso, moveFocus) {
    var st = this.state;
    var target = null;
    this.root.querySelectorAll('.month-grid td[data-date]').forEach(function (cell) {
      var on = cell.getAttribute('data-date') === iso;
      cell.tabIndex = on ? 0 : -1;
      cell.setAttribute('aria-selected', on ? 'true' : 'false');
      cell.classList.toggle('is-selected', on);
      cell.querySelectorAll('a, button').forEach(function (node) {
        node.tabIndex = on ? 0 : -1;
      });
      if (on) { target = cell; }
    });
    this.focusDate = iso;
    st.day = iso;
    st.week = startOfWeek(iso);
    this.persist();
    this.renderWeek();
    if (moveFocus && target) { target.focus(); }
  };

  Listing.prototype.onGridKeydown = function (e) {
    var cell = e.target.closest ? e.target.closest('td[data-date]') : null;
    if (!cell || !this.root.contains(cell)) { return; }
    var iso = cell.getAttribute('data-date');
    var onCell = e.target === cell;
    var next = null;
    switch (e.key) {
      case 'ArrowLeft':
        next = addDays(iso, -1);
        break;

      case 'ArrowRight':
        next = addDays(iso, 1);
        break;

      case 'ArrowUp':
        next = addDays(iso, -7);
        break;

      case 'ArrowDown':
        next = addDays(iso, 7);
        break;

      case 'Home':
        next = startOfWeek(iso);
        break;

      case 'End':
        next = addDays(startOfWeek(iso), 6);
        break;

      case 'PageUp':
      case 'PageDown':
        e.preventDefault();
        this.goWeek(e.key === 'PageUp' ? -1 : 1);
        this.focusCell(this.focusDate, true);
        return;

      case 'Enter':
      case ' ':
        // On the day itself, open its full list when it has events.
        if (onCell && this.eventsOn(iso).length) {
          e.preventDefault();
          this.selectDay(iso, true, true);
        }
        return;

      default:
        return;
    }
    e.preventDefault();
    if (startOfWeek(next) !== this.state.week) {
      this.state.week = startOfWeek(next);
      this.state.month = next.slice(0, 7);
      this.state.more = null;
      this.state.day = next;
      this.focusDate = next;
      this.render(false);
      this.focusCell(next, true);
      return;
    }
    this.focusCell(next, true);
  };

  Listing.prototype.render = function (focusHeading) {
    this.persist();
    this.renderToggle();
    if (this.state.view !== 'grid') { return; }
    this.renderMonth();
    this.renderDayPanel(focusHeading);
    this.renderWeek();
  };

  Listing.prototype.bind = function () {
    var self = this;
    this.root.querySelectorAll('[data-mel-view]').forEach(function (b) {
      b.addEventListener('click', function () {
        self.setView(b.getAttribute('data-mel-view'));
      });
    });
    this.root.querySelectorAll('[data-mel-month]').forEach(function (b) {
      b.addEventListener('click', function () {
        self.goMonth(parseInt(b.getAttribute('data-mel-month'), 10));
      });
    });
    this.root.querySelectorAll('[data-mel-week]').forEach(function (b) {
      b.addEventListener('click', function () {
        self.goWeek(parseInt(b.getAttribute('data-mel-week'), 10));
      });
    });
    var grid = this.$('[data-mel-grid]');
    grid.addEventListener('click', function (e) {
      var jump = e.target.closest('[data-mel-next-event]');
      if (jump) {
        self.selectDay(jump.getAttribute('data-mel-next-event'), false, false);
        self.focusCell(self.focusDate, true);
        return;
      }
      var more = e.target.closest('[data-more]');
      if (more) {
        var iso = more.getAttribute('data-more');
        self.selectDay(iso, self.state.more !== iso, true);
        return;
      }
      var weekBtn = e.target.closest('[data-mel-week-strip] button');
      if (weekBtn) {
        self.selectDay(weekBtn.getAttribute('data-date'), false, false);
        var again = self.root.querySelector('[data-mel-week-strip] button[data-date="' + weekBtn.getAttribute('data-date') + '"]');
        if (again) { again.focus(); }
        return;
      }
      if (e.target.closest('[data-mel-close]')) {
        self.state.more = null;
        self.render(false);
        self.focusCell(self.focusDate, true);
        return;
      }
      var cell = e.target.closest('.month-grid td[data-date]');
      if (cell && !e.target.closest('a')) {
        self.focusCell(cell.getAttribute('data-date'), true);
      }
    });
    this.$('[data-mel-month-view]').addEventListener('keydown', function (e) {
      self.onGridKeydown(e);
    });

    // Swipe is a shortcut only; the Previous/Next week buttons do the same.
    var strip = this.$('[data-mel-week-strip]');
    var startX = null;
    var startY = null;
    strip.addEventListener('touchstart', function (e) {
      startX = e.changedTouches[0].clientX;
      startY = e.changedTouches[0].clientY;
    }, {passive: true});
    strip.addEventListener('touchend', function (e) {
      if (startX === null) { return; }
      var dx = e.changedTouches[0].clientX - startX;
      var dy = e.changedTouches[0].clientY - startY;
      startX = null;
      if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy)) { return; }
      self.goWeek(dx < 0 ? 1 : -1);
    });

    // Back/Forward cache: re-read the saved state when the page comes back.
    window.addEventListener('pageshow', function (e) {
      if (e.persisted) {
        self.load();
        self.render(false);
      }
    });
  };

  Drupal.behaviors.meckEventsListing = {
    attach: function (context) {
      var all = (drupalSettings.meckEventsListing || {});
      once('meck-events-listing', '[data-meck-events-listing]', context).forEach(function (root) {
        var id = root.getAttribute('data-meck-events-listing');
        if (!all[id]) { return; }
        var index = Array.prototype.indexOf.call(document.querySelectorAll('[data-meck-events-listing]'), root);
        root.meckEventsListing = new Listing(root, all[id], Math.max(0, index));
      });
    }
  };
})(Drupal, once, drupalSettings);
