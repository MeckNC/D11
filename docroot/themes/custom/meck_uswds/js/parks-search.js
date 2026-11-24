(function (Drupal, once, $) {
  'use strict';

  // Handle keyword search clear button visibility and functionality
  Drupal.behaviors.parksSearchClearButton = {
    attach(context) {
      once('search-clear-btn', 'input.search__keyword-input', context).forEach(
        function (input) {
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
  // Custom "Search" anchor click -> redirect to the results page.
  Drupal.behaviors.parksSearchRedirect = {
    attach(context) {
      once(  'parks-search-submit', '.parks-search-submit', context).forEach(
        function (anchor) {
        anchor.addEventListener('click', handleParksSearchSubmit);
      });
    }
  };

  // Enter key in any field of the filters form behaves like the anchor click
  Drupal.behaviors.parksSearchEnterKey = {
    attach(context) {
      once('parks-search-enter', '.parks-search form', context).forEach(
        function (form) {
          const wrapper = form.closest('.parks-search');
          const anchor = wrapper ? wrapper.querySelector('.parks-search-submit') : null;

          if (!anchor) return;

          form.addEventListener('submit', function (e) {
            e.preventDefault();
            redirectToParksResults(anchor);
          });
        }
      );
    }
  };


  // ---------------------------------------------------------------------------
  // Select2 scoping:
  //  - adds "parks-search-select2-dropdown" to the open dropdown so it can be
  //    styled without affecting other Select2 instances;
  //  - lets Space/Enter toggle the highlighted option;
  //  - fills in missing ARIA attributes on the options.
  // ---------------------------------------------------------------------------

  Drupal.behaviors.parksSearchSelect2Scoping = {
    attach(context) {
      if (typeof $ !== 'function') return;

      once('parks-search-select2', '.parks-search form select', context).forEach(
        function (select) {
          const $select = $(select);

          let dropdown = null;
          let isOpen = false;

          const handleDropdownKeydown = function (event) {
            if (!dropdown || (event.key !== ' ' &&  event.key !== 'Spacebar' && event.key !== 'Enter')) {
              return;
            }

            const option = dropdown.querySelector(
              '.select2-results__option--highlighted[role="option"]',
            );

            if (!option || option.getAttribute('aria-disabled') === 'true') {
              return;
            }

            event.preventDefault();
            event.stopPropagation();

            option.dispatchEvent(
              new MouseEvent('mouseup', {
                bubbles: true,
                cancelable: true,
                view: window,
              }),
            );
          };

          $select.on('select2:open', function () {
            isOpen = true;

            setTimeout(function () {
              if (!isOpen) return;

              document.querySelectorAll('.select2-container--open').forEach(function (openContainer) {
                  const hasParksResults = openContainer.querySelector(
                    '[id*="field-region"], [id*="field-amenities"]',
                  );
                  if (hasParksResults) {
                    openContainer.classList.add('parks-search-select2-dropdown');
                  }
                });

              const selection = select.nextElementSibling?.querySelector('.select2-selection');
              const resultsId = selection?.getAttribute('aria-controls');
              const results = resultsId ? document.getElementById(resultsId) : null;
              dropdown = results?.closest('.select2-dropdown') || null;

              if (dropdown) {
                // Same function reference + capture flag: adding it twice is a no-op.
                dropdown.addEventListener('keydown', handleDropdownKeydown, true);

                results.querySelectorAll('[role="option"]').forEach(function (option) {
                  if (!option.hasAttribute('aria-selected')) {
                    option.setAttribute('aria-selected', 'false');
                  }
                  if (!option.hasAttribute('aria-label')) {
                    const label = option.textContent.trim();
                    if (label) {
                      option.setAttribute('aria-label', label);
                    }
                  }
                });
              }
            }, 10);
        });

          $select.on('select2:close', function () {
            isOpen = false;
            if (dropdown) {
              dropdown.removeEventListener('keydown', handleDropdownKeydown, true);
              dropdown = null;
            }
            setTimeout(function () {
              document
                .querySelectorAll('.parks-search-select2-dropdown')
                .forEach(function (openContainer) {
                  openContainer.classList.remove('parks-search-select2-dropdown');
                });
            }, 10);
          });

        });
        }
  };

  // Handle parks search custom submit anchor click.
  function handleParksSearchSubmit(e) {
    e.preventDefault();
    e.stopPropagation();
    redirectToParksResults(e.currentTarget);
  }

  // Reads current form state and redirects to the anchor's href with facet
  // exposed filter query parameters in the keyed format: field_department[TID]=TID
  function redirectToParksResults(anchor) {

    // Resolve the base URL from the anchor's href.
    const baseUrl = anchor.getAttribute('href');

    if(!baseUrl) return;

    // Find the nearest parent wrapper and locate the exposed filter form inside it.
    const wrapper = anchor.closest('.parks-search');
    const form = wrapper ? wrapper.querySelector('form') : null;

    const parts = [];

    if (form) {
      // Fulltext keyword.
      const fulltext = form.querySelector('[name="search_api_fulltext"]');
      if (fulltext && fulltext.value.trim() !== '') {
        parts.push('search_api_fulltext=' + encodeURIComponent(fulltext.value.trim()));
      }

      // Facet exposed filter multi-selects.
      // Build keyed format: field_region[TID]=TID
      ['field_region', 'field_amenities'].forEach(function (filterName) {
        const select = form.querySelector('[name="' + filterName + '[]"]');
        if (!select) return;

        Array.from(select.selectedOptions).forEach(function (option) {
          const tid = option.value.trim();
          if (tid !== '') {
            parts.push(
              encodeURIComponent(filterName + '[' + tid + ']') + '=' + encodeURIComponent(tid)
            );
          }
        });
      });
    }

    const queryString = parts.join('&');
    const separator = baseUrl.indexOf('?') === -1 ? '?' : '&';
    window.location.href = baseUrl + (queryString ? separator + queryString : '');
  }

})(Drupal, once, jQuery);
