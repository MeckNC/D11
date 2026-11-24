<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\ravnur_live_stream\StatusChangeLogger;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Download or clear the live-status change log.
 */
final class StatusLogController implements ContainerInjectionInterface {

  use StringTranslationTrait;

  public function __construct(
    protected StatusChangeLogger $statusChangeLogger,
    protected FileSystemInterface $fileSystem,
    protected MessengerInterface $messenger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('ravnur_live_stream.status_change_logger'),
      $container->get('file_system'),
      $container->get('messenger'),
    );
  }

  /**
   * Streams the text log as an attachment.
   */
  public function download(): Response {
    $uri = $this->statusChangeLogger->logUri();
    if ($uri === '' || !$this->statusChangeLogger->logExists()) {
      throw new NotFoundHttpException();
    }
    $path = $this->fileSystem->realpath($uri) ?: $uri;
    if (!is_file($path)) {
      throw new NotFoundHttpException();
    }
    $response = new BinaryFileResponse($path);
    $response->headers->set('Content-Type', 'text/plain; charset=UTF-8');
    $response->setContentDisposition('attachment', 'ravnur-status-changes.log');
    return $response;
  }

  /**
   * Clears the text log and remembered baselines, then returns to settings.
   */
  public function clear(): RedirectResponse {
    $this->statusChangeLogger->clearLog();
    $this->statusChangeLogger->resetBaselines();
    $this->messenger->addStatus($this->t('The live-status change log was cleared. The next successful check will write a new baseline.'));
    return new RedirectResponse(Url::fromRoute('ravnur_live_stream.settings')->toString());
  }

}
