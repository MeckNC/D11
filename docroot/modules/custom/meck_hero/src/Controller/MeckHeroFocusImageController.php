<?php

declare(strict_types=1);

namespace Drupal\meck_hero\Controller;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\meck_hero\MeckHeroMedia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Serves the hero photo from this site for "Photo focus".
 *
 * Face detection runs in the editor's browser and has to read the photo's
 * pixels, which a browser only allows for same-site images. Acquia DAM
 * (Widen) photos are on another domain, so this route fetches the photo here
 * and streams it back. Local photos are streamed too (they may sit on a CDN
 * or another file host).
 *
 * Locked down: editors only (see access()), a CSRF token in the link (only
 * this site's block form can make a working link), only image media that the
 * editor can view, at most 1600 pixels wide (big enough to find small faces
 * in a group photo), and only the URL this module builds for that media (never a URL from the request). Any problem is
 * a 404; the form then says "Could not read this photo; drag the dot to set
 * focus."
 */
final class MeckHeroFocusImageController {

  /**
   * The width served (pixels; smaller photos are served as they are).
   */
  const WIDTH = 1600;

  /**
   * The largest photo streamed, in bytes.
   */
  const MAX_BYTES = 8 * 1024 * 1024;

  /**
   * Image types that are streamed.
   */
  const TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'];

  /**
   * Permissions that let someone use the route.
   *
   * The block form is reached from Layout Builder (default layouts or
   * overrides) or from Block layout, so any of these is enough.
   */
  public static function access(AccountInterface $account, ?MediaInterface $media = NULL): AccessResultInterface {
    $allowed = $account->hasPermission('configure any layout') || $account->hasPermission('administer blocks');
    if (!$allowed) {
      foreach ($account->getRoles() as $rid) {
        $role = \Drupal::entityTypeManager()->getStorage('user_role')->load($rid);
        foreach ($role ? $role->getPermissions() : [] as $permission) {
          if (preg_match('/^configure (all|editable) .+ layout overrides$/', $permission)) {
            $allowed = TRUE;
            break 2;
          }
        }
      }
    }
    $result = AccessResult::allowedIf($allowed)->cachePerPermissions();
    if (!$allowed || !$media instanceof MediaInterface) {
      return $result;
    }
    return $result->andIf($media->access('view', $account, TRUE));
  }

  /**
   * Streams an image media item, at most 1600 pixels wide.
   */
  public function image(MediaInterface $media): Response {
    $type = \Drupal::entityTypeManager()->getStorage('media_type')->load($media->bundle());
    if (!$type instanceof MediaTypeInterface || !MeckHeroMedia::isImageMediaType($type)) {
      throw new NotFoundHttpException();
    }
    $logger = \Drupal::logger('meck_hero');
    $context = ['@id' => $media->id(), '@label' => $media->label()];

    // 1. A local image file (or a downloaded DAM asset), scaled down.
    $field = MeckHeroMedia::localImageFieldName($type);
    $item = ($field !== NULL && $media->hasField($field)) ? $media->get($field)->first() : NULL;
    if ($item instanceof FileItem && $item->entity instanceof FileInterface && MeckHeroMedia::fileIsReadable($item->entity)) {
      $response = $this->fileResponse($item->entity);
      if ($response) {
        return $response;
      }
    }

    // 2. Acquia DAM: the uncropped Widen CDN rendition (w=1600), fetched
    // server side.
    if (MeckHeroMedia::isDamImageType($type)) {
      $original = MeckHeroMedia::damOriginal($media);
      $url = $original ? MeckHeroMedia::damUrl($original, self::WIDTH) : '';
      if (preg_match('#^https://#', $url)) {
        $response = $this->remoteResponse($url, $context);
        if ($response) {
          return $response;
        }
      }
    }

    // 3. The media thumbnail.
    $thumb = $media->hasField('thumbnail') ? $media->get('thumbnail')->first() : NULL;
    if ($thumb instanceof FileItem && $thumb->entity instanceof FileInterface && MeckHeroMedia::fileIsReadable($thumb->entity)) {
      $response = $this->fileResponse($thumb->entity);
      if ($response) {
        return $response;
      }
    }
    $logger->notice('Photo focus: media @id "@label" could not be read for face detection.', $context);
    throw new NotFoundHttpException();
  }

  /**
   * Streams a local file, scaled to 1600 pixels wide when it is wider.
   */
  protected function fileResponse(FileInterface $file): ?Response {
    if (!$file->access('view', NULL, TRUE)->isAllowed()) {
      return NULL;
    }
    $uri = (string) $file->getFileUri();
    $scheme = StreamWrapperManager::getScheme($uri);
    $wrapper = $scheme ? \Drupal::service('stream_wrapper_manager')->getViaScheme($scheme) : FALSE;
    // Only files Drupal stores (public, private and similar), not remote
    // wrappers such as acquia-dam:// (handled by remoteResponse()).
    if (!$wrapper || !($wrapper::getType() & StreamWrapperInterface::WRITE_VISIBLE)) {
      return NULL;
    }
    $path = $uri;
    $info = @getimagesize($uri);
    if ($info && (int) $info[0] > self::WIDTH) {
      // An unsaved image style: a scale-only copy in temporary://, named
      // after the file and its last change, never shown to visitors.
      $style = ImageStyle::create(['name' => 'meck_hero_focus', 'label' => 'Meck hero focus']);
      $style->addImageEffect(['id' => 'image_scale', 'data' => ['width' => self::WIDTH, 'height' => NULL, 'upscale' => FALSE], 'weight' => 0]);
      if (!$style->supportsUri($uri)) {
        return NULL;
      }
      $ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION)) ?: 'jpg';
      $derivative = 'temporary://meck_hero/focus-' . $file->id() . '-' . (int) $file->getChangedTime() . '-' . self::WIDTH . '.' . $ext;
      if (!file_exists($derivative) && !$style->createDerivative($uri, $derivative)) {
        return NULL;
      }
      $path = $derivative;
    }
    $mime = (string) \Drupal::service('file.mime_type.guesser')->guessMimeType($path);
    $size = @filesize($path);
    if (!in_array($mime, self::TYPES, TRUE) || $size === FALSE || $size > self::MAX_BYTES) {
      return NULL;
    }
    $response = new StreamedResponse(static function () use ($path): void {
      $in = @fopen($path, 'rb');
      if ($in) {
        fpassthru($in);
        fclose($in);
      }
    }, 200, ['Content-Type' => $mime, 'Content-Length' => (string) $size]);
    return $this->privateHeaders($response);
  }

  /**
   * Fetches a DAM photo and returns it, or NULL when that fails.
   */
  protected function remoteResponse(string $url, array $context): ?Response {
    try {
      $result = \Drupal::httpClient()->request('GET', $url, [
        'timeout' => 10,
        'connect_timeout' => 5,
        'allow_redirects' => ['max' => 3, 'protocols' => ['https']],
        'headers' => ['Accept' => 'image/avif,image/webp,image/jpeg,image/png,image/*;q=0.8'],
        'stream' => TRUE,
        'http_errors' => FALSE,
      ]);
      if ($result->getStatusCode() !== 200) {
        throw new \RuntimeException('HTTP ' . $result->getStatusCode());
      }
      $mime = strtolower(trim(explode(';', $result->getHeaderLine('Content-Type'))[0]));
      if (!in_array($mime, self::TYPES, TRUE)) {
        throw new \RuntimeException('not an image (' . $mime . ')');
      }
      $length = $result->getHeaderLine('Content-Length');
      if ($length !== '' && (int) $length > self::MAX_BYTES) {
        throw new \RuntimeException('too large');
      }
      $body = $result->getBody();
      $data = '';
      while (!$body->eof()) {
        $data .= $body->read(65536);
        if (strlen($data) > self::MAX_BYTES) {
          throw new \RuntimeException('too large');
        }
      }
    }
    catch (\Throwable $e) {
      \Drupal::logger('meck_hero')->notice('Photo focus: the Acquia DAM photo for media @id "@label" could not be fetched: @message', $context + ['@message' => $e->getMessage()]);
      return NULL;
    }
    return $this->privateHeaders(new Response($data, 200, ['Content-Type' => $mime]));
  }

  /**
   * Editor-only image: not shared-cached, not sniffed, same-site only.
   */
  protected function privateHeaders(Response $response): Response {
    $response->setPrivate();
    $response->setMaxAge(300);
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
    $response->headers->set('Content-Disposition', 'inline');
    return $response;
  }

}
