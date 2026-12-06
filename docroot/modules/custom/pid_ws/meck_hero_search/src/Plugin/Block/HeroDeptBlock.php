<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_hero_search\HeroSearchRenderer;

/**
 * Department home hero: Hero search's photo design without the search box.
 *
 * Mike's mockup (Dec. 6, 2026): on department home pages this hero takes the
 * place of Hero search. The heading (H1 by default), intro, background photo
 * (Meck media picker), Meck color tint, wave and accent bar (above the
 * heading) work as in Hero search; there is no search box, pills or card.
 */
#[Block(
  id: 'meck_hero_dept',
  admin_label: new TranslatableMarkup('Hero, department home'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class HeroDeptBlock extends HeroSearchBlock {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    $config = parent::defaultConfiguration();
    $config['data'] = static::deptData($config['data']);
    return $config;
  }

  /**
   * The department-hero values: no search, pills or card; photo design.
   */
  public static function deptData(array $data): array {
    $data['show_search'] = FALSE;
    $data['pills_site'] = FALSE;
    $data['pills'] = [];
    $data['card_enabled'] = FALSE;
    $data['design'] = 'photo';
    if (($data['heading'] ?? '') === HeroSearchData::defaults()['heading']) {
      $data['heading'] = '';
    }
    if (($data['intro'] ?? '') === HeroSearchData::defaults()['intro']) {
      $data['intro'] = '';
    }
    return $data;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    foreach (['search', 'popular', 'card'] as $key) {
      if (isset($form[$key])) {
        $form[$key]['#access'] = FALSE;
      }
    }
    if (isset($form['text']['heading_level'])) {
      $form['text']['heading_level']['#description'] = $this->t('H1 when this hero is the top of the department home page.');
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $this->configuration['data'] = static::deptData(HeroSearchData::normalize((array) $this->configuration['data']));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = static::deptData($this->data());
    $data['design'] = 'photo';
    $seed = 'dept:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data));
    return HeroSearchRenderer::build($data, $seed);
  }

}
