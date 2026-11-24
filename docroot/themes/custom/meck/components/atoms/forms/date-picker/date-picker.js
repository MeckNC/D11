import datePicker from 'uswds/src/js/components/date-picker';

Drupal.behaviors.meckDatePicker = {
  attach() {
    datePicker.on();
  },
};
