/**
 * @file
 * Project status tracker 1.1.0: fills in an empty Title after a document is
 * picked (same behavior as the Document list module's picker).
 *
 * ajaxRefresh() in ProjectTrackerDocumentPicker sends
 * InvokeCommand('[data-pst-title="…"]', 'pstAutofill', [value, note, say]).
 * The Title is filled in only when it is empty, or still holds the last
 * suggestion (the editor has not typed in it). A short note under the field
 * says where the text came from, it is added to the field's description
 * (aria-describedby), and screen readers hear what was filled in.
 */
((Drupal, once, $) => {
  const NOTE = 'pst-autofill-note';

  const clear = (input) => {
    delete input.dataset.pstAutofilled;
    input.classList.remove('pst-autofilled');
    const note = document.getElementById(`${input.id}--pst-autofill`);
    if (note) {
      note.remove();
    }
    const ids = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== `${input.id}--pst-autofill`);
    if (ids.length) {
      input.setAttribute('aria-describedby', ids.join(' '));
    }
    else {
      input.removeAttribute('aria-describedby');
    }
  };

  const fill = (input, value, note, say) => {
    const current = input.value.trim();
    if (current !== '' && current !== (input.dataset.pstAutofilled || '')) {
      // The editor typed a title: never overwrite it.
      return false;
    }
    if (!input.id) {
      input.id = `pst-title-${Math.random().toString(36).slice(2, 9)}`;
    }
    input.value = value;
    input.dataset.pstAutofilled = value;
    input.classList.add('pst-autofilled');
    const id = `${input.id}--pst-autofill`;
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
    fence.className = 'pst-picker__fence';
    fence.setAttribute('data-drupal-ck-style-fence', '');
    fence.setAttribute('aria-hidden', 'true');
    const icon = document.createElement('i');
    icon.className = 'meckco-fa-icon fa-solid fa-circle-info';
    icon.setAttribute('aria-hidden', 'true');
    fence.append(icon);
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
    // Called by core's InvokeCommand: $(selector).pstAutofill(...).
    $.fn.pstAutofill = function pstAutofill(value, note, say) {
      return this.each(function each() {
        fill(this, String(value || ''), String(note || ''), String(say || ''));
      });
    };
    // After Remove: empty the Title only if it still holds the suggestion.
    $.fn.pstAutofillClear = function pstAutofillClear(say) {
      return this.each(function each() {
        if (this.dataset.pstAutofilled !== undefined && this.value === this.dataset.pstAutofilled) {
          this.value = '';
          clear(this);
          this.dispatchEvent(new Event('change', { bubbles: true }));
          if (say) {
            Drupal.announce(String(say), 'polite');
          }
        }
      });
    };
  }

  Drupal.behaviors.projectStatusTrackerAutofill = {
    attach(context) {
      // Once the editor types in the Title, it is theirs: drop the note.
      once('pst-autofill', '[data-pst-title]', context).forEach((input) => {
        input.addEventListener('input', () => {
          if (input.dataset.pstAutofilled !== undefined && input.value !== input.dataset.pstAutofilled) {
            clear(input);
          }
        });
      });
    },
  };

  // 1.1.0: keep the "Show under phase" choices in step with the phase names
  // as the editor types them (the server builds the same labels on rebuild).
  Drupal.behaviors.projectStatusTrackerPhaseNames = {
    attach(context) {
      once('pst-phase-names', '.pst-builder', context).forEach((builder) => {
        const nameRe = /\[phases\]\[items\]\[(\d+)\]\[name\]$/;
        const sync = () => {
          const labels = {};
          builder.querySelectorAll('input[name$="[name]"]').forEach((input) => {
            const m = input.name.match(nameRe);
            if (!m) {
              return;
            }
            const id = builder.querySelector(`input[name="${input.name.replace(/\[name\]$/, '[id]')}"]`);
            if (!id || !id.value) {
              return;
            }
            const n = Number(m[1]) + 1;
            const name = input.value.trim();
            labels[id.value] = name
              ? Drupal.t('Phase @n: @name', { '@n': n, '@name': name })
              : Drupal.t('Phase @n (no name yet)', { '@n': n });
          });
          builder.querySelectorAll('select[name$="[phase]"]').forEach((select) => {
            Array.from(select.options).forEach((option) => {
              if (labels[option.value] && option.text !== labels[option.value]) {
                option.text = labels[option.value];
              }
            });
          });
        };
        builder.addEventListener('input', (event) => {
          if (event.target.name && nameRe.test(event.target.name)) {
            sync();
          }
        });
      });
    },
  };

  Drupal.projectStatusTrackerAutofill = { fill, clear };
})(Drupal, once, window.jQuery);
