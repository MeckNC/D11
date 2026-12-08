<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\ContactLinks;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Emails and phones in text become links; anything else stays text.
 */
#[Group('meck_component_base')]
class ContactLinksTest extends UnitTestCase {

  /**
   * Links, hidden context, digits-only tel: and escaping.
   */
  public function testMarkup(): void {
    $container = new \Drupal\Core\DependencyInjection\ContainerBuilder();
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
    $html = (string) ContactLinks::markup('Call (704) 336-2472 or email Leigh.Altman@MecklenburgCountyNC.gov <b>now</b>.', 'Leigh Altman');
    $this->assertStringContainsString('<a class="meck-contact-link" href="tel:7043362472">(704) 336-2472<span class="visually-hidden">, phone for Leigh Altman</span></a>', $html);
    $this->assertStringContainsString('href="mailto:Leigh.Altman@MecklenburgCountyNC.gov">Leigh.Altman@MecklenburgCountyNC.gov<span class="visually-hidden">, email for Leigh Altman</span>', $html);
    $this->assertStringContainsString('&lt;b&gt;now&lt;/b&gt;.', $html);
    $this->assertStringContainsString('href="tel:7043361234,55"', (string) ContactLinks::markup('704.336.1234 ext. 55'));
    // Not a phone or an email: plain text.
    $this->assertSame('Room 12-3456, not@valid', (string) ContactLinks::markup('Room 12-3456, not@valid'));
    $this->assertSame('7043362472', ContactLinks::tel('704-336-2472'));
    $this->assertSame('7043362472', ContactLinks::tel('+1 (704) 336-2472'));
    $this->assertNull(ContactLinks::tel('336-2472'));
  }

}
