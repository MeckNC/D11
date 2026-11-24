<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_layouts\Exchange\SpacingExchange;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Downloads the current spacing as a JSON file.
 */
final class SpacingDownloadController implements ContainerInjectionInterface {

  public function __construct(private readonly SpacingExchange $exchange) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_layouts.spacing_exchange'));
  }

  public function __invoke(): Response {
    $response = new Response($this->exchange->encode($this->exchange->export()), 200, [
      'Content-Type' => 'application/json',
      'Cache-Control' => 'private, no-store',
    ]);
    $response->headers->set('Content-Disposition',
      $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $this->exchange->fileName()));
    return $response;
  }

}
