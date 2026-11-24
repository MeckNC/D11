<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Markup;
use Drupal\meck_colors\HowtoTabs;
use Drupal\meck_colors\Palette;

/**
 * Lists every token and its value (read-only).
 */
class TokensController extends ControllerBase {

  /**
   * The Tokens page.
   */
  public function page(): array {
    /** @var \Drupal\meck_colors\Palette $palette */
    $palette = \Drupal::service('meck_colors.palette');
    $default = $palette->defaultGroupId();
    $list = $palette->builder()->tokenList($default, $palette->siteOverrides());
    $build = [
      'meck_howto_tab' => HowtoTabs::build('tokens'),
      '#attached' => ['library' => ['meck_colors/swatch']],
      '#cache' => ['tags' => Palette::TAGS],
      'intro' => [
        '#markup' => '<p>' . $this->t('Core tokens hold every color and shade. Semantic tokens map roles to core tokens per group. The site layer is what :root uses on this site (default group: @g). Stylesheet: <code>@uri</code>.', ['@g' => $default ?? '-', '@uri' => $palette->cssUri() ?? 'inline']) . '</p>',
      ],
    ];
    $titles = ['site' => $this->t('Site (:root)'), 'semantic' => $this->t('Semantic, per group'), 'core' => $this->t('Core palette')];
    foreach (['site', 'semantic', 'core'] as $layer) {
      $rows = [];
      foreach ($list as $t) {
        if ($t['layer'] !== $layer) {
          continue;
        }
        $rows[] = [
          ['data' => ['#markup' => Markup::create('<span class="mcp__chip mcp__chip--mini" aria-hidden="true" style="background-color:' . $t['value'] . '"></span>')]],
          $t['group'],
          ['data' => ['#markup' => '<code>' . $t['token'] . '</code>']],
          $t['value'],
          ['data' => ['#markup' => '<code>' . htmlspecialchars($t['ref'] . ($t['css'] !== $t['value'] ? ' → ' . $t['css'] : '')) . '</code>']],
          $t['hidden'] ? $this->t('Hidden') : '',
        ];
      }
      $build[$layer] = [
        '#type' => 'details',
        '#title' => $titles[$layer] . ' (' . count($rows) . ')',
        '#open' => $layer === 'site',
        'table' => [
          '#type' => 'table',
          '#header' => [['data' => ['#markup' => '<span class="visually-hidden">' . $this->t('Swatch') . '</span>']], $this->t('Group'), $this->t('Token'), $this->t('Value'), $this->t('From'), $this->t('Status')],
          '#rows' => $rows,
        ],
      ];
    }
    return $build;
  }

}
