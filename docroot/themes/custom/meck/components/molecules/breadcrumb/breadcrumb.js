/* eslint-disable */
Drupal.behaviors.meckBreadcrumb = {
  attach: function (context, settings) {
    if (window.matchMedia('(max-width: 1024px)').matches) {
      const breadcrumb_items = document.querySelectorAll('ol.usa-breadcrumb__list > li');
      breadcrumb_items?.forEach((el, index )=> {
        if(index === breadcrumb_items.length -2) {
          el.classList.add('meckco-breadcrumb__list-item-mobile-show');
        }
        else {
          el.style.display = 'none';
        }
      });
    }
  },
};
