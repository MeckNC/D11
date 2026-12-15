<?php

declare(strict_types=1);

namespace Drupal\meck_image_text\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_buttons\Plugin\Block\MeckButtonBlock;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_image_text\ImageTextData;
use Drupal\staff_directory\StaffDirectoryData;
use Drupal\staff_directory\StaffDirectoryMedia;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Meck Image Text: items of image | heading, text and up to two buttons.
 */
#[Block(
  id: 'meck_image_text',
  admin_label: new TranslatableMarkup('Image text (2 col)'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class ImageTextBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Palette groups offered for the heading accent bar.
   */
  public const ACCENT_GROUPS = ['county_2027', 'county_2020'];

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected ElementInfoManagerInterface $elementInfo,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('element_info'));
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['label_display' => '0', 'data' => ImageTextData::defaults()] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * The saved items replace the defaults (a deep merge would append them).
   */
  public function setConfiguration(array $configuration) {
    parent::setConfiguration($configuration);
    if (isset($configuration['data']['items']) && is_array($configuration['data']['items'])) {
      $this->configuration['data']['items'] = array_values($configuration['data']['items']);
    }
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
    return ImageTextData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * Heading level options.
   */
  protected static function levels(): array {
    return array_combine(['2', '3', '4', '5', '6'], ['H2', 'H3', 'H4', 'H5', 'H6']);
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_image_text/builder';
    $form['#attached']['library'][] = 'meck_buttons/buttons';
    $form['#attributes']['class'][] = 'mit-builder';

    $form['section'] = [
      '#type' => 'details',
      '#title' => $this->t('Heading and layout'),
      '#open' => TRUE,
    ];
    $form['section']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading (optional)'),
      '#default_value' => $d['heading'],
      '#maxlength' => 120,
      '#description' => $this->t('A heading above all the items. Leave blank for none.'),
    ];
    $form['section']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => static::levels(),
      '#default_value' => $d['heading_level'],
    ];
    $form['section']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['section']['item_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Item heading level'),
      '#options' => static::levels(),
      '#default_value' => $d['item_level'],
      '#description' => $this->t('Each item\'s heading. Use a level below the Heading above when there is one.'),
    ];
    $form['section']['item_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Item title style'),
      '#options' => array_diff_key(Heading::displayOptions(), [Heading::HIDDEN => TRUE]),
      '#default_value' => $d['item_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['section']['split'] = [
      '#type' => 'select',
      '#title' => $this->t('Image width'),
      '#options' => [
        '40' => $this->t('Narrow: image 40%, text 60%'),
        '50' => $this->t('Half: image 50%, text 50%'),
        '60' => $this->t('Wide: image 60%, text 40%'),
      ],
      '#default_value' => $d['split'],
      '#description' => $this->t('On wide screens. Phones show the image above the text.'),
    ];
    $form['section']['card'] = [
      '#type' => 'radios',
      '#title' => $this->t('Card style'),
      '#options' => [
        'rounded' => $this->t('Rounded card'),
        'square' => $this->t('Square card'),
        'none' => $this->t('No card (image and text only)'),
      ],
      '#default_value' => $d['card'],
      '#description' => $this->t('Rounded and Square: a white card with a grey border, the image filling its side (Figma Image Text 1 Column).'),
    ];

    // Item rows: the saved items (at least one), plus rows added with "Add
    // item", minus rows taken off with "Remove". Rows keep their index so
    // typed values stay with their item when the list changes.
    $state = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $rows = $state->get('mit_rows') ?? range(0, max(1, count($d['items'])) - 1);
    $state->set('mit_rows', $rows);
    $wrapper = Html::cleanCssIdentifier('mit-items-' . implode('-', $form['#parents'] ?? ['settings']));
    $ajax = ['callback' => [static::class, 'itemsAjax'], 'wrapper' => $wrapper, 'effect' => 'none'];
    $form['items'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#prefix' => '<div id="' . $wrapper . '">',
      '#suffix' => '</div>',
      '#weight' => 50,
    ];
    foreach (array_values($rows) as $position => $i) {
      $new = !isset($d['items'][$i]);
      // A new item puts its image on the other side from the one before it.
      $prev = $position > 0 ? ($d['items'][$rows[$position - 1]]['side'] ?? ($position % 2 ? 'left' : 'right')) : 'right';
      $item = $d['items'][$i] ?? ImageTextData::emptyItem($prev === 'left' ? 'right' : 'left');
      $form['items'][$i] = $this->itemForm($position, $item, $new);
      $form['items'][$i]['remove'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove item @n', ['@n' => $position + 1]),
        '#name' => 'mit_remove_' . $wrapper . '_' . $i,
        '#mit_row' => $i,
        '#submit' => [[static::class, 'removeItemSubmit']],
        '#ajax' => $ajax,
        '#limit_validation_errors' => [],
        '#attributes' => ['class' => ['button--small', 'button--danger', 'mit-remove']],
        '#access' => count($rows) > 1,
        '#weight' => 100,
      ];
    }
    $form['items']['add'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add item'),
      '#name' => 'mit_add_' . $wrapper,
      '#submit' => [[static::class, 'addItemSubmit']],
      '#ajax' => $ajax,
      '#limit_validation_errors' => [],
      '#attributes' => ['class' => ['button--small', 'mit-add']],
      '#access' => count($rows) < ImageTextData::MAX_ITEMS,
      '#weight' => 100,
    ];
    $form['items']['note'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('@n of up to @max items. An item left empty is not shown.', ['@n' => count($rows), '@max' => ImageTextData::MAX_ITEMS]),
      '#attributes' => ['class' => ['mit-note']],
      '#weight' => 101,
    ];
    return $form;
  }

  /**
   * The fields of one item.
   */
  protected function itemForm(int $position, array $item, bool $new): array {
    $n = $position + 1;
    $el = [
      '#type' => 'details',
      '#title' => $item['title'] !== '' ? $this->t('Item @n: @title', ['@n' => $n, '@title' => $item['title']]) : $this->t('Item @n', ['@n' => $n]),
      '#open' => $new,
      '#attributes' => ['class' => ['mit-item-form']],
    ];
    $el['image'] = $this->imageField($item['media_uuid']);
    $el['side'] = [
      '#type' => 'radios',
      '#title' => $this->t('Image side'),
      '#options' => ['left' => $this->t('Left'), 'right' => $this->t('Right')],
      '#default_value' => $item['side'],
      '#attributes' => ['class' => ['container-inline']],
    ];
    $el['tag'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Tag (optional)'),
      '#description' => $this->t('A short label above the heading, for example Finance.'),
      '#default_value' => $item['tag'],
      '#maxlength' => 40,
    ];
    $el['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $item['title'],
      '#maxlength' => 255,
    ];
    $el['accent'] = $this->accentPicker($item['accent']);
    $el['text'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Text (optional)'),
      '#default_value' => $item['text'],
      '#rows' => 4,
      '#maxlength' => 1500,
      '#description' => $this->t('Plain text. A blank line starts a new paragraph.'),
    ];
    $el['buttons'] = [
      '#type' => 'details',
      '#title' => $this->t('Buttons (none, one or two)'),
      '#open' => $new || $item['link'] !== '' || $item['link2'] !== '',
    ];
    foreach (['' => 1, '2' => 2] as $suffix => $b) {
      $el['buttons']["link$suffix"] = LinkField::element([
        '#title' => $this->t('Button @b link', ['@b' => $b]),
        '#description' => $this->t('Leave empty for no button @b. @help', ['@b' => $b, '@help' => LinkField::HELP]),
      ], $item["link$suffix"]);
      $el['buttons']["action_text$suffix"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Button @b text', ['@b' => $b]),
        '#default_value' => $item["action_text$suffix"],
        '#maxlength' => 60,
      ];
      $el['buttons']["action_style$suffix"] = [
        '#type' => 'radios',
        '#title' => $this->t('Button @b style', ['@b' => $b]),
        '#options' => MeckButtonBlock::choices(),
        '#default_value' => $item["action_style$suffix"],
        '#description' => $this->t('Approved Meck Buttons; their colors are set on Appearance > Meck Buttons.'),
        '#attributes' => ['class' => ['meck-button-choices', 'mit-button-choices']],
      ];
    }
    return $el;
  }

  /**
   * The heading accent color: the Meck color picker (standing rule).
   */
  protected function accentPicker(string $value): array {
    $element = [
      '#title' => $this->t('Heading accent color'),
      '#description' => $this->t('Optional bar beside the heading. The Figma design has none.'),
      '#default_value' => $value,
    ];
    if ($this->elementInfo->getInfo('meck_color_picker')) {
      return $element + [
        '#type' => 'meck_color_picker',
        '#groups' => self::ACCENT_GROUPS,
        '#shades' => FALSE,
        '#empty_option' => $this->t('No accent bar'),
        '#attributes' => ['class' => ['meck-component-color']],
      ];
    }
    return ['#type' => 'value', '#value' => $value];
  }

  /**
   * The image field: the Meck media picker, Acquia DAM first.
   *
   * When the picker is unavailable the saved image is kept.
   */
  protected function imageField(string $uuid): array {
    $bundles = StaffDirectoryData::imageMediaTypes();
    if ($this->elementInfo->getInfo('meck_media_picker') && (!method_exists(MediaPicker::class, 'available') || MediaPicker::available())) {
      return MediaPicker::damImage([
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Image (optional)'),
        '#description' => MediaPicker::chooseHelp($bundles, TRUE) . ' ' . $this->t('Its alt text comes from the media item; leave the alt text empty in the DAM for a decorative image.'),
        '#allowed_bundles' => $bundles,
        '#media_kind' => 'image',
        '#default_value' => $uuid !== '' ? StaffDirectoryData::mediaIdFromUuid($uuid) : NULL,
      ]);
    }
    return ['#type' => 'value', '#value' => $uuid];
  }

  /**
   * "Add item": one more empty row.
   */
  public static function addItemSubmit(array &$form, FormStateInterface $form_state): void {
    $rows = (array) ($form_state->get('mit_rows') ?? [0]);
    if (count($rows) < ImageTextData::MAX_ITEMS) {
      $rows[] = $rows ? max($rows) + 1 : 0;
    }
    $form_state->set('mit_rows', array_values($rows));
    $form_state->setRebuild();
  }

  /**
   * "Remove item N": takes that row off (at least one row stays).
   */
  public static function removeItemSubmit(array &$form, FormStateInterface $form_state): void {
    $row = $form_state->getTriggeringElement()['#mit_row'] ?? NULL;
    $rows = (array) ($form_state->get('mit_rows') ?? [0]);
    if ($row !== NULL && count($rows) > 1) {
      $rows = array_values(array_diff($rows, [$row]));
    }
    $form_state->set('mit_rows', $rows);
    $form_state->setRebuild();
  }

  /**
   * Ajax: the rebuilt item list.
   */
  public static function itemsAjax(array &$form, FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    // "Add item" sits in the list; "Remove" sits in an item in the list.
    $cut = end($parents) === 'add' ? -1 : -2;
    return NestedArray::getValue($form, array_slice($parents, 0, $cut)) ?? [];
  }

  /**
   * The submitted item rows (form row index => flat item values).
   */
  protected static function rows(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue('items') as $i => $row) {
      if (!is_array($row) || !array_key_exists('title', $row)) {
        continue;
      }
      $row += (array) ($row['buttons'] ?? []);
      $row['media_uuid'] = StaffDirectoryData::mediaUuid($row['image'] ?? '');
      $out[$i] = $row;
    }
    return $out;
  }

  /**
   * Flattens the submitted form into block data.
   */
  protected function submitted(FormStateInterface $form_state): array {
    $v = $form_state->getValues();
    return ImageTextData::normalize([
      'heading' => $v['section']['heading'] ?? '',
      'heading_level' => $v['section']['heading_level'] ?? '2',
      'heading_display' => $v['section']['heading_display'] ?? '',
      'item_level' => $v['section']['item_level'] ?? '2',
      'item_display' => $v['section']['item_display'] ?? '',
      'split' => $v['section']['split'] ?? '50',
      'card' => $v['section']['card'] ?? 'rounded',
      'items' => array_values(static::rows($form_state)),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $data = $this->submitted($form_state);
    // Map normalized item positions back to the form rows they came from.
    $rows = [];
    foreach (static::rows($form_state) as $i => $row) {
      if (!ImageTextData::isEmpty(ImageTextData::cleanItem($row))) {
        $rows[] = $i;
      }
    }
    foreach (ImageTextData::errors($data) as $key => $message) {
      if (str_starts_with($key, 'items.')) {
        [, $pos, $field] = explode('.', $key);
        $group = str_starts_with($field, 'link') || str_starts_with($field, 'action_') ? 'buttons][' : '';
        $form_state->setErrorByName('items][' . ($rows[(int) $pos] ?? 0) . '][' . $group . $field, $message);
      }
      else {
        $form_state->setErrorByName('items][' . ($rows[0] ?? 0) . '][title', $message);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['data'] = $this->submitted($form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $d = $this->data();
    $cache = new CacheableMetadata();
    $cache->addCacheTags([ButtonStyles::CACHE_TAG]);
    if (class_exists(Palette::class)) {
      $cache->addCacheTags(Palette::TAGS);
    }
    $items = [];
    foreach ($d['items'] as $item) {
      $image = $item['media_uuid'] !== '' ? StaffDirectoryMedia::image($item['media_uuid'], $cache, 'wide') : NULL;
      $buttons = [];
      foreach (ImageTextData::buttons($item) as $b) {
        if (($safe = LinkField::safe($b['link'])) === NULL) {
          continue;
        }
        $extra = LinkField::attributes($safe);
        [$style, $tone] = explode(':', $b['style'], 2);
        $attributes = $extra['attributes'];
        // Names the item, so several buttons with the same text are told apart.
        $attributes['aria-label'] = trim($b['text'] . ': ' . $item['title'] . ' ' . $extra['suffix']);
        $buttons[] = [
          '#type' => 'meck_button',
          '#label' => $b['text'],
          '#url' => \Drupal\meck_component_base\LinkField::toUrl($safe),
          '#style' => $style,
          '#tone' => $tone,
          '#attributes' => $attributes,
        ];
      }
      $items[] = [
        'side' => $item['side'],
        'tag' => $item['tag'],
        'image' => $image ? array_intersect_key($image, array_flip(['src', 'srcset', 'width', 'height', 'alt', 'position'])) : NULL,
        'title' => $item['title'],
        'accent' => ImageTextData::cssVar($item['accent']) ?? '',
        'paragraphs' => ImageTextData::paragraphs($item['text']),
        'buttons' => $buttons,
      ];
    }
    if ($items === []) {
      $build = [];
      $cache->applyTo($build);
      return $build;
    }
    $build = [
      '#theme' => 'meck_image_text',
      '#heading' => $d['heading'],
      '#heading_level' => $d['heading_level'],
      '#heading_id' => Html::getUniqueId('mit-heading'),
      '#heading_display' => $d['heading_display'],
      '#item_level' => $d['item_level'],
      '#item_display' => $d['item_display'],
      '#split' => $d['split'],
      '#card' => $d['card'],
      '#items' => $items,
      '#attached' => [
        'library' => [
          'meck_image_text/image-text',
          'meck_buttons/buttons',
          // 1.3.0: fallback styles for the heading style classes.
          'meck_component_base/heading',
        ],
      ],
    ];
    $cache->applyTo($build);
    return $build;
  }

}
