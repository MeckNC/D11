<?php

declare(strict_types=1);

namespace Drupal\meck_accordion\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_accordion\AccordionData;
use Drupal\meck_accordion\AccordionRenderer;
use Drupal\meck_accordion\PageAnchors;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\FormattedText;
use Drupal\meck_component_base\Heading;

/**
 * Meck Accordion: panels with a title and rich text, in one of three styles.
 */
#[Block(
  id: 'meck_accordion',
  admin_label: new TranslatableMarkup('Meck Accordion'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class AccordionBlock extends BlockBase {

  /**
   * Empty panels offered in the form after the saved ones.
   */
  public const EMPTY_ROWS = 2;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'label_display' => '0',
      'data' => AccordionData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * The normalized saved settings.
   */
  protected function data(): array {
    return AccordionData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_accordion/builder';
    $form['#attributes']['class'][] = 'macc-builder';

    $form['layout'] = [
      '#type' => 'details',
      '#title' => $this->t('Style and options'),
      '#open' => TRUE,
    ];
    $form['layout']['style'] = [
      '#type' => 'radios',
      '#title' => $this->t('Style'),
      '#options' => [
        'divider' => $this->t('Divider list'),
        'cards' => $this->t('Cards'),
        'steps' => $this->t('Numbered steps'),
      ],
      '#default_value' => $d['style'],
      '#description' => $this->t('Divider list: quiet rows for FAQs. Cards: each panel is a card. Numbered steps: numbers show the order of a process.'),
    ];
    $form['layout']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Panel title heading level'),
      '#options' => Heading::levelOptions(2),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('Each panel title is a heading. Use H3 when the accordion sits under an H2 section heading, H2 when it sits right under the page title.'),
    ];
    $form['layout']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Panel title style'),
      '#options' => AccordionData::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['layout']['expand_all'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show an "Expand all / Collapse all" button'),
      '#default_value' => $d['expand_all'],
      '#description' => $this->t('Off by default. Useful for long lists that visitors may want to read or print in full.'),
    ];

    $color_titles = [
      'header_color' => $this->t('Header background'),
      'panel_color' => $this->t('Panel background'),
    ];
    foreach (AccordionData::COLOR_ROLES as $key => $role) {
      $form['layout'][$key] = ComponentColors::element($role, $d[$key], [
        '#title' => $color_titles[$key],
        '#empty_option' => $this->t('Use accordion default'),
      ]);
    }

    $form['panels_help'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Up to @max panels. Each panel needs a title and text. Clear both to remove a panel. All panels start closed unless you check "Start open"; several panels can be open at once. Need more panels? Use "Add panel" below the list.', ['@max' => AccordionData::MAX_PANELS]),
    ];
    // The saved panels plus a few empty ones, and one more for each "Add
    // panel". Rows keep their index, so typed values stay with their panel.
    $state = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $rows = $d['panels'];
    $initial = min(AccordionData::MAX_PANELS, max(3, count($rows) + static::EMPTY_ROWS));
    $count = min(AccordionData::MAX_PANELS, max($initial, (int) $state->get('macc_count')));
    $state->set('macc_count', $count);
    $parents = $form['#parents'] ?? ['settings'];
    $user_input = $state->getUserInput() ?? [];
    $input = (array) NestedArray::getValue($user_input, [...$parents, 'panels']);
    $wrapper = Html::cleanCssIdentifier('macc-panels-' . implode('-', $parents));
    $form['panels'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#prefix' => '<div id="' . $wrapper . '">',
      '#suffix' => '</div>',
    ];
    while (count($rows) < $count) {
      $rows[] = AccordionData::emptyPanel();
    }
    foreach ($rows as $i => $panel) {
      $n = $i + 1;
      $filled = !AccordionData::isEmpty($panel);
      // After "Add panel": keep panels with unsaved text open, and open the
      // new one.
      $typed = is_array($input[$i] ?? NULL) && !AccordionData::isEmpty($input[$i]);
      $added = $state->get('macc_added') === $i;
      $form['panels'][$i] = [
        '#type' => 'details',
        '#title' => $filled ? $this->t('Panel @n: @t', ['@n' => $n, '@t' => $panel['title']]) : $this->t('Panel @n (empty)', ['@n' => $n]),
        '#open' => $filled || $typed || $added || ($i === 0 && $d['panels'] === []),
        '#attributes' => ['class' => ['macc-panel-form'], 'data-macc-panel' => (string) $n],
      ];
      $p = &$form['panels'][$i];
      $p['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title'),
        '#default_value' => $panel['title'],
        '#maxlength' => AccordionData::MAX_LENGTH['title'],
        '#description' => $this->t('The button visitors click, for example "How to apply and what it costs".'),
      ];
      $p['icon'] = [
        '#type' => 'meck_fa_icon_picker',
        '#title' => $this->t('Panel @n icon (optional)', ['@n' => $n]),
        '#default_value' => ['icon' => $panel['icon'], 'style' => $panel['icon_style']],
        '#description' => $this->t('Decorative. The panel title supplies the button label.'),
      ];
      $format = $filled
        ? FormattedText::formFormat($panel['body']['format'])
        : (FormattedText::preferredFormat('full_html') ?? FormattedText::firstAllowed());
      $p['body'] = [
        '#type' => 'text_format',
        '#title' => $this->t('Text'),
        '#default_value' => $panel['body']['value'],
        '#format' => $format,
        '#rows' => 6,
        '#description' => $this->t('Shows when the panel is open. Headings, lists, links, images, tables, buttons and embeds are all fine. Start headings one level below the panel title.'),
      ];
      $p['open'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Start open'),
        '#default_value' => $panel['open'],
      ];
      $p['anchor'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Link ID'),
        '#default_value' => $panel['anchor'],
        '#maxlength' => AccordionData::MAX_LENGTH['anchor'],
        '#size' => 32,
        '#field_prefix' => '#',
        '#description' => $filled
          ? $this->t('Link to this panel with <code>#@id</code> at the end of the page address: the panel opens and the page scrolls to it. Changing this breaks links that use the old ID.', ['@id' => $panel['anchor']])
          : $this->t('Leave empty to make one from the title when you save. Letters, numbers and hyphens.'),
      ];
      $p['weight'] = [
        '#type' => 'select',
        '#title' => $this->t('Position'),
        '#options' => array_combine(range(1, $count), range(1, $count)),
        '#default_value' => $n,
      ];
      unset($p);
    }
    $form['panels']['add'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add panel'),
      '#name' => 'macc_add_' . $wrapper,
      '#submit' => [[static::class, 'addPanelSubmit']],
      '#ajax' => [
        'callback' => [static::class, 'panelsAjax'],
        'wrapper' => $wrapper,
        'effect' => 'none',
      ],
      '#limit_validation_errors' => [],
      '#access' => $count < AccordionData::MAX_PANELS,
    ];
    return $form;
  }

  /**
   * Adds one empty panel ("Add panel"), up to the most allowed.
   */
  public static function addPanelSubmit(array &$form, FormStateInterface $form_state): void {
    $state = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $count = (int) $state->get('macc_count');
    if ($count < AccordionData::MAX_PANELS) {
      $state->set('macc_added', $count);
      $state->set('macc_count', $count + 1);
    }
    $state->setRebuild();
  }

  /**
   * Ajax: the rebuilt panel list.
   */
  public static function panelsAjax(array &$form, FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    return NestedArray::getValue($form, array_slice($parents, 0, -1)) ?? [];
  }

  /**
   * The submitted panels in position order, keyed by form index.
   *
   * @return array<int, array>
   *   Form index => normalized panel (empty panels dropped).
   */
  protected function submittedPanels(FormStateInterface $form_state): array {
    $rows = [];
    foreach ((array) $form_state->getValue('panels') as $i => $row) {
      if (!is_array($row)) {
        continue;
      }
      $panel = AccordionData::normalizePanel([
        'title' => $row['title'] ?? '',
        'body' => is_array($row['body'] ?? NULL) ? $row['body'] : ['value' => (string) ($row['body'] ?? '')],
        'open' => $row['open'] ?? FALSE,
        'anchor' => $row['anchor'] ?? '',
        'icon' => $row['icon']['icon'] ?? '',
        'icon_style' => $row['icon']['style'] ?? 'solid',
      ]);
      if (AccordionData::isEmpty($panel)) {
        continue;
      }
      $rows[(int) $i] = ['panel' => $panel, 'weight' => (int) ($row['weight'] ?? ((int) $i + 1))];
    }
    uksort($rows, static fn(int $a, int $b): int => [$rows[$a]['weight'], $a] <=> [$rows[$b]['weight'], $b]);
    return array_map(static fn(array $r): array => $r['panel'], $rows);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $panels = $this->submittedPanels($form_state);
    if ($panels === []) {
      $form_state->setError($form['panels'][0]['title'], $this->t('Add at least one panel: a title and its text.'));
      return;
    }
    foreach (AccordionData::panelErrors($panels, PageAnchors::fromFormState($form_state)) as $i => $fields) {
      foreach ($fields as $field => $message) {
        $form_state->setError($form['panels'][$i][$field], $message);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = AccordionData::normalize([
      'style' => $form_state->getValue(['layout', 'style']),
      'heading_level' => $form_state->getValue(['layout', 'heading_level']),
      'heading_display' => $form_state->getValue(['layout', 'heading_display']),
      'expand_all' => $form_state->getValue(['layout', 'expand_all']),
      'header_color' => $form_state->getValue(['layout', 'header_color']),
      'panel_color' => $form_state->getValue(['layout', 'panel_color']),
      'panels' => array_values($this->submittedPanels($form_state)),
    ], PageAnchors::fromFormState($form_state));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    return AccordionRenderer::build($this->data());
  }

}
