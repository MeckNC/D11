<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\LbPlus;

use Drupal\Component\Utility\Html;
use Drupal\Core\Render\Markup;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\lb_plus\Event\SectionToolIndicatorEvent;
use Drupal\meck_layouts\LayoutOperations;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * The Meck section bar in the Layout Builder Plus editor (features 10, 12, 13).
 *
 * Each top-level section gets controls after the section's name for moving,
 * duplicating, and exporting the section. They are keyboard
 * operable, so the move controls are the keyboard alternative to
 * Layout Builder Plus's section drag. The links are also handed to
 * drupalSettings so the "Duplicate" tool can offer "Duplicate section".
 *
 * Nested layouts (Layout Builder Plus layout blocks) are out of scope.
 */
final class SectionToolbar implements EventSubscriberInterface {

  use StringTranslationTrait;

  public function __construct(
    private readonly StorageLoader $storages,
    private readonly LayoutOperations $operations,
    private readonly AccountInterface $currentUser,
  ) {}

  public static function getSubscribedEvents(): array {
    return class_exists(SectionToolIndicatorEvent::class)
      ? [SectionToolIndicatorEvent::class => ['onSection', -10]]
      : [];
  }

  public function onSection(SectionToolIndicatorEvent $event): void {
    if ($event->isNested()) {
      return;
    }
    $type = $event->getStorageType();
    $id = $event->getStorageId();
    $storage = $this->storages->load($type, $id);
    $delta = $event->getSectionDelta();
    if ($storage === NULL || $delta >= $storage->count()) {
      return;
    }
    $build = $event->getBuild();
    $build['meck_section_bar'] = $this->bar($type, $id, $delta, $storage->count(), (string) $this->operations->sectionLabel($storage->getSection($delta), $delta), $event->getSectionUuid());
    $build['#attributes']['class'][] = 'meck-lb-section';
    $build['#attached']['library'][] = 'meck_layouts/lb_section_bar';
    $build['#attached']['drupalSettings']['meckLayouts']['sections'][$event->getSectionUuid()] = $build['meck_section_bar']['#meck_urls'];
    $event->setBuild($build);
  }

  /**
   * The bar render array. Public for tests.
   */
  public function bar(string $type, string $id, int $delta, int $count, string $label, string $section_uuid): array {
    $params = [
      'section_storage_type' => $type,
      'section_storage' => $id,
      'delta' => $delta,
    ];
    $query = ['token' => $this->storages->token($type, $id), 'navigationMode' => 'edit'];
    $urls = [
      'up' => Url::fromRoute('meck_layouts.lb_plus.move_section', $params + ['direction' => 'up'], ['query' => $query])->toString(),
      'down' => Url::fromRoute('meck_layouts.lb_plus.move_section', $params + ['direction' => 'down'], ['query' => $query])->toString(),
      'duplicate' => Url::fromRoute('meck_layouts.lb_plus.duplicate_section', $params, ['query' => $query])->toString(),
    ];
    $can_export = $this->currentUser->hasPermission('exchange meck layout sections');
    if ($can_export) {
      $urls['export'] = Url::fromRoute('meck_layouts.section_export_one', $params)->toString();
    }
    $name_id = Html::getUniqueId('meck-lb-secbar-' . $section_uuid);
    $bar = [
      '#type' => 'container',
      '#weight' => -100,
      '#meck_urls' => $urls,
      '#attributes' => [
        'class' => ['meck-lb-secbar'],
        'role' => 'group',
        'aria-labelledby' => $name_id,
        'data-meck-lb-secbar' => '',
        'data-meck-lb-delta' => (string) $delta,
        'data-meck-lb-count' => (string) $count,
      ],
      '#cache' => ['max-age' => 0],
      'name' => [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#value' => Markup::create(Html::escape($label)),
        '#attributes' => ['class' => ['meck-lb-secbar__name'], 'id' => $name_id],
      ],
      'up' => $this->button('up', $this->t('Move section up'), $urls['up'], $delta === 0),
      'down' => $this->button('down', $this->t('Move section down'), $urls['down'], $delta >= $count - 1),
      'sep' => ['#markup' => '<span class="meck-lb-secbar__sep" aria-hidden="true"></span>'],
      'duplicate' => $this->button('duplicate', $this->t('Duplicate section'), $urls['duplicate'], FALSE),
    ];
    if ($can_export) {
      // A file download: a link, not an Ajax action.
      $bar['export'] = [
        '#type' => 'html_tag',
        '#tag' => 'a',
        '#value' => Markup::create(self::icon('export') . '<span class="visually-hidden">' . Html::escape((string) $this->t('Export section to file')) . '</span>'),
        '#attributes' => [
          'href' => $urls['export'],
          'class' => ['meck-lb-ib'],
          'title' => (string) $this->t('Export section to file'),
          'data-meck-lb-action' => 'export',
          'download' => '',
        ],
      ];
    }
    return $bar;
  }

  /**
   * One icon button. A disabled button (first section up, last down) is
   * skipped by Tab, as native disabled buttons are.
   */
  private function button(string $action, \Stringable|string $label, string $url, bool $disabled): array {
    $attributes = [
      'type' => 'button',
      'class' => ['meck-lb-ib'],
      'title' => (string) $label,
      'data-meck-lb-action' => $action,
      'data-meck-lb-url' => $url,
    ];
    if ($disabled) {
      $attributes['disabled'] = 'disabled';
    }
    return [
      '#type' => 'html_tag',
      '#tag' => 'button',
      '#value' => Markup::create(self::icon($action) . '<span class="visually-hidden">' . Html::escape((string) $label) . '</span>'),
      '#attributes' => $attributes,
    ];
  }

  /**
   * Inline SVG icons (decorative; the button text is the name).
   */
  public static function icon(string $name): string {
    $paths = [
      'up' => '<path d="M12 19V5M5 12l7-7 7 7"/>',
      'down' => '<path d="M12 5v14M19 12l-7 7-7-7"/>',
      'duplicate' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
      'export' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
      'import' => '<path d="M12 20V9M7 14l5-5 5 5M5 4h14"/>',
    ];
    return '<svg class="meck-lb-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
  }

}
