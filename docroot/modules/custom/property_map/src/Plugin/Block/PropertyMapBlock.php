<?php

namespace Drupal\property_map\Plugin\Block;

use Drupal\Component\Uuid\Uuid;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\property_map\CategoryColors;
use Drupal\property_map\DirectoryCsv;
use Drupal\property_map\DirectoryData;
use Drupal\property_map\DirectoryRenderer;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * Editable multi-location directory for Layout Builder and standard placement.
 */
#[Block(id: 'property_map', admin_label: new TranslatableMarkup('Location directory and map'), category: new TranslatableMarkup('Mecklenburg Components'))]
final class PropertyMapBlock extends BlockBase {
  /**
   * Transient component identity, never saved into configuration.
   */
  public ?string $runtimeId = NULL;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'label_display' => '0',
      'instance' => \Drupal::service('uuid')->generate(),
      'data' => DirectoryData::normalize([]),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    // "Watch how to update this component", once
    // property_map/howto/property_map.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'property_map', $this->t('Location directory and map'));
    $form['data'] = [
      '#type' => 'property_map_editor',
      '#default_value' => $this->configuration['data'],
    ];
    // The Import/export link is in the editor's "Advanced (site staff)"
    // group (opens in a new tab).
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = DirectoryData::normalize((array) $form_state->getValue('data'));
    $before = DirectoryData::normalize((array) $this->configuration['data']);
    $data['data_file'] = DirectoryCsv::pickedUuid($data, $before['data_file']);
    $from_file = $data['source'] === DirectoryData::SOURCE_FILE;
    $old = [];
    foreach ($this->configuration['data']['locations'] as $item) {
      $old[$item['id']] = $item;
    }
    $saved = [];
    $seen = [];
    foreach (array_values($data['locations']) as $position => $item) {
      if (!empty($item['remove']) || trim($item['name'] ?? '') === '') {
        continue;
      }
      $item['id'] = !empty($item['id']) && Uuid::isValid($item['id']) ? $item['id'] : \Drupal::service('uuid')->generate();
      if (isset($seen[$item['id']])) {
        $item['id'] = \Drupal::service('uuid')->generate();
      }
      $seen[$item['id']] = TRUE;
      foreach ([
        'name',
        'address',
        'phone',
        'description',
        'url',
        'alt',
        'coordinate_source',
      ] as $key) {
        $item[$key] = trim((string) ($item[$key] ?? ''));
      }
      $item['node_uuid'] = '';
      $item['media_uuid'] = '';
      if (!empty($item['node'])) {
        $node = \Drupal::entityTypeManager()->getStorage('node')->load($item['node']);
        if ($node && $node->access('view')) {
          $item['node_uuid'] = $node->uuid();
        }
      }
      if (preg_match('/(\d+)$/', (string) ($item['image']['target_id'] ?? ''), $match)) {
        $media = \Drupal::entityTypeManager()->getStorage('media')->load($match[1]);
        if ($media && $media->access('view')) {
          $item['media_uuid'] = $media->uuid();
        }
      }
      // 1.1.0: the order in the editor (Move up and Move down).
      $item['weight'] = $position;
      $item['alt_mode'] = DirectoryData::altMode($item);
      if ($item['alt_mode'] !== 'custom') {
        $item['alt'] = '';
      }
      $item['latitude'] = (string) ($item['latitude'] ?? '');
      $item['longitude'] = (string) ($item['longitude'] ?? '');
      $hash = hash('sha256', $item['address']);
      if ($from_file) {
        // Not shown, so not looked up until the block uses it again.
        $hash = $old[$item['id']]['geocode_hash'] ?? '';
      }
      elseif (!DirectoryData::coordinatesValid($item['latitude'] ?? NULL, $item['longitude'] ?? NULL) && (($old[$item['id']]['geocode_hash'] ?? '') !== $hash || !empty($item['retry']))) {
        if (!\Drupal::service('property_map.geocoder')->saveAddress($item['address'], !empty($item['retry']))) {
          \Drupal::messenger()->addWarning($this->t('Saved @name without new map coordinates. Check the address, or enter a latitude and longitude under "Map pin (site staff)".', ['@name' => $item['name']]));
        }
      }
      $item['geocode_hash'] = $hash;
      $saved[] = array_intersect_key($item, array_flip([
        'id',
        'name',
        'address',
        'phone',
        'description',
        'category',
        'node_uuid',
        'url',
        'media_uuid',
        'alt_mode',
        'alt',
        'latitude',
        'longitude',
        'weight',
        'geocode_hash',
        'coordinate_source',
      ]));
    }
    usort($saved, static fn($a, $b) => ($a['weight'] ?? 0) <=> ($b['weight'] ?? 0) ?: strcmp($a['id'], $b['id']));
    $data['locations'] = $saved;
    // 1.1.4: one palette color per category (1.1.5: legacy colors are
    // saved as their palette colors).
    $own_categories = DirectoryData::categories((string) $data['categories']);
    $file_data = $from_file ? DirectoryCsv::apply($data) : $data;
    $categories = DirectoryData::categories((string) $file_data['categories']);
    $previous = CategoryColors::saved((array) ($this->configuration['data'] ?? [])) ? $this->configuration['data'][CategoryColors::KEY] : NULL;
    $colors = CategoryColors::clean((array) ($data[CategoryColors::KEY] ?? []), $previous, $categories);
    // Keep the colors of the block's own categories while a file is used.
    $colors += array_intersect_key($previous ?? [], $own_categories);
    // Only the saved keys (no editor buttons or group wrappers).
    $this->configuration['data'] = array_intersect_key($data, DirectoryData::normalize([]));
    $this->configuration['data'][CategoryColors::KEY] = $colors;
    // Warnings only: shared colors or markers under 3:1 still save.
    foreach (CategoryColors::warnings($this->configuration['data'], $categories) as $warning) {
      $this->messenger()->addWarning($warning);
    }
    $this->configuration['label_display'] = '0';
    if ($from_file && ($before['source'] !== $data['source'] || $before['data_file'] !== $data['data_file'])) {
      $this->findFilePins($file_data['locations']);
    }
  }

  /**
   * Looks up the pins of a newly chosen file, for at most 20 seconds (1.4.0).
   *
   * The Edit rows page looks up the rest, and every pin that expired.
   */
  private function findFilePins(array $rows): void {
    $geocoder = \Drupal::service('property_map.geocoder');
    $missing = DirectoryCsv::missingPins($rows);
    $stop = microtime(TRUE) + 20;
    while ($missing && $geocoder->enabled() && microtime(TRUE) < $stop) {
      $geocoder->saveAddress(array_shift($missing));
    }
    $left = count(DirectoryCsv::missingPins($rows));
    if ($left) {
      $this->messenger()->addWarning($this->formatPlural($left, '1 address has no map pin yet. Open this block again, choose Edit rows, then Find missing pins.', '@count addresses have no map pin yet. Open this block again, choose Edit rows, then Find missing pins.'));
    }
  }

  /**
   * Builds the access-filtered directory through the normal Drupal page route.
   */
  public function build(): array {
    $data = DirectoryData::normalize($this->configuration['data']);
    if ($data['heading'] === '' && !$data['heading_none']) {
      $data['heading'] = $this->label();
    }
    return DirectoryRenderer::build($data, $this->runtimeId ?? $this->configuration['instance']);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge(): int {
    return 0;
  }

}
