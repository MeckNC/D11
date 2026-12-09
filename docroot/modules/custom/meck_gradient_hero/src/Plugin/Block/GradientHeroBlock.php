<?php

declare(strict_types=1);

namespace Drupal\meck_gradient_hero\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\Element\EntityAutocomplete;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_gradient_hero\GradientHeroGradients;
use Drupal\meck_gradient_hero\GradientHeroMedia;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;

/**
 * Gradient Hero: photo, gradient text block with a heading and up to two buttons.
 *
 * Block settings only (no entity fields). The image is a media item picked
 * with the shared Meck picker (meck_component_base "meck_media_picker":
 * the core Media Library dialog, opened on the Acquia DAM image tab), or
 * with a media autocomplete where that picker is not available. The media
 * UUID is stored, so the block survives config export between sites.
 */
#[Block(
  id: 'meck_gradient_hero',
  admin_label: new TranslatableMarkup('Gradient Hero'),
  category: new TranslatableMarkup('Meck'),
)]
class GradientHeroBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'media_uuid' => '',
      'title' => '',
      // 1.2.0: the heading level. The page title is the page's h1, so the
      // hero heading is H2 by default (H2-H6, selectable).
      'heading_level' => '2',
      // 1.8.0: how big the heading looks ('' same as the level, '1'-'6' or
      // 'hidden'); see \Drupal\meck_component_base\Heading.
      'heading_display' => '',
      'summary' => '',
      'button_uri' => '',
      'button_label' => '',
      // 1.3.0: an optional second button, beside the first.
      'button2_uri' => '',
      'button2_label' => '',
      // 1.1.0: a meck_colors gradient id and the side the text sits on.
      // Blocks saved by 1.0.0 have neither and render as Dark Blue, left.
      // 1.7.0: new blocks start with the site's default gradient
      // (Appearance > Meck page defaults, meck_page_title_color).
      'gradient' => GradientHeroGradients::siteDefault(),
      'gradient_side' => 'left',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $media = GradientHeroMedia::loadMedia((string) $this->configuration['media_uuid']);
    $bundles = GradientHeroMedia::imageBundles();

    if (static::pickerAvailable()) {
      $form['image'] = MediaPicker::damImage([
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Image'),
        '#description' => MediaPicker::chooseHelp($bundles, TRUE) . ' ' . $this->t('The photo shows above the colored text block on phones and behind the gradient on wide screens. Its alt text comes from the media item.'),
        '#allowed_bundles' => $bundles,
        '#media_kind' => 'image',
        '#default_value' => $media?->id(),
        '#meck_media_picker' => TRUE,
      ]);
    }
    elseif ($bundles) {
      $form['image'] = [
        '#type' => 'entity_autocomplete',
        '#title' => $this->t('Image'),
        '#description' => $this->t('Start typing the name of an image in the Media Library. Its alt text comes from the media item.'),
        '#target_type' => 'media',
        '#selection_handler' => 'default:media',
        '#selection_settings' => ['target_bundles' => array_combine($bundles, $bundles)],
        '#default_value' => $media,
      ];
    }
    else {
      $form['image'] = [
        '#type' => 'item',
        '#title' => $this->t('Image'),
        '#markup' => $this->t('This site has no image media types, so the hero shows the colored text block only.'),
      ];
    }

    $gradient = GradientHeroGradients::id((string) ($this->configuration['gradient'] ?? ''));
    $form['gradient'] = [
      '#type' => 'select',
      '#title' => $this->t('Gradient color'),
      '#description' => $this->t('The color of the gradient over the photo and of the text block. White text passes contrast on every choice.'),
      '#options' => GradientHeroGradients::options($gradient),
      '#default_value' => $gradient,
      '#required' => TRUE,
    ];
    // 1.5.0: the Meck color picker, showing each approved gradient as its
    // swatch (meck_colors 1.1.6 gradient choices). The select stays when the
    // picker is not there.
    if (\Drupal::service('element_info')->hasDefinition('meck_color_picker') && \Drupal::hasService('meck_colors.gradients')) {
      $gradients = \Drupal::service('meck_colors.gradients');
      $extra = [];
      foreach (GradientHeroGradients::options($gradient) as $gid => $label) {
        $extra[$gid] = [
          'label' => (string) $label,
          'hex' => (string) ($gradients->solid($gid) ?? '#213F7D'),
          'gradient' => (string) ($gradients->css($gid, 'left') ?? ''),
          'text' => '#FFFFFF',
        ];
      }
      $form['gradient'] = [
        '#type' => 'meck_color_picker',
        '#title' => $this->t('Gradient color'),
        '#description' => $form['gradient']['#description'],
        '#groups' => [],
        '#extra' => $extra,
        '#extra_title' => $this->t('Gradients'),
        '#shades' => FALSE,
        '#default_value' => $gradient,
        '#required' => TRUE,
      ];
    }
    $form['gradient_side'] = [
      '#type' => 'select',
      '#title' => $this->t('Gradient side'),
      '#description' => $this->t('On wide screens, the side where the gradient is solid. The title, summary and button sit on that side. Phones always show the photo above the text.'),
      '#options' => [
        'left' => $this->t('Left'),
        'right' => $this->t('Right'),
      ],
      '#default_value' => GradientHeroGradients::side((string) ($this->configuration['gradient_side'] ?? '')),
      '#required' => TRUE,
    ];

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#description' => $this->t('The hero heading. The page title still shows above the layout, unless Hide page title is ticked on the page.'),
      '#default_value' => $this->configuration['title'],
      '#maxlength' => 255,
      '#required' => TRUE,
    ];
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#description' => $this->t('Choose H1 only when the page title is hidden (Hide page title on the page): the hero heading is then the page title. Otherwise the page title is the H1.'),
      '#options' => array_combine(['1', '2', '3', '4', '5', '6'], ['H1', 'H2', 'H3', 'H4', 'H5', 'H6']),
      '#default_value' => static::headingLevel($this->configuration['heading_level'] ?? '2'),
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
      '#options' => Heading::displayOptions(),
      '#default_value' => static::headingDisplay($this->configuration['heading_display'] ?? ''),
    ];
    $form['summary'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Summary'),
      '#description' => $this->t('Optional. One or two plain-text sentences under the title.'),
      '#default_value' => $this->configuration['summary'],
      '#rows' => 3,
    ];
    $form['button_url'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Button URL'),
      '#description' => $this->t('Start typing a page title to pick it, enter a site path such as /node/1, or a full external address that starts with https://. Leave empty for no button.'),
      '#target_type' => 'node',
      // Free text (paths and URLs) is allowed; see validateButtonUrl().
      '#process_default_value' => FALSE,
      '#default_value' => static::displayableUri((string) $this->configuration['button_uri']),
      '#maxlength' => 2048,
      '#attributes' => ['data-autocomplete-first-character-blacklist' => '/#?'],
      '#element_validate' => [[static::class, 'validateButtonUrl']],
    ];
    $form['button_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button label'),
      '#description' => $this->t('Required when there is a button URL, for example "Join here".'),
      '#default_value' => $this->configuration['button_label'],
      '#maxlength' => 128,
    ];
    $form['button2_url'] = [
      '#title' => $this->t('Second button URL'),
      '#description' => $this->t('Optional. A second button beside the first, the same way. Leave empty for one button.'),
      '#default_value' => static::displayableUri((string) ($this->configuration['button2_uri'] ?? '')),
    ] + array_diff_key($form['button_url'], array_flip(['#title', '#description', '#default_value']));
    $form['button2_label'] = [
      '#title' => $this->t('Second button label'),
      '#description' => $this->t('Required when there is a second button URL.'),
      '#default_value' => $this->configuration['button2_label'] ?? '',
    ] + array_diff_key($form['button_label'], array_flip(['#title', '#description', '#default_value']));
    return $form;
  }

  /**
   * Turns the entered button URL into a stored URI, or sets an error.
   *
   * Accepts a node picked in the autocomplete ("Title (12)"), a site path
   * starting with /, ? or # (or <front>), and full https:// addresses.
   */
  public static function validateButtonUrl(array &$element, FormStateInterface $form_state): void {
    $raw = trim((string) ($element['#value'] ?? ''));
    if ($raw === '') {
      $form_state->setValueForElement($element, '');
      return;
    }
    $error = NULL;
    $uri = '';
    $nid = EntityAutocomplete::extractEntityIdFromAutocompleteInput($raw);
    if ($nid !== NULL) {
      if (\Drupal::entityTypeManager()->getStorage('node')->load($nid) instanceof NodeInterface) {
        $uri = 'entity:node/' . $nid;
      }
      else {
        $error = new TranslatableMarkup('The page %value does not exist.', ['%value' => $raw]);
      }
    }
    elseif (str_starts_with($raw, '<front>')) {
      $uri = 'internal:/' . substr($raw, strlen('<front>'));
    }
    elseif (str_starts_with($raw, '//')) {
      $error = new TranslatableMarkup('External addresses must start with https://, for example %example.', ['%example' => 'https://www.example.com']);
    }
    elseif (in_array($raw[0], ['/', '?', '#'], TRUE)) {
      $uri = 'internal:' . $raw;
      if ($raw[0] === '/') {
        $path = (string) parse_url($raw, PHP_URL_PATH);
        if (!\Drupal::pathValidator()->getUrlIfValidWithoutAccessCheck($path)) {
          $error = new TranslatableMarkup('The path %value does not exist on this site.', ['%value' => $raw]);
        }
      }
    }
    elseif (str_starts_with(strtolower($raw), 'https://')) {
      if (UrlHelper::isValid($raw, TRUE) && (string) parse_url($raw, PHP_URL_HOST) !== '') {
        $uri = $raw;
      }
      else {
        $error = new TranslatableMarkup('%value is not a valid web address.', ['%value' => $raw]);
      }
    }
    elseif (parse_url($raw, PHP_URL_SCHEME) !== NULL) {
      $error = new TranslatableMarkup('External addresses must start with https://, for example %example.', ['%example' => 'https://www.example.com']);
    }
    else {
      $error = new TranslatableMarkup('Pick a page from the list, enter a site path that starts with /, or a full address that starts with https://.');
    }
    if ($error !== NULL) {
      $form_state->setError($element, $error);
      return;
    }
    $form_state->setValueForElement($element, $uri);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    if (trim((string) $form_state->getValue('button_url')) !== '' && trim((string) $form_state->getValue('button_label')) === '') {
      $form_state->setErrorByName('button_label', $this->t('Enter a button label, or clear the button URL.'));
    }
    if (trim((string) $form_state->getValue('button2_url')) !== '' && trim((string) $form_state->getValue('button2_label')) === '') {
      $form_state->setErrorByName('button2_label', $this->t('Enter a second button label, or clear the second button URL.'));
    }
    $media_id = static::submittedMediaId($form_state->getValue('image'));
    if ($media_id !== '') {
      $media = GradientHeroMedia::loadMedia($media_id);
      $bundles = GradientHeroMedia::imageBundles();
      if (!$media instanceof MediaInterface || !in_array($media->bundle(), $bundles, TRUE)) {
        $form_state->setErrorByName('image', $this->t('Choose an image from the Media Library.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $media = GradientHeroMedia::loadMedia(static::submittedMediaId($form_state->getValue('image')));
    $this->configuration['media_uuid'] = $media ? (string) $media->uuid() : '';
    $this->configuration['title'] = trim((string) $form_state->getValue('title'));
    $this->configuration['heading_level'] = static::headingLevel($form_state->getValue('heading_level'));
    $this->configuration['heading_display'] = static::headingDisplay($form_state->getValue('heading_display'));
    $this->configuration['summary'] = trim((string) $form_state->getValue('summary'));
    $uri = trim((string) $form_state->getValue('button_url'));
    $this->configuration['button_uri'] = $uri;
    $this->configuration['button_label'] = $uri === '' ? '' : trim((string) $form_state->getValue('button_label'));
    $uri2 = trim((string) $form_state->getValue('button2_url'));
    $this->configuration['button2_uri'] = $uri2;
    $this->configuration['button2_label'] = $uri2 === '' ? '' : trim((string) $form_state->getValue('button2_label'));
    $this->configuration['gradient'] = GradientHeroGradients::id((string) $form_state->getValue('gradient'));
    $this->configuration['gradient_side'] = GradientHeroGradients::side((string) $form_state->getValue('gradient_side'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $metadata = new BubbleableMetadata();
    $metadata->addCacheTags(['meck_buttons:styles']);
    // 1.8.0: fallback styles for the Heading style classes.
    $metadata->addAttachments(Heading::attached());

    $image = NULL;
    if ((string) $this->configuration['media_uuid'] !== '') {
      $image = GradientHeroMedia::image((string) $this->configuration['media_uuid'], $metadata);
    }

    $title = (string) $this->configuration['title'];
    $side = GradientHeroGradients::side((string) ($this->configuration['gradient_side'] ?? ''));
    $gradient = GradientHeroGradients::resolve((string) ($this->configuration['gradient'] ?? ''), $side, $metadata);
    $build = [
      '#theme' => 'meck_gradient_hero',
      '#title' => $title,
      '#summary' => (string) $this->configuration['summary'],
      '#image' => $image,
      '#button' => $this->buildButton($metadata),
      '#button2' => $this->buildButton($metadata, '2'),
      '#gradient' => $gradient['id'],
      '#side' => $side,
      '#gradient_style' => $gradient['style'],
      '#heading_level' => static::headingLevel($this->configuration['heading_level'] ?? '2'),
      '#heading_display' => static::headingDisplay($this->configuration['heading_display'] ?? ''),
      '#heading_id' => Html::getClass('meck-gradient-hero-' . substr(hash('sha256', $title . "\n" . $this->configuration['media_uuid']), 0, 10)),
    ];
    $metadata->applyTo($build);
    return $build;
  }

  /**
   * A heading level '1'-'6' ('2' for anything else, and for blocks saved
   * before 1.2.0, whose heading was the page h1). H1 is offered since
   * 1.8.0, for a page whose title is hidden.
   */
  public static function headingLevel(mixed $value): string {
    $value = is_scalar($value) ? ltrim(strtolower((string) $value), 'h') : '';
    return preg_match('/^[1-6]$/', $value) ? $value : '2';
  }

  /**
   * A heading style: '' (same as the level), '1'-'6' or 'hidden' (1.8.0).
   */
  public static function headingDisplay(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return isset(Heading::displayOptions()[$value]) ? $value : '';
  }

  /**
   * The button data, or NULL for no button.
   *
   * $which is '' for the first button and '2' for the second.
   */
  protected function buildButton(BubbleableMetadata $metadata, string $which = ''): ?array {
    $uri = trim((string) ($this->configuration['button' . $which . '_uri'] ?? ''));
    $label = trim((string) ($this->configuration['button' . $which . '_label'] ?? ''));
    if ($uri === '' || $label === '') {
      return NULL;
    }
    try {
      $url = str_starts_with(strtolower($uri), 'tel:') ? \Drupal\meck_component_base\LinkField::toUrl($uri) : Url::fromUri($uri);
    }
    catch (\InvalidArgumentException) {
      return NULL;
    }
    if (str_starts_with($uri, 'entity:')) {
      $metadata->addCacheTags(['node_list']);
    }
    if ($url->isRouted()) {
      $access = $url->access(NULL, TRUE);
      $metadata->addCacheableDependency($access);
      if (!$access->isAllowed()) {
        return NULL;
      }
    }
    $generated = $url->toString(TRUE);
    $metadata->addCacheableDependency($generated);
    $metadata->addAttachments($generated->getAttachments());
    return [
      'url' => $generated->getGeneratedUrl(),
      'label' => $label,
      'external' => $url->isExternal(),
    ];
  }

  /**
   * Whether the shared Meck media picker (core Media Library) can be used.
   */
  protected static function pickerAvailable(): bool {
    return class_exists(MediaPicker::class) && MediaPicker::available();
  }

  /**
   * The media ID or UUID from the picker ("media:ID") or the autocomplete.
   */
  protected static function submittedMediaId(mixed $value): string {
    if (is_array($value)) {
      $value = $value['target_id'] ?? '';
    }
    return is_scalar($value) ? trim((string) $value) : '';
  }

  /**
   * The stored URI as the editor typed it (core LinkWidget style).
   */
  protected static function displayableUri(string $uri): string {
    if ($uri === '') {
      return '';
    }
    if (str_starts_with($uri, 'entity:node/')) {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load(substr($uri, strlen('entity:node/')));
      return $node instanceof NodeInterface ? EntityAutocomplete::getEntityLabels([$node]) : '';
    }
    if (str_starts_with($uri, 'internal:')) {
      return substr($uri, strlen('internal:'));
    }
    return $uri;
  }

}
