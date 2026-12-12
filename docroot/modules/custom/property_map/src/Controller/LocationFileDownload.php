<?php

declare(strict_types=1);

namespace Drupal\property_map\Controller;

use Drupal\media\MediaInterface;
use Drupal\property_map\DirectoryCsv;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "Download current CSV" for editors (1.4.0).
 */
final class LocationFileDownload {

  /**
   * Sends the media item's current CSV file as a download.
   */
  public function download(MediaInterface $media): BinaryFileResponse {
    $read = DirectoryCsv::read($media);
    if ($read['error'] !== '') {
      throw new NotFoundHttpException();
    }
    $response = new BinaryFileResponse($read['file']->getFileUri(), 200, [
      'Content-Type' => 'text/csv; charset=utf-8',
      'Cache-Control' => 'private, no-store',
      'X-Content-Type-Options' => 'nosniff',
    ]);
    $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $read['file']->getFilename(), 'locations.csv');
    return $response;
  }

}
