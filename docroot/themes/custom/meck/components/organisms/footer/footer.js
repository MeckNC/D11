import footer from 'uswds/src/js/components/footer';

Drupal.behaviors.meckFooter = {
  attach() {
    footer.on();
  },
};

/* eslint-disable */
Drupal.behaviors.meckFooter508 = {
  attach: function (context, settings) {
    if (window.matchMedia('(max-width: 480px)').matches) {
      loadMobileTag();

      let sections = document.querySelectorAll('.usa-footer__primary-content--collapsible');
      for (let i = 0; i < sections.length; i++) {
        let target = sections[i];
        let btn = target.querySelector('button.usa-footer__primary-link--button');
        let content = target.querySelector('ul.usa-list, div.meckco-office-location-content');
        const observer = new MutationObserver(function (mutations) {
          mutations?.forEach(function (mutation) {
            let newTargetHidden = mutation.target.classList.contains('hidden');
            if (newTargetHidden) {
              btn.setAttribute('aria-expanded', 'false');
              btn.setAttribute('aria-selected', 'false');
              content.setAttribute('aria-hidden', '');
            } else {
              btn.setAttribute('aria-expanded', '');
              btn.setAttribute('aria-selected', '');
              content.setAttribute('aria-hidden', 'false');
            }
          });
        });

        const config = {attributes: true, attributeFilter: ['class']}
        observer.observe(target, config);
      }
    }

    window.addEventListener("resize", function () {
      window.matchMedia('(max-width: 480px)').matches ? loadMobileTag() : loadDesktopTag()
    });

    function loadMobileTag() {
      const footer = document.querySelector('.meckco-footer');
      const primaryLinks = footer?.querySelectorAll('.usa-footer__primary-link');
      const newElementType = 'button';
      primaryLinks?.forEach((el, index) => {
        const currentElementClasses = el.getAttribute('class');
        const newElement = document.createElement(newElementType);
        newElement.setAttribute('class', currentElementClasses);
        newElement.setAttribute('aria-controls', 'footer-primary-links-' + (index + 1));
        newElement.setAttribute('aria-selected', 'false');
        newElement.setAttribute('aria-expanded', 'false');
        newElement.setAttribute('id', 'footer-primary-links-title-' + (index + 1));
        newElement.classList.add('usa-footer__primary-link--button');
        newElement.textContent = el.textContent;

        el.after(newElement);
        el.remove();
      })

      const subLists = footer?.querySelectorAll('.usa-list, .meckco-office-location-content');
      subLists?.forEach((el, index) => {
        el.setAttribute('role', 'region');
        el.setAttribute('aria-hidden', '');
        el.setAttribute('aria-labelledby', 'footer-primary-links-title-' + (index + 1));
      })
    }

    function loadDesktopTag() {
      const footer = document.querySelector('.meckco-footer');
      const primaryLinks = footer?.querySelectorAll('.usa-footer__primary-link');
      const newElementType = 'h2';
      primaryLinks?.forEach((el, index) => {
        const currentElementClasses = el.getAttribute('class');
        const newElement = document.createElement(newElementType);
        newElement.setAttribute('class', currentElementClasses);
        newElement.classList.remove('usa-footer__primary-link--button');
        newElement.setAttribute('id', 'footer-primary-links-title-' + (index + 1));
        newElement.textContent = el.textContent;

        el.after(newElement);
        el.remove();
      })

      const subLists = footer?.querySelectorAll('.usa-list, .meckco-office-location-content');
      subLists?.forEach((el, index) => {
        el.removeAttribute('role');
        el.removeAttribute('aria-hidden');
        el.removeAttribute('aria-labelledby');
      })
    }
  }
};
