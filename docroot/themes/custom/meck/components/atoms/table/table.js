import table from 'uswds/src/js/components/table';

Drupal.behaviors.meckTable = {
  attach() {
    table.on();
  },
};
