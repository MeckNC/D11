<?php

declare(strict_types=1);

namespace Drupal\meck_hero\Plugin\Block;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_hero\Element\MeckHeroMediaPicker;
use Drupal\meck_hero\MeckHeroFocus;
use Drupal\meck_hero\MeckHeroMedia;
use Drupal\meck_hero\MeckHeroTheme;

/**
 * The Meck hero: a photo with a white text box, like the meck theme hero.
 *
 * Same markup and classes as the meck theme's hero component
 * (components/organisms/hero): section.usa-hero, the
 * usa-hero__callout meckco-hero__callout text box, usa-hero__heading with a
 * meckco-heading-N style class, and a usa-button-group with
 * usa-button--secondary and usa-button--outline links. The difference is the
 * photo: the whole photo is loaded (no server-side center crop) and the
 * browser crops it around the block's focus point (object-position).
 */
#[Block(
  id: 'meck_hero',
  admin_label: new TranslatableMarkup('Hero'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class MeckHeroBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'label_display' => '0',
      'title' => '',
      'heading_level' => '1',
      'heading_display' => '2',
      'text' => '',
      'media_uuid' => '',
      'decorative' => FALSE,
      'primary_text' => '',
      'primary_url' => '',
      'secondary_text' => '',
      'secondary_url' => '',
      'focus_x' => NULL,
      'focus_y' => NULL,
      'focus_mode' => '',
      // 1.2.0: a meck_colors gradient id for the color over the photo; ''
      // follows the site's default hero gradient (Appearance > Meck page
      // defaults). The block's own choice always wins.
      'gradient' => '',
      // 1.3.0: where the photo goes on wide screens: "background" (behind
      // the text, under the gradient) or "beside" (in its own frame next to
      // the text, on a band in the gradient's solid color).
      'photo_layout' => 'background',
      // 1.4.0: Meck palette refs for the band and its text when the photo
      // is beside the text; '' keeps the gradient's solid color and white.
      'band_color' => '',
      'text_color' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * The meck_colors gradients service, when there.
   */
  protected static function gradients(): ?object {
    return \Drupal::hasService('meck_colors.gradients') ? \Drupal::service('meck_colors.gradients') : NULL;
  }

  /**
   * The site's default hero gradient (Meck page defaults), when known.
   */
  public static function siteGradient(): string {
    $id = class_exists('Drupal\\meck_page_title_color\\SiteDefaults') && \Drupal::moduleHandler()->moduleExists('meck_page_title_color')
      ? \Drupal\meck_page_title_color\SiteDefaults::heroGradient()
      : '';
    $allowed = array_keys(static::themeGradients());
    if ($id !== '' && in_array($id, $allowed, TRUE) && static::gradients()?->get($id)) {
      return $id;
    }
    return in_array('dark_blue', $allowed, TRUE) ? 'dark_blue' : '';
  }

  /**
   * Hero gradients on the theme palette (teal, orange, navy, blue).
   *
   * @return array<string, string>
   *   Gradient id => label.
   */
  protected static function themeGradients(): array {
    if (class_exists('Drupal\\meck_gradient_hero\\GradientHeroGradients')) {
      return \Drupal\meck_gradient_hero\GradientHeroGradients::options();
    }
    $service = static::gradients();
    $out = [];
    foreach (['dark_blue', 'dark_teal', 'dark_orange'] as $id) {
      $gradient = $service?->get($id);
      if ($gradient && !$gradient->isHidden()) {
        $out[$id] = (string) $gradient->label();
      }
    }
    return $out;
  }

  /**
   * A saved band color that is still on the theme band palette, or ''.
   */
  protected static function bandRef(mixed $value): string {
    $ref = static::ref($value);
    if ($ref === '' || !\Drupal::hasService('meck_page_title_color.colors')) {
      return $ref;
    }
    $allowed = \Drupal::service('meck_page_title_color.colors')->allowedRefs();
    return in_array($ref, $allowed, TRUE) ? $ref : '';
  }

  /**
   * The gradient form element, or [] when meck_colors is not there.
   */
  protected static function gradientElement(string $saved): array {
    $service = static::gradients();
    if (!$service || !\Drupal::service('element_info')->hasDefinition('meck_color_picker')) {
      return ['gradient' => ['#type' => 'value', '#value' => $saved]];
    }
    $allowed = static::themeGradients();
    $current = $saved !== '' && isset($allowed[$saved]) ? $saved : (static::siteGradient() ?: (string) array_key_first($allowed));
    $extra = [];
    foreach ($allowed as $gid => $label) {
      $extra[$gid] = [
        'label' => (string) $label,
        'hex' => (string) ($service->solid($gid) ?? '#213F7D'),
        'gradient' => (string) ($service->css($gid, 'left') ?? ''),
        'text' => '#FFFFFF',
      ];
    }
    if (!$extra) {
      return ['gradient' => ['#type' => 'value', '#value' => $saved]];
    }
    return [
      'gradient' => [
        '#type' => 'meck_color_picker',
        '#title' => new TranslatableMarkup('Gradient color'),
        '#description' => new TranslatableMarkup('The color over the photo on wide screens, or the color of the band when the photo is beside the text. It starts with the site\'s default hero gradient (Appearance › Meck page defaults); a color picked here is kept for this hero.'),
        '#groups' => [],
        '#extra' => $extra,
        '#extra_title' => new TranslatableMarkup('Gradients'),
        '#shades' => FALSE,
        '#default_value' => $current !== '' ? $current : array_key_first($extra),
        '#weight' => 5,
      ],
    ];
  }

  /**
   * The Meck palette service, when there.
   */
  protected static function palette(): ?object {
    return \Drupal::hasService('meck_colors.palette') ? \Drupal::service('meck_colors.palette') : NULL;
  }

  /**
   * A saved palette ref that still exists, or ''.
   */
  protected static function ref(mixed $value): string {
    $ref = is_scalar($value) ? trim((string) $value) : '';
    return $ref !== '' && static::palette()?->hex($ref) ? $ref : '';
  }

  /**
   * The band and text hex colors of a hero with the photo beside the text.
   *
   * @return string[]
   *   [band hex, text hex]: the picked palette colors, else the gradient's
   *   solid color and white.
   */
  protected static function besideColors(string $band_ref, string $text_ref, string $gradient): array {
    $gid = $gradient !== '' && static::gradients()?->get($gradient) ? $gradient : static::siteGradient();
    $band = $band_ref !== '' ? (string) static::palette()?->hex($band_ref) : '';
    if ($band === '') {
      $band = (string) ($gid !== '' ? static::gradients()?->solid($gid) : '') ?: '#172C58';
    }
    $text = $text_ref !== '' ? (string) static::palette()?->hex($text_ref) : '';
    return [$band, $text !== '' ? $text : '#FFFFFF'];
  }

  /**
   * Whether text reads on the band (WCAG 2.1 AA, 4.5:1), when it can be told.
   */
  protected static function readable(string $band, string $text): bool {
    return !class_exists('Drupal\\meck_colors\\ColorMath') || \Drupal\meck_colors\ColorMath::contrast($band, $text) >= 4.5;
  }

  /**
   * The band and text color form elements (1.4.0), Meck color pickers.
   */
  protected static function colorElements(string $band, string $text): array {
    if (!static::palette() || !\Drupal::service('element_info')->hasDefinition('meck_color_picker')) {
      return [
        'band_color' => ['#type' => 'value', '#value' => $band],
        'text_color' => ['#type' => 'value', '#value' => $text],
      ];
    }
    $band_color = [
      '#type' => 'meck_color_picker',
      '#title' => new TranslatableMarkup('Band color (photo beside the text)'),
      '#description' => new TranslatableMarkup('Optional. A palette color for the band behind the text, in place of the gradient color. Used only when the photo is beside the text.'),
      '#empty_option' => new TranslatableMarkup('The gradient color'),
      '#default_value' => static::bandRef($band),
      '#shades' => FALSE,
      '#weight' => 6,
    ];
    if (\Drupal::hasService('meck_page_title_color.colors')) {
      $band_color['#refs'] = \Drupal::service('meck_page_title_color.colors')->allowedRefs();
    }
    return [
      'band_color' => $band_color,
      'text_color' => [
        '#type' => 'meck_color_picker',
        '#title' => new TranslatableMarkup('Text color (photo beside the text)'),
        '#description' => new TranslatableMarkup('Optional. A palette color for the heading and text on the band, in place of white. It must read on the band color (at least 4.5:1). Used only when the photo is beside the text.'),
        '#empty_option' => new TranslatableMarkup('White'),
        '#default_value' => static::ref($text),
        '#weight' => 7,
      ],
    ];
  }

  /**
   * Photo placement options (1.3.0).
   */
  protected static function layouts(): array {
    return [
      'background' => new TranslatableMarkup('Behind the text: the photo fills the hero under the gradient color'),
      'beside' => new TranslatableMarkup('Beside the text: the whole photo sits in its own frame to the right of the text, on a solid color band'),
    ];
  }

  /**
   * Heading level options.
   */
  protected static function levels(): array {
    $options = [];
    foreach (range(1, 6) as $n) {
      $options[(string) $n] = new TranslatableMarkup('H@n', ['@n' => $n]);
    }
    return $options;
  }

  /**
   * Heading style options (the meck theme's meckco-heading-N classes).
   */
  protected static function styles(): array {
    $options = [];
    foreach (range(1, 6) as $n) {
      $options[(string) $n] = $n === 2
        ? new TranslatableMarkup('Heading @n style (hero default)', ['@n' => $n])
        : new TranslatableMarkup('Heading @n style', ['@n' => $n]);
    }
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $c = $this->configuration;
    // The block label is not shown (the title is the hero heading).
    if (isset($form['label'])) {
      $form['label']['#default_value'] = $form['label']['#default_value'] ?: (string) new TranslatableMarkup('Hero');
    }
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Heading level'),
      '#options' => static::levels(),
      '#default_value' => $c['heading_level'] ?: '1',
      '#required' => TRUE,
      '#description' => new TranslatableMarkup('H1 when the hero title is the main heading of the page (a page has one H1). Use H2 when the page already has an H1.'),
    ];
    $form['title'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Title'),
      '#default_value' => $c['title'],
      '#required' => TRUE,
      '#maxlength' => 255,
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Heading style'),
      '#options' => static::styles(),
      '#default_value' => $c['heading_display'] ?: '2',
      '#description' => new TranslatableMarkup('How big the title looks. It does not change the heading level.'),
    ];
    $form['text'] = [
      '#type' => 'textarea',
      '#title' => new TranslatableMarkup('Text'),
      '#default_value' => $c['text'],
      '#rows' => 3,
      '#description' => new TranslatableMarkup('Plain text. A blank line starts a new paragraph. Keep it short: it sits in the text box over the photo.'),
    ];

    $bundles = MeckHeroMedia::imageBundles();
    $media = MeckHeroMedia::loadMedia((string) $c['media_uuid']);
    if ($bundles && MediaPicker::available()) {
      // The Meck component image picker, opening on Acquia DAM (CLAUDE.md),
      // with the photo focus controls under the picked photo.
      $form['media'] = [
        '#type' => 'meck_media_picker',
        '#title' => new TranslatableMarkup('Photo'),
        '#allowed_bundles' => $bundles,
        '#media_kind' => 'image',
        '#dam_default' => TRUE,
        '#meck_media_picker' => TRUE,
        '#mmp_extra' => MeckHeroFocus::class . '::pickerExtra',
        '#mmp_changed' => MeckHeroFocus::class . '::pickerChanged',
        '#default_value' => $media?->id(),
        '#required' => TRUE,
        '#mh_focus' => [
          'x' => $c['focus_x'],
          'y' => $c['focus_y'],
          'mode' => $c['focus_mode'],
        ],
        '#description' => new TranslatableMarkup('A wide photo works best. The photo is cropped to fit each screen; set the photo focus so the people or subject stay in view.') . ' ' . MediaPicker::chooseHelp($bundles, TRUE),
      ];
    }
    elseif ($bundles && MeckHeroMediaPicker::available()) {
      // Older picker, only when meck_component_base's picker is missing.
      $form['media'] = [
        '#type' => 'meck_hero_media_picker',
        '#title' => new TranslatableMarkup('Photo'),
        '#allowed_bundles' => $bundles,
        '#default_value' => $media?->id(),
        '#required' => TRUE,
        '#mh_focus' => [
          'x' => $c['focus_x'],
          'y' => $c['focus_y'],
          'mode' => $c['focus_mode'],
        ],
      ];
    }
    else {
      $form['media'] = [
        '#type' => 'entity_autocomplete',
        '#title' => new TranslatableMarkup('Photo'),
        '#target_type' => 'media',
        '#selection_handler' => 'default:media',
        '#selection_settings' => $bundles ? ['target_bundles' => array_combine($bundles, $bundles)] : [],
        '#default_value' => $media,
        '#required' => TRUE,
        '#description' => new TranslatableMarkup('Type the name of an image media item. Turn on the Media Library module to choose photos and set the photo focus.'),
      ];
    }
    $form['decorative'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('The photo is decorative'),
      '#default_value' => !empty($c['decorative']),
      '#description' => new TranslatableMarkup('Check this only when the photo adds no information (screen readers skip it). Otherwise the alt text saved with the photo in the media library is used.'),
    ];

    $form['photo_layout'] = [
      '#type' => 'radios',
      '#title' => new TranslatableMarkup('Photo placement'),
      '#options' => static::layouts(),
      '#default_value' => isset(static::layouts()[(string) ($c['photo_layout'] ?? '')]) ? (string) $c['photo_layout'] : 'background',
      '#description' => new TranslatableMarkup('Wide screens only. Phones and tablets show the photo above the text either way. Beside the text, the photo is cropped to a 4:3 frame around the photo focus.'),
    ];

    foreach (['primary' => new TranslatableMarkup('Primary button'), 'secondary' => new TranslatableMarkup('Secondary button')] as $which => $label) {
      $form[$which] = [
        '#type' => 'fieldset',
        '#title' => $label,
        '#description' => $which === 'primary'
          ? new TranslatableMarkup('Optional. A filled red button.')
          : new TranslatableMarkup('Optional. An outlined button next to the primary button.'),
      ];
      $form[$which][$which . '_text'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Button text'),
        '#default_value' => $c[$which . '_text'],
        '#maxlength' => 128,
      ];
      $form[$which][$which . '_url'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Link'),
        '#default_value' => $c[$which . '_url'],
        '#maxlength' => 2048,
        '#description' => new TranslatableMarkup('A page on this site starting with / (for example /vote), or a full address starting with https://. Also allowed: mailto: and tel: links.'),
      ];
    }
    // 1.2.0: the gradient over the photo, with the Meck color picker
    // (each approved gradient as its swatch).
    $form += static::gradientElement((string) ($this->configuration['gradient'] ?? ''));
    // 1.4.0: the band and text colors for the photo beside the text.
    $form += static::colorElements((string) ($this->configuration['band_color'] ?? ''), (string) ($this->configuration['text_color'] ?? ''));
    return $form;
  }

  /**
   * A button field value (the fields are in the primary/secondary fieldsets).
   */
  protected function buttonValue(FormStateInterface $form_state, string $key): string {
    $which = explode('_', $key)[0];
    return trim((string) ($form_state->getValue([$which, $key]) ?? ''));
  }

  /**
   * The picked media item from the submitted value.
   */
  protected function submittedMedia(FormStateInterface $form_state): ?MediaInterface {
    $value = $form_state->getValue('media');
    if (is_array($value)) {
      $value = $value['target_id'] ?? '';
    }
    if ($value instanceof MediaInterface) {
      return $value;
    }
    if (is_scalar($value) && preg_match('/(?:^|\s|:|\()(\d+)\)?$/', trim((string) $value), $m)) {
      $media = \Drupal::entityTypeManager()->getStorage('media')->load($m[1]);
      return $media instanceof MediaInterface ? $media : NULL;
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $media = $this->submittedMedia($form_state);
    if (!$media) {
      $form_state->setErrorByName('media', new TranslatableMarkup('Choose a photo.'));
    }
    else {
      $type = \Drupal::entityTypeManager()->getStorage('media_type')->load($media->bundle());
      if (!$type || !MeckHeroMedia::isImageMediaType($type)) {
        $form_state->setErrorByName('media', new TranslatableMarkup('%label is not an image. Choose a photo.', ['%label' => $media->label()]));
      }
    }
    foreach (['primary', 'secondary'] as $which) {
      $text = $this->buttonValue($form_state, $which . '_text');
      $url = $this->buttonValue($form_state, $which . '_url');
      $name = $which === 'primary' ? new TranslatableMarkup('primary button') : new TranslatableMarkup('secondary button');
      if ($text !== '' && $url === '') {
        $form_state->setErrorByName($which . '][' . $which . '_url', new TranslatableMarkup('Add a link for the @name, or clear its text.', ['@name' => $name]));
      }
      elseif ($url !== '' && $text === '') {
        $form_state->setErrorByName($which . '][' . $which . '_text', new TranslatableMarkup('Add text for the @name, or clear its link.', ['@name' => $name]));
      }
      if ($url !== '' && static::checkUrl($url) !== NULL) {
        $form_state->setErrorByName($which . '][' . $which . '_url', static::checkUrl($url));
      }
    }
    // 1.4.0: a picked band or text color must leave the text readable.
    $band = static::bandRef($form_state->getValue('band_color'));
    $text = static::ref($form_state->getValue('text_color'));
    if (($band !== '' || $text !== '') && (string) $form_state->getValue('photo_layout') === 'beside') {
      [$band_hex, $text_hex] = static::besideColors($band, $text, (string) $form_state->getValue('gradient'));
      if (!static::readable($band_hex, $text_hex)) {
        $form_state->setErrorByName('text_color', new TranslatableMarkup('The text color (@text) is hard to read on the band color (@band). Pick a pair with a contrast of at least 4.5:1, such as a darker text color or a lighter band.', ['@text' => $text_hex, '@band' => $band_hex]));
      }
    }
  }

  /**
   * Checks a button link; returns an error message, or NULL when it is fine.
   *
   * Allowed: /path (this site), #anchor, ?query, http(s)://, mailto:, tel:.
   */
  public static function checkUrl(string $url): ?TranslatableMarkup {
    $url = trim($url);
    $bad = new TranslatableMarkup('The link %url is not valid. Use a page on this site starting with / or a full address starting with https://.', ['%url' => $url]);
    if ($url === '' || preg_match('/[\x00-\x20\x7F]/', $url)) {
      return $bad;
    }
    if (preg_match('#^[/?\#]#', $url)) {
      if (str_starts_with($url, '//') || str_contains($url, '\\')) {
        return $bad;
      }
      return UrlHelper::isValid($url, FALSE) ? NULL : $bad;
    }
    if (preg_match('#^https?://#i', $url)) {
      return UrlHelper::isValid($url, TRUE) ? NULL : $bad;
    }
    if (preg_match('/^mailto:[^@\s]+@[^@\s]+\.[^@\s]+$/i', $url) || preg_match('/^tel:\+?[0-9().\- ]{3,}$/i', $url)) {
      return NULL;
    }
    return $bad;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $media = $this->submittedMedia($form_state);
    $old_uuid = (string) $this->configuration['media_uuid'];
    $this->configuration['title'] = trim((string) $form_state->getValue('title'));
    $level = (string) $form_state->getValue('heading_level');
    $this->configuration['heading_level'] = isset(static::levels()[$level]) ? $level : '1';
    $display = (string) $form_state->getValue('heading_display');
    $this->configuration['heading_display'] = isset(static::styles()[$display]) ? $display : '2';
    $this->configuration['text'] = trim(str_replace("\r\n", "\n", (string) $form_state->getValue('text')));
    $this->configuration['media_uuid'] = $media ? (string) $media->uuid() : '';
    $this->configuration['decorative'] = (bool) $form_state->getValue('decorative');
    $layout = (string) $form_state->getValue('photo_layout');
    $this->configuration['photo_layout'] = isset(static::layouts()[$layout]) ? $layout : 'background';
    $gradient = (string) $form_state->getValue('gradient');
    $allowed = static::themeGradients();
    $this->configuration['gradient'] = isset($allowed[$gradient]) ? $gradient : (static::siteGradient() ?: 'dark_blue');
    $this->configuration['band_color'] = static::bandRef($form_state->getValue('band_color'));
    $this->configuration['text_color'] = static::ref($form_state->getValue('text_color'));
    foreach (['primary', 'secondary'] as $which) {
      $this->configuration[$which . '_text'] = $this->buttonValue($form_state, $which . '_text');
      $this->configuration[$which . '_url'] = $this->buttonValue($form_state, $which . '_url');
    }
    $mode = MeckHeroFocus::mode($form_state->getValue('focus_mode'));
    $x = MeckHeroFocus::value($form_state->getValue('focus_x'));
    $y = MeckHeroFocus::value($form_state->getValue('focus_y'));
    $has_focus_input = $form_state->getValue('focus_mode') !== NULL;
    if (!$has_focus_input && $this->configuration['media_uuid'] === $old_uuid) {
      // No focus fields (autocomplete fallback): keep the saved focus.
      return;
    }
    if ($mode === '' || $x === NULL || $y === NULL) {
      // Never set, or the editor saved while detection was still running:
      // the middle of the photo.
      [$mode, $x, $y] = ['', NULL, NULL];
    }
    $this->configuration['focus_x'] = $x;
    $this->configuration['focus_y'] = $y;
    $this->configuration['focus_mode'] = $mode;
  }

  /**
   * The href for a button link, or '' when it is not allowed.
   */
  protected static function href(string $url, BubbleableMetadata $metadata): string {
    $url = trim($url);
    if ($url === '' || static::checkUrl($url) !== NULL) {
      return '';
    }
    try {
      if (str_starts_with($url, '/')) {
        $generated = Url::fromUserInput($url)->toString(TRUE);
        $metadata->addCacheableDependency($generated);
        return $generated->getGeneratedUrl();
      }
      if (preg_match('#^[?\#]#', $url)) {
        return $url;
      }
      $generated = Url::fromUri($url)->toString(TRUE);
      $metadata->addCacheableDependency($generated);
      return $generated->getGeneratedUrl();
    }
    catch (\Throwable) {
      return '';
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = $this->configuration;
    $title = trim((string) $c['title']);
    if ($title === '') {
      return [];
    }
    $metadata = new BubbleableMetadata();
    $metadata->addCacheContexts(['theme']);
    $image = NULL;
    $media = MeckHeroMedia::loadMedia((string) $c['media_uuid']);
    if ($media) {
      $cacheability = new CacheableMetadata();
      $image = MeckHeroMedia::image($media, $cacheability, !empty($c['decorative']));
      $metadata->addCacheableDependency($cacheability);
    }
    $paragraphs = array_values(array_filter(array_map('trim', preg_split("/\n\s*\n/", str_replace("\r\n", "\n", (string) $c['text'])))));
    $buttons = [];
    foreach (['primary' => 'secondary', 'secondary' => 'outline'] as $which => $style) {
      $text = trim((string) $c[$which . '_text']);
      $href = static::href((string) $c[$which . '_url'], $metadata);
      if ($text !== '' && $href !== '') {
        $buttons[] = ['text' => $text, 'url' => $href, 'style' => $style];
      }
    }
    $level = in_array((string) $c['heading_level'], ['1', '2', '3', '4', '5', '6'], TRUE) ? (string) $c['heading_level'] : '1';
    $display = in_array((string) $c['heading_display'], ['1', '2', '3', '4', '5', '6'], TRUE) ? (string) $c['heading_display'] : '2';
    // 1.2.0: the block's gradient, else the site's default hero gradient.
    $metadata->addCacheTags(['config:meck_gradient_list', 'config:meck_page_title_color.defaults']);
    $gid = (string) ($c['gradient'] ?? '');
    $allowed = static::themeGradients();
    if (!isset($allowed[$gid])) {
      $gid = static::siteGradient();
    }
    $gradient = $gid !== '' ? (string) static::gradients()?->css($gid, 'left') : '';
    if ($gradient !== '' && !(class_exists('Drupal\\meck_colors\\Gradients') && \Drupal\meck_colors\Gradients::isSafe($gradient))) {
      $gradient = '';
    }
    // 1.3.0: the photo beside the text sits on a band in the gradient's
    // solid color (a var(--meck-gradient-…-solid) palette value). 1.3.1:
    // both placements pass it, so phones and tablets draw the text band in
    // the same color as the desktop gradient.
    $layout = ($c['photo_layout'] ?? '') === 'beside' ? 'beside' : 'background';
    $band = $gid !== '' ? (string) static::gradients()?->cssVar($gid, 'solid') : '';
    // 1.4.0: beside the text, a picked palette color replaces the band
    // color and the white text, as long as the pair stays readable.
    $text_color = '';
    $band_ref = static::bandRef($c['band_color'] ?? '');
    $text_ref = static::ref($c['text_color'] ?? '');
    if ($layout === 'beside' && $image && ($band_ref !== '' || $text_ref !== '')) {
      $metadata->addCacheTags(['meck_colors_tokens']);
      [$band_hex, $text_hex] = static::besideColors($band_ref, $text_ref, $gid);
      if (static::readable($band_hex, $text_hex)) {
        $band = $band_ref !== '' ? (string) static::palette()?->cssVar($band_ref) : $band;
        $text_color = $text_ref !== '' ? (string) static::palette()?->cssVar($text_ref) : '';
      }
    }
    if (!preg_match('/^var\(--meck-[a-z0-9-]+\)$/D', $band)) {
      $band = '';
    }
    if (!preg_match('/^var\(--meck-[a-z0-9-]+\)$/D', $text_color)) {
      $text_color = '';
    }
    $build = [
      '#theme' => 'meck_hero',
      '#gradient' => $gradient,
      '#layout' => $layout,
      '#band' => $band,
      '#text_color' => $text_color,
      '#level' => 'h' . $level,
      '#display' => $display,
      '#title' => $title,
      '#paragraphs' => $paragraphs,
      '#image' => $image,
      '#focus' => MeckHeroFocus::objectPosition($c['focus_x'], $c['focus_y']),
      '#buttons' => $buttons,
      '#attached' => ['library' => ['meck_hero/hero']],
    ];
    if (!MeckHeroTheme::activeIsMeck()) {
      $build['#attached']['library'][] = 'meck_hero/theme_fallback';
    }
    // Merge (applyTo() alone would replace the #attached libraries).
    BubbleableMetadata::createFromRenderArray($build)->merge($metadata)->applyTo($build);
    return $build;
  }

}
