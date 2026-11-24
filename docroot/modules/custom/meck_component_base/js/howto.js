/**
 * @file
 * Meck component how-to video player (native <dialog>).
 *
 * - The open button is type="button": it never submits or rebuilds the form.
 * - While open, the dialog is moved to <body> so key presses (Esc) and
 *   clicks do not reach the Layout Builder off-canvas tray or its form, then
 *   it is put back where it was.
 * - Focus moves to the dialog title and returns to the button on close.
 * - The video never autoplays and is paused on close.
 */
((Drupal, once) => {
  'use strict';

  const supportsDialog = typeof window.HTMLDialogElement === 'function';

  function setup(root) {
    const opener = root.querySelector('[data-meck-howto-open]');
    const dialog = root.querySelector('[data-meck-howto-dialog]');
    if (!opener || !dialog) {
      return;
    }
    const video = dialog.querySelector('[data-meck-howto-video]');
    const close = dialog.querySelector('[data-meck-howto-close]');
    const title = dialog.querySelector('.meck-howto__title');
    const toggle = dialog.querySelector('[data-meck-howto-transcript]');
    const transcript = toggle ? dialog.querySelector('#' + toggle.getAttribute('aria-controls')) : null;
    const placeholder = document.createComment('meck-howto');
    let isOpen = false;

    function restore() {
      if (placeholder.parentNode) {
        placeholder.parentNode.replaceChild(dialog, placeholder);
      }
    }

    function finish() {
      if (!isOpen) {
        return;
      }
      isOpen = false;
      if (video) {
        video.pause();
      }
      document.documentElement.classList.remove('meck-howto-open');
      restore();
      opener.setAttribute('aria-expanded', 'false');
      if (document.contains(opener)) {
        opener.focus();
      }
    }

    function open(event) {
      event.preventDefault();
      event.stopPropagation();
      if (isOpen) {
        return;
      }
      isOpen = true;
      dialog.parentNode.insertBefore(placeholder, dialog);
      document.body.appendChild(dialog);
      document.documentElement.classList.add('meck-howto-open');
      if (supportsDialog && dialog.showModal) {
        dialog.showModal();
      }
      else {
        dialog.setAttribute('open', '');
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
      }
      opener.setAttribute('aria-expanded', 'true');
      title.focus();
    }

    function shut() {
      if (supportsDialog && dialog.open && dialog.close) {
        // Fires the "close" event, which calls finish().
        dialog.close();
      }
      else {
        dialog.removeAttribute('open');
        finish();
      }
    }

    opener.setAttribute('aria-expanded', 'false');
    opener.addEventListener('click', open);
    close.addEventListener('click', (event) => {
      event.preventDefault();
      shut();
    });
    dialog.addEventListener('close', finish);
    // Esc: close only this dialog, never the tray behind it.
    dialog.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' || event.key === 'Esc') {
        event.preventDefault();
        event.stopPropagation();
        shut();
      }
      else if (event.key === 'Enter' && event.target === title) {
        event.preventDefault();
      }
      event.stopPropagation();
    });
    dialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      shut();
    });
    // Clicks inside never bubble to the form; a click on the backdrop closes.
    dialog.addEventListener('click', (event) => {
      event.stopPropagation();
      if (event.target === dialog) {
        const r = dialog.getBoundingClientRect();
        const inside = event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
        if (!inside) {
          shut();
        }
      }
    });
    if (toggle && transcript) {
      toggle.addEventListener('click', (event) => {
        event.preventDefault();
        const show = transcript.hidden;
        transcript.hidden = !show;
        toggle.setAttribute('aria-expanded', show ? 'true' : 'false');
        toggle.textContent = show ? Drupal.t('Hide transcript') : Drupal.t('Show transcript');
      });
    }
  }

  Drupal.behaviors.meckHowtoVideo = {
    attach(context) {
      once('meck-howto', '[data-meck-howto]', context).forEach(setup);
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') {
        return;
      }
      // The tray form is being replaced: close any open player first.
      once.filter('meck-howto', '[data-meck-howto]', context).forEach((root) => {
        const id = root.querySelector('[data-meck-howto-open]')?.getAttribute('aria-controls');
        const dialog = id ? document.getElementById(id) : null;
        if (dialog && dialog.open && dialog.close) {
          dialog.close();
        }
      });
    },
  };
})(Drupal, once);
