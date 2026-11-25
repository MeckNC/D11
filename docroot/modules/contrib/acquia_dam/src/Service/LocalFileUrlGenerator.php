<?php

namespace Drupal\acquia_dam\Service;

use Drupal\acquia_dam\Exception\DamClientException;
use Drupal\acquia_dam\Exception\DamConnectException;
use Drupal\acquia_dam\Exception\DamServerException;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\file\Entity\File;

/**
 * Decorates the file_url_generator to append changed timestamp for DAM assets.
 */
class LocalFileUrlGenerator implements FileUrlGeneratorInterface {

  /**
   * The decorated service.
   *
   * @var \Drupal\Core\File\FileUrlGeneratorInterface
   */
  protected $innerService;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Static cache for file timestamps to optimize performance.
   *
   * @var array
   */
  protected static $timestamps = [];

  /**
   * Constructs a new LocalFileUrlGenerator.
   *
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $inner_service
   *   The file url generator service to decorate.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   */
  public function __construct(FileUrlGeneratorInterface $inner_service, EntityTypeManagerInterface $entity_type_manager) {
    $this->innerService = $inner_service;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Handles cases where a full Url object is requested (like File Links).
   */
  public function generate($uri): Url {
    $url = $this->innerService->generate($uri);

    // We use '://dam/' to catch 'public://dam/', 'private://dam/' schemes.
    if (is_string($uri) && str_contains($uri, '://dam/')) {
      $timestamp = $this->getFileTimestamp($uri);
      if ($timestamp) {
        $options = $url->getOptions();
        $options['query']['changed'] = $timestamp;
        $url->setOptions($options);
      }
    }

    return $url;
  }

  /**
   * Loads the file timestamp, using a static cache to avoid DB hits.
   */
  protected function getFileTimestamp($uri) {
    if (!isset(static::$timestamps[$uri])) {
      $files = $this->entityTypeManager->getStorage('file')
        ->loadByProperties(['uri' => $uri]);

      $file = reset($files);
      static::$timestamps[$uri] = $file instanceof File ? $file->getChangedTime() : FALSE;
    }

    return static::$timestamps[$uri];
  }

  /**
   * Delegate to the generateString method of inner service.
   */
  public function generateString($uri): string {
    try {
      return $this->innerService->generateString($uri);
    }
    catch (DamClientException | DamServerException | DamConnectException) {
      // Degrade to an empty URL rather than aborting rendering/serialization
      // of content that references a DAM asset during an API outage.
      return '';
    }
  }

  /**
   * Delegate to the generateAbsoluteString method of inner service.
   *
   * Intentionally not guarded: ImageStyle::buildUrl() goes through this and
   * must keep failing loud so a DAM outage never yields a cacheable
   * query-only derivative URL. Pinned by
   * AcquiaDamStreamWrapperTest::testBuildUrlDoesNotReturnQueryOnlyUrlOnApiFailure().
   */
  public function generateAbsoluteString($uri): string {
    return $this->innerService->generateAbsoluteString($uri);
  }

  /**
   * Delegate to the transformRelative method of inner service.
   */
  public function transformRelative($file_url, bool $root_relative = TRUE): string {
    return $this->innerService->transformRelative($file_url);
  }

}
