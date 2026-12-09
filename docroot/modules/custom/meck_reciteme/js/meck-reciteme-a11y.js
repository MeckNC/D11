/**
 * @file
 * The Recite Me launcher's accessible name and role (1.1.0, issue #879).
 *
 * Recite Me's script adds <div class="reciteme-button" tabindex="1"> with an
 * <i aria-label="…"> icon after the page loads: a focusable div with no role
 * or name, a positive tabindex, and aria-label on an element with no role.
 * This gives the div role="button", the name, tabindex="0" and Enter/Space,
 * and hides the icon from assistive tech. It runs on every theme (the hub
 * sign-in page included).
 */
(function () {
  'use strict';

  const fix = (button) => {
    if (button.dataset.meckReciteA11y) {
      return;
    }
    button.dataset.meckReciteA11y = '1';
    const icon = button.querySelector('[aria-label]');
    const name = (button.getAttribute('aria-label') || (icon && icon.getAttribute('aria-label')) || 'Recite Me accessibility and Language Support').trim();
    if (!['A', 'BUTTON'].includes(button.tagName)) {
      button.setAttribute('role', 'button');
      button.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          button.click();
        }
      });
    }
    button.setAttribute('aria-label', name);
    button.setAttribute('tabindex', '0');
    button.querySelectorAll('i, svg, img, span').forEach((child) => {
      if (!child.textContent.trim()) {
        child.removeAttribute('aria-label');
        child.setAttribute('aria-hidden', 'true');
      }
    });
  };

  const scan = (root) => {
    if (root.nodeType !== 1) {
      return;
    }
    if (root.matches('.reciteme-button')) {
      fix(root);
    }
    root.querySelectorAll('.reciteme-button').forEach(fix);
  };

  const start = () => {
    scan(document.body);
    if (window.MutationObserver) {
      new MutationObserver((records) => records.forEach((record) => record.addedNodes.forEach(scan)))
        .observe(document.body, { childList: true, subtree: true });
    }
  };
  if (document.body) {
    start();
  }
  else {
    document.addEventListener('DOMContentLoaded', start);
  }
})();
