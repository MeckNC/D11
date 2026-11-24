import validation from 'uswds/src/js/components/validator';

Drupal.behaviors.meckValidation = {
  attach() {
    validation.on();
  },
};
