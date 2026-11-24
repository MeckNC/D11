(function (Drupal, once, $) {
  'use strict';

  // Handle keyword search clear button visibility and functionality
  Drupal.behaviors.servicesSearchClearButton = {
    attach(context) {
      const keywordInputs = once(
        'search-clear-btn',
        'input.search__keyword-input',
        context
      );

      keywordInputs.forEach(function (input) {
        const wrapper = input.closest('.search__input-wrapper');
        const clearBtn = wrapper ? wrapper.querySelector('.search__clear-btn') : null;

        if (!clearBtn) return;
        const toggleClearButton = () => {
          clearBtn.style.display = input.value.trim() !== '' ? 'flex' : 'none';
        };

        // Handle input events
        input.addEventListener('input', toggleClearButton);
        input.addEventListener('change', toggleClearButton);

        // Handle clear button click
        clearBtn.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();

          input.value = '';
          toggleClearButton();
          input.focus();
        });

        // Set initial visibility
        toggleClearButton();
      });
    }
  };

  // Handle details state based on breakpoint.
  // Open by default on desktop.
  // Close by default on mobile.
  const DESKTOP_TABLET_QUERY = '(min-width: 640px)';
  const FORM_SELECTOR =
      'form[id^="views-exposed-form-services-search-services-search-results-block"]';
  const KEYWORD_SELECTOR =
      'details[data-drupal-selector="edit-search-api-fulltext-collapsible"]';

  const setDetailsOpen = (details, open) => {
    details.toggleAttribute('open', open);
    const summary = details.querySelector(':scope > summary');
    if (summary) {
      summary.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
  };
  const applyDetailsState = (form, isDesktop) => {
    if (isDesktop) {
      // Desktop: only the Keyword section is forced open.
      form.querySelectorAll(KEYWORD_SELECTOR).forEach((d) => setDetailsOpen(d, true));
    }
    else {
      // Mobile: every section is closed.
      form.querySelectorAll('details').forEach((d) => setDetailsOpen(d, false));
    }
  };

  let breakpointListenerBound = false;

  Drupal.behaviors.servicesSearchDetails = {
    attach(context) {
      const forms = once('services-search-details', FORM_SELECTOR, context);
      if (!forms.length) {
        return;
      }

      const mq = window.matchMedia(DESKTOP_TABLET_QUERY);

      forms.forEach((form) => {
        // Keyword section cannot be closed on desktop (mouse and keyboard).
        form.querySelectorAll(KEYWORD_SELECTOR).forEach((details) => {
          const summary = details.querySelector(':scope > summary');
          if (!summary) {
            return;
          }
          summary.addEventListener('click', (event) => {
            if (mq.matches) {
              event.preventDefault();
            }
          });
        });
      });

      // Run after ALL behaviors (incl. webform "details save", which restores
      // open/closed state from localStorage) have finished attaching.
      window.setTimeout(() => {
        forms.forEach((form) => applyDetailsState(form, mq.matches));
      }, 0);

      // React only when the breakpoint is crossed (NOT on every resize event).
      if (!breakpointListenerBound) {
        breakpointListenerBound = true;
        const onChange = (e) => {
          document
              .querySelectorAll(FORM_SELECTOR)
              .forEach((form) => applyDetailsState(form, e.matches));
        };
        if (mq.addEventListener) {
          mq.addEventListener('change', onChange);
        }
        else {
          mq.addListener(onChange); // Older Safari.
        }
      }
    },
  };

  Drupal.behaviors.servicesSearchResults = {
    attach(context) {
      const getCurrentParams = () => new URLSearchParams(window.location.search);

      const redirectWithParams = (action, params) => {
        params.delete('page');

        const queryString = params.toString();
        window.location.href = queryString ? `${action}?${queryString}` : action;
      };

      // Handle sort select change
      const sortSelects = once(
        'services-search-results-sort-select',
        '.meckco-services-search-results__sort select[name="sort_bef_combine"]',
        context
      );
      sortSelects.forEach((sortSelect) => {
        sortSelect.addEventListener('change', () => {
          const sortForm = sortSelect.closest('form');
          const action =
            sortForm?.getAttribute('action') ||
            window.location.pathname;

          const params = getCurrentParams();

          if (sortSelect.value) {
            params.set('sort_bef_combine', sortSelect.value);
          }
          else {
            params.delete('sort_bef_combine');
          }

          redirectWithParams(action, params);
        });
      });

      const filterForms = once(
        'services-search-results-filter-form',
        '.meckco-services-search-results__filters form',
        context
      );

      filterForms.forEach((filtersForm) => {

        filtersForm.addEventListener('click', (event) => {
          const btn = event.target.closest('input[type="submit"], button[type="submit"]');
          if (btn) {
            filtersForm._submitter = btn;
          }
        }, true);

        filtersForm.addEventListener('submit', (event) => {
          const submitter = event.submitter || filtersForm._submitter;
          filtersForm._submitter = null;

          if (submitter && submitter.getAttribute('name') === 'reset') {
            return;
          }

          event.preventDefault();

          const action =
            filtersForm.getAttribute('action') ||
            window.location.pathname;

          const params = new URLSearchParams(new FormData(filtersForm));


          const sortSelect = filtersForm
            .closest('.meckco-services-search-results__container')
            ?.querySelector('.meckco-services-search-results__sort select[name="sort_bef_combine"]');

          if (sortSelect && sortSelect.value) {
            params.set('sort_bef_combine', sortSelect.value);
          }

          redirectWithParams(action, params);
        });
      });
    },
  };
})(Drupal, once, jQuery);
