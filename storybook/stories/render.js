/**
 * A Drupal-rendered sample in the page frame the D11 theme expects.
 */
export function sample(s) {
  const wrap = document.createElement('div');
  wrap.className = 'sb-meck-frame';
  wrap.innerHTML = `<main class="sb-meck-main">${s.html}</main>`;
  return wrap;
}

/** Escapes text for HTML. */
export const esc = (text) => String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
