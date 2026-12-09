<?php

declare(strict_types=1);

namespace Drupal\meck_gradient_hero;

use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Gradient choices for the Gradient Hero (1.1.0).
 *
 * Reads the meck_colors.gradients service (meck_colors 1.1.4 or later) for
 * the select options and the token names. The hero holds no gradient or
 * color values of its own: it only points its custom properties at the
 * meck_colors tokens. A missing or unknown gradient uses the Dark Blue
 * tokens, by name.
 */
final class GradientHeroGradients {

  /**
   * The default gradient id (a meck_colors gradient).
   */
  public const DEFAULT = 'dark_blue';

  /**
   * Hero gradients on the theme palette (teal, orange, navy, blue).
   *
   * Dark Gold, Dark Green and Dark Purple are stored on older heroes; they
   * render and edit as Dark Blue.
   */
  public const THEME = ['dark_blue', 'dark_teal', 'dark_orange'];

  /**
   * The gradient new blocks start with: the site's default (Appearance >
   * Meck page defaults) when it is an approved gradient, else Dark Blue.
   */
  public static function siteDefault(): string {
    $id = class_exists('Drupal\\meck_page_title_color\\SiteDefaults') && \Drupal::moduleHandler()->moduleExists('meck_page_title_color')
      ? \Drupal\meck_page_title_color\SiteDefaults::heroGradient()
      : static::DEFAULT;
    return array_key_exists($id, static::options($id)) ? $id : static::DEFAULT;
  }

  /**
   * The meck_colors gradients service, when there.
   */
  protected static function service(): ?object {
    return \Drupal::hasService('meck_colors.gradients') ? \Drupal::service('meck_colors.gradients') : NULL;
  }

  /**
   * Select options [id => label]; keeps a saved hidden id.
   */
  public static function options(?string $keep = NULL): array {
    $service = static::service();
    $options = [];
    if ($service) {
      foreach (self::THEME as $id) {
        $gradient = $service->get($id);
        if ($gradient && (!$gradient->isHidden() || $id === $keep)) {
          $options[$id] = (string) $gradient->label();
        }
      }
    }
    return $options ?: [static::DEFAULT => (string) new TranslatableMarkup('Dark Blue')];
  }

  /**
   * A known gradient id, else the default.
   */
  public static function id(string $id): string {
    $service = static::service();
    if (in_array($id, self::THEME, TRUE) && $service && $service->get($id)) {
      return $id;
    }
    return static::DEFAULT;
  }

  /**
   * "left" or "right" (anything else is "left").
   */
  public static function side(string $side): string {
    return $side === 'right' ? 'right' : 'left';
  }

  /**
   * A meck_colors gradient token reference, such as
   * "var(--meck-gradient-dark-blue-left)".
   *
   * @param string $part
   *   "left", "right", "solid", "mobile" or "mobile-right".
   */
  public static function token(string $id, string $part): string {
    return 'var(--meck-gradient-' . str_replace('_', '-', $id) . '-' . $part . ')';
  }

  /**
   * The gradient for rendering.
   *
   * @return array
   *   ['id' => string, 'style' => string]: the inline style points
   *   --meck-gradient-hero-bg at the side's meck_colors gradient token and
   *   --meck-gradient-hero-solid at its -solid token and (1.4.0)
   *   --meck-gradient-hero-mobile at its phone gradient (-mobile, or
   *   -mobile-right on the right side).
   */
  public static function resolve(string $id, string $side, BubbleableMetadata $metadata): array {
    $metadata->addCacheTags(['config:meck_gradient_list']);
    $id = static::id($id);
    $side = static::side($side);
    return [
      'id' => $id,
      'style' => '--meck-gradient-hero-bg: ' . static::token($id, $side) . '; --meck-gradient-hero-solid: ' . static::token($id, 'solid') . '; --meck-gradient-hero-mobile: ' . static::token($id, $side === 'right' ? 'mobile-right' : 'mobile') . ';',
    ];
  }

}
