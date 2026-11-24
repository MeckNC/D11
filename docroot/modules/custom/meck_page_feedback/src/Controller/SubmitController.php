<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback\Controller;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\PrivateKey;
use Drupal\Core\Site\Settings;
use Drupal\meck_page_feedback\FeedbackPlacement;
use Drupal\meck_page_feedback\FeedbackStorage;
use Drupal\node\NodeInterface;
use Drupal\path_alias\AliasManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Receives widget responses (POST, JSON).
 *
 * Protection:
 * - CSRF: the route requires the X-CSRF-Token header (core
 *   _csrf_request_header_token), checked for signed-in users; JSON only and
 *   same-origin only, so a cross-site form cannot post here.
 * - Honeypot: a hidden "website" field. When filled, the reply is "ok" but
 *   nothing is saved.
 * - Flood control (core): a per-visitor hourly limit, and at most 3 votes an
 *   hour for the same page.
 * - The page is read from the node (or checked as a local path); the
 *   comment is scrubbed of personal information before it is saved.
 * No name, email, IP address or user ID is stored with the response.
 */
final class SubmitController extends ControllerBase {

  /**
   * Seconds a response can get its follow-up (reasons and/or comment).
   */
  public const DETAILS_WINDOW = 3600;

  public function __construct(
    protected FeedbackStorage $storage,
    protected FeedbackPlacement $placement,
    protected FloodInterface $flood,
    protected PrivateKey $privateKey,
    protected AliasManagerInterface $aliasManager,
    ConfigFactoryInterface $config_factory,
  ) {
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('meck_page_feedback.storage'),
      $container->get('meck_page_feedback.placement'),
      $container->get('flood'),
      $container->get('private_key'),
      $container->get('path_alias.manager'),
      $container->get('config.factory'),
    );
  }

  /**
   * Handles a vote or the follow-up details of a vote.
   */
  public function submit(Request $request): JsonResponse {
    if (!str_contains((string) $request->headers->get('Content-Type'), 'application/json')) {
      return $this->error('Unsupported content type.', 415);
    }
    $origin = (string) ($request->headers->get('Origin') ?: $request->headers->get('Referer'));
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== $request->getHost()) {
      return $this->error('Cross-site requests are not accepted.', 403);
    }
    $data = json_decode((string) $request->getContent(), TRUE);
    if (!is_array($data) || strlen((string) $request->getContent()) > 8192) {
      return $this->error('Bad request.', 400);
    }
    // Honeypot: pretend it worked.
    if (trim((string) ($data['website'] ?? '')) !== '') {
      return $this->ok(['id' => 0, 'token' => '']);
    }

    $config = $this->config('meck_page_feedback.settings');
    $limit = max(1, (int) ($config->get('flood_limit') ?: 20));
    if (!$this->flood->isAllowed('meck_page_feedback.submit', $limit, 3600)) {
      return $this->error((string) $this->t('We already have your feedback. Thank you!'), 429);
    }

    $action = (string) ($data['action'] ?? 'vote');
    if ($action === 'details') {
      return $this->details($data);
    }

    [$entity_type, $entity_id, $path, $langcode] = $this->target($data);
    if ($path === NULL) {
      return $this->error('Unknown page.', 400);
    }
    $page_key = 'meck_page_feedback.page.' . ($entity_id ? 'node' . $entity_id : hash('crc32b', $path));
    if (!$this->flood->isAllowed($page_key, 3, 3600)) {
      return $this->error((string) $this->t('We already have your feedback for this page. Thank you!'), 429);
    }
    $this->flood->register('meck_page_feedback.submit', 3600);
    $this->flood->register($page_key, 3600);

    $helpful = !empty($data['helpful']) && (string) $data['helpful'] !== '0';
    $created = \Drupal::time()->getRequestTime();
    $id = $this->storage->insert([
      'entity_type' => $entity_type,
      'entity_id' => $entity_id,
      'path' => $path,
      'langcode' => $langcode,
      'helpful' => $helpful,
      'created' => $created,
    ]);
    // Both votes get a signed token so the same visitor can add the
    // optional follow-up once (Yes: comment only; No: reasons and comment).
    return $this->ok([
      'id' => $id,
      'token' => $this->token($id, $created),
    ]);
  }

  /**
   * Adds the follow-up: reasons (No only) and a comment.
   */
  protected function details(array $data): JsonResponse {
    $id = (int) ($data['id'] ?? 0);
    $row = $id ? $this->storage->load($id) : NULL;
    $now = \Drupal::time()->getRequestTime();
    if (!$row || !hash_equals($this->token($id, (int) $row->created), (string) ($data['token'] ?? '')) || $now - (int) $row->created > self::DETAILS_WINDOW) {
      return $this->error('This response can no longer be changed.', 403);
    }
    $this->flood->register('meck_page_feedback.submit', 3600);
    $reasons = is_array($data['reasons'] ?? NULL) ? array_slice($data['reasons'], 0, 10) : [];
    $comment = is_string($data['comment'] ?? NULL) ? mb_substr($data['comment'], 0, 2000) : '';
    if (!$this->storage->addDetails($id, $reasons, $comment)) {
      return $this->error('This response can no longer be changed.', 403);
    }
    return $this->ok(['id' => $id]);
  }

  /**
   * The page the vote is about: [entity_type, entity_id, path, langcode].
   *
   * Node votes take the path from the node (alias), never from the browser.
   * Other pages must send a local path that exists.
   */
  protected function target(array $data): array {
    $langcode = $this->languageManager()->getCurrentLanguage()->getId();
    if (($data['entity_type'] ?? '') === 'node' && ctype_digit((string) ($data['entity_id'] ?? ''))) {
      $node = $this->entityTypeManager()->getStorage('node')->load((int) $data['entity_id']);
      if ($node instanceof NodeInterface && $node->access('view')) {
        return ['node', (int) $node->id(), $this->placement->nodePath($node), $node->language()->getId()];
      }
      return ['', 0, NULL, $langcode];
    }
    $path = (string) ($data['path'] ?? '');
    $path = '/' . ltrim((string) parse_url($path, PHP_URL_PATH), '/');
    if (strlen($path) > 255 || preg_match('/[^\x21-\x7E]/', $path) || str_starts_with($path, '//')) {
      return ['', 0, NULL, $langcode];
    }
    $validator = \Drupal::service('path.validator');
    $url = $validator->getUrlIfValidWithoutAccessCheck($path);
    if (!$url || !$url->isRouted()) {
      return ['', 0, NULL, $langcode];
    }
    if ($url->getRouteName() === 'entity.node.canonical') {
      return $this->target(['entity_type' => 'node', 'entity_id' => (string) ($url->getRouteParameters()['node'] ?? '')]);
    }
    return ['', 0, $this->aliasManager->getAliasByPath($path), $langcode];
  }

  /**
   * Signed token that lets the same visitor add details to their vote.
   */
  protected function token(int $id, int $created): string {
    return Crypt::hmacBase64($id . ':' . $created, $this->privateKey->get() . Settings::getHashSalt());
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
