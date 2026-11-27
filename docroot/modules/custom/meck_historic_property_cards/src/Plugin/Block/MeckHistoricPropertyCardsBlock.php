<?php

declare(strict_types=1);

namespace Drupal\meck_historic_property_cards\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_services_cards\Plugin\Block\MeckServicesCardsBlock;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Meck Historic Property Cards: Meck Services Cards for historic properties.
 *
 * The same settings, cards and template as Meck Services Cards, with
 * historic properties in place of services (hl.mecknc.gov's landmarks from
 * the shared index and this site's Meck Historic Property pages), and Town
 * or area in place of Department. Service-only settings (service terms,
 * facility filter and locations) are not offered.
 */
#[Block(
  id: 'meck_historic_property_cards',
  admin_label: new TranslatableMarkup('Meck Historic Property Cards'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class MeckHistoricPropertyCardsBlock extends MeckServicesCardsBlock {

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('meck_historic_property_cards.source'),
      $container->get('meck_news_listing.term_options'),
    );
  }

  /**
   * Settings: service-only ones are always off or empty.
   */
  public static function normalize(array $c): array {
    $show = in_array($c['show'] ?? '', ['properties', 'areas'], TRUE) ? $c['show'] : 'properties';
    $c = parent::normalize($c);
    $c['show'] = $show;
    $c['show_facilities'] = FALSE;
    $c['show_department_description'] = FALSE;
    $c['show_department_image'] = FALSE;
    foreach ([...array_keys(self::VOCABULARIES), 'facilities'] as $key) {
      $c[$key] = [];
    }
    return $c;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $c = static::normalize($this->configuration);
    $form = parent::blockForm($form, $form_state);
    $form['show'] = [
      '#type' => 'radios',
      '#title' => $this->t('Show'),
      '#options' => [
        'properties' => $this->t('Historic properties: one card per landmark'),
        'areas' => $this->t('Towns and districts: one card per town or neighborhood (Matthews, Plaza Midwood…), with its number of historic properties'),
      ],
      '#default_value' => $c['show'],
      '#weight' => ($form['source']['#weight'] ?? 0) - 1,
    ];
    $form['title']['#description'] = $this->t('Optional, for example "Historic properties". Leave blank for no heading.');
    $form['source']['#title'] = $this->t('Properties shown');
    $form['source']['#options'] = [
      'filters' => $this->t('By filters: every historic property that matches the Filters below'),
      'list' => $this->t('Hand-picked: the rows below, in order'),
    ];
    $form['group_by']['#options'] = [
      'none' => $this->t('None: one list, A to Z'),
      'department' => $this->t('Town or area: a heading for each (linked to its page on hl.mecknc.gov), A to Z'),
    ];
    $form['department']['#title'] = $this->t('Town or area headings');
    $form['department']['group_title_tag']['#title'] = $this->t('Town or area heading level');
    $form['department']['show_department_description']['#access'] = FALSE;
    $form['department']['show_department_image']['#access'] = FALSE;
    $form['layout']['#options']['list'] = $this->t('Wide (list): one property per row, title and summary');
    $form['limit']['#title'] = $this->t('Number of properties');
    $form['limit']['#description'] = '';
    $form['summary']['#options']['full'] = $this->t('Whole summary');
    $form['display_images']['#title'] = $this->t('Display property image');
    $form['display_images']['#description'] = $this->t("Shows each property's Image, including hl.mecknc.gov's landmarks.");
    if (($form['default_image']['#type'] ?? '') === 'meck_media_picker') {
      $form['default_image']['#description'] = str_replace((string) $this->t('whose service has no image'), (string) $this->t('whose property has no image'), (string) $form['default_image']['#description']);
    }
    $form['show_facilities']['#access'] = FALSE;
    $form['accent']['#description'] = $this->t('Card borders, card titles, the accent line on each card, town or area headings and the See More link.');
    $form['department_colors']['#title'] = $this->t('Town or area colors');
    $form['department_colors']['#description'] = $this->t("A town or area's own color for its heading bar and the accent line on its cards. Others use the Card color.");
    foreach (array_keys($form['department_colors']) as $i) {
      if (is_int($i)) {
        $form['department_colors'][$i]['department']['#title'] = $this->t('Town or area @n', ['@n' => $i + 1]);
        $form['department_colors'][$i]['color']['#title'] = $this->t('Color for town or area @n', ['@n' => $i + 1]);
      }
    }
    $form['filters']['#description'] = $this->t("Leave a filter empty for every property. Properties are hl.mecknc.gov's landmarks (live from the county search index) and this site's Meck Historic Property pages.");
    $form['filters']['departments']['#title'] = $this->t('Town or area');
    $form['filters']['departments']['#description'] = $this->t('Towns and neighborhoods with historic properties.');
    foreach ([...array_keys(self::VOCABULARIES), 'facilities'] as $key) {
      $form['filters'][$key]['#access'] = FALSE;
    }
    $form['filters']['#open'] = (bool) static::normalize($this->configuration)['departments'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    parent::blockSubmit($form, $form_state);
    $this->configuration['show'] = (string) $form_state->getValue('show');
    $this->configuration = static::normalize($this->configuration) + $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = static::normalize($this->configuration);
    $this->source->mode = $c['show'];
    $build = parent::build();
    if (isset($build['#markup'])) {
      $build['#markup'] = '<div>' . $this->t('Meck Historic Property Cards placeholder. No historic properties match these settings yet. This message will not show on the published page.') . '</div>';
    }
    if (isset($build['#theme'])) {
      $areas = array_map('mb_strtolower', array_keys($this->source->departmentNames()));
      $build['#cards'] = array_map(fn(array $card): array => $this->propertyCard($card, $c['show'], $areas), $build['#cards']);
      foreach ($build['#groups'] as &$group) {
        $group['cards'] = array_map(fn(array $card): array => $this->propertyCard($card, $c['show'], $areas), $group['cards']);
      }
      unset($group);
      $build['#label'] = (string) ($c['show'] === 'areas' ? $this->t('Towns and districts') : $this->t('Historic properties'));
      $build['#cache']['tags'] = array_values(array_diff($build['#cache']['tags'], ['config:views.view.services_listing']));
    }
    return $build;
  }

  /**
   * A card with its property types as tags and its details.
   *
   * @param array $card
   *   Card data from HistoricPropertySource.
   * @param string $show
   *   What the block shows: "properties" or "areas".
   * @param string[] $areas
   *   Every area name, lower case (not shown as property types).
   */
  public function propertyCard(array $card, string $show, array $areas): array {
    if ($show === 'areas') {
      $count = (int) ($card['count'] ?? 0);
      $card['details'] = $count ? [['text' => (string) $this->formatPlural($count, '1 historic property', '@count historic properties')]] : [];
      $card['tags'] = [];
      return $card;
    }
    $card['tags'] = array_slice(HistoricPropertySource::types($card, $areas), 0, 3);
    $year = (string) ($card['year_built'] ?? '');
    $card['details'] = $year !== '' ? [['text' => (string) $this->t('Built @year', ['@year' => $year])]] : [];
    return $card;
  }

  /**
   * {@inheritdoc}
   */
  public function htmlId(): string {
    return str_replace('meck-sc-', 'meck-hpc-', parent::htmlId());
  }

}
