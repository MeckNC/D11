<?php

declare(strict_types=1);

namespace Drupal\meck_park\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_park\ParkContact;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Park contact: the Contact Us section shared by every park page.
 *
 * Edited once in Content > Park contact; placed in the Meck Park layout.
 */
#[Block(
  id: 'meck_park_contact',
  admin_label: new TranslatableMarkup('Park contact'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class ParkContactBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected ParkContact $contact) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('meck_park.contact'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $contact = $this->contact->get();
    $entries = [];
    foreach ($contact['entries'] as $entry) {
      $entry['tel'] = ParkContact::tel($entry['phone']);
      $entries[] = $entry;
    }
    return [
      '#theme' => 'meck_park_contact',
      '#heading' => $contact['heading'],
      '#entries' => $entries,
      '#attached' => ['library' => ['meck_park/contact']],
      '#cache' => ['tags' => [ParkContact::CACHE_TAG]],
    ];
  }

}
