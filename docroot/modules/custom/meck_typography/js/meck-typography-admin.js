/**
 * @file
 * Live specimens, sample text, preview size and desktop/mobile toggle.
 */
((Drupal, once) => {
  const FOX = 'The quick brown fox jumps over the lazy dog';

  function stackFor(form, fontId) {
    const card = form.querySelector(`[data-meck-font="${CSS.escape(fontId)}"]`);
    if (!card) {
      return 'inherit';
    }
    const el = card.querySelector('[data-meck-fox]');
    if (!el) {
      return 'inherit';
    }
    // 1.0.10: the font card sample carries its stack in data-meck-stack.
    return el.dataset.meckStack || el.style.fontFamily || 'inherit';
  }

  function applyCard(card, form) {
    const viewport =
      (form.querySelector('.meck-type-viewport:checked, [name="viewport"]:checked') || {})
        .value || 'desktop';
    const val = (name) => {
      const input = card.querySelector(`[data-meck-field="${name}"]`);
      if (input && input.matches('[data-meck-color-picker]')) {
        // 1.0.9: the MeckNC Colors picker; the checked swatch has its hex.
        const checked = input.querySelector('input.meck-color-picker__input:checked');
        return checked && checked.dataset.hex ? checked.dataset.hex : '';
      }
      return input ? String(input.value).trim() : '';
    };
    const size = viewport === 'mobile' ? val('size_mobile') : val('size_desktop');
    const lh =
      viewport === 'mobile' ? val('line_height_mobile') : val('line_height_desktop');
    const fontId = val('font');
    const family = fontId ? stackFor(form, fontId) : 'inherit';
    const style = {
      fontFamily: family,
      fontWeight: val('font_weight') || '400',
      fontStyle: val('font_style') || 'normal',
      fontSize: size || '1rem',
      lineHeight: lh || '1.5',
      letterSpacing: val('letter_spacing') || '0',
      textTransform: val('text_transform') || 'none',
      color: val('color') || '',
    };
    card.querySelectorAll('.meck-type-specimen__el, .meck-type-specimen [data-meck-fox], .meck-type-specimen button, .meck-type-specimen a, .meck-type-specimen code, .meck-type-specimen pre, .meck-type-specimen mark, .meck-type-specimen label, .meck-type-specimen input, .meck-type-specimen caption, .meck-type-specimen th, .meck-type-specimen td, .meck-type-specimen figcaption').forEach((el) => {
      Object.entries(style).forEach(([k, v]) => {
        if (v !== '') {
          el.style[k] = v;
        }
      });
    });
  }

  function applyAll(form) {
    const sample = form.querySelector('.meck-type-sample');
    const text = sample && sample.value.trim() !== '' ? sample.value : FOX;
    form.querySelectorAll('[data-meck-fox]').forEach((el) => {
      if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
        return;
      }
      el.textContent = text;
    });
    const scale = form.querySelector('.meck-type-scale');
    const pct = scale ? Number(scale.value) || 100 : 100;
    if (scale) {
      scale.setAttribute('aria-valuenow', String(pct));
    }
    form.querySelectorAll('.meck-type-specimen').forEach((el) => {
      el.style.zoom = String(pct / 100);
    });
    const viewport =
      (form.querySelector('[name="viewport"]:checked') || {}).value || 'desktop';
    form.setAttribute('data-meck-preview', viewport);
    form.querySelectorAll('.meck-type-card--style').forEach((card) => applyCard(card, form));
    const frame = form.querySelector('.meck-type-full__frame');
    if (frame && frame.contentDocument && frame.contentDocument.documentElement) {
      frame.contentDocument.documentElement.style.fontSize = viewport === 'mobile' ? '87.5%' : '100%';
    }
  }

  Drupal.behaviors.meckTypographyAdmin = {
    attach(context) {
      once('meck-type-admin', '[data-meck-type-admin]', context).forEach((form) => {
        applyAll(form);
        form.addEventListener('input', () => applyAll(form));
        form.addEventListener('change', () => applyAll(form));
      });
    },
  };
})(Drupal, once);
