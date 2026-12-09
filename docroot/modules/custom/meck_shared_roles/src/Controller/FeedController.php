<?php

declare(strict_types=1);

namespace Drupal\meck_shared_roles\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_shared_roles\SharedRoles;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * County's roles, workflow and workflow emails, for sites with the key.
 *
 * Not cached (the answer depends on the key header) and never public.
 */
final class FeedController implements ContainerInjectionInterface {

  public function __construct(private readonly SharedRoles $roles) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_shared_roles.sync'));
  }

  /**
   * The feed, or 404 / 403.
   */
  public function feed(Request $request): Response {
    $headers = ['Cache-Control' => 'no-store, private'];
    if (!$this->roles->isSource()) {
      return new JsonResponse(['format' => SharedRoles::FORMAT, 'error' => 'This site is not County.'], 404, $headers);
    }
    $key = $this->roles->feedKey();
    $given = (string) $request->headers->get(SharedRoles::HEADER, '');
    if ($key === '' || $given === '' || !hash_equals($key, $given)) {
      return new JsonResponse(['format' => SharedRoles::FORMAT, 'error' => 'Not allowed.'], 403, $headers);
    }
    return new JsonResponse($this->roles->feed(), 200, $headers);
  }

}
