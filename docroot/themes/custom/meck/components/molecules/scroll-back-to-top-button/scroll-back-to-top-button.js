/* eslint-disable */
Drupal.behaviors.meckScrollToTop = {
  attach: function (context, settings) {
    var scrollToTopBtn = document.querySelector(".scrollToTopBtn");
    var rootElement = document.documentElement;

    function scrollToTop() {
      rootElement.scrollTo({
        top: 0,
        behavior: "smooth"
      });
    }

    scrollToTopBtn?.addEventListener("click", scrollToTop);
  },
};
