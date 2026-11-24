import modal from 'uswds/src/js/components/modal';

Drupal.behaviors.meckModal = {
  attach() {
    modal.on();
  },
};
