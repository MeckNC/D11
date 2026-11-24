/**
 * @file
 * DAM image browser (meck_dam_image_modal_browser) pop-up: selectable cards.
 *
 * Runs only inside the Entity Browser form of that browser; the module's form
 * alter adds the class "meck-dam-browser" and data-meck-dam-cardinality.
 * Shared by image_long_description, interactive_timeline,
 * rammer_jammer_panorammer and responsive_photo_gallery: only the first
 * module's form alter attaches it,
 * and the once() ids are the same in every copy, so it never runs twice.
 *
 * - Each result is a card; clicking anywhere on it toggles its real checkbox,
 *   which stays in the DOM and in the tab order (Space toggles, Enter too).
 * - Cardinality 1 (Image with long description, panorama): checking one card
 *   unchecks the others. Unlimited (gallery): multi-select. When the view
 *   has "Use field cardinality" on, cardinality 1 renders radios; the browser
 *   unchecks those without a change event, so the selected classes are
 *   always re-synced from every input's state (syncAll).
 * - On first load, checkboxes the server did not check (browser form-state
 *   restore / autofill) are unchecked.
 */
(function (Drupal, once) {
  'use strict';

  var SELECT = 'input[name^="entity_browser_select"]:is([type="checkbox"], [type="radio"])';

  // Cardinality, first source that gives a number wins:
  // 1. data-meck-dam-cardinality (form alter: query parameter, then the
  //    Entity Browser widget context in form state / selection storage);
  // 2. the views select field's entity_browser_select_form_metadata field;
  // 3. meck_dam_cardinality in the iframe URL (added by the picker);
  // 4. radios: the view renders radios only for cardinality 1.
  // The result is written to data-meck-dam-cardinality-resolved (and its
  // source to data-meck-dam-cardinality-source) for testers.
  function resolveCardinality(form) {
    var sources = [
      ['form', function () { return form.getAttribute('data-meck-dam-cardinality'); }],
      ['metadata', function () {
        var meta = form.querySelector('input[name="entity_browser_select_form_metadata[cardinality]"]');
        return meta ? meta.value : null;
      }],
      ['query', function () {
        var match = /[?&]meck_dam_cardinality=(-?\d+)/.exec(window.location.search);
        return match ? match[1] : null;
      }],
      ['radios', function () {
        return form.querySelector('input[type="radio"][name^="entity_browser_select"]') ? '1' : null;
      }]
    ];
    var resolved = -1;
    var source = 'default';
    for (var i = 0; i < sources.length; i++) {
      var value = parseInt(sources[i][1](), 10);
      if (!isNaN(value) && value !== 0) {
        resolved = value;
        source = sources[i][0];
        break;
      }
    }
    form.setAttribute('data-meck-dam-cardinality-resolved', String(resolved));
    form.setAttribute('data-meck-dam-cardinality-source', source);
    return resolved;
  }

  function isSingle(form) {
    return resolveCardinality(form) === 1;
  }

  // The largest ancestor of the checkbox that holds no other checkbox: the
  // view row, whatever the view style or theme markup.
  function findCard(input, form) {
    var el = input;
    while (el.parentElement && el.parentElement !== form &&
      el.parentElement.querySelectorAll(SELECT).length === 1) {
      el = el.parentElement;
    }
    return el === input ? input.parentElement : el;
  }

  // Selected classes always follow the inputs' real state. Radios that the
  // browser unchecks fire no change event, so every card is re-synced.
  function syncAll(form) {
    form.querySelectorAll(SELECT).forEach(function (input) {
      var card = input.closest('.meck-dam-browser__card');
      if (card) {
        card.classList.toggle('is-selected', input.checked);
      }
    });
  }

  // Single select: keep only the given input checked.
  function enforceSingle(form, input) {
    if (input.checked && isSingle(form)) {
      form.querySelectorAll(SELECT).forEach(function (other) {
        if (other !== input && other.checked) {
          other.checked = false;
        }
      });
    }
    syncAll(form);
  }

  // A checkbox checked on first load is genuine only if the server rendered
  // it checked (defaultChecked) while redisplaying the form after an error.
  function clearStalePrechecks(form) {
    var hasError = !!form.ownerDocument.querySelector('.messages--error, [data-drupal-messages] [role="alert"], .form-item--error-message, .error.form-checkbox');
    form.querySelectorAll(SELECT).forEach(function (input) {
      if (input.checked && !(input.defaultChecked && hasError)) {
        input.checked = false;
      }
    });
    syncAll(form);
  }

  function tagChrome(form) {
    var submit = form.querySelector('.is-entity-browser-submit, [data-drupal-selector="edit-submit"]');
    if (submit) {
      submit.classList.add('meck-dam-browser__submit');
      var bar = submit.closest('.form-actions, [data-drupal-selector="edit-actions"]') || submit.parentElement;
      if (bar && bar !== form) {
        bar.classList.add('meck-dam-browser__actions');
      }
    }
    var apply = form.querySelector('.views-exposed-form [type="submit"], [data-drupal-selector^="edit-submit-"]:not(.is-entity-browser-submit)');
    if (apply) {
      apply.classList.add('meck-dam-browser__apply');
      var filters = apply.closest('.views-exposed-form');
      if (!filters) {
        // A nested <form> tag is dropped by the HTML parser, so walk up to
        // the element that also holds the filter fields.
        filters = apply.parentElement;
        while (filters && filters !== form && filters.parentElement !== form &&
          filters.querySelectorAll('input:not([type="submit"]):not([type="hidden"]), select').length === 0) {
          filters = filters.parentElement;
        }
        var actions = apply.closest('.form-actions');
        if (actions && filters && actions.contains(filters)) {
          filters = actions.parentElement;
        }
      }
      if (filters && filters !== form && !filters.querySelector(SELECT)) {
        filters.classList.add('meck-dam-browser__filters');
      }
    }
    form.querySelectorAll('.view-header, .views-header, div, p, span').forEach(function (el) {
      if (el.children.length === 0 && /^\s*Displaying\s+\d/.test(el.textContent)) {
        el.classList.add('meck-dam-browser__count');
      }
    });
    form.querySelectorAll('.view-header').forEach(function (el) {
      el.classList.add('meck-dam-browser__count');
    });
  }

  function buildCards(form) {
    var inputs = once('meck-dam-browser-card', SELECT, form);
    if (!inputs.length) {
      return;
    }
    var parents = new Set();
    inputs.forEach(function (input) {
      if (!form.contains(input)) {
        return;
      }
      var card = findCard(input, form);
      card.classList.add('meck-dam-browser__card');
      // Views AJAX (pager, Apply) renders the checkbox without an id and its
      // visually hidden label without "for", so it would have no name (axe
      // label). Tie them together again.
      if (!input.labels || !input.labels.length) {
        var orphan = (input.closest('.js-form-item, .form-item') || card).querySelector('label:not([for])');
        if (orphan) {
          if (!input.id) {
            input.id = 'meck-dam-select-' + String(input.value || '').replace(/[^A-Za-z0-9_-]/g, '-');
          }
          orphan.htmlFor = input.id;
        }
      }
      parents.add(card.parentElement);
      var item = input.closest('.js-form-item, .form-item, .form-type-checkbox, .form-type-radio');
      (item && card.contains(item) && item !== card ? item : input).classList.add('meck-dam-browser__check');
      input.classList.add('meck-dam-browser__input');
      card.querySelectorAll('a[href]').forEach(function (link) {
        // The card is the control; links inside it would be extra tab stops.
        link.setAttribute('tabindex', '-1');
      });
      card.querySelectorAll('img').forEach(function (img) {
        img.classList.add('meck-dam-browser__img');
        img.setAttribute('draggable', 'false');
      });
      card.addEventListener('click', function (event) {
        if (event.target === input || event.target.closest('label') && event.target.closest('label').htmlFor === input.id) {
          return;
        }
        event.preventDefault();
        var checked = input.type === 'radio' ? true : !input.checked;
        if (input.checked !== checked) {
          input.checked = checked;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        // Also here, in case the change listener is missing or replaced.
        enforceSingle(form, input);
        input.focus({ preventScroll: true });
      });
      input.addEventListener('change', function () {
        enforceSingle(form, input);
      });
      input.addEventListener('keydown', function (event) {
        // Enter would submit the form; make it toggle like Space.
        if (event.key === 'Enter') {
          event.preventDefault();
          input.click();
        }
      });
    });
    syncAll(form);
    // One grid for all cards: grid views wrap each row in its own element.
    var list = Array.from(parents);
    var grid = list[0];
    if (list.length > 1) {
      var shared = list[0].parentElement;
      if (list.every(function (p) { return p.parentElement === shared; })) {
        list.forEach(function (p) { p.classList.add('meck-dam-browser__contents'); });
        grid = shared;
      }
    }
    if (grid && grid !== form) {
      grid.classList.add('meck-dam-browser__grid');
    }
  }

  // Entity Browser's tab bar (Drupal.theme.entityTabs) renders
  // <ul role="navigation" aria-label="Tabs"> inside <nav class="eb-tabs">:
  // a list may not take that role (axe aria-allowed-role, listitem). The
  // <nav> is already the landmark, so the role moves off the list and the
  // label onto the nav. The tab bar is built by another behavior, so this
  // runs now and once more after the current attach pass.
  function fixTabs(form) {
    var doc = form.ownerDocument;
    doc.querySelectorAll('nav.eb-tabs').forEach(function (nav) {
      var list = nav.querySelector('ul[role="navigation"]');
      if (!list) {
        return;
      }
      list.removeAttribute('role');
      if (!nav.hasAttribute('aria-label')) {
        nav.setAttribute('aria-label', list.getAttribute('aria-label') || Drupal.t('Tabs'));
      }
      list.removeAttribute('aria-label');
      list.querySelectorAll('li[tabindex="-1"]').forEach(function (li) {
        li.removeAttribute('tabindex');
      });
    });
  }

  // Core pagers carry a visually hidden <h4 id="pagination-heading…">. In
  // the pop-up it follows the visually hidden <h2> of status messages (for
  // example a refused pick), which skips levels (axe heading-order). The
  // pop-up has no other headings, so the pager heading becomes an <h2>.
  // Runs on every attach: the pager is re-rendered by views AJAX paging.
  function relevelPagerHeadings(doc) {
    if (!doc.querySelector('form.meck-dam-browser')) {
      return;
    }
    doc.querySelectorAll('nav h4[id^="pagination-heading"]').forEach(function (h4) {
      var h2 = doc.createElement('h2');
      Array.prototype.forEach.call(h4.attributes, function (a) {
        h2.setAttribute(a.name, a.value);
      });
      while (h4.firstChild) {
        h2.appendChild(h4.firstChild);
      }
      h4.replaceWith(h2);
    });
  }

  Drupal.behaviors.meckDamBrowser = {
    attach: function (context) {
      var root = context.querySelectorAll ? context : document;
      relevelPagerHeadings(document);
      once('meck-dam-browser', 'form.meck-dam-browser', root).forEach(function (form) {
        form.classList.add('meck-dam-browser--js');
        resolveCardinality(form);
        // Any other change in the form (e.g. a theme's custom control).
        form.addEventListener('change', function (event) {
          if (event.target.matches && event.target.matches(SELECT)) {
            enforceSingle(form, event.target);
          }
        });
        clearStalePrechecks(form);
        // Back/forward cache restores old checkbox state without a reload.
        window.addEventListener('pageshow', function (event) {
          if (event.persisted) {
            clearStalePrechecks(form);
          }
        });
      });
      // Views AJAX (Apply, pager) replaces the results inside the form.
      document.querySelectorAll('form.meck-dam-browser').forEach(function (form) {
        buildCards(form);
        tagChrome(form);
        fixTabs(form);
        Promise.resolve().then(function () { fixTabs(form); });
      });
    }
  };
})(Drupal, once);
