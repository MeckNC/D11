(function (Drupal, once, $) {
  'use strict';

  // Handle keyword search clear button visibility and functionality
  Drupal.behaviors.parksSearchClearButton = {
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

        // Handle clear button keyboard interaction
        clearBtn.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            e.stopPropagation();

            input.value = '';
            toggleClearButton();
            input.focus();
          }
        });

        // Make clear button focusable and accessible
        clearBtn.setAttribute('tabindex', '0');
        clearBtn.setAttribute('role', 'button');
        clearBtn.setAttribute('aria-label', 'Clear search input');
        clearBtn.setAttribute('aria-hidden', 'false');

        // Set initial visibility
        toggleClearButton();
      });
    }
  };

  Drupal.behaviors.parksSearchDetailsState = {
    attach(context) {
      once(
        'js-parks-search-details-state',
        '.js-parks-search-filters-content form',
        context,
      ).forEach((form) => {
        const desktopQuery = window.matchMedia('(min-width: 640px)');
        const allDetails = Array.from(form.querySelectorAll('details'));
        const keywordDetails = form.querySelector(
          'details.js-parks-search-keyword-filter',
        );

        const applyState = () => {
          const open = desktopQuery.matches;
          allDetails.forEach((details) => {
            details.open = open;
          });
        };

        // Initial state + reset whenever the breakpoint is crossed.
        applyState();
        desktopQuery.addEventListener('change', applyState);

        if (keywordDetails) {
          const summary = keywordDetails.querySelector(':scope > summary');

          // Desktop: keyword can never be collapsed.
          summary?.addEventListener('click', (event) => {
            if (desktopQuery.matches) {
              event.preventDefault();
              keywordDetails.open = true;
            }
          });

          keywordDetails.addEventListener('toggle', () => {
            if (desktopQuery.matches && !keywordDetails.open) {
              keywordDetails.open = true;
            }
          });
        }
      });
    },
  };

  // // Handle keyword details element state
  // Drupal.behaviors.parksSearchKeywordDetails = {
  //   attach(context) {
  //     const keywordFilters = once(
  //       'js-parks-search-keyword-filter',
  //       '.js-parks-search-keyword-filter',
  //       context,
  //     );
  //
  //     keywordFilters.forEach((keywordFilter) => {
  //       const keywordDetails = keywordFilter;
  //       const summary = keywordDetails.querySelector(':scope > summary');
  //       const mobileQuery = window.matchMedia('(max-width: 640px)');
  //
  //       // Function to manage keyword details state
  //       const updateKeywordState = () => {
  //         if (!mobileQuery.matches) {
  //           // Desktop: force open and prevent closing
  //           keywordDetails.open = true;
  //         }
  //         // Mobile: allow natural collapsing (do nothing - let it be closed by default)
  //       };
  //
  //       // Set initial state
  //       updateKeywordState();
  //
  //       // Handle summary click - prevent closing on desktop
  //       summary?.addEventListener('click', (event) => {
  //         if (!mobileQuery.matches) {
  //           // On desktop, prevent the default toggle behavior
  //           event.preventDefault();
  //           keywordDetails.open = true;
  //         }
  //         // On mobile, allow default behavior (toggle)
  //       });
  //
  //       // Handle media query changes for responsive behavior
  //       mobileQuery.addEventListener('change', updateKeywordState);
  //
  //       // Listen to the 'toggle' event to enforce state on desktop
  //       keywordDetails.addEventListener('toggle', (event) => {
  //         if (!mobileQuery.matches && !keywordDetails.open) {
  //           // If on desktop and somehow got closed, reopen it
  //           keywordDetails.open = true;
  //         }
  //       });
  //     });
  //   }
  // };
  //
  // // Handle mobile filters accordion toggle button accessibility
  // Drupal.behaviors.parksSearchFiltersAccordion = {
  //   attach(context) {
  //
  //
  //     // Handle mobile filters accordion toggle button accessibility
  //     once(
  //       'js-parks-search-filters-accordion',
  //       '.meckco-filters-accordion__toggle',
  //       context,
  //     ).forEach((toggleBtn) => {
  //       const filtersContent = document.getElementById(
  //         toggleBtn.getAttribute('aria-controls')
  //       );
  //
  //       if (!filtersContent) return;
  //
  //       // Ensure button is focusable via Tab key
  //       if (!toggleBtn.hasAttribute('tabindex')) {
  //         toggleBtn.setAttribute('tabindex', '0');
  //       }
  //
  //       // Set INITIAL aria-expanded state based on 'hidden' attribute
  //       const isHidden = filtersContent.hasAttribute('hidden');
  //       toggleBtn.setAttribute('aria-expanded', !isHidden);
  //
  //       // Handle keyboard interactions (Enter and Space keys)
  //       toggleBtn.addEventListener('keydown', (event) => {
  //         if (event.key === 'Enter' || event.key === ' ') {
  //           event.preventDefault();
  //           toggleBtn.click();
  //         }
  //       });
  //
  //       // Update aria-expanded when button is clicked
  //       toggleBtn.addEventListener('click', (event) => {
  //         const isExpanded = toggleBtn.getAttribute('aria-expanded') === 'true';
  //         toggleBtn.setAttribute('aria-expanded', !isExpanded);
  //         filtersContent.hidden = isExpanded;
  //
  //         // Add/remove body class for filters-open state
  //         if (!isExpanded) {
  //           document.body.classList.add('filters-open');
  //         } else {
  //           document.body.classList.remove('filters-open');
  //         }
  //       });
  //     });
  //     }
  //   };

  // Handle main parks search results
  Drupal.behaviors.parksSearchResults = {
    attach(context) {
      // once(
      //   'js-parks-search-mobile-filters-open',
      //   '.js-parks-search-filters-content',
      //   context,
      // ).forEach((filtersContent) => {
      //   const content = filtersContent;
      //   const filtersSidebar = content.closest(
      //     '.js-parks-search-filters-sidebar',
      //   );
      //   const toggle = filtersSidebar?.querySelector(
      //     '.meckco-filters-accordion__toggle',
      //   );
      //   if (
      //     window.matchMedia('(max-width: 640px)').matches &&
      //     toggle?.getAttribute('aria-controls') === content.id
      //   ) {
      //     content.hidden = false;
      //     toggle.setAttribute('aria-expanded', 'true');
      //     document.body.classList.add('filters-open');
      //   }
      // });

      const headerContainers = once(
        'js-parks-search-header-container',
        '.js-parks-search-header-container',
        context
      );

      headerContainers.forEach((headerContainer) => {
        const view = headerContainer
          .closest('.js-parks-search-header')
          ?.parentElement;
        const filtersSidebar = view?.querySelector(
          '.js-parks-search-filters-sidebar'
        );

        if (!filtersSidebar || !headerContainer.parentNode) {
          return;
        }

        const originalPosition = document.createComment(
          'Parks search header container position'
        );
        headerContainer.before(originalPosition);

        const desktopQuery = window.matchMedia('(min-width: 640px)');
        const moveHeaderContainer = () => {
          if (mobileQuery.matches) {
            filtersSidebar.after(headerContainer);
          }
          else {
            originalPosition.after(headerContainer);
          }
        };

        moveHeaderContainer();
        mobileQuery.addEventListener('change', moveHeaderContainer);
      });

      const getCurrentParams = () => new URLSearchParams(window.location.search);

      const redirectWithParams = (action, params) => {
        params.delete('page');

        const queryString = params.toString();
        window.location.href = queryString ? `${action}?${queryString}` : action;
      };

      const sortSelects = once(
        'js-parks-search-sort-select',
        '.js-parks-search-sort select[name="sort_bef_combine"]',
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
        'js-parks-search-filter-form',
        '.js-parks-search-filters-content form',
        context,
      );

      filterForms.forEach((filtersForm) => {
        const clearButton = filtersForm.querySelector('[name="reset"]');
        const actions = clearButton?.closest('.form-actions');
        const searchButton = actions?.querySelector(
          'input[type="submit"]:not([name="reset"]), button[type="submit"]:not([name="reset"])',
        );

        if (clearButton && actions && searchButton) {
          actions.insertBefore(clearButton, searchButton);
        }

        const collapsibleFilters = once(
          'js-parks-search-filter-disclosure',
          'details',
          filtersForm,
        );

        collapsibleFilters.forEach((filter) => {

          if (filter.classList.contains('js-parks-search-keyword-filter')) {
            return;
          }
          const summary = filter.querySelector(':scope > summary');
          if (!summary) {
            return;
          }

          let returnFocusToFirstField = false;
          summary.addEventListener('keydown', (event) => {
            if ((event.key === ' ' || event.key === 'Enter') && filter.open) {
              returnFocusToFirstField = true;
            }
          });

          filter.addEventListener('toggle', () => {
            if (filter.open || !returnFocusToFirstField) {
              return;
            }

            returnFocusToFirstField = false;
            const firstField = filtersForm.querySelector(
              '[name="search_api_fulltext"], input:not([type="hidden"]), select, textarea',
            );
            firstField?.focus();
          });
        });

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
            .closest('.js-parks-search-results-container')
            ?.querySelector('.js-parks-search-sort select[name="sort_bef_combine"]');

          if (sortSelect && sortSelect.value) {
            params.set('sort_bef_combine', sortSelect.value);
          }

          redirectWithParams(action, params);
        });
      });
    },
  };
})(Drupal, once, jQuery);
