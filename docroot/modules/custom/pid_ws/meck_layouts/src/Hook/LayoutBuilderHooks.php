<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\layout_builder\Form\ConfigureBlockFormBase;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_layouts\BlockStyle;
use Drupal\meck_layouts\SectionSettings;
use Drupal\meck_layouts\SectionType;
use Drupal\meck_layouts\Spacing;
use Drupal\meck_layouts\SpacingNote;
use Drupal\meck_layouts\SpacingOptions;

/**
 * Spacing custom properties and the block "Padding and background" tab.
 */
final class LayoutBuilderHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly Spacing $spacing,
    private readonly SpacingNote $spacingNote,
    private readonly LayoutPluginManagerInterface $layouts,
  ) {}

  /**
   * Attaches admin styles and prints the spacing custom properties.
   *
   * One small :root rule in the page head, cached with the settings, so a
   * change on www (or a pull from www) changes every page without saving
   * any section again. The stylesheets keep literal fallbacks.
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    $attachments['#cache']['contexts'][] = 'theme';
    $attachments['#cache']['contexts'][] = 'route.name';
    $theme = \Drupal::theme()->getActiveTheme();
    $route = \Drupal::routeMatch()->getRouteName() ?? '';
    if ($theme->getName() === 'gin' || isset($theme->getBaseThemeExtensions()['gin'])
      || str_starts_with($route, 'layout_builder.')) {
      $attachments['#attached']['library'][] = 'meck_layouts/admin';
    }

    $declarations = [];
    foreach ($this->spacing->cssProperties() as $name => $value) {
      // Names come from fixed keys and values are integers plus "px".
      if (preg_match('/^--meck-[a-z-]+$/', $name) && preg_match('/^[0-9]+px$/', $value)) {
        $declarations[] = $name . ':' . $value;
      }
    }
    $attachments['#cache']['tags'][] = 'config:' . Spacing::CONFIG;
    if (!$declarations) {
      return;
    }
    $attachments['#attached']['html_head'][] = [[
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => Markup::create(':root{' . implode(';', $declarations) . '}'),
      '#attributes' => ['data-meck-layouts-spacing' => ''],
    ], 'meck_layouts_spacing',
    ];
  }

  /**
   * Adds "Padding and background" to the block form in a Meck section.
   *
   * Applies to every block (Meck blocks, Views, field blocks and the rest):
   * the values are stored with the block placement, not in the block.
   */
  /**
   * Adds "Section type" so an existing Meck section can change type.
   */
  #[Hook('form_layout_builder_configure_section_alter')]
  public function sectionFormAlter(array &$form, FormStateInterface $form_state): void {
    SectionType::alterForm($form, $form_state);
  }

  #[Hook('form_layout_builder_configure_block_alter')]
  public function blockFormAlter(array &$form, FormStateInterface $form_state): void {
    $object = $form_state->getFormObject();
    if (!$object instanceof ConfigureBlockFormBase) {
      return;
    }
    try {
      $section = $object->getCurrentSection();
    }
    catch (\Throwable) {
      return;
    }
    $definition = $this->layouts->getDefinition($section->getLayoutId(), FALSE);
    if ($definition === NULL || $definition->getProvider() !== 'meck_layouts') {
      return;
    }
    try {
      $saved = $object->getCurrentComponent()->get(BlockStyle::KEY);
    }
    catch (\Throwable) {
      // A block being added is not in the section yet.
      $saved = NULL;
    }
    $s = BlockStyle::normalize($saved);
    $values = $this->spacing->values();

    $form['#attributes']['class'][] = 'meck-lb-block-form';
    $form['#attached']['library'][] = 'meck_layouts/editor';
    $form['actions']['#weight'] = $form['actions']['#weight'] ?? 100;
    $form[BlockStyle::KEY] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#weight' => 90,
      '#attributes' => [
        'class' => ['meck-lb-block-style'],
        'data-meck-lb-tab' => $this->t('Padding and background'),
        'data-meck-lb-tab-content' => $this->t('Content'),
      ],
      'heading' => [
        '#markup' => '<h2 class="meck-lb-block-style__title">' . $this->t('Padding and background') . '</h2>',
      ],
    ];
    $style = &$form[BlockStyle::KEY];
    $style['bg_color'] = (ComponentColors::available() ? [
      '#type' => 'meck_color_picker',
      '#empty_option' => $this->t('None (no background)'),
    ] : ['#type' => 'textfield', '#size' => 30]) + [
      '#title' => $this->t('Background'),
      '#default_value' => $s['bg_color'],
      '#element_validate' => [[self::class, 'validateBackground']],
    ];
    $style['bg_help'] = [
      '#markup' => '<p class="meck-lb-help meck-lb-help--picker">' . $this->t('Meck colors and tints only, from the shared Meck Colors picker. Text turns white or County black automatically.') . '</p>',
    ];
    $style['spacing_outer'] = [
      '#type' => 'radios',
      '#title' => $this->t('Space outside the block (outer)'),
      '#options' => SpacingOptions::listOptions($values, 'block_outer'),
      '#default_value' => $s['spacing_outer'],
      '#description' => $this->t('Sizes read desktop/mobile. Blocks use a smaller scale than sections.'),
      '#attributes' => ['class' => ['meck-lb-option-list']],
    ];
    $style['spacing_inner'] = [
      '#type' => 'radios',
      '#title' => $this->t('Space inside the block (inner)'),
      '#options' => SpacingOptions::listOptions($values, 'block_inner'),
      '#default_value' => $s['spacing_inner'],
      '#attributes' => ['class' => ['meck-lb-option-list']],
    ];
    $style['note'] = $this->spacingNote->build();
    unset($style);
    $form['#submit'][] = [self::class, 'submitBlockStyle'];
  }

  /**
   * Refuses a background neither white nor County black can be read on.
   */
  public static function validateBackground(array &$element, FormStateInterface $form_state): void {
    $ref = (string) $form_state->getValue($element['#parents']);
    if ($ref === '') {
      return;
    }
    $hex = SectionSettings::isRef($ref) ? ComponentColors::hex($ref) : NULL;
    if ($hex === NULL) {
      $form_state->setError($element, t('Pick a Meck color or tint, or None.'));
    }
    elseif (SectionSettings::textOn($hex) === NULL) {
      $form_state->setError($element, t('@c (@hex): neither white nor County black text reaches 4.5:1 on it. Pick a darker or lighter color.', [
        '@c' => ComponentColors::label($ref),
        '@hex' => strtoupper($hex),
      ]));
    }
  }

  /**
   * Stores the values on the placement and saves the unsaved layout.
   *
   * Runs after core's submit, which has put the block in the section (new
   * blocks) and saved the tempstore; the Ajax rebuild that follows uses the
   * same section storage object, so the editor shows the change at once.
   */
  public static function submitBlockStyle(array &$form, FormStateInterface $form_state): void {
    $object = $form_state->getFormObject();
    if (!$object instanceof ConfigureBlockFormBase) {
      return;
    }
    try {
      $component = $object->getCurrentComponent();
    }
    catch (\Throwable) {
      return;
    }
    $values = BlockStyle::normalize($form_state->getValue(BlockStyle::KEY));
    if (BlockStyle::isDefault($values) && $component->get(BlockStyle::KEY) === NULL) {
      return;
    }
    $component->set(BlockStyle::KEY, $values);
    \Drupal::service('layout_builder.tempstore_repository')->set($object->getSectionStorage());
  }

  /**
   * Status report: Layout Builder Plus next to Gin.
   *
   * Layout Builder Plus needs core Navigation; Gin's own toolbar and the
   * Gin Layout Builder theme do not apply to it. Meck Layouts works with
   * either admin theme, but a site should not run both toolbars.
   */
  #[Hook('runtime_requirements')]
  public function runtimeRequirements(): array {
    $handler = \Drupal::moduleHandler();
    $requirements = [];
    if ($handler->moduleExists('gin_toolbar') && $handler->moduleExists('navigation')) {
      // Gin Layout Builder requires Gin Toolbar, so while it is installed
      // Gin Toolbar cannot be turned off. Navigation replaces the toolbar
      // editors see, so this is information, not a warning.
      $required = $handler->moduleExists('gin_lb');
      $requirements['meck_layouts_gin_toolbar'] = [
        'title' => $this->t('Meck Layouts: toolbars'),
        'value' => $this->t('Gin Toolbar and core Navigation are both on'),
        'description' => $required
          ? $this->t('Gin Toolbar stays on because Gin Layout Builder requires it. Core Navigation is the toolbar editors see.')
          : $this->t('Layout Builder Plus uses core Navigation. Turn off Gin Toolbar so editors see one toolbar.'),
        'severity' => $required ? REQUIREMENT_INFO : REQUIREMENT_WARNING,
      ];
    }
    if ($handler->moduleExists('gin_lb')) {
      $requirements['meck_layouts_gin_lb'] = [
        'title' => $this->t('Meck Layouts: Gin Layout Builder'),
        'value' => $this->t('On, not used by Layout Builder Plus'),
        'description' => $this->t('Layout Builder Plus replaces the Layout Builder screen that Gin Layout Builder styles. Meck Layouts brings its own editor styles.'),
        'severity' => REQUIREMENT_INFO,
      ];
    }
    return $requirements;
  }

}
