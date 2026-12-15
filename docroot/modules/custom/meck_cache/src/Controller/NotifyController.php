<?php

namespace Drupal\meck_cache\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\meck_cache\Notifier;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Receives "news or events changed" notices from the other sites.
 */
class NotifyController extends ControllerBase {

  /**
   * Refreshes this site's listings for the type in a signed notice.
   */
  public function receive(Request $request): JsonResponse {
    $data = json_decode((string) $request->getContent(), TRUE);
    $type = is_array($data) ? (string) ($data['type'] ?? '') : '';
    $ts = is_array($data) ? (int) ($data['ts'] ?? 0) : 0;
    $sig = is_array($data) ? (string) ($data['sig'] ?? '') : '';
    if (!Notifier::verify($type, $ts, $sig, \Drupal::time()->getCurrentTime())) {
      return new JsonResponse(['ok' => FALSE], 403);
    }
    Notifier::refreshLocal($type);
    return new JsonResponse(['ok' => TRUE, 'type' => $type], 202);
  }

}
