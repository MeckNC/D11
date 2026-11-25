<?php

declare(strict_types=1);

namespace Drupal\depcalc\Hook;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\depcalc\DependencyCalculatorEvents;
use Drupal\depcalc\Event\InvalidateDepcalcCacheEvent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Entity hooks for the depcalc module.
 *
 * The create() factory lets the procedural wrappers in depcalc.module build
 * this class through the class resolver when the container was compiled
 * before this service existed, for example right after a code update.
 */
final class EntityHooks implements ContainerInjectionInterface {

  /**
   * Constructs a new EntityHooks object.
   */
  public function __construct(
    private readonly EventDispatcherInterface $eventDispatcher,
    private readonly CacheBackendInterface $depcalcCache,
    private readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_dispatcher'),
      $container->get('cache.depcalc'),
      $container->get('cache_tags.invalidator'),
    );
  }

  /**
   * Implements hook_entity_presave().
   */
  #[Hook(hook: 'entity_presave')]
  public function entityPresave(EntityInterface $entity): void {
    if ($entity->uuid()) {
      $event = new InvalidateDepcalcCacheEvent($entity);
      $this->eventDispatcher->dispatch($event, DependencyCalculatorEvents::INVALIDATE_DEPCALC_CACHE);
    }
  }

  /**
   * Implements hook_entity_delete().
   */
  #[Hook(hook: 'entity_delete')]
  public function entityDelete(EntityInterface $entity): void {
    if ($uuid = $entity->uuid()) {
      $this->depcalcCache->delete($uuid);
      $this->cacheTagsInvalidator->invalidateTags([$uuid]);
    }
  }

}
