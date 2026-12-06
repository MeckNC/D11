/**
 * @file
 * Links open in the same tab (Mike, Dec. 6, 2026).
 *
 * meck_layouts removes target="_blank" from finished pages; this covers
 * what it can't see: pages streamed by BigPipe (signed-in editors) and links
 * added by script. It removes the target and any "(opens in a new tab)"
 * notice, in text, title or aria-label. Replaces the 1.0.x behavior that
 * announced new windows.
 */
(function accessibilityBehavior(Drupal, once) {
  'use strict';

  const NOTICE = /\s*\(?\s*opens? in (?:a )?new (?:tab|window)(?: or (?:tab|window))?\s*\)?\.?/gi;

  const sameTab = (link) => {
    link.removeAttribute('target');
    ['title', 'aria-label'].forEach((name) => {
      const value = link.getAttribute(name);
      if (value && NOTICE.test(value)) {
        const left = value.replace(NOTICE, '').trim();
        if (left) {
          link.setAttribute(name, left);
        } else {
          link.removeAttribute(name);
        }
      }
      NOTICE.lastIndex = 0;
    });
    link.querySelectorAll('span').forEach((span) => {
      if (span.textContent.replace(NOTICE, '').trim() === '' && NOTICE.test(span.textContent)) {
        span.remove();
      }
      NOTICE.lastIndex = 0;
    });
  };

  Drupal.behaviors.newWindowLinkNotice = {
    attach(context) {
      once('meck-same-tab', 'a[target="_blank"], area[target="_blank"], form[target="_blank"]', context).forEach(sameTab);
      once('meck-same-tab-click', 'body', context).forEach((body) => {
        body.addEventListener('click', (event) => {
          const link = event.target.closest && event.target.closest('a[target="_blank"]');
          if (link) {
            sameTab(link);
          }
        }, true);
      });
    },
  };
})(Drupal, window.once);
