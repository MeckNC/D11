<?php

declare(strict_types=1);

namespace Drupal\due_date_reminder;

use Drupal\meck_component_base\ButtonStyles as BaseClass;

/**
 * Meck (USWDS) button styles (shared code in meck_component_base).
 *
 * 1.1.4: the private copy is replaced by the shared class, which reads its
 * colors from the MeckNC Colors palette. Kept under this module's name so
 * existing code and callers keep working.
 */
final class ButtonStyles extends BaseClass {
}
