<?php

declare(strict_types=1);

namespace Drupal\meck_component_base\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Url;

/**
 * Serves /robots.txt with this site's sitemap address (1.6.7).
 *
 * Every site in the codebase shares one docroot, so a static robots.txt
 * cannot name each site's own /sitemap.xml. The rules are the ones the
 * static file had (assets/robots.txt); the Sitemap line is added for the
 * site being visited.
 */
final class RobotsTxtController {

  /**
   * The robots.txt response.
   */
  public function content(): CacheableResponse {
    $path = \Drupal::service('extension.list.module')->getPath('meck_component_base') . '/assets/robots.txt';
    $rules = rtrim((string) @file_get_contents(DRUPAL_ROOT . '/' . $path));
    if ($rules === '') {
      $rules = "User-agent: *\nDisallow: /admin/\nDisallow: /user/";
    }
    $sitemap = Url::fromUserInput('/sitemap.xml', ['absolute' => TRUE])->toString();
    $body = $rules . "\n\nSitemap: " . $sitemap . "\n";
    $response = new CacheableResponse($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    $response->addCacheableDependency((new CacheableMetadata())->setCacheContexts(['url.site'])->setCacheMaxAge(86400));
    return $response;
  }

}
