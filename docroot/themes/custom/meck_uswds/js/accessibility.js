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

  // 1.0.98 (#524): an icon (i or span with no role) carrying aria-label, such
  // as the Recite Me icon, gives its name to the link or button around it and
  // is hidden from assistive tech.
  const iconName = (icon) => {
    const label = (icon.getAttribute('aria-label') || '').trim();
    const control = icon.closest('a, button, [role="button"], [role="link"]');
    if (control && label && !control.getAttribute('aria-label') && control.textContent.trim() === '') {
      control.setAttribute('aria-label', label);
    }
    else if (!control && label) {
      const sr = document.createElement('span');
      sr.className = 'usa-sr-only';
      sr.textContent = label;
      icon.after(sr);
    }
    icon.removeAttribute('aria-label');
    icon.setAttribute('aria-hidden', 'true');
  };

  Drupal.behaviors.meckIconNames = {
    attach(context) {
      const selector = 'i[aria-label]:not([role]), span[aria-label]:not([role])';
      once('meck-icon-name', selector, context).forEach(iconName);
      // Header scripts (Recite Me) add their icon after the page loads.
      once('meck-icon-name-watch', 'body', context).forEach((body) => {
        if (!window.MutationObserver) {
          return;
        }
        new MutationObserver((records) => {
          records.forEach((record) => record.addedNodes.forEach((node) => {
            if (node.nodeType !== 1) {
              return;
            }
            if (node.matches(selector)) {
              iconName(node);
            }
            node.querySelectorAll(selector).forEach(iconName);
          }));
        }).observe(body, { childList: true, subtree: true });
      });
    },
  };
})(Drupal, window.once);
