<?php

declare(strict_types=1);

namespace Drupal\meck_listing_search;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\meck_listing_search\Source\HistoricPropertyListingSource;
use Drupal\meck_listing_search\Source\ServiceListingSource;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Adds a listing source for each card module that is turned on.
 *
 * Services need Meck Services Cards; historic properties need Meck Historic
 * Property Cards. A site without the module simply has no such source.
 */
class MeckListingSearchServiceProvider extends ServiceProviderBase {

  /**
   * Source service => [module, class, data service].
   */
  public const SOURCES = [
    'meck_listing_search.source.services' => [
      'meck_services_cards',
      ServiceListingSource::class,
      'meck_services_cards.source',
    ],
    'meck_listing_search.source.historic_properties' => [
      'meck_historic_property_cards',
      HistoricPropertyListingSource::class,
      'meck_historic_property_cards.source',
    ],
  ];

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    $modules = $container->hasParameter('container.modules') ? (array) $container->getParameter('container.modules') : [];
    foreach (self::SOURCES as $id => [$module, $class, $data]) {
      if (!isset($modules[$module])) {
        continue;
      }
      $container->register($id, $class)
        ->addArgument(new Reference($data))
        ->addTag('meck_listing_search.source');
    }
  }

}
