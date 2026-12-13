<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\meck_dam_collections\CollectionDirectory;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Collection suggestions for the block forms: "Title (12 files)".
 *
 * The value put in the field is "Title [id]", so the block keeps the stable
 * ID; the title is only shown to the editor.
 */
final class AutocompleteController extends ControllerBase {

  public function __construct(protected CollectionDirectory $directory) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_dam_collections.directory'));
  }

  public function handle(Request $request): JsonResponse {
    $q = trim((string) $request->query->get('q', ''));
    $out = [];
    if (mb_strlen($q) >= 2) {
      try {
        foreach ($this->directory->search($q) as $c) {
          $out[] = [
            'value' => $c['title'] . ' [' . $c['id'] . ']',
            'label' => $this->formatPlural($c['total_items'], '@title (1 file)', '@title (@count files)', ['@title' => $c['title']]),
          ];
        }
      }
      catch (\Throwable) {
        $out[] = ['value' => '', 'label' => (string) $this->t('The DAM did not answer. Try again in a minute.')];
      }
    }
    return new JsonResponse($out);
  }

}
