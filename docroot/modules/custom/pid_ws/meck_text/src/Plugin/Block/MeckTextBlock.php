<?php

declare(strict_types=1);

namespace Drupal\meck_text\Plugin\Block;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\FormattedText;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_text\DatumText;
use Drupal\meck_text\TableRegions;
use Drupal\meck_text\TextData;
use Drupal\meck_typography\Typography;

/**
 * Meck Text: formatted text with optional palette colors.
 *
 * Fills its column unless a narrower width is chosen; no padding settings.
 * New blocks start in the Full HTML format.
 */
#[Block(
  id: 'meck_text',
  admin_label: new TranslatableMarkup('Meck Text'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class MeckTextBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['label_display' => '0', 'data' => TextData::defaults()] + parent::defaultConfiguration();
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
   * The text format a new block starts in (the existing Full HTML format).
   */
  public const DEFAULT_FORMAT = 'full_html';

  /**
   * The normalized saved settings.
   */
  protected function data(): array {
    return TextData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * The hex of a palette ref, or NULL.
   */
  protected static function hex(string $ref): ?string {
    if ($ref === '' || !ComponentColors::available()) {
      return NULL;
    }
    $hex = ComponentColors::hex($ref);
    return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $copied = $complete->get(['meck_text', 'copied']);
    if (is_array($copied)) {
      $d['text'] = $copied;
    }
    $form['#attached']['library'][] = 'meck_text/builder';
    $form['#prefix'] = '<div id="meck-text-form" class="meck-text-form">';
    $form['#suffix'] = '</div>';
    HowtoVideo::addToForm($form, 'meck_text', $this->t('Meck Text'));

    $this->importForm($form, $complete);

    // 1.2.0 (Mike, Dec. 9, 2026): width and placement in the column, above
    // the editor. The text itself always stays left aligned.
    $form['layout'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-text-form__layout']],
    ];
    $form['layout']['width'] = [
      '#type' => 'select',
      '#title' => $this->t('Width in the column'),
      // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
      '#options' => array_map(fn(string $label) => $this->t($label), TextData::WIDTHS),
      // 1.3.0: a new block (no text yet) starts at 100%, on news at 75%.
      '#default_value' => trim((string) $d['text']['value']) === '' && static::onNews($complete) ? TextData::NEWS_WIDTH : $d['width'],
      '#description' => $this->t('How much of the section column the text block fills. Reading width keeps lines at a readable length (about 75 characters), for pages with very long text. On phones the block always fills the column.'),
    ];
    $form['layout']['align'] = [
      '#type' => 'radios',
      '#title' => $this->t('Place the block'),
      // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
      '#options' => array_map(fn(string $label) => $this->t($label), TextData::ALIGNS),
      '#default_value' => $d['align'],
      '#description' => $this->t('Where a narrower block sits in its column. The text inside stays left aligned.'),
      '#states' => ['invisible' => [':input[name$="[layout][width]"]' => ['value' => '100']]],
    ];

    $form['text'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Text'),
      '#default_value' => $d['text']['value'],
      '#format' => FormattedText::formFormat($d['text']['format']) ?? FormattedText::preferredFormat(static::DEFAULT_FORMAT) ?? FormattedText::firstAllowed(),
      '#rows' => 12,
      '#description' => $this->t('Headings, paragraphs, lists, links, quotes and tables use the site typography. Start with an H2 unless this text is under another H2. To show a line under an H2, choose an "H2 bar" color in the Styles menu. Give each table a caption and header cells. The section decides the space around the text.'),
    ];

    $picker = ComponentColors::available() ? ['#type' => 'meck_color_picker', '#shades' => FALSE] : ['#type' => 'textfield', '#size' => 30];
    $form['colors'] = [
      '#type' => 'details',
      '#title' => $this->t('Colors (optional)'),
      '#open' => $d['use_palette_colors'] || $d['bg_color'] !== '' || $d['text_color'] !== '',
    ];
    $form['colors']['use_palette_colors'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use Meck palette colors'),
      '#default_value' => $d['use_palette_colors'],
    ];
    $form['colors']['bg_color'] = $picker + [
      '#title' => $this->t('Background color'),
      '#default_value' => $d['bg_color'],
      '#empty_option' => $this->t('None (no background)'),
      '#description' => $this->t('MeckNC Colors only. With a background, the text gets a little space around it so it does not touch the edge.'),
    ];
    $form['colors']['text_color'] = $picker + [
      '#title' => $this->t('Text color'),
      '#default_value' => $d['text_color'],
      '#empty_option' => $this->t('Automatic (white or County black on a background)'),
      '#description' => $this->t('Leave on Automatic unless you need a color. A text color that is not readable (4.5:1) on the background, or on a white page when there is no background, is refused.'),
    ];
    if (!ComponentColors::available()) {
      unset($form['colors']['bg_color']['#empty_option'], $form['colors']['text_color']['#empty_option']);
    }
    return $form;
  }

  /**
   * The Layout Builder section storage of the form, or NULL.
   */
  protected static function sectionStorage(FormStateInterface $complete): ?SectionStorageInterface {
    // Not every form state has a form object (a form built on its own).
    $object = $complete->getBuildInfo()['callback_object'] ?? NULL;
    if (is_object($object) && method_exists($object, 'getSectionStorage')) {
      try {
        $storage = $object->getSectionStorage();
        return $storage instanceof SectionStorageInterface ? $storage : NULL;
      }
      catch (\Throwable) {
        return NULL;
      }
    }
    return NULL;
  }

  /**
   * Whether the form edits the layout of a news story (or of all news).
   */
  protected static function onNews(FormStateInterface $complete): bool {
    $contexts = static::sectionStorage($complete)?->getContexts() ?? [];
    $entity = isset($contexts['entity']) && $contexts['entity']->hasContextValue() ? $contexts['entity']->getContextValue() : NULL;
    if ($entity instanceof EntityInterface) {
      return $entity->getEntityTypeId() === 'node' && TextData::isNews($entity->bundle());
    }
    $display = isset($contexts['display']) && $contexts['display']->hasContextValue() ? $contexts['display']->getContextValue() : NULL;
    return $display instanceof EntityViewDisplayInterface && $display->getTargetEntityTypeId() === 'node' && TextData::isNews($display->getTargetBundle());
  }

  /**
   * The "Copy text from a Datum text block" group (preview first).
   */
  protected function importForm(array &$form, FormStateInterface $complete): void {
    if (!\Drupal::config('meck_text.settings')->get('datum_import')) {
      return;
    }
    $storage = static::sectionStorage($complete);
    $candidates = $storage ? DatumText::candidates($storage) : [];
    if ($candidates === []) {
      return;
    }
    $options = [];
    foreach ($candidates as $uuid => $c) {
      $options[$uuid] = $this->t('Section @s, @r: @t', ['@s' => $c['section'], '@r' => str_replace('_', ' ', $c['region']), '@t' => $c['snippet']]);
    }
    $state = $complete->get(['meck_text']) ?? [];
    $selected = isset($state['source'], $candidates[$state['source']]) ? $state['source'] : NULL;
    $ajax = ['callback' => [static::class, 'ajaxRefresh'], 'wrapper' => 'meck-text-form', 'effect' => 'none'];
    $form['import'] = [
      '#type' => 'details',
      '#title' => $this->t('Copy text from a Datum text block on this page'),
      '#open' => TRUE,
      '#weight' => -50,
      '#attributes' => ['class' => ['meck-text-import']],
    ];
    $form['import']['help'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Pick a Datum text block and preview it. If it looks right, copy it into this block, check it, then save. Nothing is changed on the Datum block: remove it yourself when you are ready.'),
    ];
    $form['import']['source'] = [
      '#type' => 'select',
      '#title' => $this->t('Datum text block'),
      '#options' => $options,
      '#empty_option' => $this->t('- Choose a Datum text block -'),
      '#default_value' => $selected,
    ];
    $form['import']['preview'] = [
      '#type' => 'submit',
      '#value' => $this->t('Preview'),
      '#name' => 'meck_text_preview',
      '#limit_validation_errors' => [],
      '#submit' => [[static::class, 'previewSubmit']],
      '#ajax' => $ajax,
    ];
    if ($selected !== NULL) {
      $c = $candidates[$selected];
      $form['import']['preview_output'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-text-import__preview'], 'role' => 'region', 'aria-label' => (string) $this->t('Preview of the Datum text')],
        'label' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => $this->t('Preview (text format: @f). This is how the Datum block shows it now.', ['@f' => $c['format'] ?? $this->t('none')]), '#attributes' => ['class' => ['meck-text-import__label']]],
        'text' => ['#type' => 'container', '#attributes' => ['class' => ['meck-text']], 'body' => FormattedText::build($c['value'], $c['format'], 'the Datum text preview')],
      ];
      $form['import']['copy'] = [
        '#type' => 'submit',
        '#value' => $this->t('Copy into this block'),
        '#name' => 'meck_text_copy',
        '#limit_validation_errors' => [],
        '#submit' => [[static::class, 'copySubmit']],
        '#ajax' => $ajax,
      ];
    }
    if (!empty($state['message'])) {
      $form['import']['status'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $state['message'],
        '#attributes' => ['class' => ['meck-text-import__status'], 'role' => 'status'],
      ];
    }
  }

  /**
   * The block subform parents of a button in the import group.
   */
  protected static function root(FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    return array_slice($parents, 0, -2);
  }

  /**
   * The selected Datum block of the request.
   */
  protected static function picked(array $form, FormStateInterface $form_state): ?string {
    $source = NestedArray::getValue($form, array_merge(static::root($form_state), ['import', 'source']));
    $value = $source ? NestedArray::getValue($form_state->getUserInput(), $source['#parents']) : NULL;
    return is_string($value) && $value !== '' ? $value : NULL;
  }

  /**
   * Preview: remember the pick and rebuild.
   */
  public static function previewSubmit(array &$form, FormStateInterface $form_state): void {
    $form_state->set(['meck_text', 'source'], static::picked($form, $form_state));
    $form_state->set(['meck_text', 'message'], NULL);
    $form_state->setRebuild();
  }

  /**
   * Copy: put the Datum text and format in the editor (not saved yet).
   */
  public static function copySubmit(array &$form, FormStateInterface $form_state): void {
    $uuid = static::picked($form, $form_state) ?? $form_state->get(['meck_text', 'source']);
    $storage = static::sectionStorage($form_state);
    $candidates = $storage ? DatumText::candidates($storage) : [];
    if ($uuid === NULL || !isset($candidates[$uuid])) {
      $form_state->set(['meck_text', 'message'], t('Choose a Datum text block first.'));
      $form_state->setRebuild();
      return;
    }
    $c = $candidates[$uuid];
    $format = FormattedText::preferredFormat($c['format']);
    $message = t('Copied into the Text field below. Check it, then save the block. The Datum block was not changed.');
    if ($format === NULL) {
      $format = FormattedText::firstAllowed();
      $message = t('Copied into the Text field below, in the @f format because you cannot use @o. Check it, then save the block. The Datum block was not changed.', ['@f' => $format ?? '-', '@o' => $c['format'] ?? '-']);
    }
    $form_state->set(['meck_text', 'copied'], ['value' => $c['value'], 'format' => $format]);
    $form_state->set(['meck_text', 'source'], $uuid);
    $form_state->set(['meck_text', 'message'], $message);
    // The rebuilt editor must show the copied text, not the posted text.
    $text = NestedArray::getValue($form, array_merge(static::root($form_state), ['text']));
    if ($text) {
      $input = &$form_state->getUserInput();
      NestedArray::unsetValue($input, $text['#parents']);
    }
    $form_state->setRebuild();
  }

  /**
   * AJAX: the whole block subform.
   */
  public static function ajaxRefresh(array $form, FormStateInterface $form_state): array {
    return NestedArray::getValue($form, static::root($form_state));
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $bg = (string) $form_state->getValue(['colors', 'bg_color']);
    $fg = (string) $form_state->getValue(['colors', 'text_color']);
    foreach (['bg_color' => $bg, 'text_color' => $fg] as $key => $ref) {
      if ($ref !== '' && (TextData::ref($ref) === '' || static::hex($ref) === NULL)) {
        $form_state->setErrorByName('colors][' . $key, $this->t('Pick a MeckNC Colors palette color.'));
        return;
      }
    }
    $bg_hex = $bg === '' ? NULL : static::hex($bg);
    $fg_hex = $fg === '' ? NULL : static::hex($fg);
    if (TextData::textFor($bg_hex, $fg_hex) === FALSE) {
      $ratio = number_format(TextData::ratio($fg_hex ?? TextData::autoTextBest($bg_hex ?? TextData::WHITE), $bg_hex ?? TextData::WHITE), 1);
      $form_state->setErrorByName($fg !== '' ? 'colors][text_color' : 'colors][bg_color', $fg !== ''
        ? $this->t('@t text on @b is @r:1. Text needs 4.5:1: pick another text color, or Automatic.', ['@t' => ComponentColors::label($fg), '@b' => $bg !== '' ? ComponentColors::label($bg) : $this->t('a white page'), '@r' => $ratio])
        : $this->t('Neither white nor County black text is readable (4.5:1) on @b. Pick a darker or lighter background.', ['@b' => ComponentColors::label($bg)]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $text = (array) $form_state->getValue('text');
    $this->configuration['data'] = TextData::normalize([
      'text' => ['value' => (string) ($text['value'] ?? ''), 'format' => $text['format'] ?? NULL],
      'use_palette_colors' => (bool) $form_state->getValue(['colors', 'use_palette_colors']),
      'bg_color' => (string) $form_state->getValue(['colors', 'bg_color']),
      'text_color' => (string) $form_state->getValue(['colors', 'text_color']),
      'width' => (string) $form_state->getValue(['layout', 'width']),
      'align' => (string) $form_state->getValue(['layout', 'align']),
    ]);
  }

  /**
   * Enables typography color tokens that meet contrast on the block surfaces.
   */
  private static function typographyColors(CacheableMetadata $cache): array {
    if (!\Drupal::hasService('meck_typography.typography')) {
      return [];
    }
    $cache->addCacheTags(Typography::TAGS);
    $typography = \Drupal::service('meck_typography.typography');
    $tokens = $typography->builder()->semanticMap($typography->siteOverrides());
    $styles = [];
    $surfaces = ['#ffffff', '#f5f5f6', '#c0cfe9'];
    foreach (['paragraph', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'caption', 'link', 'link-visited', 'link-hover', 'link-focus', 'table-cell', 'table-header'] as $id) {
      $token = "--meck-type-$id-color";
      $hex = $tokens[$token] ?? '';
      if (!preg_match('/^#[0-9a-f]{6}$/iD', $hex)) {
        continue;
      }
      // Text pasted into a column header can include paragraphs and links.
      $minimum = $id === 'link-focus' ? 3.0 : TextData::MIN_RATIO;
      $backgrounds = str_starts_with($id, 'link') && $id !== 'link-focus'
        ? array_slice($surfaces, 0, 2)
        : $surfaces;
      foreach ($backgrounds as $background) {
        if (TextData::ratio($hex, $background) < $minimum) {
          continue 2;
        }
      }
      $styles[] = "--meck-text-type-$id: var($token)";
    }
    return $styles;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $d = $this->data();
    $cache = new CacheableMetadata();
    if (class_exists(Palette::class)) {
      $cache->addCacheTags(Palette::TAGS);
    }
    if (trim(FormattedText::toPlainText($d['text']['value'])) === '' && !preg_match('/<(iframe|img|drupal-media|table|script)\b/i', $d['text']['value'])) {
      $build = [];
      $cache->applyTo($build);
      return $build;
    }
    $text = FormattedText::build($d['text']['value'], $d['text']['format'], 'the Meck Text block');
    return static::wrap($d, $text, $cache);
  }

  /**
   * The styled text box around text that is ready to show.
   *
   * @param array $d
   *   Normalized settings (TextData::normalize()).
   * @param array $text
   *   The text as a render array.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Cacheability of the result.
   */
  public static function wrap(array $d, array $text, CacheableMetadata $cache): array {
    $classes = ['meck-text'];
    // 1.2.0: a narrower block, placed left, in the middle or right.
    // 1.2.1: "reading" (75ch) is one of them.
    if ($d['width'] !== '100') {
      $classes[] = 'meck-text--w-' . $d['width'];
      $classes[] = 'meck-text--place-' . $d['align'];
    }
    if ($d['use_palette_colors']) {
      $classes[] = 'meck-text--palette';
    }
    $style = [];
    $bg_hex = static::hex($d['bg_color']);
    $fg_hex = static::hex($d['text_color']);
    $text_hex = TextData::textFor($bg_hex, $fg_hex);
    if ($text_hex !== FALSE) {
      if ($bg_hex !== NULL) {
        $classes[] = 'meck-text--has-bg';
        $style[] = '--meck-text-bg: ' . (ComponentColors::cssValue($d['bg_color']) ?? $bg_hex);
      }
      if ($text_hex !== NULL) {
        $classes[] = 'meck-text--has-color';
        $style[] = '--meck-text-color: ' . ($fg_hex !== NULL ? (ComponentColors::cssValue($d['text_color']) ?? $fg_hex) : $text_hex);
      }
    }
    if (!$d['use_palette_colors'] && !preg_grep('/^meck-text--(has-bg|has-color)$/', $classes)) {
      $style = static::typographyColors($cache);
      if ($style) {
        $classes[] = 'meck-text--typography';
      }
    }
    $build = [
      'content' => [
        '#type' => 'container',
        '#attributes' => ['class' => $classes] + ($style ? ['style' => implode('; ', $style)] : []),
        '#post_render' => [[TableRegions::class, 'postRender']],
        'text' => $text,
      ],
      '#attached' => ['library' => ['meck_text/text']],
    ];
    $cache->applyTo($build);
    return $build;
  }

}
