import nav from 'uswds/src/js/components/navigation';

Drupal.behaviors.usaHeader = {
  attach() {
    nav.on();
  },
};

/* eslint-disable */
Drupal.behaviors.meckHeader = {
  attach: function (context, settings) {
    window.onscroll = function () {stickyNav()};
    const navbar = document.getElementById('meckco-header');
    const sticky = navbar?.offsetTop;

    function stickyNav() {
      if (window.pageYOffset >= sticky) {
        navbar?.classList.add('sticky');
      } else {
        navbar?.classList.remove('sticky');
      }
    }

    //mobile header search bar
    if (window.matchMedia('(max-width: 1024px)').matches) {
      let headerSearchBox = document.querySelector('header div.views-exposed-form');
      let mobileNav = document.querySelector('header nav.usa-nav');
      if (mobileNav) {
        mobileNav?.parentNode.insertBefore(headerSearchBox, mobileNav.nextSibling);
      }
      let mobileSearchBtn = document.querySelector('.usa-search-btn-mobile');
      if (mobileSearchBtn) {
        mobileSearchBtn.onclick = function toggleMobileNav() {
          if (headerSearchBox.classList.contains('is-visible')) {
            headerSearchBox.classList.remove('is-visible');
          } else {
            headerSearchBox.classList.add('is-visible');
          }
        }
      }
    }
  },
};
