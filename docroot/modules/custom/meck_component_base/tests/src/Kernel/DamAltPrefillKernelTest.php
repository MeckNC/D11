<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use PHPUnit\Framework\Attributes\Group;

/**
 * Picking a DAM image fills the alt text from its DAM description (1.5.6).
 *
 * The DAM image bundle (acquia_dam_image) keeps the DAM description in
 * field_acquiadam_asset_descrip. The test builds the same field on an image
 * media type, so no DAM sign-in is needed. Like the IDE report (Mike, Nov 17
 * 3:41 PM ET), the DAM Alt Text field and the image alt hold the TITLE: the
 * alt must come from the description only, never the title.
 *
 * @group meck_component_base
 */
#[Group('meck_component_base')]
class DamAltPrefillKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'file', 'image', 'field', 'media', 'media_library', 'views', 'meck_component_base',
  ];

  /**
   * Media with a DAM description.
   */
  protected Media $described;

  /**
   * Media with an empty DAM description.
   */
  protected Media $blank;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['system', 'image', 'media', 'media_library']);
    $type = MediaType::create([
      'id' => 'acquia_dam_image',
      'label' => 'Acquia DAM Image',
      'source' => 'image',
    ]);
    $type->save();
    $source_field = $type->getSource()->createSourceField($type);
    $source_field->getFieldStorageDefinition()->save();
    $source_field->save();
    $type->set('source_configuration', ['source_field' => $source_field->getName()])->save();
    FieldStorageConfig::create([
      'field_name' => AltText::DESCRIPTION_FIELD,
      'entity_type' => 'media',
      'type' => 'string',
    ])->save();
    FieldConfig::create([
      'field_name' => AltText::DESCRIPTION_FIELD,
      'entity_type' => 'media',
      'bundle' => 'acquia_dam_image',
      'label' => 'Description',
    ])->save();
    // Stand-in for the Acquia DAM "Alt text" field (acquia_dam_alt_text).
    FieldStorageConfig::create([
      'field_name' => 'acquia_dam_alt_text',
      'entity_type' => 'media',
      'type' => 'string',
    ])->save();
    FieldConfig::create([
      'field_name' => 'acquia_dam_alt_text',
      'entity_type' => 'media',
      'bundle' => 'acquia_dam_image',
      'label' => 'Alt text',
    ])->save();
    $file = File::create(['uri' => 'public://statue.png']);
    file_put_contents('public://statue.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $file->save();
    $this->described = Media::create([
      'bundle' => 'acquia_dam_image',
      'name' => 'Lady Justice.png',
      $source_field->getName() => ['target_id' => $file->id(), 'alt' => 'Lady Justice'],
      'acquia_dam_alt_text' => 'Lady Justice',
      AltText::DESCRIPTION_FIELD => 'Photo of the Lady Justice Statue',
    ]);
    $this->described->save();
    $this->blank = Media::create([
      'bundle' => 'acquia_dam_image',
      'name' => 'County seal.png',
      $source_field->getName() => ['target_id' => $file->id(), 'alt' => 'County seal'],
      'acquia_dam_alt_text' => 'County seal',
      AltText::DESCRIPTION_FIELD => '',
    ]);
    $this->blank->save();
  }

  /**
   * The picker's refresh after a pick, as the "Update" button triggers it.
   *
   * @return array
   *   The ajax commands, as sent to the browser.
   */
  protected function refreshAfterPick(string $value): array {
    $form = [
      'card' => [
        'card_media' => [
          '#type' => 'meck_media_picker',
          '#allowed_bundles' => ['acquia_dam_image'],
          '#media_kind' => 'image',
          '#parents' => ['card', 'card_media'],
          '#array_parents' => ['card', 'card_media'],
          '#value' => ['target_id' => $value],
        ],
      ],
    ];
    $form_state = new FormState();
    $complete = [];
    $form['card']['card_media'] = MediaPicker::processPicker($form['card']['card_media'], $form_state, $complete);
    $trigger = $form['card']['card_media']['update'] + ['#array_parents' => ['card', 'card_media', 'update']];
    $form_state->setTriggeringElement($trigger);
    return MediaPicker::ajaxRefresh($form, $form_state)->getCommands();
  }

  /**
   * The meckAltPicked command in a response, or NULL.
   */
  protected function altCommand(array $commands): ?array {
    foreach ($commands as $command) {
      if (($command['command'] ?? '') === 'meckAltPicked') {
        return $command;
      }
    }
    return NULL;
  }

  /**
   * Picking a DAM image sends its DAM description as the alt text.
   */
  public function testPickSendsDamDescription(): void {
    $command = $this->altCommand($this->refreshAfterPick('media:' . $this->described->id()));
    $this->assertNotNull($command, 'The refresh after a pick tells the alt-text radios about the picked image.');
    $this->assertSame('Photo of the Lady Justice Statue', $command['alt']);
    $this->assertSame("Use the image's own alt text (shows: 'Photo of the Lady Justice Statue')", $command['label']);
    $this->assertSame('#' . $this->refreshWrapper(), $command['selector']);
  }

  /**
   * An empty DAM description keeps the alt text empty (the rule still applies).
   */
  public function testEmptyDescriptionKeepsAltEmpty(): void {
    $command = $this->altCommand($this->refreshAfterPick('media:' . $this->blank->id()));
    $this->assertNotNull($command);
    $this->assertSame('', $command['alt']);
    $this->assertSame("Use the image's own alt text (this image has none)", $command['label']);
    $this->assertSame("Alternative text: this image has no alt text of its own. Write alt text for this block, or choose Decorative.", (string) AltText::error(AltText::MEDIA, '', $command['alt'], TRUE));
  }

  /**
   * Removing the image tells the radios there is no picked image.
   */
  public function testRemoveClearsPickedAlt(): void {
    $command = $this->altCommand($this->refreshAfterPick(''));
    $this->assertNotNull($command);
    $this->assertSame('', $command['alt']);
    $this->assertFalse($command['picked']);
    $this->assertSame("Use the image's own alt text", $command['label']);
  }

  /**
   * Documents have no alt text: no alt command.
   */
  public function testDocumentPickerSendsNoAlt(): void {
    $form = [
      'doc' => [
        '#type' => 'meck_media_picker',
        '#allowed_bundles' => ['acquia_dam_image'],
        '#media_kind' => 'document',
        '#parents' => ['doc'],
        '#array_parents' => ['doc'],
        '#value' => ['target_id' => 'media:' . $this->described->id()],
      ],
    ];
    $form_state = new FormState();
    $complete = [];
    $form['doc'] = MediaPicker::processPicker($form['doc'], $form_state, $complete);
    $form_state->setTriggeringElement($form['doc']['update'] + ['#array_parents' => ['doc', 'update']]);
    $this->assertNull($this->altCommand(MediaPicker::ajaxRefresh($form, $form_state)->getCommands()));
  }

  /**
   * The radios carry the picked image's alt for "Write alt text" pre-fill.
   */
  public function testRadiosCarryMediaAlt(): void {
    $media_alt = AltText::mediaAlt($this->described);
    $this->assertSame('Photo of the Lady Justice Statue', $media_alt);
    $elements = AltText::elements('card_alt_mode', 'card_alt_text', '', '', $media_alt, ['id' => 'mhs-card-alt']);
    $this->assertSame('Photo of the Lady Justice Statue', $elements['card_alt_mode']['#attributes']['data-meck-alt-media']);
    $this->assertSame('', $elements['card_alt_text']['#default_value'], 'Saved text is not changed on the server.');
    $this->assertContains('meck_component_base/alt_text', $elements['card_alt_text']['#attached']['library']);
    $none = AltText::elements('a', 'b', '', '', '', ['picked' => FALSE]);
    $this->assertSame('', $none['a']['#attributes']['data-meck-alt-media']);
    $radios = ['#type' => 'radios', '#options' => array_flip(AltText::MODES)];
    $text = ['#type' => 'textfield', '#default_value' => 'Typed by the editor'];
    AltText::decorate($radios, $text, $media_alt, 'spec-alt');
    $this->assertSame('Photo of the Lady Justice Statue', $radios['#attributes']['data-meck-alt-media']);
    $this->assertSame('Typed by the editor', $text['#default_value']);
  }

  /**
   * The DAM description wins; the title is never used (Mike, 3:41 PM ET).
   */
  public function testDescriptionNeverTitle(): void {
    $this->assertSame('Photo of the Lady Justice Statue', AltText::mediaAlt($this->described), 'DAM image: the description, not the title in DAM Alt Text.');
    $this->assertSame('', AltText::mediaAlt($this->blank), 'Empty description: alt stays empty (no title from DAM Alt Text or the image alt).');
    $this->described->set(AltText::DESCRIPTION_FIELD, "  \n ")->save();
    $this->assertSame('', AltText::mediaAlt($this->described), 'Whitespace-only description counts as empty.');
    // Non-DAM image media: its own image alt still counts, but never its name.
    $type = MediaType::create(['id' => 'image', 'label' => 'Image', 'source' => 'image']);
    $type->save();
    $field = $type->getSource()->createSourceField($type);
    $field->getFieldStorageDefinition()->save();
    $field->save();
    $type->set('source_configuration', ['source_field' => $field->getName()])->save();
    $file = File::load($this->blank->get($this->blank->getSource()->getConfiguration()['source_field'])->target_id);
    $own = Media::create([
      'bundle' => 'image',
      'name' => 'courthouse.jpg',
      $field->getName() => ['target_id' => $file->id(), 'alt' => 'Courthouse steps at noon'],
    ]);
    $own->save();
    $this->assertSame('Courthouse steps at noon', AltText::mediaAlt($own));
    $named = Media::create([
      'bundle' => 'image',
      'name' => 'courthouse.jpg',
      $field->getName() => ['target_id' => $file->id(), 'alt' => 'courthouse'],
    ]);
    $named->save();
    $this->assertSame('', AltText::mediaAlt($named), 'An image alt that is just the media name (title) is no alt.');
  }

  /**
   * The picker loads the alt-text script that handles the command.
   */
  public function testPickerAttachesAltScript(): void {
    $form_state = new FormState();
    $complete = [];
    $element = [
      '#type' => 'meck_media_picker',
      '#allowed_bundles' => ['acquia_dam_image'],
      '#media_kind' => 'image',
      '#parents' => ['p'],
      '#value' => ['target_id' => ''],
    ];
    $element = MediaPicker::processPicker($element, $form_state, $complete);
    $this->assertContains('meck_component_base/alt_text', $element['#attached']['library']);
    $libraries = $this->container->get('library.discovery')->getLibraryByName('meck_component_base', 'alt_text');
    $this->assertContains('core/drupal.ajax', $libraries['dependencies']);
  }

  /**
   * The wrapper id the picker uses for "card][card_media".
   */
  protected function refreshWrapper(): string {
    return 'mmp-picker-card-card-media-wrapper';
  }

}
