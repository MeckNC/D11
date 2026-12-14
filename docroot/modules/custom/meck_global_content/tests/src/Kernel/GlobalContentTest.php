<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_global_content\Kernel;

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\KernelTests\KernelTestBase;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\meck_global_content\GlobalContent;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Www shares blocks and redirects; another site copies them on sync.
 */
#[Group('meck_global_content')]
#[RunTestsInSeparateProcesses]
class GlobalContentTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    // Drupal 11.5 moved the text_with_summary field type (basic block body).
    'text_with_summary',
    'filter',
    'link',
    'path_alias',
    'block',
    'block_content',
    'redirect',
    'meck_fontawesome',
    'meck_global_content',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('block_content');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('redirect');
    $this->installConfig(['filter', 'block_content']);
    BlockContentType::create(['id' => 'basic', 'label' => 'Basic'])->save();
    FieldStorageConfig::create(['field_name' => 'body', 'entity_type' => 'block_content', 'type' => 'text_with_summary'])->save();
    FieldConfig::create([
      'field_name' => 'body',
      'entity_type' => 'block_content',
      'bundle' => 'basic',
      'label' => 'Body',
    ])->save();
  }

  /**
   * Www's feed, then a copy on another site, then an update.
   */
  public function testShareAndSync(): void {
    $this->setSetting('meck_fontawesome_role', 'source');
    $block = BlockContent::create([
      'type' => 'basic',
      'info' => 'County Subscriptions',
      'reusable' => TRUE,
      'body' => ['value' => '<p>Sign up for county news.</p>', 'format' => 'plain_text'],
    ]);
    $block->save();
    $global = $this->container->get('meck_global_content.sync');
    $this->assertTrue($global->saveShared([$block->uuid(), 'not-a-uuid'], GlobalContent::parseRedirects("/privacy => https://www.mecknc.gov/privacy\nbad line\n/x => http://insecure")));
    $feed = $global->feed();
    $this->assertSame(GlobalContent::FORMAT, $feed['format']);
    $this->assertCount(1, $feed['blocks']);
    $this->assertSame('County Subscriptions', $feed['blocks'][0]['info']);
    $this->assertSame([['from' => '/privacy', 'to' => 'https://www.mecknc.gov/privacy']], $feed['redirects']);
    $this->assertSame('This is www: it shares content, it does not copy it.', $global->sync()['message']);

    // Another site: the block is copied with the same UUID.
    $json = json_encode($feed);
    $block->delete();
    $this->setSetting('meck_fontawesome_role', 'subscriber');
    $this->setSetting('meck_fontawesome_source_url', 'https://www.example.gov');
    $feed['blocks'][0]['fields']['body']['values'][0]['value'] = '<p>Updated.</p>';
    $mock = new MockHandler([
      new Response(200, ['Content-Type' => 'application/json'], $json),
      new Response(200, ['Content-Type' => 'application/json'], json_encode($feed)),
      new Response(500, [], ''),
    ]);
    $this->container->set('http_client', new Client(['handler' => HandlerStack::create($mock)]));
    $this->container->set('meck_global_content.sync', NULL);
    $global = $this->container->get('meck_global_content.sync');
    $this->assertNull($global->feed());

    $result = $global->sync();
    $this->assertTrue($result['ok']);
    $this->assertContains('added block "County Subscriptions"', $result['report']);
    $this->assertContains('added redirect /privacy → https://www.mecknc.gov/privacy', $result['report']);
    $copies = $this->container->get('entity_type.manager')->getStorage('block_content')->loadByProperties(['uuid' => $feed['blocks'][0]['uuid']]);
    $copy = reset($copies);
    $this->assertSame('<p>Sign up for county news.</p>', $copy->get('body')->value);
    $this->assertTrue($global->isShared($copy->uuid()));

    $result = $global->sync();
    $this->assertContains('updated block "County Subscriptions"', $result['report']);
    $this->assertNotContains('added redirect /privacy → https://www.mecknc.gov/privacy', $result['report']);
    $copies = $this->container->get('entity_type.manager')->getStorage('block_content')->loadByProperties(['uuid' => $feed['blocks'][0]['uuid']]);
    $this->assertSame('<p>Updated.</p>', reset($copies)->get('body')->value);

    // Www down: nothing changes.
    $result = $global->sync();
    $this->assertFalse($result['ok']);
    $this->assertTrue($global->isShared($copy->uuid()));
  }

  /**
   * Feeds that are not right are refused whole.
   */
  public function testValidate(): void {
    $this->assertNull(GlobalContent::validateFeed(['format' => 'x']));
    $this->assertNull(GlobalContent::validateFeed([
      'format' => GlobalContent::FORMAT,
      'blocks' => [['uuid' => 'bad', 'bundle' => 'basic', 'info' => 'x', 'fields' => []]],
      'redirects' => [],
    ]));
    $this->assertNull(GlobalContent::validateFeed([
      'format' => GlobalContent::FORMAT,
      'blocks' => [
        [
          'uuid' => '0b1c1a3e-5a6b-4c7d-8e9f-0a1b2c3d4e5f',
          'bundle' => 'basic',
          'info' => 'x',
          'fields' => ['../evil' => ['values' => []]],
        ],
      ],
      'redirects' => [],
    ]));
  }

}
