/**
 * @file
 * Icon picker: "Search icons" filter, and the grid redrawn in the chosen
 * style. Without JavaScript every allowed icon shows (plain radios).
 *
 * 1.0.2: the search, the style choice and the grid open in the shared picker
 * dialog (meck_colors/picker_dialog, the same as the color picker): the form
 * shows the current icon and a "Choose..." button. Save keeps the pick;
 * Cancel, X and Esc put back the icon and the style the field had when the
 * dialog opened. A search also finds allowed icons that exist only in
 * another allowed style (for example a Brands icon while Solid is chosen);
 * they show their style, and picking one switches the style to it.
 */
((Drupal, once) => {
  'use strict';

  const STYLE_CLASS = /\bmeck-fa--(?!duo\b)[a-z-]+\b/;

  function checkedStyle(picker) {
    const r = picker.querySelector('.meck-fa-picker__style-group input[type="radio"]:checked');
    return r ? r.value : '';
  }

  function checkedIcon(picker) {
    return picker.querySelector('.meck-fa-picker__choice input[type="radio"]:checked');
  }

  /**
   * Adds or removes a preview's duotone layer to match its style.
   */
  function layer(picker, glyph, style) {
    let duo = {};
    try {
      duo = JSON.parse(picker.dataset.meckFaDuo || '{}');
    }
    catch (e) {
      duo = {};
    }
    const primary = glyph.querySelector('.meck-fa__p');
    let secondary = glyph.querySelector('.meck-fa__s');
    if (secondary) {
      secondary.remove();
    }
    glyph.classList.toggle('meck-fa--duo', Boolean(duo[style]));
    if (duo[style] && primary) {
      secondary = document.createElement('span');
      const ss01 = duo[style] === 'ss01';
      secondary.className = ss01 ? 'meck-fa__s meck-fa__s--ss01' : 'meck-fa__s';
      secondary.textContent = ss01 ? primary.textContent : primary.textContent + primary.textContent;
      glyph.append(secondary);
    }
  }

  function apply(picker) {
    const input = picker.querySelector('[data-meck-fa-filter]');
    const q = (input ? input.value : '').trim().toLowerCase();
    const style = checkedStyle(picker);
    let shown = 0;
    let other = 0;
    picker.querySelectorAll('.meck-fa-picker__choice').forEach((choice) => {
      const name = choice.dataset.name || '';
      const radio = choice.querySelector('input[type="radio"]');
      const styles = (choice.dataset.styles || '').split(' ').filter(Boolean);
      const label = (choice.textContent || '').toLowerCase();
      const inStyle = name === '' || !style || styles.includes(style);
      const match = !q || name.includes(q) || label.includes(q);
      // Without a search: the icons in the chosen style. With a search: every
      // allowed icon that matches, in any allowed style.
      const keep = (radio && radio.checked) || (match && (inStyle || q !== ''));
      choice.hidden = !keep;
      const note = choice.querySelector('.meck-fa-picker__in');
      if (note) {
        note.hidden = inStyle;
      }
      if (keep && name !== '') {
        shown += 1;
        if (!inStyle) {
          other += 1;
        }
      }
      const glyph = choice.querySelector('.meck-fa');
      if (glyph && style && styles.includes(style)) {
        glyph.className = glyph.className.replace(STYLE_CLASS, `meck-fa--${style}`);
        layer(picker, glyph, style);
      }
    });
    const count = picker.querySelector('[data-meck-fa-count]');
    if (count) {
      count.textContent = other
        ? Drupal.t('@shown (@other in another style)', { '@shown': Drupal.formatPlural(shown, '1 icon', '@count icons'), '@other': other })
        : Drupal.formatPlural(shown, '1 icon', '@count icons');
    }
  }

  /**
   * A picked icon that is not in the chosen style switches the style.
   */
  function followStyle(picker, radio) {
    const choice = radio.closest('.meck-fa-picker__choice');
    const styles = choice ? (choice.dataset.styles || '').split(' ').filter(Boolean) : [];
    if (radio.value === '' || !styles.length || styles.includes(checkedStyle(picker))) {
      return;
    }
    const next = picker.querySelector(`.meck-fa-picker__style-group input[type="radio"][value="${styles[0]}"]`);
    if (next) {
      next.checked = true;
      next.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  /**
   * Shows the checked icon (or "No icon") next to the button.
   */
  function updateField(picker) {
    const field = picker.querySelector('.meck-fa-picker__field');
    const trigger = field ? field.querySelector('.meck-fa-picker__trigger') : null;
    if (!trigger) {
      return;
    }
    const radio = checkedIcon(picker);
    const holder = field.querySelector('.meck-fa-picker__current-glyph');
    const name = field.querySelector('.meck-fa-picker__current-name');
    const meta = field.querySelector('.meck-fa-picker__current-style');
    holder.textContent = '';
    if (radio && radio.value !== '') {
      const label = picker.querySelector(`label[for="${radio.id}"]`);
      const glyph = label ? label.querySelector('.meck-fa') : null;
      if (glyph) {
        holder.append(glyph.cloneNode(true));
      }
      const n = label ? label.querySelector('.meck-fa-picker__name') : null;
      name.textContent = n ? n.textContent : radio.value;
      const s = picker.querySelector('.meck-fa-picker__style-group input[type="radio"]:checked');
      const sl = s ? picker.querySelector(`label[for="${s.id}"]`) : null;
      meta.textContent = sl ? sl.textContent.trim() : '';
    }
    else {
      const none = document.createElement('span');
      none.className = 'meck-fa-picker__none';
      holder.append(none);
      name.textContent = trigger.dataset.empty;
      meta.textContent = '';
    }
  }

  function initDialog(picker) {
    const field = picker.querySelector('.meck-fa-picker__field');
    const trigger = field ? field.querySelector('.meck-fa-picker__trigger') : null;
    if (!trigger || !Drupal.meckPickerDialog) {
      return;
    }
    // The search, the style radios and the icon radios (plain wrappers
    // from IconPicker::processPicker()).
    // In the dialog: search first, then the style, then the grid.
    const parts = ['.meck-fa-picker__filter', '.meck-fa-picker__style-group', '.meck-fa-picker__icons']
      .map((sel) => [...picker.querySelectorAll(sel)].find((el) => el.closest('[data-meck-fa-picker]') === picker))
      .filter(Boolean);
    let saved = { icon: '', style: '' };
    const snapshot = () => {
      const r = checkedIcon(picker);
      return { icon: r ? r.value : null, style: checkedStyle(picker) };
    };
    const restore = (v) => {
      picker.querySelectorAll('.meck-fa-picker__style-group input[type="radio"]').forEach((r) => {
        r.checked = r.value === v.style;
      });
      picker.querySelectorAll('.meck-fa-picker__choice input[type="radio"]').forEach((r) => {
        r.checked = v.icon !== null && r.value === v.icon;
      });
      const search = picker.querySelector('[data-meck-fa-filter]');
      if (search) {
        search.value = '';
      }
      apply(picker);
      const changed = checkedIcon(picker) || picker;
      changed.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const d = Drupal.meckPickerDialog.create({
      trigger,
      mount: field,
      id: trigger.getAttribute('aria-controls'),
      className: 'meck-fa-picker__dialog',
      title: Drupal.t('Choose @title', { '@title': trigger.dataset.title }),
      content: parts,
      onOpen() {
        saved = snapshot();
      },
      onSave() {
        const search = picker.querySelector('[data-meck-fa-filter]');
        if (search && search.value !== '') {
          search.value = '';
          apply(picker);
        }
        updateField(picker);
      },
      onCancel() {
        const now = snapshot();
        if (now.icon !== saved.icon || now.style !== saved.style) {
          restore(saved);
        }
        updateField(picker);
      },
      initialFocus() {
        return picker.querySelector('[data-meck-fa-filter]') || checkedIcon(picker);
      },
    });
    if (!d) {
      return;
    }
    picker.classList.add('meck-fa-picker--dialog');
    field.hidden = false;
    updateField(picker);
  }

  Drupal.behaviors.meckFaPicker = {
    attach(context) {
      once('meck-fa-picker', '[data-meck-fa-picker]', context).forEach((picker) => {
        const filter = picker.querySelector('.meck-fa-picker__filter');
        if (filter) {
          filter.hidden = false;
          filter.querySelector('input').addEventListener('input', () => apply(picker));
        }
        picker.querySelectorAll('.meck-fa-picker__style-group input[type="radio"]').forEach((r) => {
          r.addEventListener('change', () => apply(picker));
        });
        picker.querySelectorAll('.meck-fa-picker__choice input[type="radio"]').forEach((r) => {
          r.addEventListener('change', () => followStyle(picker, r));
        });
        apply(picker);
        initDialog(picker);
      });
    },
    detach(context, settings, trigger) {
      if (trigger === 'unload' && Drupal.meckPickerDialog) {
        once.filter('meck-fa-picker', '[data-meck-fa-picker]', context).forEach((picker) => {
          Drupal.meckPickerDialog.closeAll(picker);
        });
      }
    },
  };
})(Drupal, once);
