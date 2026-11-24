import inputPrefixSuffix from 'uswds/src/js/components/input-prefix-suffix';

Drupal.behaviors.meckInputPrefixSuffix = {
  attach() {
    inputPrefixSuffix.on();
  },
};
