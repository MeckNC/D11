<?php

declare(strict_types=1);

namespace Drupal\meck_style_guide;

use Drupal\node\NodeInterface;

/**
 * Moves pages with the old embed-code Contents box to Meck Style Guide.
 *
 * A node can't change content type, so each one is copied to a new Meck
 * Style Guide node: same title, owner, fields and layout, minus the
 * embed-code block that held the box (its groups go into Contents groups).
 * The URL alias, menu links and redirects move to the new node, and the old
 * node is archived (unpublished), not deleted. Each page moves once.
 */
final class PageMove {

  /**
   * The marker of the old box in an Embed Code block.
   */
  public const MARKER = 'sg-nav-root';

  /**
   * State key: [old node id => new node id].
   */
  public const STATE = 'meck_style_guide.moved';

  /**
   * Moves every page that still has the old box. Returns a short report.
   */
  public static function run(): string {
    if (!\Drupal\node\Entity\NodeType::load(TypeSetup::BUNDLE)) {
      return 'No Meck Style Guide type; nothing moved.';
    }
    $database = \Drupal::database();
    if (!$database->schema()->tableExists('node__layout_builder__layout')) {
      return 'No Layout Builder pages on this site.';
    }
    // Stored sections are serialized objects with null bytes, which some
    // databases' LIKE stops at, so the marker is looked for here.
    $ids = [];
    $rows = $database->select('node__layout_builder__layout', 'l')
      ->fields('l', ['entity_id', 'layout_builder__layout_section'])
      ->condition('l.bundle', TypeSetup::BUNDLE, '<>')
      ->execute();
    foreach ($rows as $row) {
      if (str_contains((string) $row->layout_builder__layout_section, self::MARKER)) {
        $ids[(int) $row->entity_id] = (int) $row->entity_id;
      }
    }
    $moved = \Drupal::state()->get(self::STATE, []);
    $report = [];
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    foreach ($ids as $id) {
      if (isset($moved[$id])) {
        continue;
      }
      $old = $storage->load($id);
      if (!$old instanceof NodeInterface) {
        continue;
      }
      $new = static::move($old);
      $moved[$id] = (int) $new->id();
      \Drupal::state()->set(self::STATE, $moved);
      $report[] = sprintf('"%s" (node %d → %d)', $old->label(), $id, $new->id());
    }
    return $report ? 'Moved to Meck Style Guide: ' . implode('; ', $report) . '.' : 'No pages to move.';
  }

  /**
   * Copies one node to a Meck Style Guide node and retires the old one.
   */
  public static function move(NodeInterface $old): NodeInterface {
    $sections = [];
    $groups = '';
    foreach ($old->get('layout_builder__layout')->getSections() as $section) {
      $copy = clone $section;
      foreach ($copy->getComponents() as $uuid => $component) {
        $config = $component->get('configuration') ?? [];
        $code = (string) ($config['code'] ?? '');
        if (($config['id'] ?? '') === 'meck_embed_code' && str_contains($code, self::MARKER)) {
          $groups = $groups !== '' ? $groups : static::groupsFromEmbed($code);
          $copy->removeComponent($uuid);
        }
      }
      $sections[] = $copy;
    }

    $storage = \Drupal::entityTypeManager()->getStorage('node');
    /** @var \Drupal\node\NodeInterface $new */
    $new = $storage->create([
      'type' => TypeSetup::BUNDLE,
      'title' => $old->label(),
      'uid' => $old->getOwnerId(),
      'langcode' => $old->language()->getId(),
      'created' => $old->getCreatedTime(),
      'status' => $old->isPublished(),
    ]);
    foreach ($old->getFieldDefinitions() as $name => $definition) {
      if ($definition->getFieldStorageDefinition()->isBaseField() || $name === 'layout_builder__layout' || !$new->hasField($name)) {
        continue;
      }
      $new->set($name, $old->get($name)->getValue());
    }
    $new->set('layout_builder__layout', $sections);
    $new->set(TypeSetup::GROUPS, $groups);
    if ($new->hasField('moderation_state') && $old->hasField('moderation_state')) {
      $new->set('moderation_state', $old->get('moderation_state')->value ?: ($old->isPublished() ? 'published' : 'draft'));
    }
    if ($new->hasField('path')) {
      $new->set('path', ['alias' => '', 'pathauto' => 0]);
    }
    $new->setNewRevision(TRUE);
    $new->setRevisionLogMessage(sprintf('Moved from Meck Page node %d to Meck Style Guide; the Contents box is now built by the site (meck_style_guide).', $old->id()));
    $new->save();

    static::repoint((int) $old->id(), (int) $new->id());

    if ($old->hasField('moderation_state') && $old->isPublished()) {
      $old->set('moderation_state', 'archived');
    }
    else {
      $old->setUnpublished();
    }
    if ($old->hasField('path')) {
      $old->set('path', ['alias' => '', 'pathauto' => 0]);
    }
    $old->setNewRevision(TRUE);
    $old->setRevisionLogMessage(sprintf('Archived: moved to Meck Style Guide node %d (meck_style_guide).', $new->id()));
    $old->save();
    return $new;
  }

  /**
   * Points the old node's aliases, menu links and redirects to the new one.
   */
  protected static function repoint(int $old, int $new): void {
    $manager = \Drupal::entityTypeManager();
    foreach ($manager->getStorage('path_alias')->loadByProperties(['path' => '/node/' . $old]) as $alias) {
      $alias->setPath('/node/' . $new)->save();
    }
    $uris = ['entity:node/' . $old => 'entity:node/' . $new, 'internal:/node/' . $old => 'internal:/node/' . $new];
    foreach (['menu_link_content' => 'link.uri', 'redirect' => 'redirect_redirect.uri'] as $type => $property) {
      if (!$manager->hasDefinition($type)) {
        continue;
      }
      foreach ($uris as $from => $to) {
        foreach ($manager->getStorage($type)->loadByProperties([$property => $from]) as $entity) {
          $field = strtok($property, '.');
          $value = $entity->get($field)->first()->getValue();
          $value['uri'] = $to;
          $entity->set($field, $value)->save();
        }
      }
    }
  }

  /**
   * The old box's groups as Contents groups lines.
   *
   * Each toggle button's text, with the part number of the first link in
   * the list it opens: "Design Foundations | 2".
   */
  public static function groupsFromEmbed(string $code): string {
    if (trim($code) === '') {
      return '';
    }
    $dom = new \DOMDocument();
    $previous = libxml_use_internal_errors(TRUE);
    $dom->loadHTML('<?xml encoding="UTF-8"><div>' . $code . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new \DOMXPath($dom);
    $lines = [];
    foreach ($xpath->query('//button[contains(concat(" ", normalize-space(@class), " "), " sg__tog ")]') as $button) {
      /** @var \DOMElement $button */
      $label = trim(preg_replace('/\s+/u', ' ', $button->textContent));
      $target = $button->getAttribute('aria-controls');
      if ($label === '' || $target === '') {
        continue;
      }
      $link = $xpath->query('//*[@id="' . $target . '"]//a')->item(0);
      if ($link && preg_match('/^\s*(\d+)/u', $link->textContent, $m)) {
        $lines[] = $label . ' | ' . $m[1];
      }
    }
    return implode("\n", $lines);
  }

}
