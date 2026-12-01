<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\KernelTests\KernelTestBase;

/**
 * Guard: every color choice in a Meck component form is the color picker.
 *
 * Installs every Meck component module found next to this one (the
 * modules that depend on meck_component_base), builds each of their block
 * forms and the settings forms without route parameters, and fails on any
 * select or radios whose options are colors (theme color classes, palette
 * refs or color names) or whose title names a color, background, highlight
 * or accent. Those must be meck_color_picker (button + dialog).
 *
 * @group meck_component_base
 */
class ColorFieldsUsePickerTest extends KernelTestBase {

  /**
   * Fields that look like colors but are not color choices.
   *
   * Form location => why.
   */
  public const NOT_COLORS = [
    'route:meck_colors.overview default/default_group' => 'Chooses a color group (County 2020, County 2027, Park and Rec), not a color.',
    'trend_group/trend_mood' => 'Data stat cards: whether a rising number is good or bad.',
    'gallery/credit_display' => 'Photo gallery: where photo credits show.',
    // Approved Meck Button styles (Solid or White in a tone), the house rule
    // for buttons, chosen as a style, not as a free color.
    'buttons/0/choice' => 'Meck Button block: an approved Meck Button style.',
    'buttons/1/choice' => 'Meck Button block: an approved Meck Button style.',
    'buttons/action_style' => 'Image text: an approved Meck Button style.',
    'buttons/action_style2' => 'Image text: an approved Meck Button style.',
    '0/action_style' => 'Image text card: an approved Meck Button style.',
    'button2/action_style2' => 'Image text card: an approved Meck Button style.',
    'block:meck_listing_filter tone' => 'Listing filter: an approved Meck Button tone.',
    'block:meck_listing_explorer tone' => 'Listing explorer: an approved Meck Button tone.',
    'block:meck_gradient_hero gradient' => 'Gradient hero: one of the approved Meck Colors gradient presets.',
    'block:meck_page_alert type' => 'Page alert: the kind of alert (success, warning, info), not a color.',
  ];

  /**
   * Modules never touched by this check (excluded from the color work).
   */
  public const SKIP = ['mecknc_cjs_map', 'meck_services_listing'];

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base'];

  /**
   * The Meck modules next to meck_component_base that depend on it.
   *
   * @return string[]
   *   Module names.
   */
  protected function meckModules(): array {
    $list = \Drupal::service('extension.list.module');
    $mine = dirname($list->getPath('meck_component_base'));
    $out = ['meck_colors'];
    foreach ($list->getList() as $name => $ext) {
      if (in_array($name, static::SKIP, TRUE) || dirname($ext->getPath()) !== $mine && !str_starts_with($ext->getPath(), $mine . '/')) {
        continue;
      }
      $deps = implode(' ', (array) ($ext->info['dependencies'] ?? []));
      if (str_contains($deps, 'meck_component_base') && empty($ext->info['hidden'])) {
        $out[] = $name;
      }
    }
    return array_values(array_unique($out));
  }

  /**
   * Color-looking selects and radios in a built form.
   */
  public static function colorFields(array $element, string $where, array $path = []): array {
    $found = [];
    $type = $element['#type'] ?? '';
    if (in_array($type, ['select', 'radios'], TRUE) && !empty($element['#options'])) {
      $keys = array_map('strval', array_keys($element['#options']));
      $labels = array_map(static fn($v) => is_array($v) ? '' : strip_tags((string) $v), array_values($element['#options']));
      $by_key = count(array_filter($keys, static fn($k) => (bool) preg_match('/^(primary-color-|secondary-color-|text-color-|color-|bg-meckco-|meckco-|county_20\d\d\/|park_and_rec\/)/', $k)));
      $by_label = count(array_filter($labels, static fn($l) => (bool) preg_match('/\b(purple|teal|poppy|navy|burgundy|periwinkle|gold|green|blue|black|white|gr[ae]y|amber|orange|turquoise|lime|blush|red)\b|#[0-9a-f]{6}\b/i', $l)));
      $real = count(array_filter($keys, static fn($k) => $k !== ''));
      $title = strip_tags((string) ($element['#title'] ?? ''));
      if ($by_key >= 2 || ($real > 0 && $by_label >= max(2, (int) ceil($real / 2))) || preg_match('/colou?r|background|highlight|accent/i', $title)) {
        $key = implode('/', $path);
        $allowed = FALSE;
        foreach (array_keys(static::NOT_COLORS) as $pattern) {
          if ($pattern === $where . ' ' . $key || str_ends_with($key, $pattern)) {
            $allowed = TRUE;
          }
        }
        if (!$allowed) {
          $found[] = $where . ' ' . $key . ' (' . $type . ': ' . $title . ')';
        }
      }
    }
    foreach ($element as $k => $child) {
      if (is_array($child) && (is_int($k) || $k[0] !== '#')) {
        $found = array_merge($found, static::colorFields($child, $where, array_merge($path, [(string) $k])));
      }
    }
    return $found;
  }

  /**
   * Every color field in every Meck component form is the picker.
   */
  public function testColorFieldsUsePicker(): void {
    // Core's date formats: some settings forms print dates (meck_fontawesome).
    $this->installConfig(['system']);
    $modules = $this->meckModules();
    $this->assertGreaterThan(20, count($modules), 'Meck component modules found: ' . implode(', ', $modules));
    \Drupal::service('module_installer')->install($modules, TRUE);
    $this->container = \Drupal::getContainer();
    $found = [];
    $checked = 0;
    $manager = \Drupal::service('plugin.manager.block');
    foreach ($manager->getDefinitions() as $id => $def) {
      if (!in_array($def['provider'], $modules, TRUE)) {
        continue;
      }
      $plugin = $manager->createInstance($id, []);
      $form_object = new class($plugin) extends FormBase {

        public function __construct(protected $plugin) {}

        /**
         * {@inheritdoc}
         */
        public function getFormId() {
          return 'meck_color_guard_' . spl_object_id($this);
        }

        /**
         * {@inheritdoc}
         */
        public function buildForm(array $form, FormStateInterface $form_state) {
          return $this->plugin->buildConfigurationForm($form, $form_state);
        }

        /**
         * {@inheritdoc}
         */
        public function submitForm(array &$form, FormStateInterface $form_state) {}

      };
      $form = \Drupal::formBuilder()->getForm($form_object);
      $found = array_merge($found, static::colorFields($form, 'block:' . $id));
      $checked++;
    }
    foreach (\Drupal::service('router.route_provider')->getAllRoutes() as $name => $route) {
      $class = $route->getDefault('_form');
      if (!$class || !in_array(explode('.', $name)[0], $modules, TRUE) || str_contains($route->getPath(), '{')) {
        continue;
      }
      $found = array_merge($found, static::colorFields(\Drupal::formBuilder()->getForm($class), 'route:' . $name));
      $checked++;
    }
    $this->assertGreaterThan(20, $checked);
    $this->assertSame([], $found, 'Color fields that are not meck_color_picker');
  }

}
