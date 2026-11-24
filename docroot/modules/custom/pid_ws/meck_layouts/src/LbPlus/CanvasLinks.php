<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\LbPlus;

use Drupal\Core\Plugin\PluginFormInterface;
use Drupal\Core\Plugin\PluginWithFormsInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\meck_layouts\LayoutClose;

/**
 * Adds core off-canvas links and drag controls to the Plus editor.
 */
final class CanvasLinks implements TrustedCallbackInterface {

  public static function trustedCallbacks(): array {
    return ['preRender'];
  }

  public static function preRender(array $element): array {
    $storage = $element['#section_storage'] ?? NULL;
    if (!$storage instanceof SectionStorageInterface || !isset($element['layout_builder'])) {
      return $element;
    }
    $canvas = &$element['layout_builder'];
    $plus = $canvas['#attached']['drupalSettings']['LB+'] ?? NULL;
    if (!empty($plus['isLayoutBlock'])) {
      return $element;
    }

    $canvas['#attributes']['data-meck-lb-state'] = \Drupal::service(LayoutClose::class)->isClean($storage) ? 'clean' : 'dirty';
    if ($plus === NULL) {
      $canvas['#attached']['library'][] = 'meck_layouts/editor';
      foreach (Element::children($canvas) as $key) {
        if (isset($canvas[$key]['configure'])) {
          $canvas[$key]['configure']['#title'] = new TranslatableMarkup('Configure Section');
        }
      }
      return $element;
    }

    $params = [
      'section_storage_type' => $storage->getStorageType(),
      'section_storage' => $storage->getStorageId(),
    ];
    $children = [];
    $children['meck_add_section_0'] = self::addSection($params, 0);
    foreach (Element::children($canvas) as $key) {
      $children[$key] = $canvas[$key];
      if (!isset($children[$key]['layout-builder__section']['#layout'])) {
        continue;
      }
      $section = &$children[$key]['layout-builder__section'];
      $delta = $section['#attributes']['data-layout-delta'];
      $section_params = $params + ['delta' => $delta];
      $section['#attributes']['data-meck-lb-section'] = '';
      $chrome = [
        '#type' => 'container',
        '#weight' => -110,
        '#attributes' => ['class' => ['meck-lb-section-chrome']],
      ];
      $chrome['handle'] = [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#attributes' => [
          'class' => ['meck-lb-section-handle'],
          'role' => 'img',
          'tabindex' => '0',
          'aria-label' => new TranslatableMarkup('Drag to move section'),
          'title' => new TranslatableMarkup('Drag to move section'),
        ],
      ];
      $layout_class = $section['#layout']->getClass();
      if (is_a($layout_class, PluginFormInterface::class, TRUE) || is_a($layout_class, PluginWithFormsInterface::class, TRUE)) {
        $chrome['configure'] = self::link('configure_section', new TranslatableMarkup('Configure Section'), $section_params, 'configure');
      }
      $chrome['remove'] = self::link('remove_section', new TranslatableMarkup('Remove section'), $section_params, 'meck-remove');
      $chrome['remove']['#attributes']['aria-label'] = new TranslatableMarkup('Remove section @number', ['@number' => $delta + 1]);
      $section['meck_section_chrome'] = $chrome;
      foreach ($section['#layout']->getRegionNames() as $region) {
        self::addBlockMoveControls($section['section'][$region], $section_params + ['region' => $region]);
        $section['section'][$region]['layout_builder_add_block'] = [
          '#type' => 'container',
          '#weight' => 1000,
          '#attributes' => ['data-layout-builder-highlight-id' => "block-$delta-$region"],
          'link' => self::link('choose_block', new TranslatableMarkup('Add block'), $section_params + ['region' => $region]),
        ];
      }
      unset($section);
      $children['meck_add_section_' . ($delta + 1)] = self::addSection($params, $delta + 1);
    }
    $canvas = $children + array_diff_key($canvas, $children);
    $canvas['#attributes']['data-meck-move-url'] = Url::fromRoute('layout_builder.move_block', $params)->toString();
    $storages = \Drupal::service('meck_layouts.section_storage_loader');
    $canvas['#attributes']['data-meck-section-move-url'] = Url::fromRoute('meck_layouts.lb_plus.move_section_to', $params, [
      'query' => [
        'token' => $storages->token($storage->getStorageType(), $storage->getStorageId()),
        'navigationMode' => 'edit',
      ],
    ])->toString();
    $canvas['#cache']['max-age'] = 0;
    $canvas['#attached']['library'][] = 'core/sortable';
    $canvas['#attached']['library'][] = 'meck_layouts/editor';
    $canvas['#attached']['library'][] = 'core/drupal.dialog.off_canvas';
    return $element;
  }

  private static function addBlockMoveControls(array &$region_build, array $params): void {
    $region_build['#attributes']['data-region'] ??= $params['region'];
    foreach (Element::children($region_build) as $key) {
      $block = &$region_build[$key];
      $classes = $block['#attributes']['class'] ?? [];
      if (!in_array('layout-builder-block', $classes, TRUE) && !in_array('js-layout-builder-block', $classes, TRUE)) {
        continue;
      }
      $uuid = $block['#attributes']['data-layout-block-uuid'] ?? $block['#attributes']['data-block-uuid'] ?? $key;
      $block['#attributes']['data-layout-block-uuid'] = $uuid;
      $block['#attributes']['class'] = array_values(array_unique([...$classes, 'layout-builder-block', 'js-layout-builder-block']));
      $block['#meck_move_controls'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-lb-block-move']],
        'handle' => [
          '#type' => 'html_tag',
          '#tag' => 'span',
          '#attributes' => [
            'class' => ['meck-lb-drag-handle'],
            'role' => 'img',
            'aria-label' => new TranslatableMarkup('Drag to move block'),
            'title' => new TranslatableMarkup('Drag to move block'),
            'tabindex' => '-1',
          ],
        ],
        'move' => self::link('move_block_form', new TranslatableMarkup('Move block'), $params + ['uuid' => $uuid], 'move'),
      ];
    }
  }

  private static function addSection(array $params, int $delta): array {
    return [
      '#type' => 'container',
      '#attributes' => ['data-layout-builder-highlight-id' => "section-$delta"],
      'link' => self::link('choose_section', new TranslatableMarkup('Add section'), $params + ['delta' => $delta]),
    ];
  }

  private static function link(string $route, TranslatableMarkup $label, array $params, string $operation = 'add'): array {
    return [
      '#type' => 'link',
      '#title' => $label,
      '#url' => Url::fromRoute('layout_builder.' . $route, $params),
      '#attributes' => [
        'class' => ['use-ajax', 'layout-builder__link', 'layout-builder__link--' . $operation, 'meck-lb-editor-link'],
        'data-dialog-type' => 'dialog',
        'data-dialog-renderer' => 'off_canvas',
      ],
    ];
  }

}
