import dateRangePicker from 'uswds/src/js/components/date-range-picker';

Drupal.behaviors.meckDateRangePicker = {
  attach() {
    dateRangePicker.on();
  },
};
