<?php

namespace Drupal\depcalc\EventSubscriber\InvalidateDepcalcCache;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\depcalc\DependencyCalculatorEvents;
use Drupal\depcalc\Event\InvalidateDepcalcCacheEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Base cache invalidator.
 *
 * The basic implementation of the invalidation logic.
 * Invalidates the entity in hand and all other,
 * dependent entities. Create an event subscriber with,
 * higher priority to change the behavior of invalidation.
 *
 * @see \Drupal\depcalc\Event\InvalidateDepcalcCacheEvent
 * @see \Drupal\depcalc\DependencyCalculatorEvents::INVALIDATE_DEPCALC_CACHE
 */
class InvalidateDepcalcCache implements EventSubscriberInterface {

  /**
   * Cache tags invalidator.
   *
   * @var \Drupal\Core\Cache\CacheTagsInvalidatorInterface
   */
  protected CacheTagsInvalidatorInterface $invalidator;

  /**
   * Depcalc cache bin.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected CacheBackendInterface $depcalcCache;

  /**
   * InvalidateDepcalcCache constructor.
   *
   * @param \Drupal\Core\Cache\CacheTagsInvalidatorInterface $invalidator
   *   Cache tags invalidator service.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache
   *   Depcalc cache bin.
   */
  public function __construct(CacheTagsInvalidatorInterface $invalidator, CacheBackendInterface $cache) {
    $this->invalidator = $invalidator;
    $this->depcalcCache = $cache;
  }

  /**
   * Provides the deprecated, misspelled $depcalcCahe property.
   *
   * @param string $name
   *   The name of the property.
   *
   * @return mixed
   *   The value of the property.
   */
  public function __get(string $name) {
    if ($name === 'depcalcCahe') {
      @trigger_error('The property $depcalcCahe is deprecated in depcalc:8.x-1.24 and is removed from depcalc:2.0.0. Use $depcalcCache instead. See https://www.drupal.org/node/3597137', E_USER_DEPRECATED);
      return $this->depcalcCache;
    }
    trigger_error(sprintf('Undefined property: %s::$%s', static::class, $name), E_USER_WARNING);
    return NULL;
  }

  /**
   * Sets the deprecated, misspelled $depcalcCahe property.
   *
   * @param string $name
   *   The name of the property.
   * @param mixed $value
   *   The value of the property.
   */
  public function __set(string $name, $value): void {
    if ($name === 'depcalcCahe') {
      @trigger_error('The property $depcalcCahe is deprecated in depcalc:8.x-1.24 and is removed from depcalc:2.0.0. Use $depcalcCache instead. See https://www.drupal.org/node/3597137', E_USER_DEPRECATED);
      $this->depcalcCache = $value;
      return;
    }
    // Keep the default behavior for any other undeclared property.
    $this->{$name} = $value;
  }

  /**
   * {@inheritDoc}
   */
  public static function getSubscribedEvents(): array {
    $events[DependencyCalculatorEvents::INVALIDATE_DEPCALC_CACHE][] =
      ['onInvalidateDepcalcCache', 10];
    return $events;
  }

  /**
   * Invalidates depcalc cache for the entity.
   *
   * Also starts tags invalidation.
   *
   * @param \Drupal\depcalc\Event\InvalidateDepcalcCacheEvent $event
   *   Invalidate tags event.
   */
  public function onInvalidateDepcalcCache(InvalidateDepcalcCacheEvent $event): void {
    $uuid = $event->getEntity()->uuid();
    $this->depcalcCache->invalidate($uuid);
    $this->invalidator->invalidateTags([$uuid]);
  }

}
