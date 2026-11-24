import comboBox from 'uswds/src/js/components/combo-box';

Drupal.behaviors.meckComboBox = {
  attach() {
    comboBox.on();
  },
};
