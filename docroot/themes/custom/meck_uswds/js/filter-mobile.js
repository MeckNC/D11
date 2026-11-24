(function (Drupal, once) {
  Drupal.behaviors.filterAccordion = {
    attach: function (context, settings) {
      once('filterAccordion', '.filter-icon', context).forEach(function (icon) {
        icon.addEventListener('click', function () {
          const accordion = document.querySelector('.accordion');
          accordion.classList.toggle('open');
        });
      });

      once('filterClear', '.clear-btn', context).forEach(function (btn) {
        btn.addEventListener('click', function () {
          document.querySelectorAll('.accordion input[type="checkbox"]').forEach(function (checkbox) {
            checkbox.checked = false;
          });
          document.querySelector('.keyword-input').value = '';
        });
      });

      once('filterSearch', '.search-btn', context).forEach(function (btn) {
        btn.addEventListener('click', function () {
          // Trigger Drupal’s exposed filter form submission
          const form = document.querySelector('.views-exposed-form');
          if (form) {
            form.submit();
          }
        });
      });
    }
  };
})(Drupal, once);
