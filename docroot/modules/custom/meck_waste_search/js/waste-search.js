/**
 * @file
 * CheckMeck Waste Search.
 *
 * Same matching as the old wipeoutwaste.mecknc.gov widget (at least three
 * letters; common words ignored; up to two characters between the typed
 * letters), shown as a list of item buttons with the count announced. An
 * item shows how to recycle or dispose of it, and its note.
 */
(function (Drupal, drupalSettings, once) {
  'use strict';

  const MAX = 25;

  const search = (query, items, excluded) => {
    if (query.trim().length < 3) {
      return null;
    }
    const words = excluded.length ? new RegExp('\\b(' + excluded.join('|') + ')\\b', 'gi') : null;
    const cleaned = (words ? query.replace(words, '') : query).replace(/\s+/g, '');
    if (cleaned.length < 3) {
      return null;
    }
    // "battery" finds "Batteries": with no match, drop letters from the end
    // (down to four) and try again.
    for (let end = cleaned.length; end >= Math.min(4, cleaned.length); end -= 1) {
      const escaped = [...cleaned.slice(0, end)].map((ch) => ch.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
      const pattern = new RegExp(escaped.join('.{0,2}'), 'i');
      const name = items.filter((item) => pattern.test(item.name));
      const notes = items.filter((item) => !pattern.test(item.name) && pattern.test(item.notes || ''));
      if (name.length || notes.length) {
        return name.concat(notes);
      }
    }
    return [];
  };

  Drupal.behaviors.meckWasteSearch = {
    attach(context) {
      const settings = drupalSettings.meckWasteSearch || {};
      const items = settings.items || [];
      const excluded = settings.excluded || [];
      once('meck-waste-search', '[data-meck-waste-search]', context).forEach((root) => {
        const form = root.querySelector('form');
        const input = root.querySelector('.meck-waste-search__input');
        const status = root.querySelector('.meck-waste-search__status');
        const list = root.querySelector('.meck-waste-search__results');
        const detail = root.querySelector('.meck-waste-search__detail');
        const level = Math.min(6, parseInt(root.dataset.headingLevel || '3', 10));
        let timer = null;

        const show = (item) => {
          detail.innerHTML = '';
          const h = document.createElement('h' + level);
          h.className = 'meck-waste-search__item';
          h.textContent = item.name;
          detail.appendChild(h);
          const ul = document.createElement('ul');
          item.options.forEach((option) => {
            const li = document.createElement('li');
            li.innerHTML = option;
            ul.appendChild(li);
          });
          detail.appendChild(ul);
          if (item.notes) {
            const p = document.createElement('p');
            p.className = 'meck-waste-search__note';
            p.textContent = Drupal.t('Note: @note', { '@note': item.notes });
            detail.appendChild(p);
          }
          detail.hidden = false;
          detail.focus();
        };

        const render = (announce) => {
          const found = search(input.value, items, excluded);
          list.innerHTML = '';
          if (found === null) {
            list.hidden = true;
            status.textContent = announce ? Drupal.t('Type at least 3 letters.') : '';
            return found;
          }
          found.slice(0, MAX).forEach((item) => {
            const li = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'meck-waste-search__result';
            button.textContent = item.name;
            button.addEventListener('click', () => show(item));
            li.appendChild(button);
            list.appendChild(li);
          });
          list.hidden = found.length === 0;
          status.textContent = found.length === 0
            ? Drupal.t('No items match “@q”. Try another word, or call 311.', { '@q': input.value.trim() })
            : Drupal.formatPlural(found.length, '1 item found. Choose it to see what to do.', '@count items found. Choose one to see what to do.');
          return found;
        };

        input.addEventListener('input', () => {
          clearTimeout(timer);
          detail.hidden = true;
          timer = setTimeout(() => render(false), 300);
        });
        form.addEventListener('submit', (event) => {
          event.preventDefault();
          clearTimeout(timer);
          const found = render(true);
          if (found && found.length === 1) {
            show(found[0]);
          }
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
