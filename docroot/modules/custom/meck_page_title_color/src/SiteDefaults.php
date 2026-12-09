<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color;

use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Field\FieldDefinitionInterface;

/**
 * The site's default page title color and hero gradient (1.5.0).
 *
 * Set on Appearance > Meck page defaults (config
 * meck_page_title_color.defaults). New pages start with the title color and
 * new Gradient Hero blocks with the gradient; editors still choose per page
 * or per block. A site that never sets them keeps Light Orange Darker titles
 * and Dark Blue heroes, as before.
 */
final class SiteDefaults {

  public const CONFIG = 'meck_page_title_color.defaults';
  public const HERO_FALLBACK = 'dark_blue';

  /**
   * The site's default title color ref.
   */
  public static function titleColor(): string {
    $ref = trim((string) \Drupal::config(self::CONFIG)->get('title_color'));
    if ($ref !== '' && in_array($ref, \Drupal::service('meck_page_title_color.colors')->allowedRefs(), TRUE)) {
      return $ref;
    }
    return FieldSetup::PAGE_DEFAULT;
  }

  /**
   * The site's default hero gradient id (meck_colors gradient).
   */
  public static function heroGradient(): string {
    $id = trim((string) \Drupal::config(self::CONFIG)->get('hero_gradient'));
    if ($id === '') {
      $id = self::HERO_FALLBACK;
    }
    // Gold, green and purple gradients are outside the theme band palette.
    if (class_exists('Drupal\\meck_gradient_hero\\GradientHeroGradients')) {
      return \Drupal\meck_gradient_hero\GradientHeroGradients::id($id);
    }
    return $id;
  }

  /**
   * Default value callback for field_page_title_color on page bundles.
   */
  public static function fieldDefault(FieldableEntityInterface $entity, FieldDefinitionInterface $definition): array {
    return [['value' => self::titleColor(), 'hide_title' => 0]];
  }

}
