<?php

declare(strict_types=1);

namespace Drupal\meck_canvas\Drush\Commands;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\meck_canvas\LayoutConverter;
use Drupal\meck_canvas\TemplateBuilder;
use Drupal\node\NodeInterface;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Moves pages from Layout Builder to Drupal Canvas.
 */
final class CanvasCommands extends DrushCommands {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly LayoutConverter $converter,
    private readonly TemplateBuilder $templates,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('entity_type.manager'),
      $container->get('meck_canvas.layout_converter'),
      $container->get('meck_canvas.template_builder'),
    );
  }

  /**
   * Creates the Canvas templates, turned off.
   */
  #[CLI\Command(name: 'meck-canvas:templates')]
  #[CLI\Argument(name: 'types', description: 'Content types, comma separated. Omit for all.')]
  public function templates(string $types = ''): int {
    foreach ($this->types($types) as $type) {
      $template = $this->templates->build($type);
      $this->output()->writeln("$type: template saved, turned off (" . count($template->getComponentTree()) . ' components)');
    }
    return self::EXIT_SUCCESS;
  }

  /**
   * Reports what converting the pages would do; saves only with --save.
   */
  #[CLI\Command(name: 'meck-canvas:convert')]
  #[CLI\Argument(name: 'types', description: 'Content types, comma separated. Omit for all section pages.')]
  #[CLI\Option(name: 'ids', description: 'Only these node IDs, comma separated.')]
  #[CLI\Option(name: 'save', description: 'Save the Canvas sections. The Layout Builder layout is kept.')]
  public function convert(string $types = '', array $options = ['ids' => '', 'save' => FALSE]): int {
    $storage = $this->entityTypeManager->getStorage('node');
    $done = $stopped = 0;
    foreach (array_intersect($this->types($types), TemplateBuilder::PAGES) as $type) {
      $query = $storage->getQuery()->accessCheck(FALSE)->condition('type', $type)->sort('nid');
      if ($options['ids']) {
        $query->condition('nid', array_map('intval', explode(',', (string) $options['ids'])), 'IN');
      }
      foreach ($storage->loadMultiple($query->execute()) as $node) {
        assert($node instanceof NodeInterface);
        $result = $this->converter->convert($node);
        $name = sprintf('%s %d "%s"%s', $type, $node->id(), $node->label(), $node->isPublished() ? '' : ' (unpublished)');
        if ($result['problems']) {
          $stopped++;
          $this->output()->writeln("STOPPED  $name: " . implode('; ', $result['problems']));
          continue;
        }
        $note = $result['notes'] ? ' - ' . implode('; ', $result['notes']) : '';
        if ($result['tree'] === []) {
          $this->output()->writeln("DEFAULT  $name: no layout of its own, shows the template$note");
          continue;
        }
        if ($options['save']) {
          if (!$node->hasField(TemplateBuilder::FIELD)) {
            $this->output()->writeln("STOPPED  $name: run meck-canvas:templates first");
            $stopped++;
            continue;
          }
          $node->set(TemplateBuilder::FIELD, $result['tree']);
          $violations = $node->get(TemplateBuilder::FIELD)->validate();
          if (count($violations)) {
            $stopped++;
            $this->output()->writeln("STOPPED  $name: " . $violations->get(0)->getPropertyPath() . ' ' . $violations->get(0)->getMessage());
            continue;
          }
          // Not an edit: keep the changed date and the workflow state.
          $node->setSyncing(TRUE);
          $node->setNewRevision(FALSE);
          $node->save();
        }
        $done++;
        $this->output()->writeln(($options['save'] ? 'SAVED    ' : 'READY    ') . $name . ': ' . count($result['tree']) . " components$note");
      }
    }
    $this->output()->writeln("$done " . ($options['save'] ? 'saved' : 'ready') . ", $stopped stopped. Visitors see no change until a template is turned on.");
    return self::EXIT_SUCCESS;
  }

  /**
   * Turns templates on or off.
   */
  #[CLI\Command(name: 'meck-canvas:switch')]
  #[CLI\Argument(name: 'state', description: 'on (show pages with Canvas) or off (back to Layout Builder).')]
  #[CLI\Argument(name: 'types', description: 'Content types, comma separated. Omit for all.')]
  public function switch(string $state, string $types = ''): int {
    if (!in_array($state, ['on', 'off'], TRUE)) {
      $this->logger()->error('Use on or off.');
      return self::EXIT_FAILURE;
    }
    $failed = FALSE;
    foreach ($this->types($types) as $type) {
      $template = $this->templates->load($type);
      if (!$template) {
        $this->output()->writeln("$type: no template");
        continue;
      }
      $waiting = $state === 'on' ? $this->notConverted($type) : [];
      if ($waiting) {
        $failed = TRUE;
        $this->output()->writeln("$type: NOT turned on. These pages would lose their content: " . implode(', ', $waiting));
        continue;
      }
      $template->setStatus($state === 'on')->save();
      $this->output()->writeln("$type: $state");
    }
    return $failed ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
  }

  /**
   * Pages with a layout of their own and no Canvas sections yet.
   */
  private function notConverted(string $type): array {
    if (!in_array($type, TemplateBuilder::PAGES, TRUE)) {
      return [];
    }
    $storage = $this->entityTypeManager->getStorage('node');
    $waiting = [];
    foreach ($storage->loadByProperties(['type' => $type]) as $node) {
      $layout = $node->hasField('layout_builder__layout') && !$node->get('layout_builder__layout')->isEmpty();
      if ($layout && $node->get(TemplateBuilder::FIELD)->isEmpty()) {
        $waiting[] = $node->id();
      }
    }
    return $waiting;
  }

  /**
   * The content types to work on.
   */
  private function types(string $types): array {
    $known = [...TemplateBuilder::PAGES, ...TemplateBuilder::FIELDS];
    $known = array_filter($known, fn(string $type): bool => (bool) $this->entityTypeManager->getStorage('node_type')->load($type));
    return array_values($types === '' ? $known : array_intersect($known, array_map('trim', explode(',', $types))));
  }

}
