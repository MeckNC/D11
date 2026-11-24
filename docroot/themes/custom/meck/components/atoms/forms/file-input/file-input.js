import fileInput from 'uswds/src/js/components/file-input';

Drupal.behaviors.meckFileInput = {
  attach() {
    fileInput.on();
  },
};
