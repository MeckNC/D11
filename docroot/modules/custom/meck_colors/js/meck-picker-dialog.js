/**
 * @file
 * The shared picker dialog (1.1.2): one pattern for the MeckNC Colors swatch
 * picker and the Font Awesome icon picker.
 *
 * - A modal <dialog> (role="dialog", aria-modal="true", labelled by its
 *   heading) with an X close button, a scrolling body, Save and Cancel.
 * - Save keeps the pick; Cancel, X, Esc and a tap on the backdrop put back
 *   the value the field had when the dialog opened.
 * - Focus moves into the dialog, Tab and Shift+Tab stay inside it, and focus
 *   returns to the button that opened it.
 * - Sized to what the visitor can see (visualViewport, then 100dvh, then
 *   100vh). On iPhone Safari 100vh is the height with the toolbars hidden,
 *   so a 100vh dialog pushed X under the address bar and Save under the
 *   toolbar, and there is no Esc key: the dialog could not be closed. On
 *   small screens the dialog is a full-screen sheet with the heading and
 *   buttons always on screen; only the body scrolls.
 * - The dialog stays inside the form, so the radios in it are submitted.
 *
 * Usage (see meck-color-picker.js and meck_fontawesome's meck-fa-picker.js):
 * @code
 * const d = Drupal.meckPickerDialog.create({
 *   trigger: button, id: 'x-dialog', title: 'Choose Background',
 *   content: [nodes...], onOpen() {...}, onSave() {...}, onCancel() {...},
 *   initialFocus() { return element; },
 * });
 * @endcode
 * create() returns NULL without <dialog> support; the caller then leaves its
 * choices inline.
 */
((Drupal) => {
  'use strict';

  const FOCUSABLE = 'button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])';

  /**
   * Sets the dialog's size variables from the visual viewport.
   */
  function fit(dialog) {
    const vv = window.visualViewport;
    if (!vv) {
      return;
    }
    dialog.style.setProperty('--mpd-vh', `${Math.round(vv.height)}px`);
    dialog.style.setProperty('--mpd-vw', `${Math.round(vv.width)}px`);
    dialog.style.setProperty('--mpd-top', `${Math.round(vv.offsetTop)}px`);
    dialog.style.setProperty('--mpd-left', `${Math.round(vv.offsetLeft)}px`);
  }

  function button(className, text, label) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = className;
    if (label) {
      b.setAttribute('aria-label', label);
    }
    b.innerHTML = text;
    return b;
  }

  function create(options) {
    const { trigger } = options;
    if (!trigger || typeof HTMLDialogElement !== 'function') {
      return null;
    }
    const id = options.id;
    const dialog = document.createElement('dialog');
    dialog.className = `mpd ${options.className || ''}`.trim();
    dialog.id = id;
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', `${id}-title`);

    const head = document.createElement('div');
    head.className = 'mpd__head';
    const h = document.createElement('h2');
    h.className = 'mpd__title';
    h.id = `${id}-title`;
    h.textContent = options.title;
    const close = button('mpd__close', '<span aria-hidden="true">&times;</span>', Drupal.t('Close without saving'));
    head.append(h, close);

    const body = document.createElement('div');
    body.className = 'mpd__body';
    (options.content || []).forEach((node) => body.append(node));

    const foot = document.createElement('div');
    foot.className = 'mpd__foot';
    const save = button('mpd__btn mpd__btn--primary mpd__save', Drupal.t('Save'));
    const cancel = button('mpd__btn mpd__cancel', Drupal.t('Cancel'));
    foot.append(save, cancel);
    dialog.append(head, body, foot);
    (options.mount || trigger).after(dialog);
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', id);
    trigger.setAttribute('aria-expanded', 'false');

    const onViewport = () => fit(dialog);
    let opener = trigger;

    const api = {
      dialog,
      body,
      save,
      cancel,
      close,
      isOpen: () => dialog.open,
      open() {
        if (dialog.open) {
          return;
        }
        opener = document.activeElement && document.activeElement !== document.body ? document.activeElement : trigger;
        if (options.onOpen) {
          options.onOpen();
        }
        fit(dialog);
        dialog.showModal();
        document.documentElement.classList.add('mpd-is-open');
        trigger.setAttribute('aria-expanded', 'true');
        if (window.visualViewport) {
          window.visualViewport.addEventListener('resize', onViewport);
          window.visualViewport.addEventListener('scroll', onViewport);
        }
        body.scrollTop = 0;
        const target = (options.initialFocus && options.initialFocus()) || body.querySelector(FOCUSABLE) || close;
        target.focus({ preventScroll: false });
        if (target.scrollIntoView && target !== close) {
          target.scrollIntoView({ block: 'nearest' });
        }
      },
      /**
       * Closes; keep = TRUE saves, FALSE puts the old value back.
       */
      finish(keep) {
        if (!dialog.open) {
          return;
        }
        if (keep && options.onSave) {
          options.onSave();
        }
        if (!keep && options.onCancel) {
          options.onCancel();
        }
        dialog.close();
        document.documentElement.classList.toggle('mpd-is-open', !!document.querySelector('dialog.mpd[open]'));
        trigger.setAttribute('aria-expanded', 'false');
        if (window.visualViewport) {
          window.visualViewport.removeEventListener('resize', onViewport);
          window.visualViewport.removeEventListener('scroll', onViewport);
        }
        const back = opener && opener.isConnected && !dialog.contains(opener) ? opener : trigger;
        back.focus();
      },
    };

    trigger.addEventListener('click', () => api.open());
    save.addEventListener('click', () => api.finish(true));
    cancel.addEventListener('click', () => api.finish(false));
    close.addEventListener('click', () => api.finish(false));
    dialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      api.finish(false);
    });
    dialog.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        // Close here and keep Esc from also closing the Layout Builder tray.
        event.preventDefault();
        event.stopPropagation();
        api.finish(false);
        return;
      }
      if (event.key === 'Tab') {
        // Focus trap: wrap from the last control to the X and back.
        // The X is always first and Cancel always last.
        const first = close;
        const last = cancel;
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        }
        else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
        return;
      }
      if (event.key === 'Enter' && event.target.matches('input')) {
        // Enter must not submit the block form from inside the dialog.
        event.preventDefault();
        if (event.target.type === 'radio') {
          api.finish(true);
        }
      }
    });
    // Anything that moves focus outside (a script, a screen reader) is
    // brought back.
    document.addEventListener('focusin', (event) => {
      if (dialog.open && !dialog.contains(event.target)) {
        close.focus();
      }
    });
    // A click on the backdrop (outside the dialog box) is Cancel.
    let downOnBackdrop = false;
    dialog.addEventListener('pointerdown', (event) => {
      downOnBackdrop = event.target === dialog && outside(dialog, event);
    });
    dialog.addEventListener('click', (event) => {
      if (downOnBackdrop && event.target === dialog && outside(dialog, event)) {
        api.finish(false);
      }
      downOnBackdrop = false;
    });
    return api;
  }

  function outside(dialog, event) {
    const r = dialog.getBoundingClientRect();
    return event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom;
  }

  /**
   * Closes every open picker dialog inside context (AJAX rebuilds).
   */
  function closeAll(context) {
    (context.querySelectorAll ? context : document).querySelectorAll('dialog.mpd[open]').forEach((d) => d.close());
    document.documentElement.classList.toggle('mpd-is-open', !!document.querySelector('dialog.mpd[open]'));
  }

  Drupal.meckPickerDialog = { create, closeAll, fit };
})(Drupal);
