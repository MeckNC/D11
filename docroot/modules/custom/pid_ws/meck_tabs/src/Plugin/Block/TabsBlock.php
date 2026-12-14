<?php

declare(strict_types=1);

namespace Drupal\meck_tabs\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_tabs\TabsColors;
use Drupal\meck_tabs\TabsContent;
use Drupal\meck_tabs\TabsData;
use Drupal\meck_tabs\TabsListing;
use Drupal\meck_tabs\TabsItemsForm;
use Drupal\meck_tabs\TabsRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Meck Tabbed: a section heading and 2-6 tabs of existing components.
 *
 * Works in Layout Builder and in Block layout. Each tab shows existing
 * components only (Views listings, Custom block library blocks, blocks
 * configured in Block layout); this form never creates content.
 */
#[Block(
  id: 'meck_tabs',
  admin_label: new TranslatableMarkup('Meck Tabbed'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class TabsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected TabsContent $content,
    protected RequestStack $requestStack,
    protected ElementInfoManagerInterface $elementInfo,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('meck_tabs.content'),
      $container->get('request_stack'),
      $container->get('element_info'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'label_display' => '0',
      'data' => TabsData::defaults(),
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
    return TabsData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_tabs/builder';
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $form['#attributes']['class'][] = 'meck-tabs-form';
    HowtoVideo::addToForm($form, 'meck_tabs', $this->t('Meck Tabbed'));

    $form['text'] = [
      '#type' => 'details',
      '#title' => $this->t('Section heading and intro'),
      '#open' => TRUE,
    ];
    $form['text']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Section heading'),
      '#default_value' => $d['heading'],
      '#required' => TRUE,
      '#maxlength' => 120,
      '#description' => $this->t('Screen readers use it as the name of the tab list.'),
    ];
    $form['text']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('Default H2. Use H1 only when this is the main heading of the page.'),
    ];
    $form['text']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['text']['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro line (optional)'),
      '#default_value' => $d['intro'],
      '#rows' => 2,
      '#maxlength' => 300,
    ];

    // 1.3.0: other sites re-read www's allowed list when their copy is more
    // than 10 minutes old; the picker offers allowed components only.
    $this->content->allowedList()?->refreshIfStale();
    $options = $this->content->options();
    $all = $this->content->options(TRUE);
    $form['tabs'] = [
      '#type' => 'details',
      '#title' => $this->t('Tabs'),
      '#open' => TRUE,
      '#description' => $this->t('2 to @max tabs, in order. A tab is used when it has a label; empty tabs are left out. Each tab shows existing components only: a listing (Views), a reusable block from the Custom block library, or a block configured in Block layout. To show something new, first create it there, then pick it here.', ['@max' => TabsData::MAX_TABS]),
    ];
    if ($options === []) {
      $form['tabs']['none'] = [
        '#markup' => '<p>' . $this->t('There are no listings or reusable blocks to show yet. Create one in the Custom block library or Views first.') . '</p>',
      ];
    }
    $rows = array_pad($d['tabs'], TabsData::MAX_TABS, TabsData::emptyTab());
    foreach ($rows as $i => $tab) {
      $n = $i + 1;
      $t = &$form['tabs'][$i];
      $t = [
        '#type' => 'details',
        '#title' => $tab['label'] !== '' ? $this->t('Tab @n: @label', ['@n' => $n, '@label' => $tab['label']]) : $this->t('Tab @n (empty)', ['@n' => $n]),
        '#open' => $tab['label'] !== '' || $i < TabsData::MIN_TABS,
        '#attributes' => ['class' => ['meck-tabs-form__tab']],
      ];
      $t['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Tab @n label', ['@n' => $n]),
        '#default_value' => $tab['label'],
        '#maxlength' => 40,
        '#size' => 30,
        '#description' => $this->t('Short, 1-3 words (for example News, Events, Get help).'),
      ];
      $t['slug'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Tab @n link name', ['@n' => $n]),
        '#default_value' => $tab['slug'],
        '#maxlength' => 40,
        '#size' => 30,
        '#description' => $this->t('Opens this tab from a link: ?tab=<em>link-name</em>. Lower case letters, numbers and hyphens. Leave empty to make it from the label.'),
      ];
      $t['icon'] = $this->iconField($n, $tab);
      // The 1.0.0 icon id kept by update 10101 stays saved.
      $t['icon_legacy'] = ['#type' => 'value', '#value' => $tab['icon_legacy'] ?? ''];
      // 1.2.0: the tab's own color (overrides the component accent for
      // this tab when it is open).
      $t['color'] = $this->tabColorPicker($n, (string) ($tab['color'] ?? ''));

      $t['intro'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Tab @n intro line (optional)', ['@n' => $n]),
        '#default_value' => $tab['intro'],
        '#maxlength' => 200,
      ];
      // 1.5.0: the tab's own News or Events listing (its settings are
      // saved here, so each page sets its own categories and departments).
      $t['listing'] = $this->listingField($n, $i, $tab['listing'] ?? TabsListing::empty());
      // 1.2.0: content rows with Edit (dialog), Up, Down, Remove, Undo.
      $tab_name = (string) ($form_state->get(['meck_tabs_labels', $i]) ?? $tab['label']);
      $t['items'] = TabsItemsForm::rows(
        TabsItemsForm::current($form_state, $i, $tab['items']),
        $tab_name !== '' ? $tab_name : (string) $this->t('Tab @n', ['@n' => $n]),
        $i,
        $options,
        $this->content,
        $form_state->get(['meck_tabs_undo', $i]),
        $all,
      );
      $t['view_all_text'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Tab @n View all text', ['@n' => $n]),
        '#default_value' => $tab['view_all_text'],
        '#maxlength' => 60,
        '#size' => 30,
        '#description' => $this->t('Default: "View all". Shown at the right of the tab row while this tab is open; screen readers hear "View all @label". Leave the link empty to show no View all link for this tab.', ['@label' => $tab['label'] !== '' ? $tab['label'] : $this->t('(tab label)')]),
      ];
      $t['view_all_link'] = LinkField::element([
        '#title' => $this->t('Tab @n View all link', ['@n' => $n]),
      ], $tab['view_all_link']);
      unset($t);
    }

    $default_options = [];
    foreach ($rows as $i => $tab) {
      $default_options[$i] = $tab['label'] !== '' ? $this->t('Tab @n: @label', [
        '@n' => $i + 1,
        '@label' => $tab['label'],
      ]) : $this->t('Tab @n', ['@n' => $i + 1]);
    }
    $default_index = 0;
    foreach ($d['tabs'] as $i => $tab) {
      if ($tab['slug'] === $d['default_tab']) {
        $default_index = $i;
      }
    }
    $form['display'] = [
      '#type' => 'details',
      '#title' => $this->t('Default tab and phone layout'),
      '#open' => TRUE,
    ];
    $form['display']['default_tab'] = [
      '#type' => 'select',
      '#title' => $this->t('Open first'),
      '#options' => $default_options,
      '#default_value' => $default_index,
      '#description' => $this->t('The tab that is open when the page loads. A link with ?tab=<em>link-name</em> opens another tab.'),
    ];
    $form['display']['phone_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('On phones'),
      '#options' => [
        'swipe' => $this->t('Swipe: one row of tabs that scrolls sideways, with a fade and arrow hint (default)'),
        'stack' => $this->t('Stack: the tabs become a stacked list'),
      ],
      '#default_value' => $d['phone_mode'],
    ];

    $form['colors'] = [
      '#type' => 'details',
      '#title' => $this->t('Colors'),
      '#open' => TRUE,
      '#description' => $this->t('MeckNC Colors only. Only colors that pass contrast are offered; saving is blocked if a color fails.'),
    ];
    // 1.2.0 (item 36): one accent for the selected tab's underline, the
    // View all link (and the focus ring, as in 1.1.0). Offered only when
    // the View all text reaches 4.5:1 and the underline 3:1 on white
    // (MeckNC Colors' ColorMath thresholds).
    $form['colors']['accent_color'] = $this->picker($this->t('Accent color: selected tab underline and View all link'), $d['accent_color'], 'accent_color');
    $form['colors']['accent_color']['#description'] = $this->t('Default Teal. Only colors whose View all text reaches 4.5:1 and whose underline reaches 3:1 on white are offered.');
    // The 1.0.0 "selected tab" color now colors the section heading only.
    $heading = TabsColors::hex($d['selected_color']);
    $heading_value = $heading !== NULL && TabsColors::problem('selected_color', $heading) === NULL ? $d['selected_color'] : 'county_2020/black';
    $form['colors']['selected_color'] = $this->picker($this->t('Section heading color'), $heading_value, 'selected_color');
    // Kept as saved (1.0.0 underline); 1.2.0 draws a gray rule instead.
    $form['colors']['underline_color'] = ['#type' => 'value', '#value' => $d['underline_color']];
    return $form;
  }

  /**
   * A MeckNC Colors picker limited to colors that pass for the field.
   */
  protected function picker(TranslatableMarkup $title, string $value, string $field): array {
    $refs = TabsColors::refs($field);
    if ($this->elementInfo->getInfo('meck_color_picker')) {
      return [
        '#type' => 'meck_color_picker',
        '#title' => $title,
        '#default_value' => $value,
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => FALSE,
        '#attributes' => ['class' => ['meck-component-color']],
      ];
    }
    $options = [];
    foreach ($refs as $ref) {
      $options[$ref] = TabsColors::label($ref) . ' (' . strtoupper((string) TabsColors::hex($ref)) . ')';
    }
    return ['#type' => 'select', '#title' => $title, '#options' => $options, '#default_value' => $value];
  }

  /**
   * A tab's own color: the Meck color picker, AA-passing colors only.
   *
   * Empty = use the component accent (then Teal). Same rule as the accent:
   * View all text 4.5:1, underline 3:1 on white.
   */
  protected function tabColorPicker(int $n, string $value): array {
    $title = $this->t('Tab @n color (optional)', ['@n' => $n]);
    $description = $this->t('Used for this tab only, while it is open: its underline and its View all link. Empty: the component accent color. Only colors that pass contrast are offered.');
    $refs = TabsColors::refs('accent_color');
    if ($this->elementInfo->getInfo('meck_color_picker')) {
      return [
        '#type' => 'meck_color_picker',
        '#title' => $title,
        '#description' => $description,
        '#default_value' => $value,
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => $this->t('None: use the component accent'),
        '#attributes' => ['class' => ['meck-component-color', 'meck-tabs-form__color']],
      ];
    }
    $options = ['' => $this->t('None: use the component accent')];
    foreach ($refs as $ref) {
      $options[$ref] = TabsColors::label($ref) . ' (' . strtoupper((string) TabsColors::hex($ref)) . ')';
    }
    return [
      '#type' => 'select',
      '#title' => $title,
      '#description' => $description,
      '#options' => $options,
      '#default_value' => $value,
    ];
  }

  /**
   * The visual icon picker (meck_fontawesome).
   *
   * A name box is shown before the update that turns meck_fontawesome on
   * has run.
   */
  protected function iconField(int $n, array $tab): array {
    if ($this->elementInfo->getInfo('meck_fa_icon_picker')) {
      return [
        '#type' => 'meck_fa_icon_picker',
        '#title' => $this->t('Tab @n icon (optional)', ['@n' => $n]),
        '#default_value' => ['icon' => $tab['icon'], 'style' => $tab['icon_style']],
        '#description' => $this->t('Decorative; the label is what screen readers read. Only the icons allowed on www are shown.'),
      ];
    }
    return [
      '#type' => 'textfield',
      '#title' => $this->t('Tab @n icon (optional, Font Awesome name)', ['@n' => $n]),
      '#default_value' => $tab['icon'],
      '#maxlength' => 60,
      '#size' => 20,
    ];
  }

  /**
   * The "Listing for this tab" fields of tab $n (1.5.0).
   */
  protected function listingField(int $n, int $i, array $listing): array {
    $l = TabsListing::normalize($listing);
    $types = [];
    if ($this->content->hasListing('news')) {
      $types['news'] = $this->t('News');
    }
    if ($this->content->hasListing('events')) {
      $types['events'] = $this->t('Events');
    }
    $summary = TabsListing::summary($l);
    $el = [
      '#type' => 'details',
      '#title' => $summary !== '' ? $this->t('Tab @n listing (@summary)', ['@n' => $n, '@summary' => $summary]) : $this->t('Tab @n listing for this tab (optional)', ['@n' => $n]),
      '#open' => $l['type'] !== '',
      '#attributes' => ['class' => ['meck-tabs-form__listing']],
      '#description' => $this->t('A News or Events listing with its own settings, saved with this tab: pick any categories and departments for this page. It shows above the content picked below. Other pages are not affected.'),
    ];
    if ($types === []) {
      $el['type'] = ['#type' => 'value', '#value' => ''];
      $el['none'] = ['#markup' => '<p>' . $this->t('The Meck News Listing and Meck Events Listing modules are not installed on this site.') . '</p>'];
      return $el;
    }
    $name = 'settings[tabs][' . $i . '][listing][type]';
    $el['type'] = [
      '#type' => 'select',
      '#title' => $this->t('Tab @n listing', ['@n' => $n]),
      '#options' => $types,
      '#empty_option' => $this->t('- None -'),
      '#empty_value' => '',
      '#default_value' => $l['type'],
    ];
    $departments = $this->content->listingDepartments();
    foreach (['news' => $this->t('News categories'), 'events' => $this->t('Event categories')] as $type => $title) {
      if (!isset($types[$type])) {
        continue;
      }
      $options = $this->content->listingCategories($type);
      $saved = $l['type'] === $type ? $l['categories'] : [];
      // Keep saved categories that the lists no longer know.
      foreach ($saved as $uuid) {
        $options[$uuid] ??= (string) $this->t('Category @uuid', ['@uuid' => $uuid]);
      }
      $el[$type . '_categories'] = [
        '#type' => 'checkboxes',
        '#title' => $title,
        '#options' => $options,
        '#default_value' => $saved,
        '#description' => $options ? $this->t('Leave all unticked for every category.') : $this->t('No categories could be loaded.'),
        '#attributes' => ['class' => ['meck-tabs-form__terms']],
        '#states' => ['visible' => [':input[name="' . $name . '"]' => ['value' => $type]]],
      ];
    }
    $saved_departments = $l['departments'];
    foreach ($saved_departments as $uuid) {
      $departments[$uuid] ??= (string) $this->t('Department @uuid', ['@uuid' => $uuid]);
    }
    $el['departments'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Departments'),
      '#options' => $departments,
      '#default_value' => $saved_departments,
      '#description' => $this->t('Also lists items tagged with any of these departments. Filters add up: an item with any ticked category OR any ticked department is listed. Leave all unticked for this site\'s usual rule.'),
      '#attributes' => ['class' => ['meck-tabs-form__terms']],
      '#states' => ['invisible' => [':input[name="' . $name . '"]' => ['value' => '']]],
    ];
    // 1.6.0: the stand-alone listings' other filters.
    $facilities = $this->content->listingFacilities($l['facilities']);
    if ($facilities !== NULL) {
      $el['facilities'] = [
        '#type' => 'entity_autocomplete',
        '#title' => $this->t('Facilities'),
        '#description' => $this->t('Also lists items for these facilities. Separate several with commas. Leave empty for all.'),
        '#target_type' => 'node',
        '#tags' => TRUE,
        '#selection_handler' => 'default',
        '#selection_settings' => [
          'target_bundles' => ['facility'],
          'sort' => ['field' => '_none', 'direction' => 'ASC'],
        ],
        '#default_value' => $facilities ?: NULL,
        '#maxlength' => 4096,
        '#states' => ['invisible' => [':input[name="' . $name . '"]' => ['value' => '']]],
      ];
    }
    if (isset($types['events'])) {
      foreach (['age_groups' => $this->t('Age groups'), 'program_types' => $this->t('Program types')] as $key => $title) {
        $options = $this->content->listingTerms($key);
        if ($options === NULL) {
          continue;
        }
        $saved = $l['type'] === 'events' ? $l[$key] : [];
        foreach ($saved as $uuid) {
          $options[$uuid] ??= (string) $this->t('Term @uuid', ['@uuid' => $uuid]);
        }
        $el[$key] = [
          '#type' => 'checkboxes',
          '#title' => $title,
          '#options' => $options,
          '#default_value' => $saved,
          '#description' => $options ? $this->t('Leave all unticked for every one.') : $this->t('This site has no terms in this vocabulary yet.'),
          '#attributes' => ['class' => ['meck-tabs-form__terms']],
          '#states' => ['visible' => [':input[name="' . $name . '"]' => ['value' => 'events']]],
        ];
      }
    }
    // 1.6.0: 3 or 6 (news: per page, with a pager; events: the first ones).
    $counts = [
      3 => $this->t('3 (one row)'),
      6 => $this->t('6 (two rows)'),
    ];
    if ($l['type'] !== '' && !isset($counts[$l['count']])) {
      $counts[$l['count']] = $this->t('@n (saved before; pick 3 or 6)', ['@n' => $l['count']]);
    }
    $el['count'] = [
      '#type' => 'select',
      '#title' => $this->t('How many'),
      '#options' => $counts,
      '#default_value' => $l['type'] !== '' ? $l['count'] : TabsListing::defaultCount('news'),
      '#description' => $this->t('News shows this many stories a page, with page numbers below. Events shows the next ones and a List / Grid (calendar) toggle; the tab’s View all link leads to the rest. Both say “Displaying 1 - 6 of 54”.'),
      '#states' => ['invisible' => [':input[name="' . $name . '"]' => ['value' => '']]],
    ];
    $el['show_search'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the search bar'),
      '#description' => $this->t('A keyword search box and Sort by above the listing, with the number of results.'),
      '#default_value' => $l['show_search'],
      '#states' => ['invisible' => [':input[name="' . $name . '"]' => ['value' => '']]],
    ];
    if (isset($types['events'])) {
      $el['display_address'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Show addresses'),
        '#default_value' => $l['display_address'],
        '#states' => ['visible' => [':input[name="' . $name . '"]' => ['value' => 'events']]],
      ];
    }
    $el['display_images'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show images'),
      '#default_value' => $l['display_images'],
      '#states' => ['invisible' => [':input[name="' . $name . '"]' => ['value' => '']]],
    ];
    return $el;
  }

  /**
   * Saved listing data from the listing fields (1.5.0).
   */
  public static function listingValues(array $v): array {
    $type = (string) ($v['type'] ?? '');
    if (!isset(TabsListing::PLUGINS[$type])) {
      return TabsListing::empty();
    }
    return TabsListing::normalize([
      'type' => $type,
      'categories' => TabsListing::uuids($v[$type . '_categories'] ?? []),
      'departments' => TabsListing::uuids($v['departments'] ?? []),
      'facilities' => TabsContent::facilityUuids($v['facilities'] ?? []),
      'age_groups' => TabsListing::uuids($v['age_groups'] ?? []),
      'program_types' => TabsListing::uuids($v['program_types'] ?? []),
      // 1.6.0: one "How many"; forms from before used news_count/events_count.
      'count' => $v['count'] ?? $v[$type . '_count'] ?? 0,
      'display_images' => !empty($v['display_images']),
      'display_address' => !array_key_exists('display_address', $v) || !empty($v['display_address']),
      'show_search' => !empty($v['show_search']),
    ]);
  }

  /**
   * The raw tab rows from the form, by position.
   */
  protected function rows(FormStateInterface $form_state): array {
    $rows = [];
    foreach ((array) $form_state->getValue('tabs') as $i => $row) {
      if (!is_array($row) || !is_numeric($i)) {
        continue;
      }
      // 1.2.0: each content row is ['ref' => ..., 'ops' => ...] in the form.
      $items = [];
      foreach ((array) ($row['items'] ?? []) as $k => $item) {
        if (is_numeric($k)) {
          $items[(int) $k] = (string) (is_array($item) ? ($item['ref'] ?? '') : $item);
        }
      }
      ksort($items);
      $row['items'] = array_filter($items, 'strlen');
      if (is_array($row['icon'] ?? NULL)) {
        $row['icon_style'] = (string) ($row['icon']['style'] ?? 'solid');
        $row['icon'] = (string) ($row['icon']['icon'] ?? '');
      }
      $row['icon_style'] = (string) ($row['icon_style'] ?? 'solid');
      // 1.5.0: the listing fields => saved listing data.
      $row['listing'] = static::listingValues((array) ($row['listing'] ?? []));
      foreach (['label', 'slug', 'icon', 'intro', 'view_all_text', 'view_all_link', 'color'] as $k) {
        $row[$k] = trim((string) ($row[$k] ?? ''));
      }
      $rows[(int) $i] = $row;
    }
    ksort($rows);
    return $rows;
  }

  /**
   * The settings as submitted, normalized.
   */
  protected function submitted(FormStateInterface $form_state): array {
    $v = $form_state->getValues();
    $rows = $this->rows($form_state);
    $default = (int) ($v['display']['default_tab'] ?? 0);
    $used = array_filter($rows, static fn(array $r): bool => $r['label'] !== '');
    $data = TabsData::normalize([
      'heading' => $v['text']['heading'] ?? '',
      'heading_level' => $v['text']['heading_level'] ?? '2',
      'heading_display' => $v['text']['heading_display'] ?? '',
      'intro' => $v['text']['intro'] ?? '',
      'tabs' => array_values($used),
      'phone_mode' => $v['display']['phone_mode'] ?? 'swipe',
      'selected_color' => $v['colors']['selected_color'] ?? '',
      'underline_color' => $v['colors']['underline_color'] ?? '',
      'accent_color' => $v['colors']['accent_color'] ?? '',
      'accent_color_legacy' => $this->data()['accent_color_legacy'],
    ]);
    // The default tab is picked by position; store its link name.
    $position = array_search($default, array_keys($used), TRUE);
    $data['default_tab'] = $position !== FALSE ? $data['tabs'][$position]['slug'] : ($data['tabs'][0]['slug'] ?? '');
    return $data;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $rows = $this->rows($form_state);
    $offered = $this->content->refs();
    // 1.3.0 (Mike's lock Q18): an item already saved in this block may stay
    // when its type is no longer allowed; a not-allowed item can't be added.
    $all = $this->content->refs(TRUE);
    $saved = [];
    foreach ($this->data()['tabs'] as $saved_tab) {
      foreach ($saved_tab['items'] as $saved_ref) {
        $saved[$saved_ref] = TRUE;
      }
    }
    $used = 0;
    $slugs = [];
    foreach ($rows as $i => $row) {
      $n = $i + 1;
      $el = $form['tabs'][$i];
      $has_listing = $row['listing']['type'] !== '';
      $filled = $has_listing || $row['items'] !== [] || $row['intro'] !== '' || $row['view_all_link'] !== '' || $row['view_all_text'] !== '' || $row['slug'] !== '' || $row['icon'] !== '' || $row['color'] !== '';
      if ($row['label'] === '') {
        if ($filled) {
          $form_state->setError($el['label'], $this->t('Tab @n: add a label, or clear the tab.', ['@n' => $n]));
        }
        continue;
      }
      $used++;
      if ($row['color'] !== '') {
        $hex = TabsColors::hex($row['color']);
        $problem = $hex === NULL ? 'it is not a MeckNC Colors palette color' : TabsColors::problem('accent_color', $hex);
        if ($problem !== NULL) {
          $form_state->setError($el['color'], $this->t('Tab @n color: @p. Pick another color or None.', [
            '@n' => $n,
            '@p' => $problem,
          ]));
        }
      }
      if ($row['items'] === [] && !$has_listing) {
        $form_state->setError($el['items'][0]['ref'], $this->t('Tab @n (@label): pick a listing for this tab or at least one existing component to show.', [
          '@n' => $n,
          '@label' => $row['label'],
        ]));
      }
      foreach ($row['items'] as $k => $ref) {
        if (!isset($offered[$ref]) && !(isset($saved[$ref]) && isset($all[$ref]))) {
          $target = $el['items'][$k]['ref'] ?? $el['items'][0]['ref'];
          $form_state->setError($target, $this->t('Tab @n: that content is not available. Pick a listing or a reusable block.', ['@n' => $n]));
        }
      }
      if ($row['slug'] !== '' && !preg_match(TabsData::SLUG_PATTERN, $row['slug'])) {
        $form_state->setError($el['slug'], $this->t('Tab @n link name: lower case letters, numbers and single hyphens only (for example get-help).', ['@n' => $n]));
      }
      $slug = $row['slug'] !== '' ? $row['slug'] : TabsData::slugify($row['label']);
      if (isset($slugs[$slug])) {
        $target = $row['slug'] !== '' ? $el['slug'] : $el['label'];
        $form_state->setError($target, $this->t('Tab @n link name "@slug" is already used by tab @m. Give it another link name.', [
          '@n' => $n,
          '@slug' => $slug,
          '@m' => $slugs[$slug],
        ]));
      }
      $slugs[$slug] = $n;
      if (LinkField::pairMissing($row['view_all_text'], $row['view_all_link']) === 'link') {
        $form_state->setError($el['view_all_link'], $this->t('Tab @n: @m', ['@n' => $n, '@m' => LinkField::PAIR_ERROR]));
      }
      elseif ($row['view_all_link'] !== '' && LinkField::safe($row['view_all_link']) === NULL) {
        $form_state->setError($el['view_all_link'], $this->t('Tab @n View all link: pick a page or paste a full web address starting with https://.', ['@n' => $n]));
      }
    }
    if ($used < TabsData::MIN_TABS) {
      $form_state->setError($form['tabs'][$used]['label'], $this->t('Add at least one tab (a label and content).'));
    }
    $default = (int) $form_state->getValue(['display', 'default_tab']);
    if (($rows[$default]['label'] ?? '') === '') {
      $form_state->setError($form['display']['default_tab'], $this->t('Open first: pick a tab that has a label.'));
    }
    $data = $this->submitted($form_state);
    foreach (TabsColors::errors($data) as $field => $message) {
      $form_state->setError($form['colors'][$field], $message);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = $this->submitted($form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $request = $this->requestStack->getCurrentRequest();
    $tab = $request ? $request->query->all()[TabsRenderer::QUERY] ?? NULL : NULL;
    return TabsRenderer::build($this->data(), $this->content, is_string($tab) ? $tab : NULL);
  }

}
