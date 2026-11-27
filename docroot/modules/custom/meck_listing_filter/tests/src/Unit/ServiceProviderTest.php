<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_listing_filter\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_listing_filter\MeckListingFilterServiceProvider;
use Drupal\meck_listing_filter\Source\ServiceListingSource;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Sources are added only for card modules that are turned on.
 */
#[Group('meck_listing_filter')]
#[CoversClass(MeckListingFilterServiceProvider::class)]
class ServiceProviderTest extends UnitTestCase {

  /**
   * Services only: one tagged source, pointing at the services data.
   */
  public function testRegister(): void {
    $container = new ContainerBuilder();
    $container->setParameter('container.modules', ['meck_services_cards' => []]);
    (new MeckListingFilterServiceProvider())->register($container);
    $this->assertTrue($container->hasDefinition('meck_listing_filter.source.services'));
    $this->assertFalse($container->hasDefinition('meck_listing_filter.source.historic_properties'));
    $definition = $container->getDefinition('meck_listing_filter.source.services');
    $this->assertSame(ServiceListingSource::class, $definition->getClass());
    $this->assertSame('meck_services_cards.source', (string) $definition->getArgument(0));
    $this->assertTrue($definition->hasTag('meck_listing_filter.source'));
  }

}
