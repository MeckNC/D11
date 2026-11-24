<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Controller;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\meck_not_found_feedback\HitRecorder;
use Drupal\meck_not_found_feedback\HitStorage;
use Drupal\meck_not_found_feedback\PiiScrubber;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Receives the page not found block's calls (POST, JSON).
 *
 * - action "hit": the block loaded. Confirms the server's hit (or saves one
 *   when the 404 came from a CDN cache) and returns a signed token.
 * - action "comment": the optional "What were you looking for?" text, added
 *   once to that hit within an hour, with personal information removed.
 *   When the page has no usable token (the "hit" call was refused by the
 *   hit flood limit, failed, or the token expired), the comment call sends
 *   the address instead and a hit is saved with the comment (1.0.2).
 *
 * Protection: JSON and same-origin only; the X-CSRF-Token header (core
 * _csrf_request_header_token) for signed-in users; a honeypot field; core
 * flood control per visitor per hour; 8 KB body limit. No IP address, user
 * ID or cookie is saved.
 */
final class SubmitController extends ControllerBase {

  public function __construct(
    protected HitRecorder $recorder,
    protected HitStorage $storage,
    protected TimeInterface $time,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('meck_not_found_feedback.recorder'),
      $container->get('meck_not_found_feedback.storage'),
      $container->get('datetime.time'),
    );
  }

  /**
   * Handles a call.
   */
  public function submit(Request $request): JsonResponse {
    if (!str_contains((string) $request->headers->get('Content-Type'), 'application/json')) {
      return $this->error('Unsupported content type.', 415);
    }
    $origin = (string) ($request->headers->get('Origin') ?: $request->headers->get('Referer'));
    if ($origin !== '' && $origin !== 'null' && parse_url($origin, PHP_URL_HOST) !== $request->getHost()) {
      return $this->error('Cross-site requests are not accepted.', 403);
    }
    $content = (string) $request->getContent();
    $data = strlen($content) <= 8192 ? json_decode($content, TRUE) : NULL;
    if (!is_array($data)) {
      return $this->error('Bad request.', 400);
    }
    $action = (string) ($data['action'] ?? '');
    return match ($action) {
      'hit' => $this->hit($data, $request),
      'comment' => $this->comment($data, $request),
      default => $this->error('Bad request.', 400),
    };
  }

  /**
   * The block loaded on a 404 page.
   */
  protected function hit(array $data, Request $request): JsonResponse {
    $path = $this->pagePath($data, $request);
    if ($path === NULL) {
      return $this->error('Bad request.', 400);
    }
    $marker = is_string($data['marker'] ?? NULL) ? mb_substr($data['marker'], 0, 128) : '';
    $referrer = is_string($data['referrer'] ?? NULL) ? $data['referrer'] : '';
    $hit = $this->recorder->recordBrowserHit($marker, $path, $referrer, $request);
    if (!$hit) {
      // Ignored path, bot or flood limit: nothing saved, no comment box.
      return $this->ok(['id' => 0, 'token' => '']);
    }
    return $this->ok([
      'id' => $hit['id'],
      'token' => $this->recorder->token($hit['id'], $hit['created']),
    ]);
  }

  /**
   * The reported 404 address, or NULL when it is not acceptable.
   *
   * The call comes from the 404 page itself: its address (Referer of this
   * call, when the browser sends the full address) must be the reported
   * path. A Referer of just the site root is what browsers send under
   * Referrer-Policy "origin" / "strict-origin"; it says nothing about the
   * path, so it is not held against the call.
   */
  protected function pagePath(array $data, Request $request): ?string {
    $path = is_string($data['path'] ?? NULL) ? $data['path'] : '';
    if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
      return NULL;
    }
    $page = (string) $request->headers->get('Referer', '');
    if ($page !== '') {
      $page_path = (string) parse_url($page, PHP_URL_PATH);
      $base = rtrim($request->getBasePath(), '/');
      if ($base !== '' && str_starts_with($page_path, $base . '/')) {
        $page_path = substr($page_path, strlen($base));
      }
      $origin_only = ($page_path === '' || $page_path === '/' || $page_path === $base . '/') && parse_url($page, PHP_URL_QUERY) === NULL;
      if (!$origin_only && rawurldecode($page_path) !== rawurldecode(explode('?', $path, 2)[0])) {
        return NULL;
      }
    }
    return $path;
  }

  /**
   * The optional comment.
   */
  protected function comment(array $data, Request $request): JsonResponse {
    // Honeypot: pretend it worked.
    if (trim((string) ($data['website'] ?? '')) !== '') {
      return $this->ok([]);
    }
    if (!$this->config('meck_not_found_feedback.settings')->get('comments_enabled')) {
      return $this->error('Comments are turned off.', 403);
    }
    $token = $this->recorder->parseToken(is_string($data['token'] ?? NULL) ? $data['token'] : '');
    $now = $this->time->getRequestTime();
    if ($token && $now - $token['created'] > HitRecorder::COMMENT_WINDOW) {
      $token = NULL;
    }
    // No usable token: the call must say which address it is about.
    $path = NULL;
    if (!$token) {
      $path = $this->pagePath($data, $request);
      if ($path === NULL) {
        return $this->error((string) $this->t('Sorry, this note can no longer be sent. Please reload the page and try again.'), 403);
      }
    }
    $comment = PiiScrubber::clean(is_string($data['comment'] ?? NULL) ? mb_substr($data['comment'], 0, 2000) : '');
    if ($comment === '') {
      return $this->error((string) $this->t('Please type what you were looking for.'), 400);
    }
    if (!$this->recorder->floodAllows(HitRecorder::FLOOD_COMMENT, $request)) {
      return $this->error((string) $this->t('You have sent a lot of notes in the last hour. Please try again later.'), 429);
    }
    if (!$token) {
      $referrer = is_string($data['referrer'] ?? NULL) ? $data['referrer'] : '';
      $hit = $this->recorder->recordCommentHit($path, $referrer, $request);
      if (!$hit) {
        return $this->error((string) $this->t('Sorry, we could not send your note. Please try again later.'), 403);
      }
      $token = $hit;
    }
    $row = $this->storage->load($token['id']);
    if (!$row || (int) $row->created !== $token['created'] || !$this->storage->addComment((int) $row->id, $comment)) {
      return $this->error((string) $this->t('We already have your note for this visit. Thank you!'), 409);
    }
    return $this->ok([]);
  }

  /**
   * A success reply.
   */
  protected function ok(array $data): JsonResponse {
    $response = new JsonResponse(['status' => 'ok'] + $data);
    $response->headers->set('Cache-Control', 'no-store, private');
    return $response;
  }

  /**
   * An error reply.
   */
  protected function error(string $message, int $code): JsonResponse {
    $response = new JsonResponse(['status' => 'error', 'message' => $message], $code);
    $response->headers->set('Cache-Control', 'no-store, private');
    return $response;
  }

}
