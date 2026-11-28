<?php

declare(strict_types=1);

namespace Drupal\meck_park;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ConfigInstallerInterface;
use Drupal\Core\Config\FileStorage;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;

/**
 * How Meck Park pages are laid out, with or without Meck Property Page.
 *
 * With Meck Property Page on, parks use the Figma Park Details layout (the
 * Layout Builder display in config/optional: property header, About, park
 * contact, property details). Meck Park can be turned on first without it:
 * then parks get a plain field display (photo, summary, tag, alert, address,
 * hours, buttons, amenities, region, About), and the park contact section is
 * added below by meck_park_node_view(). Turning Meck Property Page on later
 * swaps the plain display for the Park Details layout; a display that
 * already uses Layout Builder is never touched.
 */
final class ParkDisplay {

  public const DISPLAY_ID = 'node.meck_park.default';

  /**
   * Fields of the plain display, in order, with their label position.
   */
  public const PLAIN_FIELDS = [
    'field_image' => 'hidden',
    'field_summary' => 'hidden',
    'field_park_tag' => 'hidden',
    'field_park_alert' => 'hidden',
    'field_address' => 'above',
    'field_park_hours' => 'above',
    'field_park_reserve' => 'hidden',
    'field_park_amenities' => 'above',
    'field_park_region' => 'above',
    'field_details' => 'hidden',
  ];

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityFieldManagerInterface $entityFieldManager,
    protected ModuleHandlerInterface $moduleHandler,
    protected ConfigInstallerInterface $configInstaller,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * TRUE when the display uses Layout Builder.
   */
  public static function usesLayout(?EntityViewDisplayInterface $display): bool {
    return $display !== NULL && (bool) $display->getThirdPartySetting('layout_builder', 'enabled', FALSE);
  }

  /**
   * The park page display, if any.
   */
  public function display(): ?EntityViewDisplayInterface {
    $display = $this->entityTypeManager->getStorage('entity_view_display')->load(self::DISPLAY_ID);
    return $display instanceof EntityViewDisplayInterface ? $display : NULL;
  }

  /**
   * Gives parks the plain display when they have no Layout Builder one.
   *
   * @return bool
   *   TRUE when the plain display was saved.
   */
  public function ensurePlain(): bool {
    $display = $this->display();
    if (self::usesLayout($display)) {
      return FALSE;
    }
    if ($display === NULL) {
      $display = $this->entityTypeManager->getStorage('entity_view_display')->create([
        'targetEntityType' => 'node',
        'bundle' => 'meck_park',
        'mode' => 'default',
        'status' => TRUE,
      ]);
    }
    $fields = $this->entityFieldManager->getFieldDefinitions('node', 'meck_park');
    $weight = 0;
    foreach (self::PLAIN_FIELDS as $name => $label) {
      if (!isset($fields[$name])) {
        continue;
      }
      $options = ['label' => $label, 'weight' => $weight++];
      if ($name === 'field_image' && $fields[$name]->getSetting('target_type') === 'media') {
        $options['type'] = 'entity_reference_entity_view';
        $options['settings'] = ['view_mode' => 'default'];
      }
      $display->setComponent($name, $options);
    }
    $display->setComponent('links', ['weight' => 100]);
    $display->save();
    return TRUE;
  }

  /**
   * Swaps the plain display for the Park Details layout.
   *
   * Only when Meck Property Page and Layout Builder are on and the current
   * display does not use Layout Builder.
   *
   * @return bool
   *   TRUE when the Park Details layout was put in place.
   */
  public function applyParkLayout(): bool {
    foreach (['meck_property_page', 'layout_builder', 'meck_layouts'] as $module) {
      if (!$this->moduleHandler->moduleExists($module)) {
        return FALSE;
      }
    }
    $display = $this->display();
    if (self::usesLayout($display)) {
      return FALSE;
    }
    $storage = new FileStorage($this->moduleHandler->getModule('meck_park')->getPath() . '/config/optional');
    $layout = $storage->read('core.entity_view_display.' . self::DISPLAY_ID);
    if (!is_array($layout) || !$this->dependenciesMet($layout['dependencies'] ?? [], $storage)) {
      // Keep the plain page rather than leave parks with no display.
      return FALSE;
    }
    $display?->delete();
    $this->configInstaller->installOptionalConfig($storage);
    if (self::usesLayout($this->display())) {
      return TRUE;
    }
    $this->ensurePlain();
    return FALSE;
  }

  /**
   * TRUE when every module and config item the layout needs is present.
   *
   * Config that Meck Park's own optional folder supplies (the layout field)
   * is installed along with the layout, so it only needs its own
   * dependencies met.
   */
  protected function dependenciesMet(array $dependencies, FileStorage $storage): bool {
    foreach ($dependencies['module'] ?? [] as $module) {
      if (!$this->moduleHandler->moduleExists($module)) {
        return FALSE;
      }
    }
    foreach ($dependencies['config'] ?? [] as $name) {
      if (!$this->configFactory->get($name)->isNew()) {
        continue;
      }
      $own = $storage->exists($name) ? $storage->read($name) : NULL;
      if (!is_array($own) || !$this->dependenciesMet($own['dependencies'] ?? [], $storage)) {
        return FALSE;
      }
    }
    return TRUE;
  }

}
