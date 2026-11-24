<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Exchange;

use Drupal\block_content\BlockContentInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Exchanges inline block field values as JSON and resolves local references.
 */
final class InlineBlockExchange {

  private const DAM_FIELD = 'acquia_dam_asset_id';

  public function __construct(
    private readonly EntityTypeManagerInterface $entities,
    private readonly EntityFieldManagerInterface $fields,
    private readonly AccountInterface $account,
  ) {}

  public function export(array $configuration): ?array {
    $storage = $this->entities->getStorage('block_content');
    // This is Drupal's own stored draft. Uploaded JSON never enters this path.
    $block = !empty($configuration['block_serialized'])
      ? unserialize($configuration['block_serialized'])
      : $storage->loadRevision($configuration['block_revision_id'] ?? 0);
    if (!$block instanceof BlockContentInterface) {
      return NULL;
    }
    $fields = [];
    $assets = [];
    $embeds = [];
    foreach ($this->portableFields($block->bundle()) as $name => $definition) {
      $fields[$name] = $block->get($name)->getValue();
      if (in_array($definition->getType(), ['text', 'text_long', 'text_with_summary'], TRUE)) {
        foreach ($fields[$name] as $item) {
          foreach (['value', 'summary'] as $property) {
            if (is_string($item[$property] ?? NULL)) {
              $this->exportEmbeds($item[$property], $embeds);
            }
          }
        }
      }
      if ($definition->getSetting('target_type') !== 'media') {
        continue;
      }
      foreach ($block->get($name)->referencedEntities() as $index => $media) {
        $asset = $this->assetId($media);
        if (is_string($asset) && $asset !== '') {
          $assets[$name][$index] = $asset;
        }
      }
    }
    return ['fields' => $fields, 'dam_assets' => $assets, 'media_embeds' => $embeds];
  }

  /**
   * Builds a new, unsaved inline block. Findings identify incomplete fields.
   */
  public function preview(string $bundle, array $payload, array &$findings): ?BlockContentInterface {
    $definitions = $this->portableFields($bundle);
    $fields = $payload['fields'] ?? NULL;
    $assets = $payload['dam_assets'] ?? [];
    $embeds = $payload['media_embeds'] ?? [];
    if (!is_array($fields) || !is_array($assets) || !is_array($embeds)) {
      throw new \InvalidArgumentException('Invalid inline block fields.');
    }
    // Findings that only inform (matched, or an item left out) do not stop
    // the block; the others do.
    $info = ['matched_reference', 'missing_reference'];
    $drop = [];
    foreach ($fields as $name => &$items) {
      if (!isset($definitions[$name])) {
        $findings[] = ['code' => 'missing_field', 'field' => $name];
        continue;
      }
      if (!is_array($items) || !array_is_list($items)) {
        throw new \InvalidArgumentException('Invalid inline block field items.');
      }
      $definition = $definitions[$name];
      $properties = $definition->getFieldStorageDefinition()->getPropertyDefinitions();
      foreach ($items as $index => &$item) {
        if (!is_array($item)) {
          throw new \InvalidArgumentException('Invalid inline block field value.');
        }
        foreach ($item as $property => $value) {
          if (!isset($properties[$property]) || $properties[$property]->isComputed()
            || (!is_scalar($value) && $value !== NULL && !($property === 'options' && is_array($value)))) {
            throw new \InvalidArgumentException('Invalid inline block field property.');
          }
        }
        $type = $definition->getSetting('target_type');
        $id = $item['target_id'] ?? NULL;
        if ($type && $id !== NULL) {
          $asset = $type === 'media' ? ($assets[$name][$index] ?? NULL) : NULL;
          $resolved = $this->resolve($type, $id, $asset);
          if ($resolved === NULL) {
            // Listed in the preview; the block is still added, without this
            // item (an image, a term or a page that is not on this site).
            $findings[] = ['code' => 'missing_reference', 'field' => $name, 'type' => $type, 'id' => $id, 'asset' => $asset];
            $drop[$name][] = $index;
          }
          else {
            $item['target_id'] = $resolved;
            $findings[] = [
              'code' => 'matched_reference',
              'field' => $name,
              'type' => $type,
              'id' => $resolved,
              'via' => is_string($asset) && $asset !== '' ? 'dam' : 'id',
            ];
          }
        }
        if ($definition->getType() === 'link' && is_string($item['uri'] ?? NULL)
          && preg_match('~^(?:entity:|internal:/)(node|taxonomy_term|media)/([0-9]+)(?:[?#]|$)~', $item['uri'], $match)
          && $this->resolve($match[1], $match[2], NULL) === NULL) {
          $findings[] = ['code' => 'missing_reference', 'field' => $name, 'type' => $match[1], 'id' => $match[2]];
          $drop[$name][] = $index;
        }
        if (in_array($definition->getType(), ['text', 'text_long', 'text_with_summary'], TRUE)) {
          foreach (['value', 'summary'] as $property) {
            if (is_string($item[$property] ?? NULL)) {
              $this->resolveEmbeds($item[$property], $embeds, $findings, $name);
            }
          }
        }
        if (array_key_exists('format', $item) && $item['format'] !== NULL) {
          $format = is_string($item['format']) && $this->entities->hasDefinition('filter_format')
            ? $this->entities->getStorage('filter_format')->load($item['format']) : NULL;
          if (!$format || !$format->status() || !$format->access('use', $this->account)) {
            $findings[] = ['code' => 'unavailable_text_format', 'field' => $name];
          }
        }
      }
      unset($item);
    }
    unset($items);
    foreach ($drop as $name => $indexes) {
      $fields[$name] = array_values(array_diff_key($fields[$name], array_flip($indexes)));
    }
    if (array_diff(array_column($findings, 'code'), $info)) {
      return NULL;
    }
    $block = $this->entities->getStorage('block_content')->create($fields + [
      'type' => $bundle,
      'reusable' => FALSE,
    ]);
    $invalid = FALSE;
    foreach ($block->validate() as $violation) {
      $findings[] = ['code' => 'invalid_block_field', 'field' => $violation->getPropertyPath(), 'message' => (string) $violation->getMessage()];
      $invalid = TRUE;
    }
    return $invalid ? NULL : $block;
  }

  private function assetId(\Drupal\Core\Entity\FieldableEntityInterface $media): ?string {
    $value = $media->hasField(self::DAM_FIELD)
      ? ($media->get(self::DAM_FIELD)->first()?->getValue()['asset_id'] ?? NULL)
      : NULL;
    return is_string($value) && $value !== '' ? $value : NULL;
  }

  private function exportEmbeds(string $html, array &$embeds): void {
    if (!str_contains($html, 'data-entity-uuid') || !$this->entities->hasDefinition('media')) {
      return;
    }
    $xpath = new \DOMXPath(Html::load($html));
    $storage = $this->entities->getStorage('media');
    foreach ($xpath->query('//*[@data-entity-type="media"][@data-entity-uuid]') as $element) {
      $uuid = $element->getAttribute('data-entity-uuid');
      if (array_key_exists($uuid, $embeds)) {
        continue;
      }
      $media = $storage->loadByProperties(['uuid' => $uuid]);
      $entity = reset($media);
      $embeds[$uuid] = $entity ? ['id' => $entity->id(), 'asset' => $this->assetId($entity)] : NULL;
    }
  }

  private function resolveEmbeds(string &$html, array $embeds, array &$findings, string $field): void {
    if (!str_contains($html, 'data-entity-uuid')) {
      return;
    }
    $document = Html::load($html);
    $xpath = new \DOMXPath($document);
    $changed = FALSE;
    $storage = $this->entities->hasDefinition('media') ? $this->entities->getStorage('media') : NULL;
    foreach ($xpath->query('//*[@data-entity-type="media"][@data-entity-uuid]') as $element) {
      $uuid = $element->getAttribute('data-entity-uuid');
      $id = $this->resolve('media', $embeds[$uuid]['id'] ?? NULL, $embeds[$uuid]['asset'] ?? NULL);
      $entity = $id !== NULL ? $storage->load($id) : NULL;
      if (!$entity && $storage) {
        $matches = $storage->loadByProperties(['uuid' => $uuid]);
        $entity = reset($matches);
      }
      if (!$entity) {
        // Taken out so the page does not show a broken embed.
        $findings[] = ['code' => 'missing_reference', 'field' => $field, 'type' => 'media', 'id' => $uuid];
        $element->parentNode?->removeChild($element);
        $changed = TRUE;
      }
      elseif ($uuid !== $entity->uuid()) {
        $element->setAttribute('data-entity-uuid', $entity->uuid());
        $changed = TRUE;
      }
    }
    if ($changed) {
      $html = Html::serialize($document);
    }
  }

  private function portableFields(string $bundle): array {
    return array_filter($this->fields->getFieldDefinitions('block_content', $bundle),
      static fn ($definition, $name): bool => $name === 'info' || !$definition->getFieldStorageDefinition()->isBaseField(),
      ARRAY_FILTER_USE_BOTH);
  }

  private function resolve(string $type, mixed $id, mixed $asset): string|int|null {
    if ((!is_int($id) && !is_string($id)) || !$this->entities->hasDefinition($type)) {
      return NULL;
    }
    $storage = $this->entities->getStorage($type);
    $candidate = $storage->load($id);
    if ($type !== 'media' || !is_string($asset) || $asset === '') {
      return $candidate?->id();
    }
    if ($candidate && $this->assetId($candidate) === $asset) {
      return $candidate->id();
    }
    if (isset($this->fields->getFieldStorageDefinitions('media')[self::DAM_FIELD])) {
      $matches = $storage->getQuery()->accessCheck(TRUE)
        ->condition(self::DAM_FIELD . '.asset_id', $asset)->range(0, 2)->execute();
      if (count($matches) === 1) {
        return reset($matches);
      }
    }
    return NULL;
  }

}
