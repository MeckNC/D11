<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\ImageAltTextField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\Core\Url;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests mapping for alt text on images.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class AltTextMappingTest extends AcquiaDamKernelTestBase {

  /**
   * Tests alt text mapping.
   *
   * @param string $metadata_field
   *   Metadata field name.
   * @param string $expected_value
   *   Expected value.
   *
   * @dataProvider altTextTestProvider
   */
  #[DataProvider('altTextTestProvider')]
  public function testAltTextMapping(string $metadata_field, string $expected_value): void {
    $media_type = $this->createImageMediaType();
    $this->drupalSetUpCurrentUser([], [
      'access content',
      'administer media types',
    ]);
    $this->config('acquia_dam.settings')
      ->set('allowed_metadata', [$metadata_field => $metadata_field])
      ->save();

    $url = Url::fromRoute('entity.media_type.edit_form', [
      'media_type' => $media_type->id(),
    ]);
    $this->processRequest(Request::create($url->toString()));
    $response = $this->doFormSubmit($url->toString(), [
      'label' => $media_type->label(),
      'id' => $media_type->id(),
      'field_map' => [
        $metadata_field => 'acquia_dam_alt_text',
      ],
    ]);
    self::assertEquals(303, $response->getStatusCode());

    $sut = Media::create([
      'bundle' => $media_type->id(),
      MediaSourceField::SOURCE_FIELD_NAME => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $sut->save();
    $sut = $this->reloadEntity($sut);
    self::assertInstanceOf(MediaInterface::class, $sut);
    self::assertFalse($sut->get('acquia_dam_alt_text')->isEmpty());
    self::assertEquals($expected_value, $sut->get('acquia_dam_alt_text')->value);
  }

  /**
   * Tests that alt text values under the limit are stored verbatim.
   *
   * Saving must not rewrite whitespace or otherwise massage the value; the
   * only transformation applied is truncation of over-long values.
   *
   * @param string $input
   *   The alt text value to save.
   *
   * @dataProvider altTextVerbatimProvider
   */
  #[DataProvider('altTextVerbatimProvider')]
  public function testAltTextIsStoredVerbatim(string $input): void {
    $media_type = $this->createImageMediaType();

    $sut = Media::create([
      'bundle' => $media_type->id(),
      MediaSourceField::SOURCE_FIELD_NAME => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
      'acquia_dam_alt_text' => $input,
    ]);
    $sut->save();
    $sut = $this->reloadEntity($sut);
    self::assertInstanceOf(MediaInterface::class, $sut);
    self::assertSame($input, $sut->get('acquia_dam_alt_text')->value);
  }

  /**
   * Data provider for testAltTextIsStoredVerbatim.
   *
   * @return \Generator
   *   Data for testAltTextIsStoredVerbatim.
   */
  public static function altTextVerbatimProvider(): \Generator {
    yield 'plain' => ['A clean alt text'];
    yield 'repeated whitespace' => ['Two  spaces  kept'];
    yield 'leading and trailing spaces' => ['  padded  '];
    yield 'newline' => ["First line\nSecond line"];
  }

  /**
   * Tests that alt text longer than the field limit is truncated, not fatal.
   *
   * The original bug (#3611070) was an unhandled SQLSTATE[22001] on save. The
   * field stays a bounded string; over-long values are shortened rather than
   * allowed to blow up or to grow without limit.
   */
  public function testAltTextIsCappedNotFatal(): void {
    $media_type = $this->createImageMediaType();
    $max = ImageAltTextField::IMAGE_ALT_TEXT_MAX_LENGTH;

    $sut = Media::create([
      'bundle' => $media_type->id(),
      MediaSourceField::SOURCE_FIELD_NAME => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
      'acquia_dam_alt_text' => str_repeat('a', $max + 500),
    ]);
    $sut->save();
    $sut = $this->reloadEntity($sut);

    self::assertLessThanOrEqual($max, mb_strlen($sut->get('acquia_dam_alt_text')->value));
  }

  /**
   * Tests that the field carries a Length constraint for form validation.
   *
   * A string field gets this from StringItem::getConstraints(); string_long
   * would give no constraint at all, so over-long input would reach the
   * database instead of producing a validation error.
   */
  public function testAltTextHasLengthConstraint(): void {
    $media_type = $this->createImageMediaType();
    $max = ImageAltTextField::IMAGE_ALT_TEXT_MAX_LENGTH;

    $definition = $this->container->get('entity_field.manager')
      ->getFieldDefinitions('media', $media_type->id())['acquia_dam_alt_text'];
    self::assertEquals('string', $definition->getType());
    self::assertEquals($max, $definition->getSetting('max_length'));

    $sut = Media::create([
      'bundle' => $media_type->id(),
      MediaSourceField::SOURCE_FIELD_NAME => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $sut->set('acquia_dam_alt_text', str_repeat('b', $max + 1));
    $violations = $sut->get('acquia_dam_alt_text')->validate();
    self::assertGreaterThan(0, $violations->count());
  }

  /**
   * Tests that alt text uses the native single-line textfield widget.
   *
   * Keeping the field a string means core's string_textfield widget applies
   * with no custom plugin and no widget registry alterations.
   */
  public function testAltTextWidgetIsTextfield(): void {
    $media_type = $this->createImageMediaType();

    $form_display = $this->container->get('entity_display.repository')
      ->getFormDisplay('media', $media_type->id(), 'default');
    $form_display
      ->setComponent('acquia_dam_alt_text', [
        'type' => 'string_textfield',
        'region' => 'content',
      ])
      ->save();

    self::assertEquals(
      'string_textfield',
      $form_display->getRenderer('acquia_dam_alt_text')->getPluginId()
    );
  }

  /**
   * Data provider for testAltTextMapping.
   *
   * @return \Generator
   *   Data for testAltTextMapping.
   */
  public static function altTextTestProvider(): \Generator {
    yield ['description', 'Illustration of a rim, Clorox'];
    yield [
      'longtext',
      'A striking, cinematic close-up of a majestic male lion mid-roar, capturing the raw power and intensity of the king of the jungle. The lion is positioned at a slight angle, its massive jaws thrown wide open to reveal sharp, gleaming white teeth and a textured pink tongue. The force of the roar causes the surrounding skin on its muzzle to wrinkle and pull back, highlighting the flared nostrils and intense, focused eyes that convey wild ferocity. Surrounding its powerful head is a thick, voluminous mane that frames its face in a rich gradient of amber, tawny, and dark brown hues, appearing windswept from the energetic movement. The dramatic golden-hour lighting catches the edges of its golden fur and casts deep shadows that accentuate the muscular structure of its neck and shoulders. Tiny dust motes catch the light in the background, suggesting a dry, arid savanna environment. The shallow depth of field keeps the lion’s face in sharp focus, while the background blurs softly into earthy, golden tones, making the majestic beast the undeniable focal point of the image.',
    ];
  }

}
