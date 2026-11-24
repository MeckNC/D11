/**
 * @file
 * Live category color warnings in the property map block form (1.1.4).
 *
 * Warnings only, never errors: two categories with the same color, or a
 * marker color under 3:1 against white (#ffffff, the ring around every
 * marker and the card background), or a white number under 4.5:1. The
 * server shows the same warnings when the form opens and after saving.
 */
((Drupal, once) => {
  const lum = (hex) => {
    const v = hex.replace('#', '').match(/../g).map((x) => {
      const c = parseInt(x, 16) / 255;
      return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
  };
  const ratio = (a, b) => {
    const [x, y] = [lum(a), lum(b)].sort((m, n) => n - m);
    return (x + 0.05) / (y + 0.05);
  };
  const fixed = (r) => (Math.floor(r * 100) / 100).toFixed(2);

  const check = (box) => {
    const byHex = {};
    const out = [];
    box.querySelectorAll('.pm-category-color').forEach((group) => {
      const label = group.dataset.pmLabel || '';
      const picked = group.querySelector('input[type=radio]:checked');
      let hex = picked && picked.value ? picked.dataset.hex || '' : group.dataset.pmLegacy || '';
      hex = hex.toLowerCase();
      if (!/^#[0-9a-f]{6}$/.test(hex)) {
        return;
      }
      (byHex[hex] = byHex[hex] || []).push(label);
      const r = ratio(hex, '#ffffff');
      if (r < 3) {
        out.push(Drupal.t('Category "@label": the marker color @hex is only @ratio:1 against white (@bg), the outline ring around every marker and the card background. Map markers need at least 3:1 (WCAG 2.2 non-text contrast); pick a darker color.', { '@label': label, '@hex': hex, '@ratio': fixed(r), '@bg': '#ffffff' }));
      }
      else if (r < 4.5) {
        out.push(Drupal.t('Category "@label": the white number on the @hex marker is only @ratio:1 (text needs 4.5:1); pick a darker color.', { '@label': label, '@hex': hex, '@ratio': fixed(r) }));
      }
    });
    Object.keys(byHex).forEach((hex) => {
      if (byHex[hex].length > 1) {
        out.push(Drupal.t('Categories @list share the same color (@hex). Visitors can still tell them apart by the number, but pick a different color for each.', { '@list': `"${byHex[hex].join('", "')}"`, '@hex': hex }));
      }
    });
    let list = box.querySelector('.pm-color-warnings');
    if (!out.length) {
      if (list) {
        list.hidden = true;
        list.replaceChildren();
      }
      return;
    }
    if (!list) {
      list = document.createElement('div');
      list.className = 'messages messages--warning pm-color-warnings';
      list.setAttribute('role', 'status');
      const first = box.querySelector('.pm-category-color');
      first.parentNode.insertBefore(list, first);
    }
    list.hidden = false;
    const title = document.createElement('h3');
    title.textContent = Drupal.t('Check the category colors');
    const ul = document.createElement('ul');
    out.forEach((text) => {
      const li = document.createElement('li');
      // Drupal.t() has already escaped every @placeholder.
      li.innerHTML = text;
      ul.append(li);
    });
    list.replaceChildren(title, ul);
  };

  Drupal.behaviors.propertyMapCategoryColors = {
    attach(context) {
      once('pm-category-colors', '.pm-category-colors', context).forEach((box) => {
        box.addEventListener('change', (event) => {
          if (event.target.matches('.pm-category-color input[type=radio]')) {
            check(box);
          }
        });
      });
    },
  };
})(Drupal, once);
