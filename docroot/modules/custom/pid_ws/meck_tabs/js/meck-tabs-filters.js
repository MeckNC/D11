/**
 * @file
 * Meck Tabbed block form (1.7.0): the filters of a tab's own News or Events.
 *
 * - Long lists get a "Find" box; what is ticked shows above the list as
 *   buttons that untick it, with Clear.
 * - A plain sentence says what the tab will list. It follows the listings'
 *   own rule: categories and departments add up; facilities, age groups and
 *   program types narrow.
 * - "Use filtered News instead" swaps a shared listing for the tab's own.
 * - Empty content rows stay out of the way: one free row shows at a time.
 *
 * Only the form changes; nothing is saved until the block is saved. Without
 * JavaScript every field shows and works.
 */
((Drupal, once) => {
  'use strict';

  const FIND_FROM = 10;

  const listingType = (tab) => {
    const radio = tab.querySelector('[data-meck-tabs-listing] input[type="radio"][name$="[listing][type]"]:checked');
    return radio ? radio.value : '';
  };
  const isListing = (type) => type === 'news' || type === 'events';
  const boxes = (list) => Array.from(list.querySelectorAll('input[type="checkbox"]'));
  const nameOf = (box) => (box.labels[0] ? box.labels[0].textContent : box.value).replace(/^[\s—-]+/, '').trim();
  const change = (el) => el.dispatchEvent(new Event('change', { bubbles: true }));

  /**
   * Puts plain-text values in a translated string.
   *
   * Drupal.t() escapes its values for HTML; everything here is set as text,
   * so "Parks & Recreation" must stay as it is.
   */
  const fill = (text, values) => text.replace(/@[a-z]+/g, (key) => (key in values ? values[key] : key));

  function make(tag, className, text) {
    const el = document.createElement(tag);
    el.className = className;
    if (text) {
      el.textContent = text;
    }
    if (tag === 'button') {
      el.type = 'button';
    }
    return el;
  }

  /**
   * "A", "A or B", "A, B or C".
   */
  function anyOf(names) {
    if (names.length < 2) {
      return names.join('');
    }
    return fill(Drupal.t('@list or @last'), {
      '@list': names.slice(0, -1).join(', '),
      '@last': names[names.length - 1],
    });
  }

  function enhanceTerms(fieldset) {
    // Gin's Layout Builder forms prefix the class.
    const list = fieldset.querySelector('.form-checkboxes, .glb-form-checkboxes');
    const all = list ? boxes(list) : [];
    if (!all.length) {
      return;
    }
    const legend = fieldset.querySelector('legend');
    const title = legend ? legend.textContent.trim() : '';
    const tools = make('div', 'meck-tabs-form__tools');
    const picked = make('div', 'meck-tabs-form__picked');
    let find = null;

    if (all.length > FIND_FROM) {
      const wrap = make('div', 'meck-tabs-form__find');
      const label = make('label', 'form-item__label', fill(Drupal.t('Find in @list'), { '@list': title }));
      find = make('input', 'form-text form-element form-element--type-text');
      find.type = 'search';
      find.autocomplete = 'off';
      find.id = `${list.id || `meck-tabs-terms-${Math.random().toString(36).slice(2)}`}-find`;
      label.htmlFor = find.id;
      const found = make('p', 'meck-tabs-form__found');
      found.setAttribute('role', 'status');
      wrap.append(label, find, found);
      tools.append(wrap);
      find.addEventListener('input', () => {
        const words = find.value.toLowerCase().split(/\s+/).filter(Boolean);
        let n = 0;
        all.forEach((box) => {
          const text = nameOf(box).toLowerCase();
          const hit = words.every((w) => text.includes(w));
          const item = box.closest('.js-form-item, .form-item') || box.parentElement;
          item.classList.toggle('meck-tabs-form__term--out', !hit);
          n += hit ? 1 : 0;
        });
        list.scrollTop = 0;
        found.textContent = words.length ? fill(Drupal.t('@n of @total shown'), { '@n': n, '@total': all.length }) : '';
      });
      find.addEventListener('keydown', (e) => {
        // Enter must not save the block.
        if (e.key === 'Enter') {
          e.preventDefault();
        }
      });
    }
    tools.append(picked);
    list.before(tools);

    const draw = () => {
      const on = all.filter((box) => box.checked);
      picked.replaceChildren();
      picked.hidden = !on.length;
      if (!on.length) {
        return;
      }
      picked.append(make('span', 'meck-tabs-form__count', Drupal.formatPlural(on.length, '1 ticked', '@count ticked')));
      on.forEach((box, index) => {
        const chip = make('button', 'meck-tabs-form__chip', nameOf(box));
        chip.setAttribute('aria-label', fill(Drupal.t('Untick @name'), { '@name': nameOf(box) }));
        const x = make('span', 'meck-tabs-form__x', '×');
        x.setAttribute('aria-hidden', 'true');
        chip.append(x);
        chip.addEventListener('click', () => {
          box.checked = false;
          change(box);
          const chips = picked.querySelectorAll('.meck-tabs-form__chip');
          (chips[Math.min(index, chips.length - 1)] || find || all[0]).focus();
        });
        picked.append(chip);
      });
      if (on.length > 1) {
        const clear = make('button', 'meck-tabs-form__clear', Drupal.t('Clear all'));
        clear.setAttribute('aria-label', fill(Drupal.t('Clear all: @list'), { '@list': title }));
        clear.addEventListener('click', () => {
          on.forEach((box) => {
            box.checked = false;
          });
          change(on[0]);
          (find || all[0]).focus();
        });
        picked.append(clear);
      }
    };
    list.addEventListener('change', draw);
    draw();
  }

  function summarize(tab) {
    const out = tab.querySelector('[data-meck-tabs-summary]');
    const type = listingType(tab);
    if (!out || !isListing(type)) {
      return;
    }
    const ticked = (selector) => {
      const list = tab.querySelector(selector);
      return list ? boxes(list).filter((b) => b.checked).map(nameOf) : [];
    };
    const what = type === 'news' ? Drupal.t('news') : Drupal.t('events');
    const categories = ticked(`fieldset[data-meck-tabs-terms="categories"][id*="${type}-categories"]`);
    const departments = ticked('fieldset[data-meck-tabs-terms="departments"]');
    const site = out.dataset.siteDepartment || '';
    let text;
    if (categories.length && departments.length) {
      text = fill(Drupal.t('This tab will show @what in @categories, plus @what for @departments.'), { '@what': what, '@categories': anyOf(categories), '@departments': anyOf(departments) });
    }
    else if (categories.length && site) {
      text = fill(Drupal.t("This tab will show @what in @categories, plus @what for this site's department (@site)."), { '@what': what, '@categories': anyOf(categories), '@site': site });
    }
    else if (categories.length) {
      text = fill(Drupal.t('This tab will show @what in @categories.'), { '@what': what, '@categories': anyOf(categories) });
    }
    else if (departments.length) {
      text = fill(Drupal.t('This tab will show @what for @departments.'), { '@what': what, '@departments': anyOf(departments) });
    }
    else if (site) {
      text = fill(Drupal.t("This tab will show @what for this site's department (@site)."), { '@what': what, '@site': site });
    }
    else {
      text = fill(Drupal.t('This tab will show all @what. Tick a category or department to filter.'), { '@what': what });
    }
    const only = [];
    const facilities = tab.querySelector('[data-meck-tabs-facilities]');
    if (facilities && facilities.value.trim()) {
      only.push(Drupal.t('at the facilities you picked'));
    }
    if (type === 'events') {
      const ages = ticked('fieldset[data-meck-tabs-terms="age_groups"]');
      const programs = ticked('fieldset[data-meck-tabs-terms="program_types"]');
      if (ages.length) {
        only.push(fill(Drupal.t('for @ages'), { '@ages': anyOf(ages) }));
      }
      if (programs.length) {
        only.push(fill(Drupal.t('of type @programs'), { '@programs': anyOf(programs) }));
      }
    }
    if (only.length) {
      text += ` ${fill(Drupal.t('Only @what @limits.'), { '@what': what, '@limits': only.join(', ') })}`;
    }
    out.textContent = text;
    out.hidden = false;
  }

  /**
   * Shows the filled content rows and one free row.
   */
  function showRows(tab) {
    let free = false;
    tab.querySelectorAll('[data-meck-tabs-row]').forEach((row) => {
      const select = row.querySelector('select');
      const filled = !!(select && select.value);
      row.classList.toggle('meck-tabs-form__row--spare', !filled && free);
      free = free || !filled;
    });
  }

  /**
   * Offers the switch unless it would replace the tab's other listing.
   */
  function showSwitches(tab) {
    const type = listingType(tab);
    tab.querySelectorAll('[data-meck-tabs-switch]').forEach((button) => {
      button.hidden = isListing(type) && type !== button.dataset.meckTabsSwitch;
    });
  }

  function refresh(tab) {
    summarize(tab);
    showRows(tab);
    showSwitches(tab);
  }

  let refocus = null;
  function toChoice() {
    const radio = refocus;
    if (radio && radio.isConnected) {
      window.setTimeout(() => {
        radio.focus({ preventScroll: true });
        radio.closest('[data-meck-tabs-listing]').scrollIntoView({ block: 'start' });
      }, 0);
    }
  }

  function useOwnListing(tab, button) {
    const type = button.dataset.meckTabsSwitch;
    const radio = tab.querySelector(`[data-meck-tabs-listing] input[type="radio"][value="${type}"]`);
    const row = button.closest('[data-meck-tabs-row]');
    const select = row && row.querySelector('select');
    if (!radio || !select) {
      return;
    }
    radio.checked = true;
    change(radio);
    select.value = '';
    change(select);
    // The content picker's own AJAX puts focus back on the picker when it is
    // done; move on to the choice after that.
    refocus = radio;
    toChoice();
    Drupal.announce(type === 'news'
      ? Drupal.t('This tab now has its own News listing. Pick filters next. Nothing is saved until you save this block.')
      : Drupal.t('This tab now has its own Events listing. Pick filters next. Nothing is saved until you save this block.'));
  }

  Drupal.behaviors.meckTabsFilters = {
    attach(context) {
      once('meck-tabs-terms', 'fieldset[data-meck-tabs-terms]', context).forEach(enhanceTerms);
      once('meck-tabs-filters', '.meck-tabs-form__tab', context).forEach((tab) => {
        tab.addEventListener('change', () => refresh(tab));
        tab.addEventListener('input', (e) => {
          if (e.target.matches('[data-meck-tabs-facilities]')) {
            summarize(tab);
          }
        });
        tab.addEventListener('click', (e) => {
          const button = e.target.closest('[data-meck-tabs-switch]');
          if (button) {
            useOwnListing(tab, button);
          }
        });
      });
      if (refocus) {
        toChoice();
        window.setTimeout(() => {
          toChoice();
          refocus = null;
        }, 100);
      }
      // Also after AJAX replaces a tab's rows or their controls.
      const root = context.closest ? context.closest('.meck-tabs-form__tab') : null;
      (root ? [root] : context.querySelectorAll('.meck-tabs-form__tab')).forEach(refresh);
    },
  };
})(Drupal, once);
