import accordion from 'uswds/src/js/components/accordion';

Drupal.behaviors.meckAccordion = {
  attach() {
    accordion.on();
  },
};
