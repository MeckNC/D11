<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Exchange;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\meck_typography\Accessibility;
use Drupal\meck_typography\GoogleFonts;
use Drupal\meck_typography\Typography;

/**
 * JSON export and import of font families, type styles and settings.
 */
class TypographyExchange extends JsonExchangeBase {

  /**
   * Fields that are shown as text only (not written into CSS).
   */
  const TEXT_ONLY = ['id', 'label', 'note'];

  /**
   * Characters refused in values that end up in the tokens stylesheet.
   */
  const CSS_UNSAFE = '/[{}<>;\\\\\r\n]|\/\*|\*\//';

  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    ConfigFactoryInterface $config_factory,
    ModuleExtensionList $module_list,
    TimeInterface $time,
    protected Typography $typography,
  ) {
    parent::__construct($entity_type_manager, $config_factory, $module_list, $time);
  }

  /**
   * {@inheritdoc}
   */
  public function module(): string {
    return 'meck_typography';
  }

  /**
   * {@inheritdoc}
   */
  public function schemaId(): string {
    return 'meck_typography.export';
  }

  /**
   * {@inheritdoc}
   */
  public function title(): string {
    return 'MeckNC Typography';
  }

  /**
   * {@inheritdoc}
   */
  public function filePrefix(): string {
    return 'meck-typography';
  }

  /**
   * {@inheritdoc}
   */
  public function overviewRoute(): string {
    return 'meck_typography.overview';
  }

  /**
   * {@inheritdoc}
   */
  public function sections(): array {
    return [
      'fonts' => [
        'entity_type' => 'meck_font',
        'label' => $this->t('Font families'),
        'id_pattern' => '/^[a-z0-9_]+$/',
        'fields' => [
          'family' => 'string',
          'stack' => 'string',
          'source' => 'string',
          'google_family' => 'string',
          'font_weights' => 'int_list',
          'font_styles' => 'string_list',
          'weight' => 'int',
          'hidden' => 'bool',
          'note' => 'string',
        ],
      ],
      'styles' => [
        'entity_type' => 'meck_type_style',
        'label' => $this->t('Type styles'),
        'id_pattern' => '/^[a-z0-9_]+$/',
        'fields' => [
          'element' => 'string',
          'font' => 'string',
          'font_weight' => 'int',
          'font_style' => 'string',
          'text_transform' => 'string',
          'text_decoration' => 'string',
          'letter_spacing' => 'string',
          'size_desktop' => 'string',
          'size_mobile' => 'string',
          'line_height_desktop' => 'string',
          'line_height_mobile' => 'string',
          'color' => 'string',
          'color_token' => 'string',
          'spacing_before' => 'string',
          'spacing_after' => 'string',
          'max_width' => 'string',
          'list_indent' => 'string',
          'list_marker' => 'string',
          'border' => 'string',
          'padding' => 'string',
          'focus_outline' => 'string',
          'background' => 'string',
          'text_align' => 'string',
          'weight' => 'int',
          'hidden' => 'bool',
          'note' => 'string',
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function settingsName(): string {
    return 'meck_typography.settings';
  }

  /**
   * {@inheritdoc}
   */
  public function settingsFields(): array {
    return [
      'attach_tokens' => 'bool',
      'load_fonts' => 'bool',
      'semantic_overrides' => 'string_map',
    ];
  }

  /**
   * {@inheritdoc}
   */
  protected function domainErrors(array $data, array $merged): array {
    $errors = [];
    foreach (['fonts', 'styles'] as $section) {
      foreach ($data[$section] as $i => $item) {
        $where = $section . '[' . $i . '] "' . $item['id'] . '"';
        foreach ($item as $field => $value) {
          if (is_string($value) && !in_array($field, static::TEXT_ONLY, TRUE) && preg_match(static::CSS_UNSAFE, $value)) {
            $errors[] = (string) $this->t('@where: "@f" has a character that is not allowed in CSS values ({ } < > ; \\ or a line break).', [
              '@where' => $where,
              '@f' => $field,
            ]);
          }
        }
      }
    }
    foreach ($data['fonts'] as $i => $font) {
      $where = 'fonts[' . $i . '] "' . $font['id'] . '"';
      $mf = $merged['fonts'][$font['id']];
      if (GoogleFonts::isGoogle($mf) && !GoogleFonts::isValidFamily(GoogleFonts::familyName($mf))) {
        $errors[] = (string) $this->t('@where: the Google Fonts family name may use only letters, digits and single spaces.', [
          '@where' => $where,
        ]);
      }
      foreach ($merged['fonts'][$font['id']]['font_weights'] as $w) {
        if ($w < 1 || $w > 1000) {
          $errors[] = (string) $this->t('@where: font weight @w must be between 1 and 1000.', [
            '@where' => $where,
            '@w' => $w,
          ]);
        }
      }
    }
    foreach ($data['styles'] as $i => $style) {
      $where = 'styles[' . $i . '] "' . $style['id'] . '"';
      $m = $merged['styles'][$style['id']];
      if ($m['font'] !== '' && !isset($merged['fonts'][$m['font']])) {
        $errors[] = (string) $this->t('@where: font "@f" is not in the file or on this site.', [
          '@where' => $where,
          '@f' => $m['font'],
        ]);
      }
      if ($m['element'] !== '' && !preg_match('/^[a-z0-9_]+$/', $m['element'])) {
        $errors[] = (string) $this->t('@where: "element" must be a machine name.', ['@where' => $where]);
      }
      if ($m['font_weight'] < 1 || $m['font_weight'] > 1000) {
        $errors[] = (string) $this->t('@where: "font_weight" must be between 1 and 1000.', ['@where' => $where]);
      }
      foreach (['size_desktop', 'size_mobile'] as $key) {
        if (isset($style[$key]) && $style[$key] !== '' && !Accessibility::isRem($style[$key])) {
          $errors[] = (string) $this->t('@where: "@f" must be a rem value such as 1.125rem.', [
            '@where' => $where,
            '@f' => $key,
          ]);
        }
      }
      if (isset($style['color']) && $style['color'] !== '' && !Accessibility::normalizeHex($style['color'])) {
        $errors[] = (string) $this->t('@where: "color" must be empty or a hex color such as #211746.', [
          '@where' => $where,
        ]);
      }
    }
    foreach ($data['settings']['semantic_overrides'] ?? [] as $token => $value) {
      if (!preg_match('/^--[a-z0-9-]+$/', (string) $token)) {
        $errors[] = (string) $this->t('settings: override "@t" must be a custom property name such as --meck-type-body-size.', [
          '@t' => $token,
        ]);
      }
      if (preg_match(static::CSS_UNSAFE, $value)) {
        $errors[] = (string) $this->t('settings: override "@t" has a character that is not allowed in CSS values.', [
          '@t' => $token,
        ]);
      }
    }
    return $errors;
  }

  /**
   * {@inheritdoc}
   */
  protected function afterApply(): void {
    $this->typography->invalidate();
  }

}
