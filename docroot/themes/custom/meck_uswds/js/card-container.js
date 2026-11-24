/* eslint-disable */
(function ($) {
  Drupal.behaviors.meckSlides = {
    attach: function (context, settings) {
      if (window.matchMedia('(min-width: 1024px)').matches) {
        $('.meckco-card-container--body-desktop-display-slider > .row-two-region').each(function () {
          var showSlides = parseInt($(this).parent().attr('class')?.match(/meckco-card__slider-show-\d+/)[0].match(/\d+/)[0]);
          $(this).slick({
            infinite: false,
            arrows: true,
            dots: false,
            slidesToShow: showSlides,
            slidesToScroll: 1,
            speed: 300,
            prevArrow: '<button type="button" class="slick-prev slick-arrow"></button>',
            nextArrow: '<button type="button" class="slick-next slick-arrow"></button>',
          });
        });
      }

      if (window.matchMedia('(max-width: 1024px)').matches) {
        $('.meckco-card-container--body-mobile-display-slider.meckco-card__slider-column-width-mobile-full > .row-two-region')?.each(function () {
          var prevArrow = $(this).parent().siblings('.meckco-slick-slide-controls--mobile').find('.navigation.prev');
          var nextArrow = $(this).parent().siblings('.meckco-slick-slide-controls--mobile').find('.navigation.next');
          $(this).slick({
            infinite: false,
            dots: false,
            arrows: true,
            speed: 300,
            slidesToShow: 1,
            centerMode: false,
            arrowsPlacement: 'afterSlides',
            mobileFirst: true,
            prevArrow: prevArrow,
            nextArrow: nextArrow,
            responsive: [
              {
                breakpoint: 1024,
                settings: 'unslick',
              },
              {
                breakpoint: 300,
                settings: {
                  slidesToShow: 1,
                  slidesToScroll: 1
                }
              }
            ]
          });
        });

        $('.meckco-card-container--body-mobile-display-slider:not(.meckco-card__slider-column-width-mobile-full) > .row-two-region')?.each(function () {
          var prevArrow = $(this).parent().siblings('.meckco-slick-slide-controls--mobile').find('.navigation.prev');
          var nextArrow = $(this).parent().siblings('.meckco-slick-slide-controls--mobile').find('.navigation.next');
          $(this).slick({
            infinite: false,
            dots: false,
            arrows: true,
            speed: 300,
            slidesToShow: 1,
            slidesToScroll: 1,
            centerMode: false,
            variableWidth: true,
            arrowsPlacement: 'afterSlides',
            mobileFirst: true,
            prevArrow: prevArrow,
            nextArrow: nextArrow,
            responsive: [
              {
                breakpoint: 1024,
                settings: 'unslick',
              },
              {
                breakpoint: 300,
                settings: {
                  slidesToShow: 1,
                  slidesToScroll: 1
                }
              }
            ]
          });
        });
      }
    }
  }
})(jQuery);

/* eslint-disable */
Drupal.behaviors.meckCardAccordion = {
  attach: function (context, settings) {
    if (window.matchMedia('(max-width: 1024px)').matches) {
      let accordionCardContainerCollections = document.querySelectorAll('.meckco-card-container--body-mobile-display-accordion');
      accordionCardContainerCollections?.forEach((el, index) => {
        el.classList.add('meckco-accordion');
        let cardGroup = el.querySelector('ul.meckco-card-group');
        cardGroup?.classList.add('usa-accordion');
        let cards = cardGroup?.querySelectorAll('ul > li.meckco-card');
        let accordion_id = 'icon-with-list-accordion-' + (Math.floor(Math.random() * 100) + '-' + index);

        cards?.forEach((el, index) => {
          let header = el.querySelector('.usa-accordion__heading');
          let body = el.querySelector('.usa-accordion__content');
          if(header && body) {
            let headerText = header.textContent;
            let newHeaderButton = document.createElement('button');
            newHeaderButton.setAttribute('class', 'usa-accordion__button');
            newHeaderButton.setAttribute('aria-expanded', 'false');
            newHeaderButton.setAttribute('aria-controls', accordion_id + '-' + index);
            newHeaderButton.textContent = headerText;
            header.textContent = '';
            header.appendChild(newHeaderButton);
            body.setAttribute('id', (accordion_id + '-' + index));
            body.setAttribute('hidden', '');
            let divider = document.createElement('hr');
            divider.classList.add('meckco-accordion__heading-underline');
            console.log(body.querySelector('hr'));
            if(body.querySelector('hr') === null) {
              body.prepend(divider);
            }
          }
        });
      });
    }
  }
}
