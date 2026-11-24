/** Recent AQI: progressive enhancement of server-rendered links/form. No polling. */
((Drupal, once) => {
  const shift = (date, days) => {
    const [y, m, d] = date.split('-').map(Number);
    const t = new Date(Date.UTC(y, m - 1, d + days));
    return t.toISOString().slice(0, 10);
  };
  const keys = {ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7};
  Drupal.aqRecent = {shift};
  const announce = (root) => {
    const s = root.querySelector('[data-aqr-status]');
    const date = root.querySelector('.aqr__date')?.textContent.trim();
    const n = root.querySelectorAll('.aqr__table tbody tr').length;
    if (s) s.textContent = date ? Drupal.t('Showing Highest Daily AQIs for @date: @n site readings.', {'@date': date, '@n': n}) : Drupal.t('Calendar updated.');
  };
  async function load(root, url, focusSelector) {
    if (root.getAttribute('aria-busy') === 'true') return;
    root.setAttribute('aria-busy', 'true');
    try {
      const res = await fetch(url, {credentials: 'same-origin', headers: {Accept: 'text/html'}});
      if (!res.ok) throw new Error(String(res.status));
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      const next = [...doc.querySelectorAll('[data-aqr-id]')].find((n) => n.dataset.aqrId === root.dataset.aqrId);
      if (!next) throw new Error('missing');
      const heading = root.querySelector('.aqr__heading');
      root.replaceChildren(...[...next.childNodes].map((n) => document.importNode(n, true)));
      if (heading) root.querySelector('.aqr__heading')?.replaceWith(heading);
      history.pushState({aqr: true}, '', url);
      announce(root);
      (root.querySelector(focusSelector) || root.querySelector('a[aria-current="true"]') || root.querySelector('.aqr__heading'))?.focus();
    } catch (e) {
      window.location.assign(url);
    } finally {
      root.removeAttribute('aria-busy');
    }
  }
  Drupal.behaviors.aqRecent = {
    attach(context) {
      once('aq-recent', '[data-aqr-id]', context).forEach((root) => {
        root.addEventListener('click', (e) => {
          const a = e.target.closest('a[data-aqr-day], a[data-aqr-nav]');
          if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
          e.preventDefault();
          const sel = a.dataset.aqrDay ? `a[data-aqr-day="${a.dataset.aqrDay}"]` : (a.textContent.includes('‹') ? '.aqr__nav a:first-child' : '.aqr__nav a:last-child');
          load(root, new URL(a.getAttribute('href'), window.location.href).href, sel);
        });
        root.addEventListener('submit', (e) => {
          const form = e.target.closest('[data-aqr-form]');
          if (!form) return;
          e.preventDefault();
          const v = form.querySelector('input[type="date"]').value;
          if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) return;
          const u = new URL(window.location.href); u.searchParams.delete('aqr_month'); u.searchParams.set('aqr_date', v);
          load(root, u.href, `a[data-aqr-day="${v}"]`);
        });
        root.addEventListener('keydown', (e) => {
          const a = e.target.closest('a[data-aqr-day]');
          if (!a || !(e.key in keys)) return;
          const target = root.querySelector(`a[data-aqr-day="${shift(a.dataset.aqrDay, keys[e.key])}"]`);
          if (target) { e.preventDefault(); target.focus(); }
        });
      });
    },
  };
  window.addEventListener('popstate', (e) => { if (e.state && e.state.aqr) window.location.reload(); });
})(Drupal, once);
