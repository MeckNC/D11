<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Render\RenderContext;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests preprocess_media()'s CKEditor embed rendering.
 *
 * Covers the fix that made CKEditor <drupal-media> embeds honor the
 * acquia_dam_embed_code formatter settings (thumbnail_width, image_loading)
 * configured on the source field's view display.
 *
 * @coversDefaultClass \Drupal\acquia_dam\Hook\AcquiaDamThemeHooks
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AcquiaDamThemeHooksTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'filter',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'filter', 'media', 'media_library', 'acquia_dam']);
    $this->drupalSetUpCurrentUser([], ['view media']);
  }

  /**
   * Writes view display config directly.
   *
   * SetComponent() runs FormatterPluginManager::prepareConfiguration() which
   * calls array_intersect_key() and can strip settings in kernel test
   * environments. Writing raw config avoids this.
   */
  private function setDisplayConfig(string $bundle, array $content, array $hidden = []): void {
    $id = 'media.' . $bundle . '.default';
    $this->container->get('config.factory')->getEditable("core.entity_view_display.$id")
      ->setData([
        'langcode' => 'en',
        'status' => TRUE,
        'id' => $id,
        'targetEntityType' => 'media',
        'bundle' => $bundle,
        'mode' => 'default',
        'content' => $content,
        'hidden' => $hidden + [
          'acquia_dam_managed_image' => TRUE,
          'created' => TRUE,
          'langcode' => TRUE,
          'name' => TRUE,
          'thumbnail' => TRUE,
          'uid' => TRUE,
        ],
      ])
      ->save();
  }

  /**
   * Renders a <drupal-media> embed through the real media_embed filter.
   */
  protected function renderCkeditorEmbed(MediaInterface $media, string $embed_code_id): string {
    $dom = Html::load('<drupal-media data-entity-type="media"></drupal-media>');
    $xpath = new \DOMXPath($dom);
    $node = $xpath->query('//drupal-media')[0];
    $node->setAttribute('data-entity-uuid', $media->uuid());
    $node->setAttribute('data-embed-code-id', $embed_code_id);
    $text = Html::serialize($dom);

    $filter = $this->container->get('plugin.manager.filter')->createInstance('media_embed', [
      'status' => TRUE,
      'settings' => [
        'default_view_mode' => 'default',
        'allowed_view_modes' => ['default' => 'default'],
        'allowed_media_types' => [$media->bundle() => $media->bundle()],
      ],
    ]);
    $render_context = new RenderContext();
    $result = $this->container->get('renderer')->executeInRenderContext($render_context, function () use ($filter, $text) {
      return $filter->process($text, 'en')->merge(new BubbleableMetadata());
    });

    return $result->getProcessedText();
  }

  /**
   * Tests that the field formatter's image_loading setting is honored.
   *
   * @covers ::preprocessMedia
   */
  public function testCkeditorEmbedHonorsImageLoadingSetting(): void {
    $media_type = $this->createImageMediaType();
    $this->setDisplayConfig($media_type->id(), [
      'acquia_dam_asset_id' => [
        'type' => 'acquia_dam_embed_code',
        'label' => 'hidden',
        'settings' => [
          'embed_style' => 'original',
          'image_loading' => ['attribute' => 'eager'],
          'thumbnail_width' => 150,
        ],
        'third_party_settings' => [],
        'weight' => 0,
        'region' => 'content',
      ],
    ]);

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();

    $html = $this->renderCkeditorEmbed($media, 'original');
    self::assertStringContainsString('loading="eager"', $html);
  }

  /**
   * Tests that the field formatter's thumbnail_width setting is honored.
   *
   * @covers ::preprocessMedia
   */
  public function testCkeditorEmbedHonorsThumbnailWidthSetting(): void {
    $media_type = $this->createImageMediaType();
    $this->setDisplayConfig($media_type->id(), [
      'acquia_dam_asset_id' => [
        'type' => 'acquia_dam_embed_code',
        'label' => 'hidden',
        'settings' => [
          'embed_style' => 'remotely_referenced_thumbnail_image',
          'thumbnail_width' => 400,
          'image_loading' => ['attribute' => 'lazy'],
        ],
        'third_party_settings' => [],
        'weight' => 0,
        'region' => 'content',
      ],
    ]);

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();

    $html = $this->renderCkeditorEmbed($media, 'remotely_referenced_thumbnail_image');
    self::assertStringContainsString('w=400', $html);
  }

  /**
   * Tests that the per-embed data-embed-code-id overrides embed_style.
   *
   * @covers ::preprocessMedia
   */
  public function testCkeditorEmbedStyleOverrideTakesPrecedence(): void {
    $media_type = $this->createImageMediaType();
    $this->setDisplayConfig($media_type->id(), [
      'acquia_dam_asset_id' => [
        'type' => 'acquia_dam_embed_code',
        'label' => 'hidden',
        'settings' => [
          'embed_style' => 'original',
          'thumbnail_width' => 250,
          'image_loading' => ['attribute' => 'lazy'],
        ],
        'third_party_settings' => [],
        'weight' => 0,
        'region' => 'content',
      ],
    ]);

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();

    // Embed code ID overrides the display setting 'original' to thumbnail.
    $html = $this->renderCkeditorEmbed($media, 'remotely_referenced_thumbnail_image');
    self::assertStringContainsString('w=250', $html);
    self::assertStringNotContainsString('acquia-dam://', $html);
  }

  /**
   * Tests fallback when the display has no acquia_dam_embed_code component.
   *
   * @covers ::preprocessMedia
   */
  public function testCkeditorEmbedFallsBackWithoutDisplayComponent(): void {
    $media_type = $this->createImageMediaType();
    // Save display with the source field hidden — getComponent() returns NULL,
    // so the code falls back to EmbedCodeFactory::renderAsset() with defaults.
    $this->setDisplayConfig($media_type->id(), [], [
      'acquia_dam_asset_id' => TRUE,
    ]);

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();

    $html = $this->renderCkeditorEmbed($media, 'original');
    self::assertStringContainsString('loading="lazy"', $html);
  }

}
