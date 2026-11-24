import timePicker from 'uswds/src/js/components/time-picker';

Drupal.behaviors.meckTimePicker = {
  attach() {
    timePicker.on();
  },
};
