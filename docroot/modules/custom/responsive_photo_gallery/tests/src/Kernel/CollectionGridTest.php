<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_photo_gallery\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_dam_collections\CollectionSync;
use Drupal\responsive_photo_gallery\CollectionGridBuilder;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;

/**
 * Photo collection grid (1.7.0).
 *
 * The collection copies are written straight into the store, as a sync would.
 *
 * @group responsive_photo_gallery
 */
#[Group('responsive_photo_gallery')]
class CollectionGridTest extends KernelTestBase {

  use UserCreationTrait;

  const PARKS = '11111111-2222-3333-4444-555555555555';
  const EVENTS = '66666666-7777-8888-9999-000000000000';
  const EMPTY = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
  const UNREAD = 'ffffffff-0000-1111-2222-333333333333';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'file', 'image', 'field', 'filter', 'views', 'media', 'media_library', 'meck_component_base', 'meck_colors', 'responsive_photo_gallery'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installConfig(['system', 'user', 'image', 'media', 'media_library', 'meck_colors', 'responsive_photo_gallery']);
    \Drupal::service('module_installer')->install(['meck_dam_collections']);
    $this->setUpCurrentUser([], ['access content']);
  }

  /**
   * One collection copy.
   */
  protected function seed(string $id, string $title, array $raw): void {
    $items = [];
    foreach ($raw as $r) {
      $items[$r['id']] = CollectionSync::item([
        'id' => $r['id'],
        'version_id' => 'v',
        'filename' => $r['filename'],
        'released_and_not_expired' => $r['released'] ?? TRUE,
        'file_properties' => ['format' => 'JPEG', 'size_in_bytes' => 300000, 'image_properties' => ['width' => 2400, 'height' => 1600]],
        'metadata' => ['fields' => $r['meta'] ?? []],
        'embeds' => ['x' => ['url' => 'https://mecknc.widen.net/content/c' . $r['id'] . '/jpeg/' . $r['filename']]],
      ]);
    }
    \Drupal::service('meck_dam_collections.store')->saveSnapshot(['id' => $id, 'title' => $title, 'items' => $items, 'fetched' => 1797120000, 'hash' => 'x', 'missing' => FALSE]);
  }

  /**
   * Three collections: parks (two released), events (one), none released.
   */
  protected function seedAll(): void {
    $this->seed(self::PARKS, 'Park photos', [
      ['id' => 'a1', 'filename' => 'Park_1.jpg', 'meta' => ['altText' => ['Children on a slide'], 'photographer' => ['Ann Lee']]],
      ['id' => 'a2', 'filename' => 'Park_2.jpg'],
      ['id' => 'a3', 'filename' => 'Park_3.jpg', 'released' => FALSE],
    ]);
    $this->seed(self::EVENTS, 'Budget town hall', [
      ['id' => 'b1', 'filename' => 'Hall_1.jpg', 'meta' => ['altText' => ['Residents at the microphone']]],
    ]);
    $this->seed(self::EMPTY, 'Nothing released', [
      ['id' => 'e1', 'filename' => 'Hidden.jpg', 'released' => FALSE],
    ]);
  }

  /**
   * Renders a grid block with the given settings.
   */
  protected function renderGrid(array $configuration): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('responsive_photo_collection_grid', $configuration);
    $this->assertTrue($block->access(\Drupal::currentUser()));
    $build = $block->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Tiles, counts, sections, photos only in templates, no editor notes.
   */
  public function testGrid(): void {
    $this->seedAll();
    $html = $this->renderGrid([
      'heading' => 'Latest photo collections',
      'heading_level' => '2',
      'grid_key' => 'abcd1234',
      'items' => [
        ['collection' => self::PARKS, 'title' => '', 'cover' => '', 'section' => 'Parks'],
        ['collection' => self::EVENTS, 'title' => 'Town hall, Dec. 2', 'cover' => '', 'section' => 'Events'],
        ['collection' => self::EMPTY, 'title' => '', 'cover' => '', 'section' => ''],
      ],
    ]);
    $this->assertStringContainsString('Latest photo collections', $html);
    // Two tiles (the empty collection is left out for visitors).
    $this->assertSame(2, substr_count($html, 'data-rpg-cg-open='));
    $this->assertStringContainsString('Park photos', $html);
    $this->assertStringContainsString('Town hall, Dec. 2', $html);
    $this->assertStringNotContainsString('Nothing released', $html);
    // Section headings one level below the block heading.
    $this->assertMatchesRegularExpression('/<h3[^>]*rpg-cg__section meckco-heading-3[^>]*>\s*Parks/', $html);
    $this->assertStringContainsString('rpg-cg__title meckco-heading-5', $html);
    $this->assertMatchesRegularExpression('/<h3[^>]*rpg-cg__section[^>]*>\s*Events/', $html);
    // Counts: released photos only.
    $this->assertStringContainsString('2 photos', $html);
    $this->assertStringContainsString('1 photo', $html);
    $this->assertStringNotContainsString('Park_3.jpg', $html);
    // Tiles are buttons that open a dialog, hidden until the script runs.
    $this->assertMatchesRegularExpression('/<button type="button" class="rpg-cg__tile"[^>]*aria-haspopup="dialog"[^>]*hidden/', $html);
    // Overlay photos (alt and credit from the DAM) wait in <template>.
    $this->assertStringContainsString('data-rpg-alt="Children on a slide"', $html);
    $this->assertStringContainsString('Ann Lee', $html);
    $outside = preg_replace('#<template\b.*?</template>#s', '', $html);
    $this->assertStringNotContainsString('data-rpg-full', $outside);
    // Covers are lazy and decorative; the no-JS list links to full photos.
    $this->assertMatchesRegularExpression('/<img[^>]*alt=""[^>]*loading="lazy"|<img[^>]*loading="lazy"[^>]*alt=""/', $outside);
    $this->assertStringContainsString('rpg-cg__nojs', $outside);
    $this->assertStringContainsString('<dialog', $html);
    $this->assertStringContainsString('data-rpg-lb-thumbs', $html);
    $this->assertStringNotContainsString('role="note"', $html);
    // Deep-link ids: <grid>-<key>.
    $key = CollectionGridBuilder::key(self::PARKS, 0);
    $this->assertStringContainsString('id="rpg-cg-abcd1234-' . $key . '"', $html);
  }

  /**
   * Layout editors see notes for unread and empty collections.
   */
  public function testEditorNotes(): void {
    $this->seedAll();
    $this->setUpCurrentUser([], ['access content', 'administer blocks']);
    $html = $this->renderGrid([
      'grid_key' => 'n0tes000',
      'items' => [
        ['collection' => self::UNREAD, 'title' => 'Coming soon', 'cover' => '', 'section' => ''],
        ['collection' => self::EMPTY, 'title' => '', 'cover' => '', 'section' => ''],
      ],
    ]);
    $this->assertStringContainsString('has not been read from Acquia DAM yet', $html);
    $this->assertStringContainsString('no released photos', $html);
    // 1.7.1: no tiles for collections without photos, only the note.
    $this->assertStringNotContainsString('data-rpg-cg-open=', $html);
    $this->assertStringContainsString('Coming soon', $html);
  }

  /**
   * The form: rows for the saved collections, the kept cover, validation.
   */
  public function testForm(): void {
    $this->seedAll();
    $block = \Drupal::service('plugin.manager.block')->createInstance('responsive_photo_collection_grid', [
      'items' => [['collection' => self::PARKS, 'title' => '', 'cover' => '01234567-89ab-cdef-0123-456789abcdef', 'section' => '']],
    ]);
    $form_state = new FormState();
    $form = $block->blockForm([], $form_state);
    $this->assertArrayHasKey(2, $form['collections'], 'At least three rows.');
    $this->assertArrayHasKey('add', $form['collections']);
    $this->assertSame('01234567-89ab-cdef-0123-456789abcdef', $form['collections'][0]['cover']['keep']['#value'], 'Without the picker the saved cover is kept.');

    $form_state->setValues([
      'collections' => [
        0 => ['collection' => '', 'title' => '', 'cover' => ['keep' => ''], 'section' => ''],
      ],
      'display' => ['columns_wide' => 4, 'show_count' => 1],
    ]);
    $block->blockValidate($form, $form_state);
    $this->assertNotEmpty($form_state->getErrors(), 'At least one collection.');

    $form_state->clearErrors();
    $form_state->setValues([
      'collections' => [
        0 => ['collection' => 'Park photos [' . self::PARKS . ']', 'title' => 'Parks', 'cover' => ['keep' => ''], 'section' => 'Outdoors'],
        1 => ['collection' => self::EVENTS, 'title' => '', 'cover' => ['keep' => ''], 'section' => '', 'remove' => 1],
      ],
      'display' => ['columns_wide' => 4, 'show_count' => 1],
    ]);
    $block->blockValidate($form, $form_state);
    $this->assertSame([], $form_state->getErrors());
    $block->blockSubmit($form, $form_state);
    $config = $block->getConfiguration();
    $this->assertSame([['collection' => self::PARKS, 'title' => 'Parks', 'cover' => '', 'section' => 'Outdoors']], $config['items']);
    $this->assertSame(4, $config['columns_wide']);
    $this->assertMatchesRegularExpression('/^[0-9a-f]{8}$/', $config['grid_key']);
  }

  /**
   * Clean items: 30 at most, a collection ID each, a UUID cover or none.
   */
  public function testCleanItems(): void {
    $items = [];
    for ($i = 0; $i < 35; $i++) {
      $items[] = ['collection' => self::PARKS, 'title' => " A\n title ", 'cover' => 'media:5', 'section' => ''];
    }
    $items[] = ['collection' => 'not an id'];
    $clean = CollectionGridBuilder::cleanItems($items);
    $this->assertCount(30, $clean);
    $this->assertSame('A title', $clean[0]['title']);
    $this->assertSame('', $clean[0]['cover']);
    $this->assertSame([], CollectionGridBuilder::cleanItems([['collection' => 'x y']]));
  }

}
