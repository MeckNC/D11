/**
 * @file
 * Color form: keeps the hex field and the native color input in step, and
 * updates the live "Aa" contrast check and the shade chips as you type.
 */
((Drupal, once) => {
  'use strict';

  function normalize(value) {
    let v = String(value || '').trim().replace(/^#/, '').toUpperCase();
    if (/^[0-9A-F]{3}$/.test(v)) {
      v = v.split('').map((c) => c + c).join('');
    }
    return /^[0-9A-F]{6}$/.test(v) ? `#${v}` : null;
  }

  function luminance(hex) {
    const c = [1, 3, 5].map((i) => parseInt(hex.substr(i, 2), 16) / 255)
      .map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }

  function aa(hex) {
    const l = luminance(hex);
    const white = 1.05 / (l + 0.05);
    const black = (l + 0.05) / 0.05;
    const useWhite = white >= black;
    const ratio = useWhite ? white : black;
    let level = 'Fail';
    if (ratio >= 7) {
      level = 'AAA';
    }
    else if (ratio >= 4.5) {
      level = 'AA';
    }
    else if (ratio >= 3) {
      level = 'AA large';
    }
    return { text: useWhite ? '#FFFFFF' : '#000000', label: `${useWhite ? 'White' : 'Black'} text ${(Math.round(ratio * 10) / 10).toFixed(1)}:1`, level };
  }

  Drupal.behaviors.meckColorsAdmin = {
    attach(context) {
      once('meck-colors-form', 'form.meck-colors-color-form', context).forEach((form) => {
        const text = form.querySelector('.meck-colors-hex__text');
        const native = form.querySelector('.meck-colors-hex__native');
        const box = form.querySelector('[data-meck-colors-aa]');
        const show = (hex) => {
          if (!box || !hex) {
            return;
          }
          const r = aa(hex);
          const chip = box.querySelector('.mcp__chip');
          chip.style.backgroundColor = hex;
          chip.style.color = r.text;
          box.querySelector('.meck-colors-aa__text').textContent = `${r.label} (${r.level})`;
        };
        if (text) {
          text.addEventListener('input', () => {
            const hex = normalize(text.value);
            if (hex) {
              if (native) {
                native.value = hex.toLowerCase();
              }
              show(hex);
            }
          });
        }
        if (native && text) {
          native.addEventListener('input', () => {
            text.value = native.value.toUpperCase();
            show(normalize(native.value));
          });
        }
        form.querySelectorAll('input.meck-colors-shade').forEach((input) => {
          input.addEventListener('input', () => {
            const hex = normalize(input.value);
            const chip = input.closest('.form-item').querySelector('.mcp__chip');
            if (hex && chip) {
              chip.style.backgroundColor = hex;
            }
          });
        });
        // Solid-only groups (County 2020) have no shades.
        const group = form.querySelector('select[name="group"]');
        const shades = form.querySelector('[data-drupal-selector="edit-shades"]');
        const solid = (form.dataset.solidGroups || '').split(' ').filter(Boolean);
        if (group && shades && !group.disabled) {
          const toggle = () => {
            shades.hidden = solid.includes(group.value);
          };
          group.addEventListener('change', toggle);
          toggle();
        }
      });
    },
  };
})(Drupal, once);
