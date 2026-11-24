<?php

declare(strict_types=1);

namespace Drupal\rammer_jammer_panorammer\Plugin\Block;

use Drupal\meck_component_base\AltText;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;
use Drupal\rammer_jammer_panorammer\DamBrowserPicker;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\rammer_jammer_panorammer\Plugin\Field\FieldFormatter\PanorammerFormatterTrait;
use Drupal\rammer_jammer_panorammer\Plugin\Field\FieldFormatter\PanorammerMediaTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * Shows one media item in the Rammer Jammer Panorammer 360 viewer.
 *
 * For Layout Builder and the regular block layout; no content field needed.
 * The media item is stored by UUID so the configuration can be exported.
 *
 * @phpstan-consistent-constructor
 */
#[Block(
  id: 'rammer_jammer_panorammer',
  admin_label: new TranslatableMarkup('360° panorama viewer'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class PanorammerBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;
  use PanorammerFormatterTrait;
  use PanorammerMediaTrait;

  /**
   * Constructs a PanorammerBlock.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityRepositoryInterface $entityRepository,
    protected EntityFieldManagerInterface $entityFieldManager,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
    protected LoggerChannelInterface $logger,
    protected ModuleHandlerInterface $moduleHandler,
    protected ElementInfoManagerInterface $elementInfo,
    protected ConfigFactoryInterface $configFactory,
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
      $container->get('entity_type.manager'),
      $container->get('entity.repository'),
      $container->get('entity_field.manager'),
      $container->get('file_url_generator'),
      $container->get('logger.factory')->get('rammer_jammer_panorammer'),
      $container->get('module_handler'),
      $container->get('plugin.manager.element_info'),
      $container->get('config.factory'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component prints the heading; hide the core block title.
      'label_display' => '0',
      'media_uuid' => '',
      'alt_mode' => '',
      'alt_override' => '',
      'description_override' => '',
      'viewer' => static::panorammerMediaDefaultSettings() + static::panorammerDefaultSettings(),
      ...Heading::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * Returns a viewer setting (the shared traits read settings through this).
   */
  public function getSetting(string $key): mixed {
    $viewer = $this->configuration['viewer'] ?? [];
    $defaults = static::panorammerMediaDefaultSettings() + static::panorammerDefaultSettings();
    return $viewer[$key] ?? $defaults[$key] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  protected function panorammerTypeSelector(): string {
    return ':input[name="settings[viewer][type]"]';
  }

  /**
   * Loads the configured media item, if it still exists.
   */
  protected function loadMedia(): ?MediaInterface {
    $uuid = (string) ($this->configuration['media_uuid'] ?? '');
    if ($uuid === '' || !$this->moduleHandler->moduleExists('media')) {
      return NULL;
    }
    $media = $this->entityRepository->loadEntityByUuid('media', $uuid);
    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm() and keeps its own copy, so
   * the field is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // rammer_jammer_panorammer/howto/rammer_jammer_panorammer.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'rammer_jammer_panorammer', $this->t('360° panorama viewer'));
    if (!$this->moduleHandler->moduleExists('media')) {
      $form['media_missing'] = [
        '#markup' => $this->t('Enable the core Media module (and Media Library) to choose a panorama.'),
      ];
      return $form;
    }
    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Optional heading above the panorama, for example “Courthouse lobby in 360°”. The accessible label of the viewer is separate.'),
    ]);
    // Same group title as the other Meck components.
    $bundles = array_values(static::panoramaMediaTypes());
    $media = $this->loadMedia();
    $browser = $this->pickerBrowser();
    if ($browser !== NULL) {
      $form['media'] = DamBrowserPicker::element($browser, $media ? [['id' => (string) $media->id()]] : [], [
        'title' => $this->t('Panorama'),
        'description' => $this->t('Choose an Acquia DAM image. Embed-mode images are shown from the DAM CDN at 4096×2048. A full 360° image is equirectangular (2:1). An image already saved on this block is kept.'),
        'required' => TRUE,
        'cardinality' => 1,
        'bundles' => $bundles,
        'overrides' => FALSE,
        'preview' => [DamBrowserPicker::class, 'thumbnail'],
        'rejected' => $this->t('That item was not added. Choose an Acquia DAM image.'),
      ]);
    }
    else {
      $form['media_missing'] = [
        '#markup' => $this->t('The DAM image browser is not available. Enable Entity Browser and the Mecklenburg DAM image browser to choose a panorama.'),
      ];
    }
    // 1.2.10: the shared "Alternative text" choice under the picker (one
    // field). The viewer is interactive, so there is no Decorative.
    $form += AltText::elements('alt_mode', 'alt_override', static::altMode($this->configuration), (string) $this->configuration['alt_override'], AltText::mediaAlt($media), [
      'modes' => [AltText::MEDIA, AltText::CUSTOM],
      'picked' => $media !== NULL,
      'help' => $this->t('What a screen reader calls the 360° viewer. Write one for this block when the same panorama is on the page twice, so each viewer has its own name.'),
    ]);
    $form['description_override'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description (optional)'),
      '#description' => $this->t('Shown under the viewer instead of the media description. Plain text.'),
      '#default_value' => $this->configuration['description_override'],
      '#rows' => 3,
    ];
    $form['viewer'] = [
      '#type' => 'details',
      '#title' => $this->t('Viewer settings'),
      '#open' => FALSE,
    ];
    $form['viewer'] += $this->panorammerMediaSettingsForm(
      $this->panorammerSettingsForm([]),
      $bundles,
      ':input[name="settings[viewer][use_title_as_description]"]',
    );
    $this->simplifyViewerForm($form['viewer']);
    return $form;
  }

  /**
   * Plain viewer settings for editors; engineering ones under "Advanced".
   *
   * Aspect ratio becomes a short list (a value saved before 1.2.9 that is
   * not on the list stays as its own option). Image styles, angles of view
   * and the vertical offset move into a closed "Advanced" group with safe
   * defaults. Their values keep the same names (#parents), so saved
   * settings and blockSubmit() are unchanged.
   *
   * @param array $viewer
   *   The "Viewer settings" details element.
   */
  protected function simplifyViewerForm(array &$viewer): void {
    if (isset($viewer['aspect_ratio'])) {
      $current = trim((string) ($viewer['aspect_ratio']['#default_value'] ?? '16 / 9'));
      $options = [
        '16 / 9' => $this->t('16:9 (wide, the default)'),
        '2 / 1' => $this->t('2:1 (shows a full 360° image)'),
        '4 / 3' => $this->t('4:3'),
      ];
      $normalized = preg_replace('/\s*\/\s*/', ' / ', $current);
      if ($normalized !== '' && !isset($options[$normalized])) {
        $options[$normalized] = $normalized;
      }
      $viewer['aspect_ratio'] = [
        '#type' => 'select',
        '#title' => $this->t('Aspect ratio'),
        '#options' => $options,
        '#default_value' => $normalized ?: '16 / 9',
        '#description' => $this->t('The shape of the viewer on the page.'),
        '#weight' => $viewer['aspect_ratio']['#weight'] ?? NULL,
      ];
    }
    $advanced = ['image_style', 'preview_image_style', 'haov', 'vaov', 'v_offset'];
    $viewer['advanced'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced (image styles and angles of view)'),
      '#description' => $this->t('The defaults suit a full 360° image. Change these only for a partial panorama.'),
      '#open' => FALSE,
      '#weight' => 100,
    ];
    foreach ($advanced as $key) {
      if (isset($viewer[$key])) {
        $viewer['advanced'][$key] = $viewer[$key] + ['#parents' => ['settings', 'viewer', $key]];
        unset($viewer[$key]);
      }
    }
  }

  /**
   * The DAM image browser. The block does not offer Media Library.
   */
  protected function pickerBrowser(): ?string {
    return DamBrowserPicker::available(DamBrowserPicker::BROWSER);
  }

  /**
   * Returns the media id from the submitted form value.
   */
  protected function submittedMediaId(FormStateInterface $form_state): ?string {
    $value = $form_state->getValue('media');
    if (is_array($value) && array_key_exists('target_id', $value) && is_string($value['target_id']) && str_contains($value['target_id'], 'media:')) {
      // The DAM picker: "media:ID", the last pick wins.
      $items = DamBrowserPicker::values($value);
      return $items ? (string) end($items)['id'] : NULL;
    }
    if (is_array($value)) {
      $value = $value['target_id'] ?? reset($value);
    }
    $value = trim((string) $value);
    if ($value === '') {
      return NULL;
    }
    // The media_library element returns a comma-separated list of ids.
    return explode(',', $value)[0];
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    if (!$this->moduleHandler->moduleExists('media')) {
      return;
    }
    $id = $this->submittedMediaId($form_state);
    $media = $id ? $this->entityTypeManager->getStorage('media')->load($id) : NULL;
    if (!$media instanceof MediaInterface) {
      $form_state->setErrorByName('media', $this->t('Choose a media item.'));
      return;
    }
    if (!in_array($media->bundle(), static::panoramaMediaTypes(), TRUE)) {
      $form_state->setErrorByName('media', $this->t('%name cannot be shown in the 360 viewer. Choose an Acquia DAM image.', ['%name' => $media->label()]));
    }
    $alt_error = AltText::error((string) $form_state->getValue('alt_mode'), (string) $form_state->getValue('alt_override'), AltText::mediaAlt($media), TRUE);
    if ($alt_error) {
      $form_state->setErrorByName('alt_mode', $alt_error);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $id = $this->submittedMediaId($form_state);
    $media = $id ? $this->entityTypeManager->getStorage('media')->load($id) : NULL;
    $this->configuration['media_uuid'] = $media instanceof MediaInterface ? $media->uuid() : '';
    unset($this->configuration['image_source']);
    $this->configuration['alt_mode'] = $form_state->getValue('alt_mode') === AltText::CUSTOM ? AltText::CUSTOM : AltText::MEDIA;
    $this->configuration['alt_override'] = trim((string) $form_state->getValue('alt_override'));
    $this->configuration['description_override'] = trim((string) $form_state->getValue('description_override'));
    $viewer = (array) $form_state->getValue('viewer');
    $defaults = static::panorammerMediaDefaultSettings() + static::panorammerDefaultSettings();
    $clean = [];
    foreach ($defaults as $key => $default) {
      $value = $viewer[$key] ?? $default;
      $clean[$key] = match (TRUE) {
        is_bool($default) => (bool) $value,
        is_int($default), is_float($default) => (float) $value,
        default => (string) $value,
      };
    }
    $this->configuration['viewer'] = $clean;
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    // The heading settings are the title, so the core "Display title" option
    // would print it a second time. When it is checked, use the block Title
    // as the heading instead.
    if (!empty($this->configuration['label_display'])) {
      if ($this->configuration['heading'] === '') {
        $this->configuration['heading_none'] = FALSE;
      }
      $this->configuration['label_display'] = '0';
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    $media = $this->loadMedia();
    if (!$media) {
      // Re-check when media items are added or removed.
      return AccessResult::forbidden('The panorama media item does not exist.')->addCacheTags(['media_list']);
    }
    return $media->access('view', $account, TRUE);
  }

  /**
   * The saved Alternative text choice.
   *
   * Blocks from before 1.2.10 with a written accessible label mean "Write
   * alt text for this block only".
   */
  protected static function altMode(array $configuration): string {
    $mode = (string) ($configuration['alt_mode'] ?? '');
    if (in_array($mode, [AltText::MEDIA, AltText::CUSTOM], TRUE)) {
      return $mode;
    }
    return trim((string) ($configuration['alt_override'] ?? '')) !== '' ? AltText::CUSTOM : AltText::MEDIA;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $media = $this->loadMedia();
    if (!$media) {
      $build = [];
      (new CacheableMetadata())->addCacheTags(['media_list'])->applyTo($build);
      return $build;
    }
    $media = $this->entityRepository->getTranslationFromContext($media);
    $access = $media->access('view', NULL, TRUE);
    if (!$access->isAllowed()) {
      $build = [];
      CacheableMetadata::createFromObject($media)->addCacheableDependency($access)->applyTo($build);
      return $build;
    }
    $build = $this->buildMediaPanorammer($media, [
      'alt' => static::altMode($this->configuration) === AltText::CUSTOM ? (string) ($this->configuration['alt_override'] ?? '') : '',
      'description' => $this->configuration['description_override'] ?? '',
      'caption' => $this->getSetting('show_media_name') ? (string) $media->label() : NULL,
    ]);
    CacheableMetadata::createFromRenderArray($build)->addCacheableDependency($access)->applyTo($build);
    return static::wrapWithHeading($build, $this->withLabelFallback(static::normalizeHeading($this->configuration)));
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    $dependencies = parent::calculateDependencies();
    $dependencies['module'][] = 'media';
    if ($media = $this->loadMedia()) {
      $dependencies[$media->getConfigDependencyKey()][] = $media->getConfigDependencyName();
    }
    return $this->addPanorammerDependencies($dependencies);
  }

  /**
   * Uses the block Title as the heading when the heading Title is empty.
   *
   * Blocks placed before 1.1.1 often have the title only in the block's
   * own Title field (Layout Builder fills it with the block name) and an
   * empty heading Title, so no heading was shown. Now an empty heading
   * uses the block Title unless "No heading" is checked or the core title
   * is displayed separately. Read at render time: no update hook needed.
   *
   * @param array<string, mixed> $heading
   *   Normalized heading settings.
   *
   * @return array<string, mixed>
   *   The settings; from_label is TRUE when the block Title is used.
   */
  protected function withLabelFallback(array $heading): array {
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($heading + ['heading_none' => !empty($this->configuration['heading_none'])], (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $resolved['heading'] = mb_substr($resolved['text'], 0, 255);
    return $resolved;
  }

}
