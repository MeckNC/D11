<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Exception;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use Psr\Log\LoggerInterface;

/**
 * Translates raw Guzzle / PHP exceptions into typed DAM API exceptions.
 *
 * Extracted from AcquiaDamClient so that any class that makes DAM HTTP calls
 * (including submodule clients) can reuse the same exception-mapping logic
 * without depending on AcquiaDamClient directly.
 */
class DamExceptionHandler {

  /**
   * Constructs a DamExceptionHandler.
   *
   * @param \Psr\Log\LoggerInterface $logger
   *   The DAM logger channel.
   */
  public function __construct(private readonly LoggerInterface $logger) {}

  /**
   * Logs the exception and re-throws it as a typed DAM exception.
   *
   * @param \Exception $exception
   *   The raw exception to translate.
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   */
  public function handle(\Exception $exception): never {
    $this->logger->error($exception->getMessage());

    if ($exception instanceof ClientException) {
      $response = $exception->getResponse();
      $status   = $response->getStatusCode();
      $message  = "API responded with status: $status. If the issue persist contact the site admin. Error message: {$exception->getMessage()}";

      if ($status === 401) {
        $message = 'Unable to finish request due to authorization errors. If the issue persist contact the site admin.';
      }
      if ($status === 408) {
        $message = 'Request timed out while trying to connect DAM API. If the issue persist contact the site admin.';
      }

      throw new DamClientException($message, $status, $exception);
    }

    if ($exception instanceof ConnectException) {
      throw new DamConnectException('Unable to complete network request.', $exception->getCode(), $exception);
    }

    throw new DamServerException($exception->getMessage(), $exception->getCode(), $exception);
  }

}
