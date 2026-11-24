import toolTip from 'uswds/src/js/components/tooltip';

Drupal.behaviors.meckToolTip = {
  attach() {
    toolTip.on();
  },
};
