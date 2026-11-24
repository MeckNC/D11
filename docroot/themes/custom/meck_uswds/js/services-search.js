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

  Drupal.behaviors.servicesSearchRedirect = {
    attach(context) {
      once(
        'services-search-submit',
        '.services-search-submit',
        context
      ).forEach(function (anchor) {
        anchor.addEventListener('click', handleServicesSearchSubmit);
      });
    }
  };

  // Add custom class to Select2 dropdowns in services search
  Drupal.behaviors.servicesSearchSelect2Scoping = {
    attach(context) {
      once('services-search-select2', '.services-search form select', context).forEach(function (select) {

        if (typeof $ !== 'function') {
          return;
        }

        const $select = $(select);

        // Add a custom class to identify this as a services-search select2
        $select.on('select2:open', function() {
          setTimeout(function() {
            const dropdowns = document.querySelectorAll('.select2-container--open');
            dropdowns.forEach(function(dropdown) {
              const results = dropdown.querySelector('[id*="field-department"], [id*="field-service-type"]');
              if (results) {
                dropdown.classList.add('services-search-select2-dropdown');
              }
            });
          }, 10);
        });

        // Clean up when closed
        $select.on('select2:close', function() {
          setTimeout(function() {
            const dropdowns = document.querySelectorAll('.services-search-select2-dropdown');
            dropdowns.forEach(function(dropdown) {
              dropdown.classList.remove('services-search-select2-dropdown');
            });
          }, 10);
        });
      });
    }
  };

  // Handle services search custom submit anchor click.
  // Reads current form state and redirects to the anchor's href with facet
  // exposed filter query parameters in the keyed format: field_department[TID]=TID
  function handleServicesSearchSubmit(e) {
    e.preventDefault();
    e.stopPropagation();

    const anchor = e.currentTarget;

    // Resolve the base URL from the anchor's href.
    const baseUrl = anchor.getAttribute('href');

    // Find the nearest parent wrapper and locate the exposed filter form inside it.
    const wrapper = anchor.closest('.services-search');
    const form = wrapper ? wrapper.querySelector('form') : null;

    const parts = [];

    if (form) {
      // Fulltext keyword.
      const fulltext = form.querySelector('[name="search_api_fulltext"]');
      if (fulltext && fulltext.value.trim() !== '') {
        parts.push('search_api_fulltext=' + encodeURIComponent(fulltext.value.trim()));
      }

      // Facet exposed filter multi-selects.
      // Build keyed format: field_department[TID]=TID
      ['field_department', 'field_service_type'].forEach(function (filterName) {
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
    window.location.href = baseUrl + (queryString ? '?' + queryString : '');
  }

})(Drupal, once, jQuery);
