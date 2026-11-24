<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\LbPlus;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\MessageCommand;
use Drupal\Core\Ajax\RemoveCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Controller\ControllerBase;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\meck_layouts\Exchange\SectionExchange;
use Drupal\meck_layouts\LayoutOperations;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Move up/down, Duplicate section and one-section export.
 *
 * Thin Layout Builder Plus adapter: the work is LayoutOperations and
 * SectionExchange; this saves the unsaved layout (tempstore) and answers
 * with Layout Builder Plus's own rebuild, so the editor redraws in place.
 * Without Ajax it redirects back to the page. Nothing is saved to the page
 * itself until the editor chooses Save layout.
 */
final class SectionActionsController extends ControllerBase {

  public function __construct(
    private readonly LayoutOperations $operations,
    private readonly LayoutTempstoreRepositoryInterface $tempstoreRepository,
    private readonly StorageLoader $storages,
    private readonly SectionExchange $sections,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_layouts.layout_operations'),
      $container->get('layout_builder.tempstore_repository'),
      $container->get('meck_layouts.section_storage_loader'),
      $container->get('meck_layouts.section_exchange'),
    );
  }

  /**
   * Moves a section one place up or down.
   */
  public function move(Request $request, SectionStorageInterface $section_storage, string $delta, string $direction): Response {
    $this->checkToken($request, $section_storage);
    try {
      $new = $this->operations->moveSection($section_storage, (int) $delta, $direction === 'up' ? -1 : 1);
    }
    catch (\InvalidArgumentException $e) {
      return $this->finish($request, $section_storage, $this->failMessage($e), 'error');
    }
    $this->tempstoreRepository->set($section_storage);
    $message = $direction === 'up'
      ? $this->t('Section moved up. It is now Section @n.', ['@n' => $new + 1])
      : $this->t('Section moved down. It is now Section @n.', ['@n' => $new + 1]);
    return $this->finish($request, $section_storage, (string) $message);
  }

  /**
   * Moves a dragged section to its final position.
   */
  public function moveTo(Request $request, SectionStorageInterface $section_storage): Response {
    $this->checkToken($request, $section_storage);
    $delta = $request->request->getInt('delta', -1);
    $target = $request->request->getInt('target', -1);
    try {
      $new = $this->operations->moveSectionTo($section_storage, $delta, $target);
    }
    catch (\InvalidArgumentException $e) {
      return $this->finish($request, $section_storage, $this->failMessage($e), 'error');
    }
    if ($delta !== $target) {
      $this->tempstoreRepository->set($section_storage);
      $this->storages->reset();
    }
    $message = $this->t('Section moved. It is now Section @n.', ['@n' => $new + 1]);
    return $this->finish($request, $section_storage, (string) $message);
  }

  /**
   * Puts a copy of a section right below it.
   */
  public function duplicate(Request $request, SectionStorageInterface $section_storage, string $delta): Response {
    $this->checkToken($request, $section_storage);
    try {
      $new = $this->operations->duplicateSection($section_storage, (int) $delta);
    }
    catch (\InvalidArgumentException $e) {
      return $this->finish($request, $section_storage, $this->failMessage($e), 'error');
    }
    $this->tempstoreRepository->set($section_storage);
    $message = $this->t('Section duplicated. The copy is Section @n, right below the original.', ['@n' => $new + 1]);
    return $this->finish($request, $section_storage, (string) $message);
  }

  /**
   * Downloads one section as a JSON file. Changes nothing.
   */
  public function exportOne(SectionStorageInterface $section_storage, string $delta): Response {
    $delta = (int) $delta;
    if ($delta >= $section_storage->count()) {
      throw new NotFoundHttpException();
    }
    return self::download($this->sections->export($section_storage, [$delta]), self::fileName($section_storage, [$delta], $section_storage->count()));
  }

  /**
   * A JSON download response.
   */
  public static function download(string $json, string $name): Response {
    $response = new Response($json, 200, [
      'Content-Type' => 'application/json; charset=utf-8',
      'Cache-Control' => 'private, no-store',
      'X-Content-Type-Options' => 'nosniff',
    ]);
    $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name));
    return $response;
  }

  /**
   * "meck-sections-node-12-s2.json", "meck-sections-node-12-all.json".
   */
  public static function fileName(SectionStorageInterface $storage, array $deltas, int $count): string {
    $id = preg_replace('/[^a-z0-9]+/', '-', strtolower($storage->getStorageId()));
    $which = count($deltas) === $count ? 'all' : 's' . implode('-', array_map(static fn(int $d): int => $d + 1, $deltas));
    return 'meck-sections-' . trim((string) $id, '-') . '-' . $which . '.json';
  }

  /**
   * Refuses a missing or wrong token (the links are signed per session).
   */
  private function checkToken(Request $request, SectionStorageInterface $storage): void {
    if (!$this->storages->validToken($request->query->get('token'), $storage->getStorageType(), $storage->getStorageId())) {
      throw new AccessDeniedHttpException('Invalid token.');
    }
  }

  private function failMessage(\InvalidArgumentException $e): string {
    return match ($e->getMessage()) {
      'The section is already first.' => (string) $this->t('The section is already first.'),
      'The section is already last.' => (string) $this->t('The section is already last.'),
      default => (string) $this->t('The section is no longer in the layout. Refresh the page and try again.'),
    };
  }

  /**
   * Ajax: Layout Builder Plus's rebuild plus a status message for screen
   * readers. Plain request: a message and a redirect back to the page.
   */
  private function finish(Request $request, SectionStorageInterface $storage, string $message, string $type = 'status'): Response {
    if ($request->isXmlHttpRequest() || $request->query->get('_wrapper_format') === 'drupal_ajax') {
      $response = new AjaxResponse();
      if ($type === 'status') {
        $response->addCommand(new RemoveCommand('[data-drupal-messages]'));
        $response->addCommand(new ReplaceCommand('#layout-builder', [
          '#type' => 'layout_builder_plus',
          '#section_storage' => $storage,
        ]));
      }
      $response->addCommand(new MessageCommand($message, NULL, ['type' => $type, 'announce' => $message], FALSE));
      return $response;
    }
    $this->messenger()->addMessage($message, $type);
    return new RedirectResponse($this->storages->returnUrl($storage)->setAbsolute()->toString());
  }

}
