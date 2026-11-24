/**
 * @file
 * External link icons theme-wide (meck_uswds 1.0.9).
 *
 * Drupal extlink (extIconPlacement: before) puts svg.ext before the link
 * text or next to the link. This moves each icon to the end of its link,
 * wrapped with the last word in a nowrap span so the icon never wraps onto
 * a line by itself. The icon is decorative (aria-hidden), and the link gets
 * visually hidden "(opens external site)" once. Shares the once ID and
 * classes with the 1.0.8 header menu behavior (meck-header.js), so a link
 * is never changed twice.
 */
((Drupal, once) => {
  const EXT_ICON = 'svg.ext';

  /**
   * Returns the link that an extlink icon belongs to.
   */
  function iconLink(icon) {
    const inside = icon.closest('a');
    if (inside) {
      return inside;
    }
    const placement = icon.getAttribute('data-extlink-placement')
      || icon.querySelector('[data-extlink-placement]')?.getAttribute('data-extlink-placement');
    const sibling = placement === 'after' ? icon.previousElementSibling : icon.nextElementSibling;
    return sibling?.matches('a[href]') ? sibling : null;
  }

  /**
   * Wraps the last word of the link text with the icon so they never split.
   */
  function keepWithLastWord(link, icon) {
    const walker = document.createTreeWalker(link, NodeFilter.SHOW_TEXT);
    let last = null;
    while (walker.nextNode()) {
      if (walker.currentNode.textContent.trim() && !walker.currentNode.parentElement.closest('.visually-hidden')) {
        last = walker.currentNode;
      }
    }
    const text = last ? last.textContent.replace(/\s+$/, '') : '';
    const word = text.match(/\S+$/);
    if (!word) {
      link.appendChild(icon);
      return;
    }
    const nobreak = document.createElement('span');
    nobreak.className = 'meck-ext-nobreak';
    nobreak.textContent = word[0];
    last.textContent = text.slice(0, text.length - word[0].length);
    last.after(nobreak);
    nobreak.appendChild(icon);
  }

  /**
   * Normalizes every extlink icon inside root.
   */
  function normalize(root) {
    root.querySelectorAll(EXT_ICON).forEach((icon) => {
      const link = iconLink(icon);
      if (!link) {
        return;
      }
      icon.setAttribute('aria-hidden', 'true');
      icon.setAttribute('focusable', 'false');
      icon.removeAttribute('role');
      icon.removeAttribute('aria-label');
      icon.querySelector('title')?.remove();
      icon.classList.add('meck-ext-icon');
      if (!icon.parentElement.classList.contains('meck-ext-nobreak')) {
        keepWithLastWord(link, icon);
      }
      once('meck-ext', link).forEach((item) => {
        if (item.querySelector('.meck-ext-label')) {
          return;
        }
        const label = document.createElement('span');
        label.className = 'visually-hidden meck-ext-label';
        label.textContent = ` ${Drupal.t('(opens external site)')}`;
        item.appendChild(label);
      });
    });
  }

  Drupal.behaviors.meckExternalLinks = {
    attach(context) {
      const root = context.querySelectorAll ? context : document;
      normalize(root);
      // extlink may attach after this behavior; run again once it has.
      window.setTimeout(() => normalize(root), 0);
    },
  };
})(Drupal, once);
