<?php

declare(strict_types=1);

namespace Drupal\meck_colors;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\meck_colors\Entity\MeckColorGroup;
use Drupal\meck_colors\Entity\MeckColorGroupInterface;
use Drupal\meck_colors\Entity\MeckColorInterface;

/**
 * The meck_colors.palette service: colors, tokens and picker options.
 *
 * Components read their color choices from here, never from a pasted list:
 * @code
 * $palette = \Drupal::service('meck_colors.palette');
 * $palette->options();                         // Select options.
 * $palette->hex('county_2027/teal:light-3');   // "#709FAB"
 * $palette->cssVar('county_2027/teal');        // "var(--meck-county-2027-teal)"
 * $palette->semanticVar('button-bg');          // "var(--meck-color-button-bg)"
 * @endcode
 *
 * A picker value ("ref") is "{group}/{color}" or "{group}/{color}:{shade}",
 * where shade is dark-1..6 or light-1..6.
 */
class Palette {

  /**
   * Cache tag for the generated CSS; also on every page that attaches it.
   */
  public const CACHE_TAG = 'meck_colors_tokens';

  /**
   * Folder for the generated stylesheet.
   */
  public const DIRECTORY = 'public://meck-colors';

  /**
   * Cache tags that change the tokens.
   */
  public const TAGS = [
    self::CACHE_TAG,
    'config:meck_color_list',
    'config:meck_color_group_list',
    'config:meck_gradient_list',
    'config:meck_colors.settings',
  ];

  /**
   * County 2020 colors added in 1.0.2 (current meck theme colors).
   *
   * The components save these today as theme classes, and the 2020 brand
   * guide does not list them.
   */
  public const THEME_COLORS = [
    'poppy_red_adjusted',
    'logo_blue',
    'black',
    'white',
    'faded_purple',
    'overlay_gray',
  ];

  /**
   * Per-request builder.
   */
  protected ?TokenBuilder $builder = NULL;

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected ConfigFactoryInterface $configFactory,
    protected FileSystemInterface $fileSystem,
    protected CacheBackendInterface $cache,
    protected CacheTagsInvalidatorInterface $cacheTagsInvalidator,
    protected string $sitePath,
  ) {}

  /**
   * Groups in order.
   *
   * @return \Drupal\meck_colors\Entity\MeckColorGroupInterface[]
   */
  public function groups(bool $include_hidden = FALSE): array {
    $groups = $this->entityTypeManager->getStorage('meck_color_group')->loadMultiple();
    uasort($groups, [MeckColorGroup::class, 'sort']);
    return array_filter($groups, static fn(MeckColorGroupInterface $g) => $include_hidden || !$g->isHidden());
  }

  /**
   * One group's colors in order, keyed by color key.
   *
   * @return \Drupal\meck_colors\Entity\MeckColorInterface[]
   */
  public function colors(string $group, bool $include_hidden = FALSE): array {
    $ids = $this->entityTypeManager->getStorage('meck_color')->getQuery()->accessCheck(FALSE)->condition('group', $group)->execute();
    $colors = $this->entityTypeManager->getStorage('meck_color')->loadMultiple($ids);
    uasort($colors, static fn($a, $b) => [$a->getWeight(), $a->label()] <=> [$b->getWeight(), $b->label()]);
    $out = [];
    foreach ($colors as $c) {
      if ($include_hidden || !$c->isHidden()) {
        $out[$c->getColorKey()] = $c;
      }
    }
    return $out;
  }

  /**
   * The token builder for the current config.
   */
  public function builder(): TokenBuilder {
    if (!$this->builder) {
      $groups = array_map(static fn($g) => $g->toBuilderArray(), $this->entityTypeManager->getStorage('meck_color_group')->loadMultiple());
      $colors = array_map(static fn($c) => $c->toBuilderArray(), $this->entityTypeManager->getStorage('meck_color')->loadMultiple());
      $this->builder = new TokenBuilder(array_values($groups), array_values($colors));
    }
    return $this->builder;
  }

  /**
   * Forgets the per-request builder (after a save).
   */
  public function reset(): void {
    $this->builder = NULL;
  }

  /**
   * This site's directory name, such as "default" for sites/default.
   */
  public function siteName(): string {
    return basename($this->sitePath);
  }

  /**
   * The site default group id.
   *
   * Order: the group chosen in settings; else the first visible group whose
   * sites list names this site; else the first group for all sites ("*");
   * else the first group.
   */
  public function defaultGroupId(): ?string {
    $groups = $this->groups(TRUE);
    $chosen = (string) $this->configFactory->get('meck_colors.settings')->get('default_group');
    if ($chosen !== '' && isset($groups[$chosen])) {
      return $chosen;
    }
    $site = $this->siteName();
    foreach ($groups as $id => $g) {
      if (!$g->isHidden() && in_array($site, $g->getSites(), TRUE)) {
        return $id;
      }
    }
    foreach ($groups as $id => $g) {
      if (!$g->isHidden() && in_array('*', $g->getSites(), TRUE)) {
        return $id;
      }
    }
    return array_key_first($groups);
  }

  /**
   * Per-site semantic overrides: role => ref.
   */
  public function siteOverrides(): array {
    return array_filter((array) ($this->configFactory->get('meck_colors.settings')->get('semantic_overrides') ?? []), static fn($v) => is_string($v) && $v !== '');
  }

  /**
   * Resolves a ref: group, key, variant, label, hex, token, css, hidden.
   *
   * @return array|null
   *   NULL when the ref does not exist.
   */
  public function resolve(string $ref): ?array {
    try {
      $p = TokenBuilder::parseRef($ref);
      if ($p['type'] !== 'color') {
        return NULL;
      }
      $r = $this->builder()->resolve($ref);
    }
    catch (\InvalidArgumentException) {
      return NULL;
    }
    $c = $this->builder()->colors($p['group'])[$p['key']];
    return $r + [
      'ref' => $ref,
      'group' => $p['group'],
      'key' => $p['key'],
      'variant' => $p['variant'],
      'label' => $c['label'] . ($p['variant'] ? ' ' . $this->variantLabel($p['variant']) : ''),
      'hidden' => !empty($c['hidden']),
    ];
  }

  /**
   * The hex of a ref, or NULL.
   */
  public function hex(string $ref): ?string {
    return $this->resolve($ref)['hex'] ?? NULL;
  }

  /**
   * "var(--meck-county-2027-teal)" for a ref, or NULL.
   */
  public function cssVar(string $ref): ?string {
    return $this->resolve($ref)['css'] ?? NULL;
  }

  /**
   * "var(--meck-color-primary)" for a semantic role.
   */
  public function semanticVar(string $role): string {
    if (!isset(SemanticRoles::ROLES[$role])) {
      throw new \InvalidArgumentException(sprintf('Unknown role "%s".', $role));
    }
    return 'var(' . SemanticRoles::token($role) . ')';
  }

  /**
   * The resolved semantic map for a group (default: the site map).
   */
  public function semanticMap(?string $group = NULL): array {
    if ($group === NULL) {
      $default = $this->defaultGroupId();
      return $default ? $this->builder()->semanticMap($default, $this->siteOverrides()) : [];
    }
    return $this->builder()->semanticMap($group);
  }

  /**
   * Select options: [group label => [ref => "Name (#HEX)"]].
   *
   * @param bool $with_shades
   *   Add shades for groups that offer them.
   * @param array|null $groups
   *   Limit to these group ids.
   */
  public function options(bool $with_shades = FALSE, ?array $groups = NULL): array {
    $out = [];
    foreach ($this->groups() as $gid => $g) {
      if ($groups !== NULL && !in_array($gid, $groups, TRUE)) {
        continue;
      }
      foreach ($this->colors($gid) as $key => $c) {
        $out[(string) $g->label()][$gid . '/' . $key] = $c->label() . ' (' . $c->getHex() . ')';
        if ($with_shades && $g->hasShades()) {
          foreach (TokenBuilder::variants() as $v) {
            $out[(string) $g->label()][$gid . '/' . $key . ':' . $v] = $c->label() . ' ' . $this->variantLabel($v) . ' (' . $this->builder()->hex($gid, $key, $v) . ')';
          }
        }
      }
    }
    return $out;
  }

  /**
   * "dark-3" -> "darker 3".
   */
  public function variantLabel(string $variant): string {
    return str_replace(['dark-', 'light-'], ['darker ', 'lighter '], $variant);
  }

  /**
   * The generated CSS (cached until a color, group or setting changes).
   *
   * @return array
   *   ['css' => string, 'hash' => string].
   */
  public function css(): array {
    if ($cached = $this->cache->get('meck_colors:css')) {
      return $cached->data;
    }
    $css = $this->builder()->css($this->defaultGroupId(), $this->siteOverrides());
    // 1.1.4: gradient tokens (see \Drupal\meck_colors\Gradients).
    $css .= Gradients::buildCss((new Gradients($this->entityTypeManager))->rows());
    $data = ['css' => $css, 'hash' => substr(hash('sha256', $css), 0, 12)];
    $this->cache->set('meck_colors:css', $data, CacheBackendInterface::CACHE_PERMANENT, self::TAGS);
    return $data;
  }

  /**
   * The generated stylesheet URI, written if missing; NULL if not writable.
   */
  public function cssUri(): ?string {
    $data = $this->css();
    $uri = self::DIRECTORY . '/meck-colors-' . $data['hash'] . '.css';
    if (file_exists($uri)) {
      return $uri;
    }
    try {
      $dir = self::DIRECTORY;
      if (!$this->fileSystem->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
        return NULL;
      }
      $replace = FileExists::Replace;
      $this->fileSystem->saveData($data['css'], $uri, $replace);
      $this->pruneOldFiles($uri);
      return $uri;
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  /**
   * Keeps the 3 newest generated files in our own folder.
   */
  protected function pruneOldFiles(string $current): void {
    $files = glob($this->fileSystem->realpath(self::DIRECTORY) . '/meck-colors-*.css') ?: [];
    usort($files, static fn($a, $b) => filemtime($b) <=> filemtime($a));
    foreach (array_slice($files, 3) as $file) {
      if (basename($file) !== basename($current)) {
        @unlink($file);
      }
    }
  }

  /**
   * Called when colors, groups or settings change.
   */
  public function invalidate(): void {
    $this->reset();
    $this->cacheTagsInvalidator->invalidateTags([self::CACHE_TAG, 'library_info']);
  }

  /**
   * The "Aa" result for a hex (see ColorMath::bestText()).
   */
  public function aa(string $hex): array {
    return ColorMath::bestText($hex);
  }

  /**
   * Loads a color by group and key.
   */
  public function color(string $group, string $key): ?MeckColorInterface {
    $c = $this->entityTypeManager->getStorage('meck_color')->load($group . '__' . $key);
    return $c instanceof MeckColorInterface ? $c : NULL;
  }

}
