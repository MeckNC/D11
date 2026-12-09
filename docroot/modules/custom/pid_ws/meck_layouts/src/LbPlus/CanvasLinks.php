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
      // 2.0.40 (Mike, Dec. 9, 2026): save this section to the Section library
      // for re-use on other pages.
      if (\Drupal::moduleHandler()->moduleExists('section_library')
        && \Drupal::entityTypeManager()->getAccessControlHandler('section_library_template')->createAccess()) {
        $chrome['library'] = self::routeLink('section_library.add_section_to_library', new TranslatableMarkup('Save to library'), $section_params + ['template_type' => 'section'], 'library');
        $chrome['library']['#attributes']['aria-label'] = new TranslatableMarkup('Save section @number to the library', ['@number' => $delta + 1]);
      }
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
    $build = [
      '#type' => 'container',
      '#attributes' => [
        'data-layout-builder-highlight-id' => "section-$delta",
        'class' => ['meck-lb-add-section'],
      ],
      'link' => self::link('choose_section', new TranslatableMarkup('Add section'), $params + ['delta' => $delta]),
    ];
    $user = \Drupal::currentUser();
    // 2.0.40 (Mike, Dec. 9, 2026): add a section saved in the Section library,
    // or import sections from a file (the export's other half), here.
    if (\Drupal::moduleHandler()->moduleExists('section_library') && $user->hasPermission('import template from section library')) {
      $build['library'] = self::routeLink('section_library.choose_template_from_library', new TranslatableMarkup('Add from library'), $params + ['delta' => $delta], 'library');
    }
    if ($user->hasPermission('exchange meck layout sections')) {
      $build['import'] = self::routeLink('meck_layouts.section_import', new TranslatableMarkup('Import from file'), $params, 'import', ['position' => $delta]);
      // The import screen is a page of its own, not a panel.
      unset($build['import']['#attributes']['data-dialog-type'], $build['import']['#attributes']['data-dialog-renderer']);
      $build['import']['#attributes']['class'] = array_values(array_diff($build['import']['#attributes']['class'], ['use-ajax']));
    }
    return $build;
  }

  /**
   * An off-canvas link to any route (2.0.40).
   */
  private static function routeLink(string $route, TranslatableMarkup $label, array $params, string $operation, array $query = []): array {
    $link = self::link('choose_section', $label, $params);
    $link['#url'] = Url::fromRoute($route, $params, $query ? ['query' => $query] : []);
    $link['#attributes']['class'][] = 'layout-builder__link--' . $operation;
    return $link;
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
