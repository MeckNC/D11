<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\LinkField;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Short phone numbers no longer break the page (1.6.5).
 */
#[Group('meck_component_base')]
final class LinkFieldToUrlTest extends TestCase {

  public function testPhoneNumbers(): void {
    $this->assertSame('tel:9-1-1', LinkField::toUrl('tel:911')->getUri(), 'PHP read tel:911 as a host and port.');
    $this->assertSame('tel:3-1-1', LinkField::toUrl('tel:311')->getUri());
    $this->assertSame('tel:7043362255', LinkField::toUrl('tel:7043362255')->getUri(), 'Full numbers stay as typed.');
    $this->assertSame('tel:+1-704-336-2255', LinkField::toUrl('tel:+1-704-336-2255')->getUri());
    $this->assertSame('mailto:help@example.gov', LinkField::toUrl('mailto:help@example.gov')->getUri());
    $this->assertSame('https://www.mecknc.gov/', LinkField::toUrl('https://www.mecknc.gov/')->getUri());
  }

}
