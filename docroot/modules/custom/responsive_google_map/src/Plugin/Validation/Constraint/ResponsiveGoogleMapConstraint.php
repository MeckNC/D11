<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Checks that a map field item holds a valid Google Maps source and title.
 *
 * Applies to every save (forms, REST/JSON:API, migrations), not just the
 * widget. Short share links are not resolved here; the widget stores the
 * full link.
 */
#[Constraint(
  id: 'ResponsiveGoogleMap',
  label: new TranslatableMarkup('Valid Google map', [], ['context' => 'Validation']),
)]
class ResponsiveGoogleMapConstraint extends SymfonyConstraint {

  /**
   * Message when the map title is missing.
   */
  public string $missingTitle = 'Enter a map title. Screen readers use it to describe the map.';

}
