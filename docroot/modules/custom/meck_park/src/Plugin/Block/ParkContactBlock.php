<?php

declare(strict_types=1);

namespace Drupal\meck_park\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_park\ParkContact;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Park contact: the Contact Us section shared by every park page.
 *
 * Edited once in Content > Park contact; placed in the Meck Park layout. The
 * heading's level and style are chosen on the block (1.4.0).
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
  public function defaultConfiguration(): array {
    return ['heading_level' => '2', 'heading_display' => ''] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $this->level(),
      '#description' => $this->t('Default H2. Each contact title is one level below it.'),
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $this->display(),
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['heading_level'] = (string) $form_state->getValue('heading_level');
    $this->configuration['heading_display'] = (string) $form_state->getValue('heading_display');
  }

  /**
   * The heading level, 1 to 6.
   */
  protected function level(): string {
    return Heading::levelValue($this->configuration['heading_level'] ?? '') ?? '2';
  }

  /**
   * The heading style: empty (same as the level), 1 to 6, or hidden.
   */
  protected function display(): string {
    $display = (string) ($this->configuration['heading_display'] ?? '');
    return isset(Heading::displayOptions()[$display]) ? $display : '';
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
      '#heading_level' => (int) $this->level(),
      '#heading_style' => $this->display() ?: $this->level(),
      '#entries' => $entries,
      '#attached' => ['library' => ['meck_park/contact']],
      '#cache' => ['tags' => [ParkContact::CACHE_TAG]],
    ];
  }

}
