<?php

namespace Drupal\telephone\Render\Element;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element\Tel;
use libphonenumber\PhoneNumberFormat;

/**
 * Provides element validation.
 *
 * Usage example:
 * @code
 * $form['phone'] = [
 *   '#type' => 'tel',
 *   '#title' => t('Phone'),
 *    // Add #element_validate to your form element.
 *   '#element_validate' => [['Drupal\telephone\Render\Element\TelephoneValidation', 'validateTel']],
 *    // Customize validation settings. If not global settings will be in use.
 *   '#element_validate_settings' => [
 *     // By default an input format should be consistent with an E164 standard.
 *     'format' => PhoneNumberFormat::E164->value,
 *     // By default all countries are valid.
 *     'country' => [],
 *   ],
 * ];
 * @endcode
 *
 * @see \Drupal\Core\Render\Element\Tel
 */
class TelephoneValidation extends Tel {

  /**
   * Form element validation handler.
   *
   * Note that #maxlength and #required are validated by _form_validate()
   * already.
   */
  public static function validateTel(&$element, FormStateInterface $form_state, &$complete_form): void {

    // Get validation service.
    $service = \Drupal::service('telephone.validator');

    // Normalize value.
    $value = $element['#value'];

    // Fall back to sensible defaults when the caller didn't pass any — E164
    // with no country allowlist, matching the constraint's own defaults.
    $settings = $element['#element_validate_settings'] ?? [];
    $format = $settings['format'] ?? PhoneNumberFormat::E164->value;
    $country = $settings['country'] ?? [];

    // Check if the value is valid (if not empty).
    if ($value !== '' && !$service->isValid($value, $format, $country)) {
      $form_state->setError($element, t('The phone number %phone is not valid.', ['%phone' => $value]));
    }
  }

}
