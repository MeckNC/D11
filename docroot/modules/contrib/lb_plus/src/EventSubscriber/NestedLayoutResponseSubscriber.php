<?php

namespace Drupal\lb_plus\EventSubscriber;

use Drupal\Core\Ajax\AjaxResponse;
use Symfony\Component\HttpKernel\KernelEvents;
use Drupal\layout_builder\SectionStorageInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Transforms Layout Builder AJAX responses for nested layout compatibility.
 *
 * When a form using core's LayoutRebuildTrait submits, it targets the
 * `#layout-builder` selector and closes `#drupal-off-canvas`. For nested
 * layouts, the selector must target the specific nested element instead.
 * Edit Mode uses `.ui-dialog-content` instead of `#drupal-off-canvas`.
 *
 * This subscriber intercepts the response and:
 * 1. For nested contexts, retargets the replace selector to the nested element
 * 2. Fixes the close dialog selector for Edit Mode dialogs
 *
 * The NestedRouteEnhancer sets the 'layout_block_uuid' request attribute
 * when processing nested blocks or sections.
 *
 * The alternative to this is overriding all the layout builder forms which
 * proved brittle.
 */
class NestedLayoutResponseSubscriber implements EventSubscriberInterface {

  /**
   * Constructs a NestedLayoutResponseSubscriber.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   */
  public function __construct(
    protected RequestStack $requestStack,
  ) {}

  /**
   * Transforms AJAX response for lb_plus layout rendering.
   *
   * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
   *   The response event.
   */
  public function onResponse(ResponseEvent $event): void {
    $response = $event->getResponse();
    if (!$response instanceof AjaxResponse) {
      return;
    }

    $request = $this->requestStack->getCurrentRequest();
    $sectionStorage = $request->attributes->get('section_storage');
    if (!$sectionStorage instanceof SectionStorageInterface) {
      return;
    }

    $commands = $response->getCommands();
    $modified = FALSE;
    $layoutBlockUuid = $request->attributes->get('layout_block_uuid');

    foreach ($commands as $index => $command) {
      if ($this->isLayoutBuilderReplaceCommand($command)) {
        if ($layoutBlockUuid) {
          $commands[$index]['selector'] = "[data-nested-storage-uuid='$layoutBlockUuid']";
          $modified = TRUE;
        }
      }
      elseif ($this->isOffCanvasCloseCommand($command)) {
        // Core uses #drupal-off-canvas, but lb_plus uses .ui-dialog-content.
        $commands[$index]['selector'] = '.ui-dialog-content';
        $modified = TRUE;
      }
    }

    if ($modified) {
      $this->setCommands($response, $commands);
    }
  }

  /**
   * Checks if command is a layout builder replace command.
   *
   * @param array $command
   *   The AJAX command array.
   *
   * @return bool
   *   TRUE if this is a ReplaceCommand targeting #layout-builder.
   */
  protected function isLayoutBuilderReplaceCommand(array $command): bool {
    return ($command['command'] ?? '') === 'insert'
      && ($command['method'] ?? '') === 'replaceWith'
      && ($command['selector'] ?? '') === '#layout-builder';
  }

  /**
   * Checks if command is a CloseDialogCommand for off-canvas.
   *
   * Core's LayoutRebuildTrait closes #drupal-off-canvas, but lb_plus uses
   * .ui-dialog-content for proper dialog handling.
   *
   * @param array $command
   *   The AJAX command array.
   *
   * @return bool
   *   TRUE if this is a CloseDialogCommand targeting #drupal-off-canvas.
   */
  protected function isOffCanvasCloseCommand(array $command): bool {
    return ($command['command'] ?? '') === 'closeDialog'
      && ($command['selector'] ?? '') === '#drupal-off-canvas';
  }

  /**
   * Sets commands on an AjaxResponse using reflection.
   *
   * AjaxResponse doesn't provide a public method to modify commands after
   * they've been added, so we use reflection to update the internal array.
   *
   * @param \Drupal\Core\Ajax\AjaxResponse $response
   *   The AJAX response.
   * @param array $commands
   *   The modified commands array.
   */
  protected function setCommands(AjaxResponse $response, array $commands): void {
    $reflection = new \ReflectionProperty(AjaxResponse::class, 'commands');
    $reflection->setValue($response, $commands);
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Run before core's AjaxResponseSubscriber (-100).
    return [KernelEvents::RESPONSE => ['onResponse', -50]];
  }

}
