import search from 'uswds/src/js/components/search';

Drupal.behaviors.meckSearch = {
  attach() {
    search.on();
  },
};
