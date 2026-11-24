<?php

declare(strict_types=1);

namespace Drupal\meck_accordion;

use Drupal\Core\Form\FormStateInterface;

/**
 * Link IDs already used by other Meck Accordions in the same layout.
 *
 * Used when an accordion is saved, so every panel link is unique on the
 * page. Outside Layout Builder (Block layout) there is no layout to read and
 * nothing is reported.
 */
final class PageAnchors {

  /**
   * Anchors of every meck_accordion component in the given sections.
   *
   * @param \Drupal\layout_builder\Section[] $sections
   *   The layout's sections.
   * @param string|null $exclude
   *   The UUID of the component being edited (its own anchors are skipped).
   *
   * @return string[]
   *   Anchors, in page order.
   */
  public static function fromSections(array $sections, ?string $exclude = NULL): array {
    $anchors = [];
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $uuid => $component) {
        if ($uuid === $exclude || $component->getPluginId() !== 'meck_accordion') {
          continue;
        }
        $data = AccordionData::normalize((array) ($component->get('configuration')['data'] ?? []));
        foreach ($data['panels'] as $panel) {
          $anchors[] = $panel['anchor'];
        }
      }
    }
    return array_values(array_unique($anchors));
  }

  /**
   * Anchors used elsewhere on the page of the Layout Builder block form.
   */
  public static function fromFormState(FormStateInterface $form_state): array {
    $form = $form_state->getFormObject();
    if (!method_exists($form, 'getSectionStorage')) {
      return [];
    }
    try {
      $storage = $form->getSectionStorage();
      $uuid = NULL;
      if (method_exists($form, 'getCurrentComponent')) {
        try {
          $uuid = $form->getCurrentComponent()->getUuid();
        }
        catch (\Throwable) {
          // A block being added is not in the layout yet.
        }
      }
      return $storage ? static::fromSections($storage->getSections(), $uuid) : [];
    }
    catch (\Throwable) {
      return [];
    }
  }

}
