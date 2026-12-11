<?php

declare(strict_types=1);

namespace Drupal\fee_schedule\Controller;

use Drupal\fee_schedule\FeeScheduleCsv;
use Drupal\media\MediaInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "Download current CSV" for editors (1.5.0).
 */
final class FeeScheduleDownload {

  /**
   * Sends the media item's current CSV file as a download.
   */
  public function download(MediaInterface $media): BinaryFileResponse {
    $file = FeeScheduleCsv::file($media);
    if ($file === NULL || !is_file($file->getFileUri())) {
      throw new NotFoundHttpException();
    }
    $response = new BinaryFileResponse($file->getFileUri(), 200, [
      'Content-Type' => 'text/csv; charset=utf-8',
      'Cache-Control' => 'private, no-store',
      'X-Content-Type-Options' => 'nosniff',
    ]);
    $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file->getFilename());
    return $response;
  }

}
