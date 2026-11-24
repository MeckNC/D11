<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_layouts\Exchange\ImportFormBase;
use Drupal\meck_layouts\SpacingFeed;
use Drupal\meck_layouts\SpacingOptions;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Import tab of Appearance > Meck Layouts: preview, then apply on confirm.
 *
 * Spacing has no items, only settings, so the "remove" choice of the shared
 * form is not offered. The preview adds one row per changed pixel value.
 */
final class SpacingImportForm extends ImportFormBase {

  /**
   * {@inheritdoc}
   */
  const EXCHANGE_SERVICE = 'meck_layouts.spacing_exchange';

  /**
   * The www feed, for the "next pull overwrites this" notice.
   */
  protected SpacingFeed $feed;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $form = parent::create($container);
    $form->feed = $container->get('meck_layouts.spacing_feed');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_layouts_spacing_import';
  }

  /**
   * {@inheritdoc}
   */
  protected function itemWords(): string {
    return (string) $this->t('spacing values');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);
    unset($form['remove']);
    if (!$this->feed->isSource() && $this->feed->isEnabled()) {
      $form['pull_notice'] = [
        '#type' => 'container',
        '#weight' => -90,
        '#attributes' => ['class' => ['messages', 'messages--warning']],
        'text' => [
          '#markup' => $this->t('This site reads spacing from www automatically. An imported file is replaced at the next read from www unless the automatic pull is turned off in this site’s settings.'),
        ],
      ];
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  protected function buildPreview(array $form, FormStateInterface $form_state): array {
    $form = parent::buildPreview($form, $form_state);
    $diff = $this->exchange()->diff((array) $form_state->get('data'));
    $rows = [];
    foreach ($diff['spacing_changes'] ?? [] as $change) {
      $rows[] = [
        ['data' => SpacingOptions::scaleLabel($change['scale']), 'header' => TRUE, 'scope' => 'row'],
        SpacingOptions::sizeLabel($change['size']),
        $change['device'] === 'desktop' ? $this->t('Desktop') : $this->t('Phone'),
        $change['previous'] . 'px',
        $change['new'] . 'px',
      ];
    }
    $form['spacing_changes'] = [
      '#type' => 'table',
      '#weight' => 50,
      '#caption' => $this->t('Spacing values that change'),
      '#header' => [
        ['data' => $this->t('Scale'), 'scope' => 'col'],
        ['data' => $this->t('Size'), 'scope' => 'col'],
        ['data' => $this->t('Screen'), 'scope' => 'col'],
        ['data' => $this->t('Now'), 'scope' => 'col'],
        ['data' => $this->t('From the file'), 'scope' => 'col'],
      ],
      '#rows' => $rows,
      '#empty' => $this->t('Every value in the file matches this site.'),
    ];
    $form['actions']['#weight'] = 100;
    return $form;
  }

}
