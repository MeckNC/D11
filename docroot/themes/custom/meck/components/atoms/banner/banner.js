import banner from 'uswds/src/js/components/banner';

Drupal.behaviors.meckBanner = {
  attach() {
    banner.on();
  },
};
