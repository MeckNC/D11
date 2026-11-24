<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Exchange;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Palette;
use Drupal\meck_colors\SemanticRoles;
use Drupal\meck_colors\TokenBuilder;

/**
 * JSON export and import of color groups, colors, shades and settings.
 */
class ColorsExchange extends JsonExchangeBase {

  /**
   * Allowed shade sources.
   */
  const SHADE_SOURCES = ['figma', 'generated', 'edited', 'none'];

  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    ConfigFactoryInterface $config_factory,
    ModuleExtensionList $module_list,
    TimeInterface $time,
    protected Palette $palette,
  ) {
    parent::__construct($entity_type_manager, $config_factory, $module_list, $time);
  }

  /**
   * {@inheritdoc}
   */
  public function module(): string {
    return 'meck_colors';
  }

  /**
   * {@inheritdoc}
   */
  public function schemaId(): string {
    return 'meck_colors.export';
  }

  /**
   * {@inheritdoc}
   */
  public function title(): string {
    return 'MeckNC Colors';
  }

  /**
   * {@inheritdoc}
   */
  public function filePrefix(): string {
    return 'meck-colors';
  }

  /**
   * {@inheritdoc}
   */
  public function overviewRoute(): string {
    return 'meck_colors.overview';
  }

  /**
   * {@inheritdoc}
   */
  public function sections(): array {
    return [
      'groups' => [
        'entity_type' => 'meck_color_group',
        'label' => $this->t('Color groups'),
        'id_pattern' => '/^[a-z0-9_]+$/',
        'fields' => [
          'description' => 'string',
          'weight' => 'int',
          'sites' => 'string_list',
          'shades' => 'bool',
          'hidden' => 'bool',
          'semantic' => 'string_map',
        ],
      ],
      'colors' => [
        'entity_type' => 'meck_color',
        'label' => $this->t('Colors'),
        'id_pattern' => '/^[a-z0-9_]+__[a-z0-9_]+$/',
        'fields' => [
          'group' => 'string',
          'color_key' => 'string',
          'hex' => 'string',
          'weight' => 'int',
          'hidden' => 'bool',
          'shades' => [
            'fields' => [
              'dark' => 'string_list',
              'light' => 'string_list',
            ],
          ],
          'shade_source' => 'string',
          'note' => 'string',
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function settingsName(): string {
    return 'meck_colors.settings';
  }

  /**
   * {@inheritdoc}
   */
  public function settingsFields(): array {
    return [
      'default_group' => 'string',
      'semantic_overrides' => 'string_map',
    ];
  }

  /**
   * {@inheritdoc}
   */
  protected function canonicalItem(string $section, array $item): array {
    if ($section === 'colors') {
      if (isset($item['hex'])) {
        $item['hex'] = ColorMath::normalizeHex($item['hex']) ?? $item['hex'];
      }
      if (isset($item['shades'])) {
        foreach (['dark', 'light'] as $dir) {
          $item['shades'][$dir] = array_map(static fn($v) => ColorMath::normalizeHex($v) ?? $v, $item['shades'][$dir]);
        }
      }
    }
    return $item;
  }

  /**
   * {@inheritdoc}
   */
  protected function domainErrors(array $data, array $merged): array {
    $errors = [];
    foreach ($data['colors'] as $i => $color) {
      $where = 'colors[' . $i . '] "' . $color['id'] . '"';
      $m = $merged['colors'][$color['id']];
      if (!preg_match('/^[a-z0-9_]+$/', $m['color_key']) || $m['group'] . '__' . $m['color_key'] !== $color['id']) {
        $errors[] = (string) $this->t('@where: the id must be "group__color_key" (here "@g__@k").', [
          '@where' => $where,
          '@g' => $m['group'],
          '@k' => $m['color_key'],
        ]);
      }
      if (!isset($merged['groups'][$m['group']])) {
        $errors[] = (string) $this->t('@where: group "@g" is not in the file or on this site.', [
          '@where' => $where,
          '@g' => $m['group'],
        ]);
      }
      if (isset($color['hex']) && !preg_match('/^#[0-9A-F]{6}$/', $color['hex'])) {
        $errors[] = (string) $this->t('@where: "hex" must be a 6-digit hex color such as #337687, not @v.', [
          '@where' => $where,
          '@v' => $this->show($color['hex']),
        ]);
      }
      foreach (['dark', 'light'] as $dir) {
        $list = $color['shades'][$dir] ?? [];
        if ($list && count($list) !== 6) {
          $errors[] = (string) $this->t('@where: shades "@dir" must list 6 colors or none.', [
            '@where' => $where,
            '@dir' => $dir,
          ]);
        }
        foreach ($list as $n => $hex) {
          if (!preg_match('/^#[0-9A-F]{6}$/', $hex)) {
            $errors[] = (string) $this->t('@where: shade @dir-@n must be a hex color, not @v.', [
              '@where' => $where,
              '@dir' => $dir,
              '@n' => $n + 1,
              '@v' => $this->show($hex),
            ]);
          }
        }
      }
      $group = $merged['groups'][$m['group']] ?? NULL;
      if ($group && !$group['shades'] && ($m['shades']['dark'] || $m['shades']['light'])) {
        $errors[] = (string) $this->t('@where: group "@g" has no shades, so "shades" must be empty.', [
          '@where' => $where,
          '@g' => $m['group'],
        ]);
      }
      if (isset($color['shade_source']) && !in_array($color['shade_source'], static::SHADE_SOURCES, TRUE)) {
        $errors[] = (string) $this->t('@where: "shade_source" must be one of @list.', [
          '@where' => $where,
          '@list' => implode(', ', static::SHADE_SOURCES),
        ]);
      }
    }
    foreach ($data['groups'] as $i => $group) {
      foreach ($merged['groups'][$group['id']]['sites'] as $site) {
        if ($site !== '*' && !preg_match('/^[A-Za-z0-9._-]+$/', $site)) {
          $errors[] = (string) $this->t('groups[@i] "@id": site "@s" is not a site folder name or "*".', [
            '@i' => $i,
            '@id' => $group['id'],
            '@s' => $site,
          ]);
        }
      }
    }
    if ($errors) {
      return $errors;
    }
    // Semantic maps and overrides resolve against the colors after import.
    $groups = [];
    foreach ($merged['groups'] as $id => $g) {
      $groups[] = [
        'id' => $id,
        'label' => $g['label'],
        'weight' => $g['weight'],
        'shades' => $g['shades'],
        'hidden' => $g['hidden'],
        'semantic' => $g['semantic'],
      ];
    }
    $colors = [];
    foreach ($merged['colors'] as $c) {
      $colors[] = [
        'group' => $c['group'],
        'key' => $c['color_key'],
        'label' => $c['label'],
        'hex' => $c['hex'],
        'weight' => $c['weight'],
        'hidden' => $c['hidden'],
        'dark' => $c['shades']['dark'],
        'light' => $c['shades']['light'],
      ];
    }
    $builder = new TokenBuilder($groups, $colors);
    foreach ($data['groups'] as $group) {
      foreach ($builder->semanticErrors($group['id']) as $role => $msg) {
        $errors[] = (string) $this->t('groups "@id": semantic "@role": @msg', [
          '@id' => $group['id'],
          '@role' => $role,
          '@msg' => $msg,
        ]);
      }
    }
    $settings = $merged['settings'];
    if ($settings['default_group'] !== '' && !isset($merged['groups'][$settings['default_group']])) {
      $errors[] = (string) $this->t('settings: "default_group" "@g" is not a group in the file or on this site.', [
        '@g' => $settings['default_group'],
      ]);
    }
    elseif (isset($data['settings']['semantic_overrides'])) {
      foreach (array_keys($settings['semantic_overrides']) as $role) {
        if (!isset(SemanticRoles::ROLES[$role])) {
          $errors[] = (string) $this->t('settings: unknown semantic role "@role".', ['@role' => $role]);
        }
      }
      $default = $settings['default_group'] !== '' ? $settings['default_group'] : array_key_first($merged['groups']);
      if (!$errors && $default) {
        foreach ($builder->semanticErrors($default, $settings['semantic_overrides']) as $role => $msg) {
          if (isset($settings['semantic_overrides'][$role])) {
            $errors[] = (string) $this->t('settings: override "@role": @msg', ['@role' => $role, '@msg' => $msg]);
          }
        }
      }
    }
    return $errors;
  }

  /**
   * {@inheritdoc}
   */
  protected function afterApply(): void {
    // The config subscriber already rebuilds the tokens on each save; this
    // also clears the per-request builder.
    $this->palette->invalidate();
  }

}
