<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\Core\Url;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests mapping for alt text on images.
 *
 * @group acquia_dam_kernel
 */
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
