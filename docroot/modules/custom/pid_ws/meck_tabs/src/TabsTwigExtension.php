<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\meck_colors\Palette;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Adapts the Canvas-editable scalar props to the shared tabs template.
 */
final class TabsTwigExtension extends AbstractExtension {

  public function __construct(private readonly RequestStack $requestStack) {}

  /**
   * {@inheritdoc}
   */
  public function getFunctions(): array {
    return [new TwigFunction('meck_tabs_state', $this->buildState(...))];
  }

  /**
   * Builds tab metadata, preserving the slot numbers of the supplied labels.
   */
  public function buildState(array $props): array {
    $data = ['heading' => $props['heading'] ?? '', 'tabs' => []];
    $slots = [];
    $fields = ['label', 'slug', 'icon', 'icon_style', 'intro', 'view_all_text', 'view_all_link'];
    for ($slot = 1; $slot <= TabsData::MAX_TABS; $slot++) {
      $prefix = "tab_{$slot}_";
      if (trim($props[$prefix . 'label'] ?? '') === '') {
        continue;
      }
      $tab = [];
      foreach ($fields as $field) {
        $tab[$field] = $props[$prefix . $field] ?? '';
      }
      $data['tabs'][] = $tab;
      $slots[] = $slot;
    }
    $data = TabsData::normalize($data);
    $id = trim($props['id'] ?? '');
    if ($id === '') {
      $id = isset($props['canvas_uuid']) ? 'meck-tabs-' . $props['canvas_uuid'] : TabsRenderer::id($data);
    }
    foreach ($slots as $index => $slot) {
      if (!empty($props["tab_{$slot}_selected"])) {
        $data['default_tab'] = $data['tabs'][$index]['slug'];
        break;
      }
    }
    $requested = $this->requestStack->getCurrentRequest()?->query->all()[TabsRenderer::QUERY] ?? NULL;
    $open = TabsData::openSlug($data, is_string($requested) ? $requested : NULL);
    $cache = [
      '#markup' => '',
      '#cache' => [
        'contexts' => ['url.query_args:' . TabsRenderer::QUERY, 'url.site'],
        'tags' => Palette::TAGS,
      ],
    ];
    $tabs = [];
    if (count($data['tabs']) >= TabsData::MIN_TABS) {
      foreach ($data['tabs'] as $index => $tab) {
        $slot = $slots[$index];
        $accent = self::paletteStyle($props["tab_{$slot}_accent_style"] ?? '', ['--mt-accent' => 'accent_color']);
        $metadata = TabsRenderer::tabMetadata($tab, $id, $open, $accent);
        if ($metadata['icon'] !== '') {
          $cache['#attached']['library'] = ['meck_fontawesome/webfont'];
        }
        $tabs[] = $metadata + ['slot' => $slot];
      }
    }
    $style = self::paletteStyle($props['style'] ?? '', [
      '--mt-head' => 'selected_color',
      '--mt-accent' => 'accent_color',
    ]);
    return compact('id', 'style', 'tabs', 'cache');
  }

  /**
   * Accepts only CSS declarations produced by the applicable Meck palettes.
   */
  private static function paletteStyle(string $style, array $fields): string {
    if ($style === '') {
      return '';
    }
    $declarations = [];
    foreach (explode(';', $style) as $declaration) {
      [$property, $value] = array_map('trim', explode(':', $declaration, 2)) + [1 => ''];
      if (!isset($fields[$property]) || $value === '') {
        continue;
      }
      foreach (TabsColors::refs($fields[$property]) as $ref) {
        if ($value === TabsColors::css($ref)) {
          $declarations[$property] = $property . ': ' . $value;
          break;
        }
      }
    }
    return implode('; ', $declarations);
  }

}
