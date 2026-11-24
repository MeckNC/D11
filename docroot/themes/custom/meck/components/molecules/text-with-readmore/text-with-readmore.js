import MultiClamp from 'multi-clamp';

/* eslint-disable */
Drupal.behaviors.meckTextWithReadmore = {
  attach: function (context, settings) {
    if (window.matchMedia('(max-width: 1024px)').matches) {
      let showMoreContainerCollections = document.querySelectorAll('.text-with-readmore__header.meckco-show-more-wrapper');
      showMoreContainerCollections?.forEach(showMoreContainer => {
        let subText = showMoreContainer.querySelector('.text-with-readmore__header-subtext');
        let lines = showMoreContainer.getAttribute('data-drupal-collapse-show');
        let id = (Math.random() + 1).toString(36).substring(7);
        subText.id = id;
        let clamp = new MultiClamp(subText, {
          clamp: lines,
          disableCssClamp: true
        });
        if (window.meckco == undefined) {
          window.meckco = {readMores: {}};
        }
        else if (window.meckco.readMores == undefined) {
          window.meckco.readMores = {};
        }
        window.meckco.readMores[id] = clamp;
      });
    }
  },
};
