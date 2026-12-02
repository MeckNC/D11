/**
 * @file
 * meck_color_picker: opens the shade row of the picked color and updates
 * the preview. Without JavaScript every shade row shows and the radios still
 * work.
 *
 * 1.1.2: the dialog is the shared picker dialog (meck-picker-dialog.js).
 *
 * 1.1.0: moves the swatches into a modal dialog opened by the field's
 * button. Save keeps the pick; Cancel, Close and Esc restore the value the
 * field had when the dialog opened. This is form UI only: it renders no
 * front-end colors.
 */
((Drupal, once) => {
  'use strict';

  /**
   * WCAG relative luminance of "#RRGGBB".
   */
  function luminance(hex) {
    const c = [1, 3, 5].map((i) => parseInt(hex.substr(i, 2), 16) / 255)
      .map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }

  /**
   * White or black text, whichever has more contrast.
   */
  function bestText(hex) {
    const l = luminance(hex);
    const white = 1.05 / (l + 0.05);
    const black = (l + 0.05) / 0.05;
    return white >= black ? { text: '#FFFFFF', name: 'White', ratio: white } : { text: '#000000', name: 'Black', ratio: black };
  }

  function update(picker) {
    const checked = picker.querySelector('input.meck-color-picker__input:checked');
    const ref = checked ? checked.value : '';
    const base = ref.split(':')[0];
    picker.querySelectorAll('.mcp__shades').forEach((panel) => {
      panel.classList.toggle('is-open', base !== '' && panel.dataset.base === base);
    });
    const sample = picker.querySelector('.mcp__preview-sample');
    const text = picker.querySelector('.mcp__preview-text');
    if (sample && text) {
      if (checked && checked.dataset.hex) {
        const best = bestText(checked.dataset.hex);
        sample.style.backgroundColor = checked.dataset.hex;
        sample.style.color = best.text;
        text.textContent = Drupal.t('@name: @text text on @hex, contrast @ratio:1.', {
          '@name': checked.dataset.name,
          '@text': best.name,
          '@hex': checked.dataset.hex,
          '@ratio': (Math.round(best.ratio * 10) / 10).toFixed(1),
        });
      }
      else {
        sample.style.backgroundColor = '#FFFFFF';
        sample.style.color = '#000000';
        text.textContent = Drupal.t('No color chosen.');
      }
    }
  }

  /**
   * Shows the checked color (or the empty label) next to the button.
   */
  function updateTrigger(picker) {
    const current = picker.querySelector('.mcp__current');
    const trigger = picker.querySelector('.mcp__trigger');
    if (!current || !trigger) {
      return;
    }
    const checked = picker.querySelector('input.meck-color-picker__input:checked');
    const chip = current.querySelector('.mcp__trigger-chip');
    const hex = checked && checked.dataset.hex ? checked.dataset.hex : '';
    current.querySelector('.mcp__trigger-name').textContent = checked && checked.value !== '' ? checked.dataset.name : trigger.dataset.empty;
    current.querySelector('.mcp__trigger-hex').textContent = hex;
    chip.classList.toggle('mcp__chip--none', hex === '');
    chip.style.backgroundColor = hex;
    // 1.1.6: gradient choices show the gradient.
    chip.style.backgroundImage = checked && checked.dataset.gradient ? checked.dataset.gradient : '';
  }

  /**
   * Checks the radio for a ref ('' unchecks all but an empty choice).
   */
  function setValue(picker, ref) {
    const inputs = picker.querySelectorAll('input.meck-color-picker__input');
    inputs.forEach((input) => {
      input.checked = input.value === ref;
    });
    update(picker);
    updateTrigger(picker);
  }

  /**
   * 1.1.2: puts the swatches in the shared picker dialog.
   */
  function initDialog(picker) {
    const field = picker.querySelector(':scope .mcp__field');
    const trigger = field ? field.querySelector('.mcp__trigger') : null;
    if (!trigger || !Drupal.meckPickerDialog) {
      return;
    }
    const parts = [...picker.querySelectorAll(':scope .meck-color-picker__none, :scope .mcp__group, :scope .mcp__preview')]
      .filter((part) => part.closest('[data-meck-color-picker]') === picker && !part.parentElement.closest('.mcp__group, .meck-color-picker__none'));
    const current = () => {
      const checked = picker.querySelector('input.meck-color-picker__input:checked');
      return checked ? checked.value : '';
    };
    let saved = '';
    const d = Drupal.meckPickerDialog.create({
      trigger,
      mount: field,
      id: trigger.getAttribute('aria-controls'),
      className: 'mcp__dialog',
      title: Drupal.t('Choose @title', { '@title': trigger.dataset.title }),
      content: parts,
      onOpen() {
        saved = current();
      },
      onSave() {
        updateTrigger(picker);
      },
      onCancel() {
        if (current() !== saved) {
          setValue(picker, saved);
          // Listeners (previews, states) see the restored value.
          const checked = picker.querySelector('input.meck-color-picker__input:checked');
          (checked || picker).dispatchEvent(new Event('change', { bubbles: true }));
        }
        updateTrigger(picker);
      },
      initialFocus() {
        return picker.querySelector('input.meck-color-picker__input:checked')
          || picker.querySelector('dialog input.meck-color-picker__input');
      },
    });
    if (!d) {
      // No dialog support: the swatches stay inline.
      return;
    }
    // The fieldset keeps its group role; the swatches' radiogroup moves into
    // the dialog with them.
    const required = picker.getAttribute('aria-required');
    picker.removeAttribute('role');
    picker.removeAttribute('aria-required');
    d.body.setAttribute('role', 'radiogroup');
    d.body.setAttribute('aria-labelledby', `${d.dialog.id}-title`);
    if (required) {
      d.body.setAttribute('aria-required', required);
    }
    picker.classList.add('meck-color-picker--dialog');
    field.hidden = false;
    updateTrigger(picker);
  }

  Drupal.behaviors.meckColorPicker = {
    attach(context) {
      once('meck-color-picker', '[data-meck-color-picker]', context).forEach((picker) => {
        picker.addEventListener('change', (event) => {
          if (event.target.matches('input.meck-color-picker__input')) {
            update(picker);
          }
        });
        update(picker);
        initDialog(picker);
      });
    },
    detach(context, settings, trigger) {
      // An AJAX rebuild replaces the form: close any open dialog first so
      // the page is not left inert.
      if (trigger === 'unload') {
        once.filter('meck-color-picker', '[data-meck-color-picker]', context).forEach((picker) => {
          if (Drupal.meckPickerDialog) {
            Drupal.meckPickerDialog.closeAll(picker);
          }
        });
      }
    },
  };

  Drupal.meckColors = { luminance, bestText };
})(Drupal, once);
