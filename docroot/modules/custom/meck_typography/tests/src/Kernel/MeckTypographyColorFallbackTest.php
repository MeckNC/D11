<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use Drupal\meck_typography\PaletteColor;
use PHPUnit\Framework\Attributes\Group;

/**
 * Without meck_colors the Color fields stay hex boxes (1.0.9, as 1.0.8).
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyColorFallbackTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
    $this->installEntitySchema('user');
    $this->container->get('router.builder')->rebuild();
  }

  /**
   * The edit form keeps the textfield and its hex validation.
   */
  public function testTextfieldWithoutMeckColors(): void {
    $this->assertFalse(PaletteColor::available());
    $form_object = \Drupal::entityTypeManager()->getFormObject('meck_type_style', 'edit')->setEntity(MeckTypeStyle::load('h4'));
    $form = $this->container->get('form_builder')->getForm($form_object);
    $this->assertSame('textfield', $form['color']['#type']);
    $this->assertSame('#213F7D', $form['color']['#value']);
    $state = new FormState();
    $state->setValues(['color' => 'red', 'op' => 'Save']);
    $form_object = \Drupal::entityTypeManager()->getFormObject('meck_type_style', 'edit')->setEntity(MeckTypeStyle::load('h4'));
    $this->container->get('form_builder')->submitForm($form_object, $state);
    $this->assertNotEmpty($state->getErrors());
  }

}
