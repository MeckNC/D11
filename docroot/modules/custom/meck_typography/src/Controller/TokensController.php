<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_typography\HowtoTabs;
use Drupal\meck_typography\Typography;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration > MeckNC > MeckNC Typography > Tokens.
 */
class TokensController implements ContainerInjectionInterface {

  public function __construct(protected Typography $typography) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static($container->get('meck_typography.typography'));
  }

  /**
   * Token list page.
   */
  public function page(): array {
    $rows = [];
    foreach ($this->typography->builder()->tokenList($this->typography->siteOverrides()) as $row) {
      $rows[] = [
        Html::escape($row['layer']),
        Html::escape($row['group']),
        ['data' => ['#markup' => '<code>' . Html::escape($row['token']) . '</code>']],
        ['data' => ['#markup' => '<code>' . Html::escape($row['value']) . '</code>']],
        Html::escape($row['label']),
      ];
    }
    return [
      'meck_howto_tab' => HowtoTabs::build('tokens'),
      '#attached' => ['library' => ['meck_typography/admin']],
      '#cache' => ['tags' => Typography::TAGS],
      'intro' => [
        '#markup' => '<p>' . t('Three layers: core font and size tokens, semantic <code>--meck-type-*</code> tokens, and optional per-site overrides. These are CSS variables only; the theme is not rewired.') . '</p>',
      ],
      'table' => [
        '#type' => 'table',
        '#header' => [t('Layer'), t('Group'), t('Token'), t('Value'), t('Label')],
        '#rows' => $rows,
        '#empty' => t('No tokens yet. Add a font or a style first.'),
        '#attributes' => ['class' => ['meck-type-tokens']],
      ],
    ];
  }

}
