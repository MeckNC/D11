<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_search_suggest\Kernel;

use Drupal\Core\PageCache\RequestPolicyInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * A page cache request policy that allows every request.
 *
 * Kernel tests run from the command line, which core never treats as
 * cacheable (CommandLineOrUnsafeMethod); this stands in for an anonymous
 * web visitor so the suggest route's own Cache-Control can be checked.
 */
final class AnonymousCachePolicy implements RequestPolicyInterface {

  /**
   * {@inheritdoc}
   */
  public function check(Request $request) {
    return static::ALLOW;
  }

}
