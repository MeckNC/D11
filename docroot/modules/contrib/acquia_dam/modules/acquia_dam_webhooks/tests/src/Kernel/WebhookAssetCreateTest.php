<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Kernel;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam_webhooks\Plugin\QueueWorker\WebhookAssetCreate;
use Drupal\media\Entity\Media;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Kernel tests for WebhookAssetCreate and synchronous controller handling.
 *
 * @coversDefaultClass \Drupal\acquia_dam_webhooks\Plugin\QueueWorker\WebhookAssetCreate
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
#[RunTestsInSeparateProcesses]
class WebhookAssetCreateTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['acquia_dam_webhooks'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::state()->set('acquia_dam_webhooks.webhook_secret.asset_deleted', 'kernel-secret-asset-deleted');
    \Drupal::state()->set('acquia_dam_webhooks.webhook_secret.asset_version_added', 'kernel-secret-asset-version-added');
  }

  /**
   * Creates the asset-create queue worker instance.
   */
  private function getWorker(): WebhookAssetCreate {
    $worker = $this->container->get('plugin.manager.queue_worker')->createInstance('acquia_dam_webhook_asset_create');
    assert($worker instanceof WebhookAssetCreate);
    return $worker;
  }

  /**
   * Builds a webhook queue item with sensible defaults.
   */
  private function buildItem(array $overrides = []): array {
    return $overrides + [
      'event_type'          => 'asset_version_added',
      'asset_id'            => 'test-asset-uuid',
      'webhook_delivery_id' => 'delivery-' . uniqid(),
      'event_context'       => [],
      'date_created'        => '2026-06-03T10:00:00Z',
    ];
  }

  /**
   * Creates a DAM-backed media entity for the given asset ID.
   */
  private function createDamMedia(string $asset_id): Media {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle'                            => $media_type->id(),
      'name'                              => 'Test ' . $asset_id,
      'status'                            => 1,
      MediaSourceField::SOURCE_FIELD_NAME => ['asset_id' => $asset_id, 'version_id' => ''],
    ]);
    $media->save();
    return $media;
  }

  /**
   * Posts a signed webhook payload and returns the HTTP status code.
   */
  private function postWebhook(array $payload): int {
    $body    = json_encode($payload);
    $secret  = \Drupal::state()->get('acquia_dam_webhooks.webhook_secret.' . $payload['event_type'], '');
    $request = Request::create('/acquia-dam/webhook', 'POST', [], [], [], [
      'CONTENT_TYPE'                      => 'application/json',
      'HTTP_X_WIDEN_WEBHOOK_DELIVERY_SIGNATURE_SHA256' => hash_hmac('sha256', $body, $secret),
    ], $body);
    /** @var \Symfony\Component\HttpFoundation\Response $response */
    $response = $this->container->get('http_kernel')->handle($request);
    return $response->getStatusCode();
  }

  /**
   * A version event for an unknown asset is a no-op.
   */
  public function testAssetUpdatedNoMediaIsNoop(): void {
    $queue  = \Drupal::queue('acquia_dam_media_item_update');
    $before = $queue->numberOfItems();
    $this->getWorker()->processItem($this->buildItem(['asset_id' => 'nonexistent-uuid']));
    $this->assertSame($before, $queue->numberOfItems());
  }

  /**
   * The asset_version_added event is handled synchronously and not enqueued.
   */
  public function testAssetVersionAddedSyncsMedia(): void {
    // Use a fixture asset ID so mediaPresave can resolve is_asset_available.
    $this->createDamMedia('56ff14de-02cd-41b5-9a73-c917eab19abf');
    $status = $this->postWebhook([
      'event_type'          => 'asset_version_added',
      'asset_id'            => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      'webhook_delivery_id' => 'delivery-sync-' . uniqid(),
    ]);
    $this->assertSame(200, $status);
    // The controller handles asset_version_added synchronously via
    // handleAssetSync() — it should not enqueue a queue item.
    $queue = \Drupal::queue('acquia_dam_media_item_update');
    $this->assertSame(0, $queue->numberOfItems());
  }

  /**
   * The asset_deleted event unpublishes the referencing media entity.
   */
  public function testAssetDeletedUnpublishesMedia(): void {
    // Use a fixture asset ID so mediaPresave can resolve is_asset_available.
    $media = $this->createDamMedia('efb03f75-3c42-497b-baa9-5ec79d1f56af');
    $this->assertTrue($media->isPublished());
    $status = $this->postWebhook([
      'event_type'          => 'asset_deleted',
      'asset_id'            => 'efb03f75-3c42-497b-baa9-5ec79d1f56af',
      'webhook_delivery_id' => 'delivery-del-' . uniqid(),
    ]);
    $this->assertSame(200, $status);
    $reloaded = \Drupal::entityTypeManager()->getStorage('media')->loadUnchanged($media->id());
    $this->assertFalse($reloaded->isPublished());
  }

  /**
   * Duplicate delivery IDs are discarded on the second processing.
   */
  public function testDuplicateDeliveryDiscarded(): void {
    $delivery_id = 'dedup-delivery-uuid';
    $queue       = \Drupal::queue('acquia_dam_media_item_update');
    $worker      = $this->getWorker();
    $item        = $this->buildItem(['asset_id' => 'some-uuid', 'webhook_delivery_id' => $delivery_id]);
    $worker->processItem($item);
    $after_first = $queue->numberOfItems();
    $worker->processItem($item);
    $this->assertSame($after_first, $queue->numberOfItems());
  }

  /**
   * Malformed queue items are discarded without error.
   */
  public function testMalformedItemDiscarded(): void {
    $this->getWorker()->processItem(['asset_id' => 'uuid']);
    $this->getWorker()->processItem(['event_type' => 'asset_updated']);
    $this->addToAssertionCount(2);
  }

  /**
   * Configures an asset_created group filter restricted to given media types.
   *
   * @param string[] $media_types
   *   Allowed media bundle IDs for the group.
   * @param string $name
   *   The asset group name (must match the fixture's security.asset_groups).
   */
  private function configureAssetCreatedGroup(array $media_types, string $name = 'Demo Assets'): void {
    \Drupal::configFactory()->getEditable('acquia_dam_webhooks.settings')
      ->set('webhook_asset_created_allow_all', FALSE)
      ->set('webhook_asset_created_groups', [
        '11111111-1111-1111-1111-111111111111' => [
          'name' => $name,
          'media_types' => $media_types,
        ],
      ])
      ->save();
  }

  /**
   * Counts all media entities.
   */
  private function mediaCount(): int {
    return (int) \Drupal::entityTypeManager()->getStorage('media')->getQuery()
      ->accessCheck(FALSE)
      ->count()
      ->execute();
  }

  /**
   * The image fixture asset belonging to the "Demo Assets" group.
   */
  private const GROUPED_IMAGE_ASSET = '56ff14de-02cd-41b5-9a73-c917eab19abf';

  /**
   * A restricted group skips assets that resolve outside its media types.
   *
   * Covers the generic media-type fallback bypassing the group restriction.
   */
  public function testAssetCreatedSkippedWhenBundleNotInGroupMediaTypes(): void {
    // The asset resolves to image, but the group only allows video; the
    // resolver would otherwise fall back to the generic media type.
    $video = $this->createVideoMediaType();
    // A generic media type must exist so the resolver's fallback returns it —
    // exercising the guard rather than a plain "no bundle resolved" skip.
    $this->createGenericMediaType();
    $this->configureAssetCreatedGroup([$video->id()]);

    $before = $this->mediaCount();
    $this->getWorker()->processItem([
      'event_type' => 'asset_created',
      'asset_id' => self::GROUPED_IMAGE_ASSET,
      'webhook_delivery_id' => 'delivery-skip-' . uniqid(),
    ]);

    $this->assertSame($before, $this->mediaCount(), 'No media entity should be created when the resolved bundle is not in the group media types.');
  }

  /**
   * A restricted group imports an asset that resolves to an allowed media type.
   */
  public function testAssetCreatedImportedWhenBundleInGroupMediaTypes(): void {
    $image = $this->createImageMediaType();
    $this->configureAssetCreatedGroup([$image->id()]);

    $before = $this->mediaCount();
    $this->getWorker()->processItem([
      'event_type' => 'asset_created',
      'asset_id' => self::GROUPED_IMAGE_ASSET,
      'webhook_delivery_id' => 'delivery-import-' . uniqid(),
    ]);

    $this->assertSame($before + 1, $this->mediaCount(), 'A media entity should be created when the resolved bundle is allowed by the group.');
    $ids = \Drupal::entityTypeManager()->getStorage('media')->getQuery()
      ->accessCheck(FALSE)
      ->condition('bundle', $image->id())
      ->execute();
    $this->assertCount(1, $ids);
  }

}
