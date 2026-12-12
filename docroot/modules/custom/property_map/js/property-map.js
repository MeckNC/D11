/**
 * Progressive enhancement. Every fetch uses the original Drupal page route.
 * No client-supplied dataset, arbitrary host ID or layout-config endpoint exists.
 */
(function (Drupal, once, drupalSettings) {
  'use strict';
  const instances = new WeakMap();
  let mapsPromise;
  const text = (tag, value, className) => { const node = document.createElement(tag); node.textContent = value; if (className) node.className = className; return node; };
  const timeout = (promise, ms) => Promise.race([promise, new Promise((_, reject) => setTimeout(() => reject(new Error('Map timeout')), ms))]);
  function loadMaps(config) {
    if (!config.browserKey || !config.mapId) return Promise.reject(new Error('Maps not configured'));
    if (mapsPromise) return mapsPromise;
    mapsPromise = (async () => {
      if (!window.google?.maps?.importLibrary) {
        if (document.querySelector('script[src*="maps.googleapis.com/maps/api/js"]')) throw new Error('Another Maps loader has not finished; check integration');
        await timeout(new Promise((resolve, reject) => {
          const oldAuth = window.gm_authFailure;
          window.gm_authFailure = () => { window.dispatchEvent(new Event('property-map-auth-failure')); reject(new Error('Map authentication failed')); if (oldAuth) oldAuth(); };
          window.propertyMapGoogleReady = () => { resolve(); delete window.propertyMapGoogleReady; };
          const script = document.createElement('script');
          const query = new URLSearchParams({key:config.browserKey,loading:'async',callback:'propertyMapGoogleReady',v:'weekly'});
          script.src = 'https://maps.googleapis.com/maps/api/js?' + query;
          script.async = true; script.onerror = () => reject(new Error('Maps download failed'));
          script.nonce = document.querySelector('script[nonce]')?.nonce || '';
          document.head.append(script);
        }), 15000);
      }
      await timeout(Promise.all([google.maps.importLibrary('maps'), google.maps.importLibrary('marker')]),15000);
      return google.maps;
    })();
    return mapsPromise;
  }
  class Directory {
    constructor(root, config) {
      this.root = root; this.config = config; this.prefix = root.dataset.prefix;
      this.markers = new Map(); this.sequence = 0; this.destroyed = false; this.busy = false;
      this.click = this.onClick.bind(this); this.submit = this.onSubmit.bind(this);
      this.failAuth = this.mapFailure.bind(this);
      this.popupCycle = 0; this.popupListeners = [];
      this.popupKey = event => {
        this.popupEscape = event.key === 'Escape' && this.isPopupTarget(event.target);
        // Opening intentionally retains focus. Only that exact focused opener
        // may dismiss its own open window; unrelated/stale Escape stays native.
        if (event.key !== 'Escape' || event.defaultPrevented || event.isComposing || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey || this.destroyed || !this.map || this.popup?.isOpen !== true || event.target !== this.popupOpener || document.activeElement !== this.popupOpener) return;
        this.popupEscape = true;
        event.preventDefault(); event.stopPropagation();
        this.popup.close();
      };
      this.popupOutside = event => { if (!this.isPopupTarget(event.target)) this.popupEscape = false; };
      document.addEventListener('keydown',this.popupKey,true);
      document.addEventListener('pointerdown',this.popupOutside,true);
      document.addEventListener('focusin',this.popupOutside,true);
      this.readingsUpdated=()=>{
        if(!this.root.closest('[data-aqw-map-readings]') || !this.popupLocation)return;
        const card=this.cards().find(c=>c.dataset.location===this.popupLocation);
        const summary=this.popupContent?.querySelector('[data-property-summary]');
        if(card && summary)summary.textContent=card.dataset.summary||'';
      };
      root.addEventListener('property-map:readings-updated',this.readingsUpdated);
      root.addEventListener('click', this.click); root.addEventListener('submit', this.submit);
      window.addEventListener('property-map-auth-failure',this.failAuth);
      this.enhancePager(); this.enhancePrint(); this.enhanceScroll(); this.initMap();
    }
    find(selector) { return this.root.querySelector(selector); }
    attachLinks(context) {
      // Custom fetch/popup DOM bypasses Drupal AJAX. Attach only the optional
      // installed external-link behavior, never recursively reattach the page.
      Drupal.behaviors.extlink?.attach?.(context,drupalSettings);
    }
    cards() { return [...this.root.querySelectorAll('.property-map__card')]; }
    announce(message) { this.find('.property-map__status').textContent = message; }
    enhancePager() {
      const next = this.find('.property-map__next');
      if (next && this.root.dataset.start === '1') next.textContent = Drupal.t('Load more locations');
    }
    enhancePrint() { const button = this.find('.property-map__print-button'); if (button) button.hidden = false; }
    // 1.4.0: the scrolling list is a Tab stop (arrow keys scroll it) only while
    // there is something to scroll.
    enhanceScroll() {
      const box = this.find('.property-map__scroll'); if (!box || !window.ResizeObserver) return;
      this.scrollObserver = new ResizeObserver(()=>{ if (box.scrollHeight > box.clientHeight + 1) box.tabIndex = 0; else if (document.activeElement !== box) box.removeAttribute('tabindex'); });
      this.scrollObserver.observe(box); this.scrollObserver.observe(this.find('.property-map__list'));
    }
    // 1.4.0: prints every match as a table. The table is copied out of its inert
    // template to the end of the page, and only it is printed.
    print() {
      const template = this.find('.property-map__print-template'); if (!template) return;
      this.endPrint?.();
      const sheet = text('div','','property-map-print'), root = document.documentElement, pageTitle = document.title;
      sheet.append(document.importNode(template.content,true)); document.body.append(sheet);
      root.classList.add('property-map-printing');
      // The page title heads the printed sheets.
      document.title = sheet.querySelector('.property-map-print__title')?.textContent || pageTitle;
      this.endPrint = () => { window.removeEventListener('afterprint',this.endPrint); this.endPrint = null; sheet.remove(); root.classList.remove('property-map-printing'); document.title = pageTitle; if (document.activeElement === document.body) this.find('.property-map__print-button')?.focus({preventScroll:true}); };
      window.addEventListener('afterprint',this.endPrint);
      window.print();
    }
    targetUrl(href) {
      const current = new URL(window.location.href), target = new URL(href,current);
      // Preserve the most recent state of every OTHER directory instance.
      [...current.searchParams.keys()].filter(k=>k.startsWith(this.prefix)).forEach(k=>current.searchParams.delete(k));
      for (const [key,value] of target.searchParams) if (key.startsWith(this.prefix)) current.searchParams.set(key,value);
      current.hash = ''; return current;
    }
    onSubmit(event) {
      if (!event.target.matches('.property-map__filters')) return;
      event.preventDefault(); const url = new URL(window.location.href), values = new FormData(event.target);
      for (const key of ['q','category']) { const name = this.prefix + key, value = String(values.get(name) || ''); value ? url.searchParams.set(name,value) : url.searchParams.delete(name); }
      url.searchParams.delete(this.prefix+'page'); this.request(url,false);
    }
    onClick(event) {
      const card = event.target.closest('.property-map__card');
      if (card && card.closest('.property-map') === this.root) {
        const action = card.querySelector('.property-map__show');
        // Text/links stay above the sibling overlay. Never hijack title navigation,
        // other controls, modified clicks or a pointer drag selecting readable text.
        if (!action || action.hidden || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (event.target.closest('a,button:not(.property-map__show),input,select,textarea,label,summary,audio,video,[role="button"],[role="link"],[contenteditable]:not([contenteditable="false"])')) return;
        const selection = window.getSelection();
        if (event.detail > 0 && selection && !selection.isCollapsed && (card.contains(selection.anchorNode) || card.contains(selection.focusNode))) return;
        // Enter/Space use the native button click (detail=0), not a second key handler.
        this.select(card.dataset.location,true); return;
      }
      if (event.target.closest('.property-map__fit')) { this.fit(); return; }
      if (event.target.closest('.property-map__print-button')) { this.print(); return; }
      const link = event.target.closest('.property-map__next,.property-map__clear,.property-map__filter-link');
      if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
      const append = link.matches('.property-map__next');
      // Deep-linked ordinary pages retain ordinary pagination, never false 1–N counts.
      if (append && this.root.dataset.start !== '1') return;
      event.preventDefault(); if (append && this.busy) return;
      this.request(this.targetUrl(link.href),append);
    }
    async request(url, append) {
      this.controller?.abort(); const controller = new AbortController(); this.controller = controller;
      const sequence = ++this.sequence; this.busy = true;
      this.root.setAttribute('aria-busy','true'); this.find('.property-map__error').hidden = true;
      this.announce(Drupal.t('Loading locations…'));
      const next = this.find('.property-map__next');
      if (next) { next.setAttribute('aria-disabled','true'); next.textContent = Drupal.t('Loading locations…'); }
      try {
        const response = await fetch(url,{signal:controller.signal,credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}});
        if (!response.ok) throw new Error('Page request failed');
        const html = await response.text();
        if (sequence !== this.sequence || this.destroyed) return;
        const doc = new DOMParser().parseFromString(html,'text/html');
        const incoming = doc.getElementById(this.root.id);
        if (!incoming?.matches('.property-map')) throw new Error('Directory is no longer accessible');
        const newCards = [...incoming.querySelectorAll('.property-map__card')];
        const list = this.find('.property-map__list');
        const focused = document.activeElement; let focusTarget = null;
        if (!append) { list.replaceChildren(); this.clearMarkers(); }
        const ids = new Set(this.cards().map(c=>c.dataset.location)); const added = [];
        for (const card of newCards) if (!ids.has(card.dataset.location)) { const node = document.importNode(card,true); list.append(node); this.attachLinks(node); added.push(node); }
        // Keep the same Load more link (and its keyboard focus) until the final batch.
        const incomingNext = incoming.querySelector('.property-map__next');
        const pager = this.find('.property-map__pager');
        if (append && next && incomingNext) { next.href = incomingNext.href; next.removeAttribute('aria-disabled'); next.textContent = Drupal.t('Load more locations'); }
        else { pager.replaceChildren(...[...incoming.querySelector('.property-map__pager').childNodes].map(n=>document.importNode(n,true))); }
        // 1.1.6: Load more adds to one growing list, so the fetched page's
        // "Previous page" link (page 2 or later) is never brought in.
        if (append) pager.querySelectorAll('.property-map__previous').forEach(n=>n.remove());
        for (const key of ['total','end','page']) this.root.dataset[key] = incoming.dataset[key];
        if (!append) this.root.dataset.start = incoming.dataset.start;
        const count = this.cards().length, total = Number(incoming.dataset.total);
        this.find('.property-map__summary').textContent = count ? Drupal.formatPlural(total,'Showing 1 of 1 location','Showing @start–@end of @count locations',{'@start':this.root.dataset.start,'@end':incoming.dataset.end}) : Drupal.t('No locations match your filters');
        this.find('.property-map__active').replaceChildren(...[...incoming.querySelector('.property-map__active').childNodes].map(n=>document.importNode(n,true)));
        if (!append) {
          // The printable list follows the filters.
          this.find('.property-map__print').replaceChildren(...[...incoming.querySelector('.property-map__print').childNodes].map(n=>document.importNode(n,true))); this.enhancePrint();
          this.find('.property-map__scroll')?.scrollTo({top:0,behavior:'instant'});
          for (const type of ['search','select']) {
            const control = type === 'search' ? 'input[type=search]' : 'select'; const field = this.find(control), source = incoming.querySelector(control); if (field && source) field.value = source.value;
          }
        }
        if (append && added.length) {
          if (!incomingNext) {
            const complete = this.find('.property-map__complete'); if (complete) complete.textContent = Drupal.formatPlural(total,'All 1 location loaded','All @count locations loaded');
          }
          // 1.1.6: focus moves to the first newly loaded location, so keyboard
          // and screen reader users continue reading where the new ones start.
          added[0].tabIndex = -1; added[0].focus({preventScroll:true}); focusTarget = added[0];
        }
        if (!append && focused?.matches('.property-map__filter-link')) {
          this.find(focused.dataset.filter === 'category' ? 'select' : 'input[type=search]').focus({preventScroll:true});
        }
        this.enhancePager(); this.syncMarkers(!append);
        // After marker buttons settle layout, keep the newly focused location
        // (or a moved filter focus) in view.
        if (focusTarget && focusTarget === document.activeElement) {
          const rect = focusTarget.getBoundingClientRect();
          if (rect.top < 0 || rect.bottom > window.innerHeight) focusTarget.scrollIntoView({block:'nearest',behavior:'instant'});
        }
        const bookmark = new URL(url); bookmark.searchParams.delete(this.prefix+'page'); history.replaceState(null,'',bookmark);
        this.announce(append ? Drupal.formatPlural(added.length,'1 more location loaded. @summary','@count more locations loaded. @summary',{'@summary':this.find('.property-map__summary').textContent}) + (incomingNext ? '' : ' ' + Drupal.formatPlural(total,'All 1 location loaded.','All @count locations loaded.')) : this.find('.property-map__summary').textContent);
      }
      catch (error) {
        if (error.name !== 'AbortError' && sequence === this.sequence && !this.destroyed) {
          const message = this.find('.property-map__error'); message.textContent = Drupal.t('Locations could not be loaded. Existing results are unchanged. Retry with Search or Load more.'); message.hidden = false;
          this.announce(Drupal.t('Loading stopped. Existing results are unchanged.'));
          if (next) { next.textContent = Drupal.t('Retry loading more locations'); next.removeAttribute('aria-disabled'); }
        }
      }
      finally { if (sequence === this.sequence && !this.destroyed) { this.busy = false; this.root.removeAttribute('aria-busy'); } }
    }
    async initMap() {
      try {
        const maps = await loadMaps(this.config); if (this.destroyed) return;
        this.maps = maps; const canvas = this.find('.property-map__map'); canvas.hidden = false;
        this.map = new maps.Map(canvas,{center:this.config.center,zoom:this.config.zoom,mapId:this.config.mapId,gestureHandling:'cooperative',cameraControl:true,keyboardShortcuts:true,streetViewControl:false});
        this.popup = new maps.InfoWindow();
        // close also fires for API closure: only an observed popup Escape or
        // documented closeclick is user intent to return to the saved opener.
        this.popupListeners = [this.popup.addListener('close',()=>{ if (this.popupEscape) this.returnPopupFocus(); }),this.popup.addListener('closeclick',()=>this.returnPopupFocus())];
        this.find('.property-map__map-status').hidden = true;
        this.find('.property-map__fit').hidden = false; this.syncMarkers(true);
      }
      catch (_) { if (!this.destroyed) this.mapFailure(); }
    }
    mapFailure() {
      const active = document.activeElement, canvas = this.find('.property-map__map');
      const recover = canvas.contains(active) || active === this.find('.property-map__fit') || (this.root.contains(active) && active.matches?.('.property-map__show'));
      this.clearMarkers(); this.map = null;
      canvas.hidden = true; this.find('.property-map__map-status').hidden = false;
      this.find('.property-map__fit').hidden = true;
      const status = this.find('.property-map__map-status'); this.announce(status.textContent);
      if (recover) { status.focus({preventScroll:true}); status.scrollIntoView({block:'nearest',behavior:'instant'}); }
    }
    clearMarkers() {
      for (const entry of this.markers.values()) { entry.marker.removeEventListener('gmp-click',entry.onClick); entry.marker.map = null; this.maps?.event.clearInstanceListeners(entry.marker); }
      this.markers.clear(); this.forgetPopup(); this.popup?.close();
      for (const card of this.cards()) {
        this.setSelected(card,false); card.classList.remove('is-map-ready');
        const action = card.querySelector('.property-map__show'); if (action) action.hidden = true;
      }
      this.find('.property-map__card-help').hidden = true;
    }
    syncMarkers(fit) {
      const legend = new Map();
      for (const card of this.cards()) {
        const d = card.dataset;
        if (!d.lat || !d.lng) continue;
        legend.set(d.category,{label:d.categoryLabel,symbol:d.symbol,color:d.color,css:d.colorCss||''});
        if (!this.map || this.markers.has(d.location)) continue;
        const badge = text('span',d.symbol,'property-map__badge property-map__color-'+d.color);
        if (d.colorCss) badge.style.setProperty('--pm-category',d.colorCss);
        const marker = new this.maps.marker.AdvancedMarkerElement({map:this.map,position:{lat:Number(d.lat),lng:Number(d.lng)},title:d.name+' – '+d.categoryLabel+' ('+d.symbol+')',gmpClickable:true});
        marker.append(badge);
        const onClick = ()=>this.select(d.location,false,marker);
        marker.addEventListener('gmp-click',onClick);
        this.markers.set(d.location,{marker,card,badge,onClick}); card.querySelector('.property-map__show').hidden = false; card.classList.add('is-map-ready');
      }
      const list = this.find('.property-map__legend ul');
      if (list) { list.replaceChildren();
      for (const type of legend.values()) { const item = document.createElement('li'); const badge = text('span',type.symbol,'property-map__badge property-map__color-'+type.color); if (type.css) badge.style.setProperty('--pm-category',type.css); item.append(badge,document.createTextNode(' '+type.label)); list.append(item); }
      }
      this.find('.property-map__card-help').hidden = !this.markers.size;
      if (fit) this.fit();
    }
    setSelected(card, selected) {
      card.classList.toggle('is-selected',selected);
      const status = card.querySelector('.property-map__selected'), action = card.querySelector('.property-map__show');
      status.hidden = !selected;
      // Current map location is not an on/off toggle or a listbox selection.
      if (selected && action) { action.setAttribute('aria-current','location'); action.setAttribute('aria-describedby',status.id); }
      else if (action) { action.removeAttribute('aria-current'); action.removeAttribute('aria-describedby'); }
    }
    isPopupTarget(target) {
      const dialog = this.popupContent?.closest('[role="dialog"]');
      return !!target && !!((dialog || this.popupContent)?.contains(target));
    }
    forgetPopup() {
      this.popupCycle++; this.popupLocation = null; this.popupOpener = null; this.popupContent = null; this.popupEscape = false;
    }
    returnPopupFocus() {
      const opener = this.popupOpener, cycle = this.popupCycle;
      // Settle DOM removal and either public close/closeclick event ordering.
      queueMicrotask(()=>{
        if (this.destroyed || !this.map || cycle !== this.popupCycle || opener !== this.popupOpener || this.popup?.isOpen === true) return;
        this.forgetPopup();
        if (opener?.isConnected && !opener.closest('[hidden],[inert]') && !opener.matches(':disabled') && opener.getClientRects().length && getComputedStyle(opener).visibility !== 'hidden') {
          opener.focus({preventScroll:true});
          const rect = opener.getBoundingClientRect();
          if (rect.top < 6 || rect.bottom > window.innerHeight - 6) (opener.closest('.property-map__card') || opener).scrollIntoView({block:'nearest',behavior:'instant'});
        }
      });
    }
    select(id, pan, opener) {
      const entry = this.markers.get(id); if (!entry) return;
      this.forgetPopup(); this.popupLocation=id; this.popupOpener = opener || entry.card.querySelector('.property-map__show');
      for (const [key, item] of this.markers) { const selected = key === id; this.setSelected(item.card,selected); item.marker.zIndex = selected ? 1000 : null; item.badge.style.outline = selected ? '3px solid #000' : ''; }
      const d = entry.card.dataset, content = text('div','','property-map__popup');
      content.append(text('strong',d.name),text('p',d.address));
      if (d.summary) { const summary=text('p',d.summary); summary.setAttribute('data-property-summary',''); content.append(summary); }
      if (d.href) { const link = text('a',Drupal.t('View location details')); link.href = d.href; content.append(link); }
      this.attachLinks(content); this.popupContent = content;
      this.popup.setOptions({ariaLabel:d.name});
      this.popup.setContent(content);
      // 1.4.0: with the listings below the map (or stacked on a phone) the map can
      // be off screen when a card is used. Then bring it into view and move focus
      // to the details; Escape or Close returns to the card (returnPopupFocus()).
      const away = pan && this.root.dataset.layout !== 'columns' && this.mapAway();
      this.popup.open({map:this.map,anchor:entry.marker,shouldFocus:away});
      if (away) this.find('.property-map__map').scrollIntoView({block:'center',behavior:'instant'});
      if (!pan) this.revealCard(entry.card);
      // announce() uses textContent: keep literal names/addresses, not HTML entities.
      this.announce(Drupal.t('Selected location:') + ' ' + d.name + '. ' + d.address + (d.summary ? '. ' + d.summary : ''));
      if (pan) this.map.panTo(entry.marker.position);
      // Marker selection highlights without focus theft or page-level scrolling.
    }
    mapAway() {
      const rect = this.find('.property-map__map').getBoundingClientRect();
      return Math.min(rect.bottom,window.innerHeight) - Math.max(rect.top,0) < Math.min(rect.height,window.innerHeight) / 2;
    }
    // A marker's card may be scrolled out of the list: scroll the list, never the page.
    revealCard(card) {
      const box = this.find('.property-map__scroll'); if (!box) return;
      const outer = box.getBoundingClientRect(), inner = card.getBoundingClientRect();
      if (inner.top < outer.top || inner.bottom > outer.bottom) box.scrollTo({top:box.scrollTop + inner.top - outer.top - 8,behavior:'instant'});
    }
    fit() {
      if (!this.map || !this.markers.size) return;
      const bounds = new this.maps.LatLngBounds(); for (const {marker} of this.markers.values()) bounds.extend(marker.position);
      if (this.markers.size === 1) { this.map.setCenter([...this.markers.values()][0].marker.position); this.map.setZoom(14); }
      else this.map.fitBounds(bounds,35);
    }
    destroy() {
      this.destroyed = true; this.controller?.abort(); this.clearMarkers(); this.scrollObserver?.disconnect(); this.endPrint?.();
      if (this.map) this.maps.event.clearInstanceListeners(this.map);
      this.root.removeEventListener('property-map:readings-updated',this.readingsUpdated);
      this.root.removeEventListener('click',this.click); this.root.removeEventListener('submit',this.submit);
      window.removeEventListener('property-map-auth-failure',this.failAuth);
      document.removeEventListener('keydown',this.popupKey,true);
      document.removeEventListener('pointerdown',this.popupOutside,true);
      document.removeEventListener('focusin',this.popupOutside,true);
      this.popupListeners.forEach(listener=>listener.remove()); this.popupListeners = [];
      this.find('.property-map__map').replaceChildren(); this.map = null;
    }
  }
  const roots = context => [
    ...(context.matches?.('.property-map') ? [context] : []),
    ...context.querySelectorAll('.property-map')
  ];
  Drupal.behaviors.propertyMap = {
    attach(context, settings) { once('property-map',roots(context)).forEach(root=>instances.set(root,new Directory(root,settings.propertyMap || drupalSettings.propertyMap || {}))); },
    detach(context, settings, trigger) { if (trigger === 'unload') once.remove('property-map',roots(context)).forEach(root=>{instances.get(root)?.destroy();instances.delete(root);}); }
  };
})(Drupal, once, drupalSettings);
