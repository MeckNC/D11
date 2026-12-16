<?php

declare(strict_types=1);

namespace Drupal\meck_image_text_card\Plugin\Block;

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
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_component_base\ImageSizes;
use Drupal\meck_image_text_card\ImageTextCardData;
use Drupal\staff_directory\StaffDirectoryData;
use Drupal\staff_directory\StaffDirectoryMedia;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Meck Image Text Card: tag, DAM image, title, text and an action.
 *
 * Every card's actions share one style (1.7.0): "Learn More >" links (a
 * card with one link is clickable as a whole) or a Meck Button tone, with
 * button 1 Solid and button 2 the White (outline) button of the same tone.
 * 2-6 columns, one Meck palette color.
 */
#[Block(
  id: 'meck_image_text_card',
  admin_label: new TranslatableMarkup('Image text cards'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class ImageTextCardBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The image style for card images: scales to 1090 pixels wide (1.9.2).
   */
  public const IMAGE_STYLE = 'wide';

  /**
   * The widths offered for an Acquia DAM image (1.9.2).
   */
  protected const WIDTHS = [344, 480, 640, 800, 1090, 1400];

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
    return ['label_display' => '0', 'data' => ImageTextCardData::defaults()] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * The saved cards replace the defaults (a deep merge would append them).
   */
  public function setConfiguration(array $configuration) {
    parent::setConfiguration($configuration);
    if (isset($configuration['data']['cards']) && is_array($configuration['data']['cards'])) {
      $this->configuration['data']['cards'] = array_values($configuration['data']['cards']);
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
    return ImageTextCardData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_image_text_card/builder';
    $form['#attached']['library'][] = 'meck_buttons/buttons';
    $form['#attributes']['class'][] = 'mitc-builder';

    $form['section'] = [
      '#type' => 'details',
      '#title' => $this->t('Heading, columns and color'),
      '#open' => TRUE,
    ];
    $form['section']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading (optional)'),
      '#default_value' => $d['heading'],
      '#maxlength' => 120,
    ];
    $form['section']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => array_combine(['1', '2', '3', '4', '5', '6'], ['H1', 'H2', 'H3', 'H4', 'H5', 'H6']),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('Default H2.'),
    ];
    $form['section']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['section']['card_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Card title level'),
      '#options' => ['auto' => $this->t('Automatic (one below the heading level)')] + Heading::levelOptions(2),
      '#default_value' => $d['card_level'],
    ];
    $form['section']['card_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Card title style'),
      '#options' => array_diff_key(Heading::displayOptions(), [Heading::HIDDEN => TRUE]),
      '#default_value' => $d['card_display'],
      '#description' => $this->t('How big the card titles look. It does not change their heading level.'),
    ];
    $form['section']['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro (optional)'),
      '#default_value' => $d['intro'],
      '#rows' => 2,
      '#maxlength' => 300,
    ];
    $form['section']['columns'] = [
      '#type' => 'select',
      '#title' => $this->t('Cards per row'),
      '#options' => ['2' => $this->t('2'), '3' => $this->t('3'), '4' => $this->t('4'), '5' => $this->t('5'), '6' => $this->t('6')],
      '#default_value' => $d['columns'],
      '#description' => $this->t('On wide screens. Leftover cards go on a new row, centered. A narrow section gets fewer so cards are never squeezed. Phones have their own setting below.'),
    ];
    $form['section']['color'] = $this->colorPicker($d['color']);
    $form['section']['default_image'] = $this->imageField(
      $d['default_image'],
      $this->t('Default image (optional)'),
      $this->t('Shown on cards that have no image of their own. It is decorative there, so screen readers skip it.'),
    );
    $form['section']['phone'] = [
      '#type' => 'radios',
      '#title' => $this->t('Cards per row on phones'),
      '#options' => [
        'stack' => $this->t('1 card per row'),
        'two' => $this->t('2 cards per row (best with short titles and little text)'),
        'carousel' => $this->t('Swipe-through carousel (Previous and Next buttons, "1 of N")'),
      ],
      '#default_value' => $d['phone'],
    ];

    // 1.7.0: one button style for every card.
    $form['buttons'] = [
      '#type' => 'details',
      '#title' => $this->t('Card buttons'),
      '#open' => TRUE,
      '#weight' => 40,
    ];
    $form['buttons']['button_style'] = [
      '#type' => 'radios',
      '#title' => $this->t('Button style for every card'),
      '#options' => static::buttonChoices(),
      '#default_value' => $d['buttons'],
      '#description' => $this->t('Every card uses the same style. With a button color, button 1 is the solid button and button 2 is the outline button in the same color. "Learn More >" links make a card with one link clickable as a whole. Button colors are set on Appearance > Meck Buttons.'),
      '#attributes' => ['class' => ['meck-button-choices', 'mitc-action-choices']],
    ];

    // Card rows: the saved cards (at least one), plus rows added with "Add
    // card", minus rows taken off with "Remove". Rows keep their index so
    // typed values stay with their card when the list changes.
    $state = static::listState($form_state);
    $rows = $state->get('mitc_rows') ?? range(0, max(1, count($d['cards'])) - 1);
    $state->set('mitc_rows', $rows);
    $wrapper = Html::cleanCssIdentifier('mitc-cards-' . ($form_state instanceof SubformStateInterface ? implode('-', $form['#parents'] ?? ['settings']) : 'settings'));
    $form['cards'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#prefix' => '<div id="' . $wrapper . '">',
      '#suffix' => '</div>',
      '#weight' => 50,
    ];
    $ajax = ['callback' => [static::class, 'cardsAjax'], 'wrapper' => $wrapper, 'effect' => 'none'];
    foreach (array_values($rows) as $position => $i) {
      $card = $d['cards'][$i] ?? ImageTextCardData::emptyCard();
      $form['cards'][$i] = $this->cardForm($position, $card, !isset($d['cards'][$i]));
      $form['cards'][$i]['remove'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove card @n', ['@n' => $position + 1]),
        '#name' => 'mitc_remove_' . $wrapper . '_' . $i,
        '#mitc_row' => $i,
        '#submit' => [[static::class, 'removeCardSubmit']],
        '#ajax' => $ajax,
        '#limit_validation_errors' => [],
        '#attributes' => ['class' => ['button--small', 'button--danger', 'mitc-remove']],
        '#access' => count($rows) > 1,
      ];
    }
    $form['cards']['add'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add card'),
      '#name' => 'mitc_add_' . $wrapper,
      '#submit' => [[static::class, 'addCardSubmit']],
      '#ajax' => $ajax,
      '#limit_validation_errors' => [],
      '#attributes' => ['class' => ['button--small', 'mitc-add']],
      '#access' => count($rows) < ImageTextCardData::MAX_CARDS,
      '#weight' => 100,
    ];
    $form['cards']['note'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('@n of up to @max cards. A card left empty is not shown.', ['@n' => count($rows), '@max' => ImageTextCardData::MAX_CARDS]),
      '#attributes' => ['class' => ['mitc-note']],
      '#weight' => 101,
    ];

    $form['more'] = [
      '#type' => 'details',
      '#title' => $this->t('"See More" link (optional)'),
      '#open' => $d['more_link'] !== '',
      '#weight' => 100,
    ];
    $form['more']['more_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Link text'),
      '#default_value' => $d['more_text'],
      '#maxlength' => 80,
    ];
    $form['more']['more_link'] = LinkField::element([
      '#title' => $this->t('Link'),
      '#description' => $this->t('Shown under the cards. Leave empty for no link.'),
    ], $d['more_link']);
    return $form;
  }

  /**
   * The fields of one card.
   */
  protected function cardForm(int $i, array $card, bool $new = FALSE): array {
    $n = $i + 1;
    $el = [
      '#type' => 'details',
      '#title' => $card['title'] !== '' ? $this->t('Card @n: @title', ['@n' => $n, '@title' => $card['title']]) : $this->t('Card @n', ['@n' => $n]),
      '#open' => $new || ($card['title'] === '' && $i === 0),
      '#attributes' => ['class' => ['mitc-card-form']],
    ];
    $el['tag'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Tag (optional)'),
      '#description' => $this->t('A short label in the colored band on top, for example New Service.'),
      '#default_value' => $card['tag'],
      '#maxlength' => 40,
    ];
    $el['image'] = $this->imageField($card['media_uuid']);
    $el['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#default_value' => $card['title'],
      '#maxlength' => 255,
    ];
    $el['text'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Text (optional)'),
      '#default_value' => $card['text'],
      '#rows' => 3,
      '#maxlength' => 400,
    ];
    // Zero, one or two buttons.
    $el['buttons_note'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('A card can have no button, one or two. Leave a link empty for no button. The button style is set for every card under Card buttons.'),
      '#attributes' => ['class' => ['mitc-note']],
    ];
    $el['link'] = LinkField::element([
      '#title' => $this->t('Button 1 link (optional)'),
      '#description' => $this->t('Leave empty for a card without a link. @help', ['@help' => LinkField::HELP]),
    ], $card['link']);
    $el['action_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button 1 text'),
      '#default_value' => $card['action_text'],
      '#maxlength' => 80,
      '#description' => $this->t('Default: Learn More.'),
    ];
    $el['button2'] = [
      '#type' => 'details',
      '#title' => $this->t('Button 2 (optional)'),
      '#open' => $card['link2'] !== '',
    ];
    $el['button2']['link2'] = LinkField::element([
      '#title' => $this->t('Button 2 link'),
      '#description' => $this->t('Leave empty for no second button. @help', ['@help' => LinkField::HELP]),
    ], $card['link2']);
    $el['button2']['action_text2'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button 2 text'),
      '#default_value' => $card['action_text2'],
      '#maxlength' => 80,
    ];
    return $el;
  }

  /**
   * The form state that keeps the card rows (the whole form's, in a subform).
   */
  protected static function listState(FormStateInterface $form_state): FormStateInterface {
    return $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
  }

  /**
   * "Add card": one more empty row.
   */
  public static function addCardSubmit(array &$form, FormStateInterface $form_state): void {
    $rows = (array) ($form_state->get('mitc_rows') ?? [0]);
    if (count($rows) < ImageTextCardData::MAX_CARDS) {
      $rows[] = $rows ? max($rows) + 1 : 0;
    }
    $form_state->set('mitc_rows', array_values($rows));
    $form_state->setRebuild();
  }

  /**
   * "Remove card N": takes that row off (at least one row stays).
   */
  public static function removeCardSubmit(array &$form, FormStateInterface $form_state): void {
    $row = $form_state->getTriggeringElement()['#mitc_row'] ?? NULL;
    $rows = (array) ($form_state->get('mitc_rows') ?? [0]);
    if ($row !== NULL && count($rows) > 1) {
      $rows = array_values(array_diff($rows, [$row]));
    }
    $form_state->set('mitc_rows', $rows);
    $form_state->setRebuild();
  }

  /**
   * Ajax: the rebuilt card list.
   */
  public static function cardsAjax(array &$form, FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    // "Add card" sits in the list; "Remove" sits in a card in the list.
    $cut = end($parents) === 'add' ? -1 : -2;
    return NestedArray::getValue($form, array_slice($parents, 0, $cut)) ?? [];
  }

  /**
   * The button choices: the text link, then each Meck Button tone as a pair.
   *
   * A tone shows its Solid button (button 1) beside its White button, the
   * outline of the same tone (button 2).
   */
  public static function buttonChoices(): array {
    $label = (string) new TranslatableMarkup('Learn More links (a card with one link is clickable as a whole)');
    $choices = [ImageTextCardData::LINK_STYLE => '<span class="mitc-choice-link" aria-hidden="true">Learn More &gt;</span><span class="visually-hidden">' . Html::escape($label) . '</span>'];
    foreach (ButtonStyles::TONES as $tone => $tone_label) {
      $name = (string) new TranslatableMarkup('@tone: solid button 1, outline button 2', ['@tone' => $tone_label]);
      $tone_label = Html::escape((string) $tone_label);
      $choices[$tone] = '<span class="mitc-choice-pair" aria-hidden="true">'
        . '<span class="meck-button meck-button--solid meck-button--' . $tone . ' meck-button-choice">' . $tone_label . '</span>'
        . '<span class="meck-button meck-button--white meck-button--' . $tone . ' meck-button-choice">' . $tone_label . '</span>'
        . '</span><span class="visually-hidden">' . Html::escape($name) . '</span>';
    }
    return $choices;
  }

  /**
   * The card color picker (Meck color picker; a select without meck_colors).
   */
  protected function colorPicker(string $value): array {
    $refs = ImageTextCardData::refs();
    $element = [
      '#title' => $this->t('Card color'),
      '#description' => $this->t('The card border, tag band and hover tint. Only palette colors dark enough for the white tag text are offered.'),
      '#default_value' => in_array($value, $refs, TRUE) ? $value : ImageTextCardData::DEFAULT_COLOR,
    ];
    if ($this->elementInfo->getInfo('meck_color_picker')) {
      return $element + [
        '#type' => 'meck_color_picker',
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => FALSE,
        '#attributes' => ['class' => ['meck-component-color']],
      ];
    }
    return $element + ['#type' => 'select', '#options' => array_combine($refs, $refs)];
  }

  /**
   * The image field: the Meck media picker, Acquia DAM first.
   *
   * When the picker is unavailable the saved image is kept.
   */
  protected function imageField(string $uuid, ?TranslatableMarkup $title = NULL, ?TranslatableMarkup $help = NULL): array {
    $bundles = StaffDirectoryData::imageMediaTypes();
    if ($this->elementInfo->getInfo('meck_media_picker') && (!method_exists(MediaPicker::class, 'available') || MediaPicker::available())) {
      return MediaPicker::damImage([
        '#type' => 'meck_media_picker',
        '#title' => $title ?? $this->t('Image (optional)'),
        '#description' => MediaPicker::chooseHelp($bundles, TRUE) . ' ' . ($help ?? $this->t('Its alt text comes from the media item; leave the alt text empty in the DAM for a decorative image.')),
        '#allowed_bundles' => $bundles,
        '#media_kind' => 'image',
        '#default_value' => $uuid !== '' ? StaffDirectoryData::mediaIdFromUuid($uuid) : NULL,
      ]);
    }
    return ['#type' => 'value', '#value' => $uuid];
  }

  /**
   * Flattens the submitted form into block data.
   */
  protected function submitted(FormStateInterface $form_state): array {
    $v = $form_state->getValues();
    $cards = [];
    foreach ((array) ($v['cards'] ?? []) as $row) {
      if (!is_array($row) || !array_key_exists('title', $row)) {
        continue;
      }
      $row['media_uuid'] = StaffDirectoryData::mediaUuid($row['image'] ?? '');
      $row += (array) ($row['button2'] ?? []);
      $cards[] = $row;
    }
    return ImageTextCardData::normalize([
      'heading' => $v['section']['heading'] ?? '',
      'heading_level' => $v['section']['heading_level'] ?? '2',
      'heading_display' => $v['section']['heading_display'] ?? '',
      'card_level' => $v['section']['card_level'] ?? 'auto',
      'card_display' => $v['section']['card_display'] ?? '',
      'intro' => $v['section']['intro'] ?? '',
      'columns' => $v['section']['columns'] ?? '3',
      'color' => $v['section']['color'] ?? '',
      'cards' => $cards,
      'more_text' => $v['more']['more_text'] ?? '',
      'more_link' => $v['more']['more_link'] ?? '',
      'default_image' => StaffDirectoryData::mediaUuid($v['section']['default_image'] ?? ''),
      'phone' => $v['section']['phone'] ?? 'stack',
      'buttons' => $v['buttons']['button_style'] ?? ImageTextCardData::LINK_STYLE,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $data = $this->submitted($form_state);
    // Map normalized card positions back to the form rows they came from.
    $rows = [];
    foreach ((array) $form_state->getValue('cards') as $i => $row) {
      if (!is_array($row) || !array_key_exists('title', $row)) {
        continue;
      }
      $clean = ImageTextCardData::cleanCard($row + (array) ($row['button2'] ?? []) + ['media_uuid' => StaffDirectoryData::mediaUuid($row['image'] ?? '')]);
      if (!ImageTextCardData::isEmpty($clean)) {
        $rows[] = $i;
      }
    }
    foreach (ImageTextCardData::errors($data) as $key => $message) {
      if (str_starts_with($key, 'cards.')) {
        [, $pos, $field] = explode('.', $key);
        $group = str_ends_with($field, '2') ? 'button2][' : '';
        $form_state->setErrorByName('cards][' . ($rows[(int) $pos] ?? 0) . '][' . $group . $field, $message);
      }
      elseif ($key === 'cards') {
        $form_state->setErrorByName('cards][0][title', $message);
      }
      elseif ($key === 'more_link') {
        $form_state->setErrorByName('more][more_link', $message);
      }
      else {
        $form_state->setErrorByName('section][' . $key, $message);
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
    $fallback = NULL;
    if ($image = static::cardImage($d['default_image'], $cache)) {
      // Decorative on cards that have no image of their own.
      $fallback = ['alt' => ''] + $image;
    }
    $cards = [];
    foreach ($d['cards'] as $card) {
      $built = $this->buildCard($card, $d['buttons'], $cache);
      $built['image'] ??= $fallback;
      $cards[] = $built;
    }
    if ($cards === []) {
      $build = [];
      $cache->applyTo($build);
      return $build;
    }
    $more = NULL;
    if ($d['more_link'] !== '' && ($safe = LinkField::safe($d['more_link'])) !== NULL) {
      $extra = LinkField::attributes($safe);
      $more = [
        'text' => $d['more_text'],
        'url' => static::url($safe)->toString(),
        'attributes' => $extra['attributes'],
        'suffix' => $extra['suffix'],
      ];
    }
    $build = [
      '#theme' => 'meck_image_text_card',
      '#heading' => $d['heading'],
      '#heading_level' => $d['heading_level'],
      '#heading_id' => Html::getUniqueId('mitc-heading'),
      '#heading_display' => $d['heading_display'],
      '#card_level' => ImageTextCardData::cardLevel($d),
      '#card_display' => $d['card_display'],
      '#intro' => $d['intro'],
      // 1.7.3: always the editor's choice; leftover cards drop to a new,
      // centered row (css/image-text-card.css).
      '#columns' => $d['columns'],
      '#color' => ImageTextCardData::cssVar($d['color']) ?? ImageTextCardData::cssVar(ImageTextCardData::DEFAULT_COLOR) ?? '#337687',
      '#cards' => $cards,
      '#more' => $more,
      '#phone' => $d['phone'],
      '#list_id' => Html::getUniqueId('mitc-list'),
      '#attached' => [
        'library' => array_merge([
          'meck_image_text_card/card',
          'meck_buttons/buttons',
          // 1.6.0: the heading style fallback.
          'meck_component_base/heading',
        ], $d['phone'] === 'carousel' && count($cards) > 1 ? ['meck_image_text_card/carousel'] : []),
      ],
    ];
    $cache->applyTo($build);
    return $build;
  }

  /**
   * A card's image, or NULL.
   *
   * "crop" is how much wider than the card the image must be to fill it: the
   * card shows 16:9, so a 3:1 photo is enlarged to the card's height and
   * loses its sides (1.9.2).
   */
  protected static function cardImage(string $uuid, CacheableMetadata $cache): ?array {
    $image = $uuid !== '' ? StaffDirectoryMedia::image($uuid, $cache, self::IMAGE_STYLE) : NULL;
    if (!$image) {
      return NULL;
    }
    $width = (int) ($image['width'] ?? 0);
    $height = (int) ($image['height'] ?? 0);
    // An image narrower than the style is at its original width already.
    $max = $width > 0 && $width < 1090 ? $width : 0;
    $image['srcset'] = ImageSizes::widen((string) $image['src'], self::WIDTHS, $max) ?: (string) $image['srcset'];
    $image['crop'] = $width > 0 && $height > 0 ? round(min(3, max(1, $width / $height / (16 / 9))), 2) : 1;
    return array_intersect_key($image, array_flip(['src', 'srcset', 'width', 'height', 'alt', 'position', 'crop']));
  }

  /**
   * Template variables for one card.
   *
   * $buttons is the block's style: 'link' (both actions are "Learn More >"
   * text links) or a tone (button 1 Solid, button 2 White in that tone).
   */
  protected function buildCard(array $card, string $buttons, CacheableMetadata $cache): array {
    $out = [
      'tag' => $card['tag'],
      'image' => static::cardImage($card['media_uuid'], $cache),
      'title' => $card['title'],
      'text' => $card['text'],
      'link' => NULL,
      'link2' => NULL,
      'button' => NULL,
      'button2' => NULL,
      // The whole card is one link only with a single "Learn More >" link.
      'clickable' => FALSE,
    ];
    $actions = [
      1 => [$card['link'] !== '' ? LinkField::safe($card['link']) : NULL, $card['action_text']],
      2 => [$card['link2'] !== '' && $card['action_text2'] !== '' ? LinkField::safe($card['link2']) : NULL, $card['action_text2']],
    ];
    foreach ($actions as $n => [$safe, $text]) {
      if ($safe === NULL) {
        continue;
      }
      $key = $n === 1 ? '' : '2';
      $style = ImageTextCardData::buttonStyle($buttons, $n);
      if ($style !== NULL) {
        $out["button$key"] = $this->button($safe, $text, $style, $card['title']);
        continue;
      }
      $extra = LinkField::attributes($safe);
      $out["link$key"] = [
        'text' => $text,
        'url' => static::url($safe)->toString(),
        'attributes' => $extra['attributes'],
        'suffix' => $extra['suffix'],
      ];
    }
    $out['clickable'] = ($out['link'] === NULL) !== ($out['link2'] === NULL);
    return $out;
  }

  /**
   * A Meck Button render array for a safe link.
   */
  protected function button(string $safe, string $text, string $action_style, string $title): array {
    $extra = LinkField::attributes($safe);
    [$style, $tone] = explode(':', $action_style, 2);
    $attributes = $extra['attributes'];
    // Names the card, so several "Learn More" buttons are told apart.
    $attributes['aria-label'] = trim($text . ': ' . $title . ' ' . $extra['suffix']);
    return [
      '#type' => 'meck_button',
      '#label' => $text,
      '#url' => static::url($safe),
      '#style' => $style,
      '#tone' => $tone,
      '#attributes' => $attributes,
    ];
  }

  /**
   * A Url for a safe link string.
   */
  protected static function url(string $link): Url {
    // Short phone numbers (tel:911) are handled there (1.6.5).
    return \Drupal\meck_component_base\LinkField::toUrl($link);
  }

}
