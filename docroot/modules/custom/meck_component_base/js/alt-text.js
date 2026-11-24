/**
 * @file
 * The shared alt-text radios and field (meck_component_base).
 *
 * - Live character warning: when the text is over 150 characters, the live
 *   region under the field reads "215/150 characters. Please shorten this alt
 *   text." The field is not cut off and saving is not blocked at 150.
 * - 1.5.6: after an image is picked, the meckAltPicked command (sent by the
 *   shared picker) rewrites the "Use the image's own alt text" label of the
 *   radios that follow the picker, so it shows the picked image's alt text
 *   (for a DAM image: its DAM description only, never the title). Choosing "Write alt text for this block
 *   only" with an empty field pre-fills it with that text, which the editor
 *   can then edit. Text the editor typed is never replaced.
 */
((Drupal, once) => {
  'use strict';

  const LIMIT = 150;

  const message = (count) => `${count}/150 characters. Please shorten this alt text.`;

  // Count Unicode code points so the total matches PHP mb_strlen().
  const countChars = (value) => Array.from(value).length;

  const update = (input, live) => {
    const count = countChars(input.value);
    const over = count > LIMIT;
    live.textContent = over ? message(count) : '';
    live.classList.toggle('meck-alt-length--over', over);
  };

  Drupal.behaviors.meckAltLength = {
    attach(context) {
      once('meck-alt-length', '[data-meck-alt-input]', context).forEach((input) => {
        const liveId = input.getAttribute('data-meck-alt-input');
        const live = liveId ? document.getElementById(liveId) : null;
        if (!live) {
          return;
        }
        const onChange = () => update(input, live);
        input.addEventListener('input', onChange);
        onChange();
      });
    },
  };

  // The radios of one alt-text group, by its data-meck-alt id.
  const groupRadios = (root, id) => Array.from(root.querySelectorAll('input[data-meck-alt]'))
    .filter((radio) => radio.getAttribute('data-meck-alt') === id);

  // The text field of a group (its live region id is "<id>-length").
  const groupText = (root, id) => Array.from(root.querySelectorAll('[data-meck-alt-input]'))
    .find((input) => input.getAttribute('data-meck-alt-input') === `${id}-length`) || null;

  // Sets the text and keeps the length warning in step.
  const setText = (input, value) => {
    input.value = value;
    if (value === '') {
      delete input.dataset.meckAltPrefilled;
    }
    else {
      input.dataset.meckAltPrefilled = value;
    }
    input.dispatchEvent(new Event('input', { bubbles: true }));
  };

  // Unchanged since it was pre-filled (or empty): safe to replace.
  const untouched = (input) => input.value.trim() === ''
    || (input.dataset.meckAltPrefilled !== undefined && input.value === input.dataset.meckAltPrefilled);

  // "Write alt text for this block only" chosen with an empty field: pre-fill.
  const prefill = (radio) => {
    if (!radio.checked || radio.value !== 'custom') {
      return;
    }
    const root = radio.form || document;
    const id = radio.getAttribute('data-meck-alt');
    const input = groupText(root, id);
    const alt = radio.getAttribute('data-meck-alt-media') || '';
    if (input && alt !== '' && input.value.trim() === '') {
      setText(input, alt);
    }
  };

  Drupal.behaviors.meckAltPrefill = {
    attach(context) {
      once('meck-alt-prefill', 'input[data-meck-alt]', context).forEach((radio) => {
        radio.addEventListener('change', () => prefill(radio));
      });
    },
  };

  /**
   * The picked image's alt text, for the alt-text radios after its picker.
   *
   * The group is the first alt-text radios after the picker, before any
   * other picker in the form.
   */
  Drupal.AjaxCommands.prototype.meckAltPicked = (ajax, response) => {
    const picker = document.querySelector(response.selector);
    if (!picker) {
      return;
    }
    const root = picker.closest('form') || document;
    const nodes = Array.from(root.querySelectorAll('.mmp-picker, input[data-meck-alt]'));
    const next = nodes.slice(nodes.indexOf(picker) + 1)[0];
    if (!next || next.matches('.mmp-picker')) {
      return;
    }
    const id = next.getAttribute('data-meck-alt');
    const radios = groupRadios(root, id);
    radios.forEach((radio) => {
      radio.setAttribute('data-meck-alt-media', response.alt);
      if (radio.value === 'media') {
        const label = root.querySelector(`label[for="${CSS.escape(radio.id)}"]`);
        if (label) {
          label.textContent = response.label;
        }
      }
    });
    // Text pre-filled from the previous image (not edited since) follows the
    // new image; an empty field is pre-filled when "Write alt text" is
    // chosen. Anything the editor typed stays.
    const input = groupText(root, id);
    if (input && untouched(input)) {
      const custom = radios.some((radio) => radio.value === 'custom' && radio.checked);
      setText(input, custom ? response.alt : '');
    }
  };
})(Drupal, once);
