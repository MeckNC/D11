/**
 * @file
 * Budget book admin (1.4.0, 1.4.1): the per-row Edit (pencil) disclosure on the
 * year page, and focus for error summaries and opened inline forms.
 * Without JavaScript the Rename and Remove links are simply shown.
 * 1.4.1: the pencil is an inline SVG (src/Icon.php), so the Font Awesome
 * check and the "Edit" text fallback are gone.
 */
(function (Drupal, once) {
  'use strict';

  function close(box, focus) {
    var btn = box.querySelector('.mbb-edit-btn');
    var menu = box.querySelector('.mbb-edit-menu');
    // Move focus first, so hiding the menu never drops focus to the page.
    if (focus) {
      btn.focus();
    }
    btn.setAttribute('aria-expanded', 'false');
    menu.hidden = true;
  }

  Drupal.behaviors.mbbAdminEdit = {
    attach: function (context) {
      once('mbb-edit', '[data-mbb-edit]', context).forEach(function (box) {
        var btn = box.querySelector('.mbb-edit-btn');
        var menu = box.querySelector('.mbb-edit-menu');
        btn.hidden = false;
        menu.hidden = true;
        box.classList.add('is-enhanced');
        btn.addEventListener('click', function () {
          var open = btn.getAttribute('aria-expanded') === 'true';
          document.querySelectorAll('[data-mbb-edit].is-enhanced').forEach(function (b) {
            if (b !== box) {
              close(b, false);
            }
          });
          btn.setAttribute('aria-expanded', open ? 'false' : 'true');
          menu.hidden = open;
          if (!open) {
            menu.querySelector('a').focus();
          }
        });
        box.addEventListener('keydown', function (e) {
          if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
            e.preventDefault();
            close(box, true);
          }
        });
        box.addEventListener('focusout', function (e) {
          if (e.relatedTarget && !box.contains(e.relatedTarget)) {
            close(box, false);
          }
        });
      });
      once('mbb-edit-doc', 'html', context).forEach(function () {
        document.addEventListener('click', function (e) {
          document.querySelectorAll('[data-mbb-edit].is-enhanced').forEach(function (b) {
            if (!b.contains(e.target)) {
              close(b, false);
            }
          });
        });
      });
      // An error summary takes focus; else an inline form opened by its link.
      once('mbb-focus', 'body', context).forEach(function () {
        var sum = document.querySelector('.mbb-admin .mbb-errsum[tabindex]');
        var target = sum || (location.hash && document.querySelector(location.hash + ' h3[tabindex], ' + location.hash + ' [tabindex="-1"]'));
        if (target) {
          // After the browser's own jump to the #fragment.
          window.setTimeout(function () {
            target.focus();
          }, 50);
        }
      });
    }
  };
})(Drupal, once);
