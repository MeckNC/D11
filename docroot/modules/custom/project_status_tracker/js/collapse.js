/**
 * @file
 * Project status tracker 1.2.0: folding document lists.
 *
 * The league_schedule week pattern: each [data-pst-toggle] span in a list
 * heading becomes a <button aria-expanded aria-controls>, and the list gets
 * the hidden attribute when folded. A list starts folded when its group has
 * data-pst-collapsed (Documents at page load: Closed). A phase's
 * "N documents" link, or a visit to a group's #address, opens that group;
 * the link also moves focus to the group's button. Without this script the
 * headings stay plain and every list shows.
 */
(function (Drupal, once) {
  'use strict';

  function setFold(fold, open) {
    const button = fold.querySelector('button.pst-fold__toggle');
    const panel = fold.querySelector('[data-pst-panel]');
    if (!button || !panel) {
      return;
    }
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    panel.hidden = !open;
    fold.classList.toggle('is-open', open);
  }

  // Opens the fold holding the element with this id; returns its button.
  function openTarget(root, id) {
    const target = id ? document.getElementById(id) : null;
    if (!target || !root.contains(target)) {
      return null;
    }
    const fold = target.closest('[data-pst-fold]');
    if (!fold) {
      return null;
    }
    setFold(fold, true);
    return fold.querySelector('button.pst-fold__toggle');
  }

  function hashId() {
    try {
      return decodeURIComponent(window.location.hash.slice(1));
    }
    catch (e) {
      return '';
    }
  }

  Drupal.behaviors.projectStatusTrackerCollapse = {
    attach(context) {
      once('pst-collapse', '.pst', context).forEach((root) => {
        root.querySelectorAll('[data-pst-fold]').forEach((fold) => {
          const span = fold.querySelector('[data-pst-toggle]');
          if (!span || !span.getAttribute('data-pst-controls')) {
            return;
          }
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'pst-fold__toggle';
          button.setAttribute('aria-controls', span.getAttribute('data-pst-controls'));
          while (span.firstChild) {
            button.appendChild(span.firstChild);
          }
          span.replaceWith(button);
          button.addEventListener('click', () => {
            setFold(fold, button.getAttribute('aria-expanded') !== 'true');
          });
          setFold(fold, !fold.hasAttribute('data-pst-collapsed'));
        });

        // A phase's "N documents" link: open the group before the browser
        // scrolls to it, then put focus on the group's button.
        root.querySelectorAll('a.pst-step__docs').forEach((link) => {
          link.addEventListener('click', () => {
            const button = openTarget(root, decodeURIComponent(link.hash.slice(1)));
            if (button) {
              window.setTimeout(() => button.focus({ preventScroll: true }), 0);
            }
          });
        });

        // A visit to a group's address opens it.
        if (window.location.hash) {
          openTarget(root, hashId());
        }
        window.addEventListener('hashchange', () => openTarget(root, hashId()));
        root.classList.add('pst--js');
      });
    },
  };
})(Drupal, once);
