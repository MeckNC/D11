<?php

namespace Drupal\lb_plus\Controller;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\AjaxHelperTrait;
use Drupal\Core\Ajax\SettingsCommand;
use Drupal\lb_plus\LbPlusRebuildTrait;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Block\BlockManagerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Returns responses for Layout Builder + routes.
 */
class EditBlockLayout extends ControllerBase {

  use AjaxHelperTrait;
  use LbPlusRebuildTrait;

  /**
   * Constructs an EditBlockLayout controller.
   *
   * @param \Drupal\Core\Block\BlockManagerInterface $blockManager
   *   The block plugin manager.
   */
  public function __construct(
    protected BlockManagerInterface $blockManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('plugin.manager.block'),
    );
  }

  /**
   * Builds the response for editing a nested layout block.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The route match.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   The AJAX response containing the nested layout builder UI.
   */
  public function nestedLayoutBuilderUIAjaxCallback(Request $request, RouteMatchInterface $route_match) {
    $response = new AjaxResponse();

    // Set all Layout builders as inactive.
    $response->addCommand(new InvokeCommand('', 'LBPlusSetLayoutBuilderInactive'));

    // Get the section storage and block UUID from the route.
    $section_storage = $route_match->getParameter('section_storage');
    $block_uuid = $route_match->getParameter('block_uuid');

    $block_path = $section_storage->getPath($block_uuid);
    if ($block_path === NULL) {
      throw new NotFoundHttpException("Layout block with UUID $block_uuid not found.");
    }

    // Verify this is actually a layout block.
    if (!$section_storage->isLayoutBlock($block_uuid)) {
      throw new NotFoundHttpException("Block with UUID $block_uuid is not a layout block.");
    }

    // Build the nested LB form - pass the layout block UUID directly.
    $layout = [
      '#type' => 'layout_builder_plus',
      '#section_storage' => $section_storage,
      '#layout_block_uuid' => $block_uuid,
    ];

    // Replace the div containing the layout block with the nested layout builder UI.
    $response->addCommand(new ReplaceCommand("[data-block-uuid='$block_uuid']", $layout));

    $this->updatePlaceBlockSidebar($response);

    // Set the nested LB UI as active.
    $response->addCommand(new SettingsCommand(['LB+' => ['active' => $block_uuid]], TRUE));

    return $response;
  }

}
