# Dependency Calculation

This module provides an API for allowing modules to collaborate on digging
through all the inter-dependent entities/modules/themes that are related to
a given entity.

For a full description of the module, visit the
[project page](https://www.drupal.org/project/depcalc).

Submit bug reports and feature suggestions, or track changes in the
[issue queue](https://www.drupal.org/project/issues/depcalc).


## Table of contents

- Requirements
- Installation
- Configuration
- Usage
- Extending
- Maintainers


## Requirements

Drupal 10.3 or later. This module requires no modules outside of Drupal
core.


## Installation

Install as you would normally install a contributed Drupal module. For further
information, see
[Installing Drupal Modules](https://www.drupal.org/docs/extending-drupal/installing-drupal-modules).


## Configuration

The module has no configuration and no user interface of its own. It is an
API used by other modules, such as Acquia Content Hub, that need to export or
synchronize an entity together with everything it requires.

Calculated dependencies are stored in the `depcalc` cache bin and are
invalidated when an entity is saved or deleted. "Clear all caches" does not
empty this bin. To clear it, either:

- run `drush depcalc:clear-cache` (alias `dep-cc`), or, on Drupal 11.4 and
  later, `vendor/bin/dr depcalc:clear-cache` with the core CLI, or
- enable the Dependency Calculation UI submodule, which adds a
  "Clear depcalc cache" button to the Performance page
  (`admin/config/development/performance`).


## Usage

Wrap the entity in a `DependentEntityWrapper` and pass it to the
`entity.dependency.calculator` service along with a `DependencyStack`:

```php
use Drupal\depcalc\DependencyStack;
use Drupal\depcalc\DependentEntityWrapper;

$node = \Drupal::entityTypeManager()->getStorage('node')->load(1);
$wrapper = new DependentEntityWrapper($node);
$stack = new DependencyStack();

$dependencies = \Drupal::service('entity.dependency.calculator')
  ->calculateDependencies($wrapper, $stack);
```

The result is an array keyed by UUID, with one `DependentEntityWrapper` for
every entity the node depends on, recursively, and one for the node itself.
The extra `module` key lists the modules those entities need. For an article
node with an author and one tag, the result looks like this (each value is a
`DependentEntityWrapper`, shown here by the entity it wraps):

```php
[
  'module' => ['node', 'user', 'taxonomy', 'filter', 'text'],
  '164bb577-...' => 'node_type:article',
  '45bbdbdd-...' => 'user:2',
  '1af576fa-...' => 'taxonomy_term:1',
  '9784a1f6-...' => 'taxonomy_vocabulary:tags',
  '4040f5e3-...' => 'filter_format:plain_text',
  '07ab025f-...' => 'entity_view_display:node.article.default',
  '382040df-...' => 'field_config:node.article.body',
  'b82b5358-...' => 'field_storage_config:node.body',
  '8a386324-...' => 'field_config:node.article.field_tags',
  '97a8b504-...' => 'field_storage_config:node.field_tags',
  '9efd5232-...' => 'entity_view_mode:node.teaser',
  '551e4ac6-...' => 'entity_form_display:node.article.default',
  // ...
  '02d3931d-...' => 'node:1',
]
```

Each wrapper gives access to the entity (`getEntity()`), its direct
dependencies (`getDependencies()`), the modules it needs
(`getModuleDependencies()`) and a hash of its data (`getHash()`). Reuse the
same `DependencyStack` across calls to avoid recalculating entities that have
already been processed.

Entities that can no longer be loaded, and referenced entities whose entity
type has no UUID, are skipped. A warning is logged to the `depcalc` log
channel for each one.


## Extending

Dependencies are found by event subscribers that respond to the
`DependencyCalculatorEvents::CALCULATE_DEPENDENCIES` event. To add support for
your own field type, entity type or embedded content, register a service
tagged `event_subscriber` whose class extends `BaseDependencyCollector`:

```php
use Drupal\depcalc\DependencyCalculatorEvents;
use Drupal\depcalc\DependentEntityWrapper;
use Drupal\depcalc\Event\CalculateEntityDependenciesEvent;
use Drupal\depcalc\EventSubscriber\DependencyCollector\BaseDependencyCollector;

class MyCollector extends BaseDependencyCollector {

  public static function getSubscribedEvents(): array {
    $events[DependencyCalculatorEvents::CALCULATE_DEPENDENCIES][] = ['onCalculateDependencies'];
    return $events;
  }

  public function onCalculateDependencies(CalculateEntityDependenciesEvent $event): void {
    $stack = $event->getStack();
    // Find the entities that $event->getEntity() depends on.
    foreach ($this->findDependencies($event->getEntity()) as $entity) {
      if ($stack->hasDependency($entity->uuid())) {
        continue;
      }
      $wrapper = new DependentEntityWrapper($entity);
      $local_dependencies = [];
      $this->mergeDependencies($wrapper, $stack, $this->getCalculator()
        ->calculateDependencies($wrapper, $stack, $local_dependencies));
      $event->addDependency($wrapper);
    }
  }

}
```

The collectors in `src/EventSubscriber/DependencyCollector` are working
examples. `DependencyCalculatorEvents` documents the other events the module
dispatches, such as filtering fields and invalidating cached dependencies.
When a saved entity invalidates many cached dependencies,
`INVALIDATE_DEPENDENCIES` is dispatched once per batch of up to
`DepcalcCacheBackend::INVALIDATE_CHUNK_SIZE` (50) entities, so a subscriber
can receive several events for one save.


## Maintainers

- [abarrios](https://www.drupal.org/u/abarrios)
- Amandeep Singh - [amangrover90](https://www.drupal.org/u/amangrover90)
- Kris Vanderwater - [EclipseGc](https://www.drupal.org/u/eclipsegc)
- Jakob Perry - [japerry](https://www.drupal.org/u/japerry)
- Kaynen Heikkinen - [kaynen](https://www.drupal.org/u/kaynen)
- Narendra Shenvi Desai - [n4r3n](https://www.drupal.org/u/n4r3n)
- Peter Pajor - [pajor](https://www.drupal.org/u/pajor)
