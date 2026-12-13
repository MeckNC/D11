<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_facility_cards\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The shared card template renders facility tags, details and services.
 *
 * @group meck_facility_cards
 */
#[RunTestsInSeparateProcesses]
final class FacilityCardsTemplateTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'meck_news_listing', 'meck_listings_date', 'meck_services_cards'];

  /**
   * Tags, detail lines with a link, and the facilities label render.
   */
  public function testFacilityCard(): void {
    $build = [
      '#theme' => 'meck_services_cards',
      '#id' => 'meck-fc-test',
      '#layout' => 'cards',
      '#label' => 'Facilities',
      '#facilities_label' => 'Services offered here:',
      '#cards' => [[
        'title' => 'Ella B. Scarborough Community Resource Center',
        'url' => 'https://dcr.mecknc.gov/crc/ebs',
        'summary' => 'One-stop services.',
        'image' => NULL,
        'tags' => ['Community Resource Center'],
        'details' => [[
          'text' => '430 Stitt Road, Charlotte',
          'url' => 'https://www.google.com/maps/search/?api=1&query=430%20Stitt%20Road',
          'link_text' => 'Directions',
          'link_suffix' => 'to Ella B. Scarborough (opens Google Maps)',
          'icon' => '',
        ],
        ],
        'facilities' => [['title' => 'Medicaid', 'url' => 'https://dcr.mecknc.gov/medicaid']],
      ],
      ],
    ];
    $services = $build;
    $switch = $build;
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('aria-label="Facilities"', $html);
    $this->assertStringContainsString('<span class="msc-card__tag">Community Resource Center</span>', $html);
    $this->assertStringContainsString('430 Stitt Road, Charlotte', $html);
    $this->assertStringContainsString('class="msc-card__detail-link" href="https://www.google.com/maps/search/?api=1&amp;query=430%20Stitt%20Road">Directions', $html);
    $this->assertStringContainsString('Services offered here:', $html);
    $this->assertStringNotContainsString('This service is available at:', $html);
    $this->assertStringNotContainsString('data-msc-views', $html, 'No grid / list icons unless asked.');

    // 1.2.0: grid / list icons, hidden until the script runs.
    $switch['#switcher'] = TRUE;
    $switch['#layout'] = 'list';
    $switch['#columns'] = 3;
    $html = (string) \Drupal::service('renderer')->renderInIsolation($switch);
    $this->assertStringContainsString('data-msc-views hidden', $html);
    $this->assertStringContainsString('aria-pressed="true" data-msc-view="list"', $html);
    $this->assertStringContainsString('aria-pressed="false" data-msc-view="cards"', $html);
    $this->assertStringContainsString('msc-list msc-list--list msc-list--cols-3', $html, 'Cards per row is ready for the grid.');

    // A services card (no new keys) renders as before.
    $services['#facilities_label'] = '';
    $services['#label'] = '';
    unset($services['#cards'][0]['tags'], $services['#cards'][0]['details']);
    $styled = $services;
    $html = (string) \Drupal::service('renderer')->renderInIsolation($services);
    $this->assertStringContainsString('aria-label="Services"', $html);
    $this->assertStringContainsString('This service is available at:', $html);
    $this->assertStringNotContainsString('msc-card__details', $html);
    $this->assertStringContainsString('<h3 class="msc-card__title">', $html);

    // Heading styles add their class; none adds nothing (above).
    $styled['#title'] = 'Services';
    $styled['#title_class'] = 'meckco-heading-4';
    $styled['#card_class'] = 'meckco-heading-5';
    $html = (string) \Drupal::service('renderer')->renderInIsolation($styled);
    $this->assertStringContainsString('<h2 class="meck-services-cards__title meckco-heading-4"', $html);
    $this->assertStringContainsString('<h3 class="msc-card__title meckco-heading-5">', $html);
  }

}
