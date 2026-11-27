<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\meck_listing_filter\Source\FacilityListingSource;
use Drupal\meck_listing_filter\Source\HistoricPropertyListingSource;
use Drupal\meck_listing_filter\Source\ParkListingSource;
use Drupal\meck_listing_filter\Source\ServiceListingSource;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Adds a listing source for each card module that is turned on.
 *
 * Services need Meck Services Cards; historic properties need Meck Historic
 * Property Cards; parks need Meck Park; facilities need Meck Facility
 * Cards. A site without the module simply has no such source.
 */
class MeckListingFilterServiceProvider extends ServiceProviderBase {

  /**
   * Source service => [module, class, data service].
   */
  public const SOURCES = [
    'meck_listing_filter.source.services' => [
      'meck_services_cards',
      ServiceListingSource::class,
      'meck_services_cards.source',
    ],
    'meck_listing_filter.source.historic_properties' => [
      'meck_historic_property_cards',
      HistoricPropertyListingSource::class,
      'meck_historic_property_cards.source',
    ],
    'meck_listing_filter.source.facilities' => [
      'meck_facility_cards',
      FacilityListingSource::class,
      'meck_facility_cards.source',
    ],
    'meck_listing_filter.source.parks' => [
      'meck_park',
      ParkListingSource::class,
      'meck_listing_filter.local_nodes',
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
      $definition = $container->register($id, $class)
        ->addArgument(new Reference($data))
        ->addTag('meck_listing_filter.source');
      if ($class === HistoricPropertyListingSource::class) {
        $definition->addArgument(new Reference('meck_listing_filter.local_nodes'));
      }
    }
  }

}
