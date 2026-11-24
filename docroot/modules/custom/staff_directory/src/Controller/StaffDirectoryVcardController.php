<?php

declare(strict_types=1);

namespace Drupal\staff_directory\Controller;

use Drupal\staff_directory\StaffDirectoryLinkedIn;
use Drupal\staff_directory\StaffDirectoryVcard;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Serves a signed "Save contact" vCard (1.1.6).
 *
 * Stateless: the link carries the fields and an HMAC signature. Anything
 * unsigned, tampered with or too long is a 404.
 */
final class StaffDirectoryVcardController {

  /**
   * Returns the vCard as a text/vcard attachment.
   */
  public function download(Request $request): Response {
    // all() so an array value (f[]=x) is a 404 too, not a 400.
    $q = $request->query->all();
    $fields = [];
    foreach (StaffDirectoryVcard::KEYS as $key) {
      $value = $q[$key] ?? '';
      if (!is_string($value) || strlen($value) > StaffDirectoryVcard::MAX_LENGTH) {
        throw new NotFoundHttpException();
      }
      $fields[$key] = $value;
    }
    $sig = $q['s'] ?? '';
    if (!is_string($sig) || !StaffDirectoryVcard::verify($fields, $sig)) {
      throw new NotFoundHttpException();
    }
    $name = trim($fields['f'] . ' ' . $fields['l']);
    if ($name === '' || ($fields['p'] === '' && $fields['e'] === '')) {
      throw new NotFoundHttpException();
    }
    $body = StaffDirectoryVcard::build($fields['f'], $fields['l'], $fields['t'], $fields['d'], $fields['p'], $fields['e'], StaffDirectoryLinkedIn::normalize($fields['u']) ?? '');
    $response = new Response($body, 200, [
      'Content-Type' => 'text/vcard; charset=utf-8',
      'Content-Disposition' => 'attachment; filename="' . StaffDirectoryVcard::filename($name) . '"',
      'X-Content-Type-Options' => 'nosniff',
    ]);
    // The body depends only on the signed URL, so it is safe to share-cache.
    $response->setPublic();
    $response->setMaxAge(86400);
    $response->setExpires(new \DateTimeImmutable('+1 day'));
    return $response;
  }

}
