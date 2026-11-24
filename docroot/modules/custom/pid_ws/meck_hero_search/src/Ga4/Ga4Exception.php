<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Ga4;

/**
 * A Google Analytics problem, already in plain words for editors.
 *
 * The message never contains the key, the private key or the full
 * service-account e-mail.
 */
final class Ga4Exception extends \RuntimeException {}
