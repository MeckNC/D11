<?php

declare(strict_types=1);

namespace Drupal\meck_component_base_alt_test\Plugin\Block;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\AltText;

/**
 * Two image pickers, each with the shared alt-text radios under it.
 *
 * Built like the Meck components: the picker and AltText::elements() are
 * siblings; the radio label is computed from the raw input on rebuild.
 */
#[Block(
  id: 'meck_component_base_alt_test',
  admin_label: new TranslatableMarkup('Meck alt test'),
  category: new TranslatableMarkup('Testing'),
)]
class AltTestBlock extends BlockBase {

  const IMAGES = ['first', 'second'];

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    $c = [];
    foreach (self::IMAGES as $k) {
      $c[$k] = ['media' => '', 'alt_mode' => '', 'alt_text' => ''];
    }
    return $c;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $input = $complete->getUserInput();
    foreach (self::IMAGES as $k) {
      $saved = $this->configuration[$k];
      $raw = NestedArray::getValue($input, ['settings', $k, 'media', 'target_id']);
      $value = is_string($raw) ? $raw : ($saved['media'] !== '' ? 'media:' . $saved['media'] : '');
      $media = AltText::loadMedia($value);
      $form[$k] = ['#type' => 'container'];
      $form[$k]['media'] = [
        '#type' => 'meck_media_picker',
        '#title' => $k === 'first' ? $this->t('First image') : $this->t('Second image'),
        '#allowed_bundles' => ['acquia_dam_image', 'image'],
        '#media_kind' => 'image',
        '#default_value' => $saved['media'] !== '' ? (int) $saved['media'] : NULL,
      ];
      $form[$k] += AltText::elements('alt_mode', 'alt_text', $saved['alt_mode'], $saved['alt_text'], AltText::mediaAlt($media), [
        'picked' => $media !== NULL,
        'id' => 'alt-test-' . $k,
      ]);
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    foreach (self::IMAGES as $k) {
      $v = $form_state->getValue($k);
      $media = AltText::loadMedia((string) ($v['media']['target_id'] ?? ''));
      $error = AltText::error((string) $v['alt_mode'], (string) $v['alt_text'], AltText::mediaAlt($media), $media !== NULL);
      if ($error) {
        $form_state->setErrorByName($k . '][alt_mode', $error);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    foreach (self::IMAGES as $k) {
      $v = $form_state->getValue($k);
      $media = AltText::loadMedia((string) ($v['media']['target_id'] ?? ''));
      $this->configuration[$k] = [
        'media' => $media ? (string) $media->id() : '',
        'alt_mode' => (string) $v['alt_mode'],
        'alt_text' => (string) $v['alt_text'],
      ];
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $build = [];
    foreach (self::IMAGES as $k) {
      $c = $this->configuration[$k];
      $media = AltText::loadMedia((string) $c['media']);
      if (!$media) {
        continue;
      }
      $build[$k] = [
        '#type' => 'html_tag',
        '#tag' => 'img',
        '#attributes' => [
          'src' => $media->get('thumbnail')->entity->createFileUrl(),
          'alt' => AltText::resolve((string) $c['alt_mode'], (string) $c['alt_text'], AltText::mediaAlt($media)),
          'data-alt-test' => $k,
          'width' => 40,
          'height' => 40,
        ],
      ];
    }
    return $build;
  }

}
