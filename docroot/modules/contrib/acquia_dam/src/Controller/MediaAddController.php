<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Controller;

use Drupal\acquia_dam\AcquiaDamStandaloneOpener;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\HtmlEntityFormController;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaTypeInterface;
use Drupal\media_library\MediaLibraryState;
use Drupal\media_library\MediaLibraryUiBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ArgumentResolverInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Provides the standalone DAM media add page.
 *
 * Overrides entity.media.add_form for all media types:
 *  - DAM-backed types (acquia_dam_asset:*): renders the full media library UI
 *    using the AcquiaDamStandaloneOpener so users can browse and import assets
 *    directly from the DAM.
 *  - All other media types: delegates to the parent HtmlEntityFormController
 *    so the default Drupal entity form is served unmodified.
 */
final class MediaAddController extends HtmlEntityFormController implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * The media library UI builder.
   *
   * @var \Drupal\media_library\MediaLibraryUiBuilder
   */
  protected MediaLibraryUiBuilder $libraryUiBuilder;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected AccountProxyInterface $currentUser;

  /**
   * The route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected RouteMatchInterface $routeMatch;

  /**
   * Constructs a new MediaAddController.
   *
   * @param \Symfony\Component\HttpKernel\Controller\ArgumentResolverInterface $argument_resolver
   *   The argument resolver.
   * @param \Drupal\Core\Form\FormBuilderInterface $form_builder
   *   The form builder.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   * @param \Drupal\media_library\MediaLibraryUiBuilder $library_ui_builder
   *   The media library UI builder.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The route match.
   */
  public function __construct(
    ArgumentResolverInterface $argument_resolver,
    FormBuilderInterface $form_builder,
    EntityTypeManagerInterface $entity_type_manager,
    MediaLibraryUiBuilder $library_ui_builder,
    AccountProxyInterface $current_user,
    RouteMatchInterface $route_match,
  ) {
    parent::__construct($argument_resolver, $form_builder, $entity_type_manager);
    $this->libraryUiBuilder = $library_ui_builder;
    $this->currentUser = $current_user;
    $this->routeMatch = $route_match;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('http_kernel.controller.argument_resolver'),
      $container->get('form_builder'),
      $container->get('entity_type.manager'),
      $container->get('media_library.ui_builder'),
      $container->get('current_user'),
      $container->get('current_route_match'),
    );
  }

  /**
   * Renders the media add page.
   *
   * For DAM-backed types renders the full media library UI (DAM picker).
   * For all other types delegates to the parent FormController so the
   * default Drupal entity form is served unmodified.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type being created, resolved from the route parameter.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array
   *   A render array.
   */
  public function addPage(MediaTypeInterface $media_type, Request $request): array {
    // Non-DAM types: delegate to the parent FormController which handles
    // the standard entity form behavior. This preserves core's behavior for
    // non-DAM media types (e.g., core's image, document, remote_video, etc.).
    if (!$media_type->getSource() instanceof Asset) {
      return parent::getContentResult($request, $this->routeMatch);
    }

    // DAM types: verify the user has required permissions.
    // Users need both the ability to create media AND access the media overview
    // for the media library UI to function properly.
    $has_create_permission = $this->currentUser->hasPermission('create media')
      || $this->currentUser->hasPermission("create {$media_type->id()} media");
    $has_overview_permission = $this->currentUser->hasPermission('access media overview');

    if (!$has_create_permission || !$has_overview_permission) {
      throw new AccessDeniedHttpException();
    }

    // Build the MediaLibraryState using the standalone opener so that after
    // the user saves the imported asset(s) the response redirects to the
    // media administration overview.
    $state = MediaLibraryState::create(
      AcquiaDamStandaloneOpener::OPENER_ID,
      [$media_type->id()],
      $media_type->id(),
      -1,
    );

    return [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['acquia-dam-standalone-add-form'],
      ],
      'library' => $this->libraryUiBuilder->buildUi($state),
      '#attached' => [
        'library' => [
          'media_library/ui',
          'acquia_dam/media_library.style',
        ],
      ],
    ];
  }

  /**
   * Title callback for the media add page.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type being created.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   The page title.
   */
  public function title(MediaTypeInterface $media_type): TranslatableMarkup {
    return $this->t('Add @type', ['@type' => $media_type->label()]);
  }

}
