<?php

namespace Drupal\acquia_contenthub\Exception;

/**
 * Thrown when queue item input data violates validation constraints.
 *
 * This exception is raised when queue item data fails validation checks,
 * such as invalid visibility timeout, out-of-range limit values,
 * before items are added to processing queues.
 */
class QueueItemInputViolationException extends \Exception {}
