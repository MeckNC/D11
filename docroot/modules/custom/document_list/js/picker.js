/**
 * @file
 * Document list 1.3.0: fills in an empty Title after a document is picked.
 *
 * ajaxRefresh() in DocumentListMediaPicker sends
 * InvokeCommand('[data-docl-title="…"]', 'doclAutofill', [value, note, say]).
 * The Title is filled in only when it is empty, or still holds the last
 * suggestion (the editor has not typed in it). A short note under the field
 * says where the text came from, it is added to the field's description
 * (aria-describedby), and screen readers hear what was filled in.
 */
((Drupal, once, $, drupalSettings) => {
  const NOTE = 'docl-autofill-note';

  const clear = (input) => {
    delete input.dataset.doclAutofilled;
    input.classList.remove('docl-autofilled');
    const note = document.getElementById(`${input.id}--docl-autofill`);
    if (note) {
      note.remove();
    }
    const ids = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== `${input.id}--docl-autofill`);
    if (ids.length) {
      input.setAttribute('aria-describedby', ids.join(' '));
    }
    else {
      input.removeAttribute('aria-describedby');
    }
  };

  const fill = (input, value, note, say) => {
    const current = input.value.trim();
    if (current !== '' && current !== (input.dataset.doclAutofilled || '')) {
      // The editor typed a title: never overwrite it.
      return false;
    }
    if (!input.id) {
      input.id = `docl-title-${Math.random().toString(36).slice(2, 9)}`;
    }
    input.value = value;
    input.dataset.doclAutofilled = value;
    input.classList.add('docl-autofilled');
    const id = `${input.id}--docl-autofill`;
    let p = document.getElementById(id);
    if (!p) {
      p = document.createElement('p');
      p.id = id;
      p.className = NOTE;
      input.insertAdjacentElement('afterend', p);
    }
    p.textContent = '';
    // The fence attribute keeps core's off-canvas reset off the icon.
    const fence = document.createElement('span');
    fence.className = 'docl-picker__fence';
    fence.setAttribute('data-drupal-ck-style-fence', '');
    fence.setAttribute('aria-hidden', 'true');
    // 1.6.0: the info icon is Meck Font Awesome markup from the server
    // (drupalSettings); without it the note has no icon.
    const iconMarkup = (drupalSettings.documentList || {}).infoIcon || '';
    if (iconMarkup) {
      fence.innerHTML = iconMarkup;
    }
    const text = document.createElement('span');
    text.textContent = note;
    p.append(fence, text);
    const ids = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter((x) => x && x !== id);
    input.setAttribute('aria-describedby', [id, ...ids].join(' '));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    if (say) {
      Drupal.announce(say, 'polite');
    }
    return true;
  };

  if ($ && $.fn) {
    // Called by core's InvokeCommand: $(selector).doclAutofill(...).
    $.fn.doclAutofill = function doclAutofill(value, note, say) {
      return this.each(function each() {
        fill(this, String(value || ''), String(note || ''), String(say || ''));
      });
    };
  }

  Drupal.behaviors.documentListAutofill = {
    attach(context) {
      // Once the editor types in the Title, it is theirs: drop the note.
      once('docl-autofill', '[data-docl-title]', context).forEach((input) => {
        input.addEventListener('input', () => {
          if (input.dataset.doclAutofilled !== undefined && input.value !== input.dataset.doclAutofilled) {
            clear(input);
          }
        });
      });
    },
  };

  Drupal.documentListAutofill = { fill, clear };
})(Drupal, once, window.jQuery, drupalSettings);
