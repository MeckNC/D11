<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Chooses which image media types editors can add to photo galleries.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * Finds the image media types.
   */
  protected GalleryBuilder $galleryBuilder;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    // parent::create() keeps the constructor arguments that differ between
    // Drupal 10.3 and 11 in core's hands.
    $instance = parent::create($container);
    $instance->galleryBuilder = $container->get(GalleryBuilder::class);
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'responsive_photo_gallery_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['responsive_photo_gallery.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $detected = $this->galleryBuilder->imageMediaTypes();
    $chosen = array_values(array_intersect((array) ($this->config('responsive_photo_gallery.settings')->get('allowed_media_types') ?? []), array_keys($detected)));
    $options = [];
    foreach ($detected as $id => $label) {
      $options[$id] = $this->t('@label (@id)', ['@label' => $label, '@id' => $id]);
    }
    if (!$options) {
      $form['none'] = [
        '#markup' => '<p>' . $this->t('There are no image media types yet. <a href=":url">Add a media type</a> with the Image or Acquia DAM image source.', [':url' => Url::fromRoute('entity.media_type.add_form')->toString()]) . '</p>',
      ];
      return $form;
    }
    $form['allowed_media_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Media types editors can add to photo galleries'),
      '#description' => $this->t('These are all the media types whose source is an image, including Acquia DAM (Widen) images in embed mode. Leave every box unchecked to allow all of them, including image media types added later.'),
      '#options' => $options,
      '#default_value' => $chosen,
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $values = array_values(array_filter((array) $form_state->getValue('allowed_media_types', []), 'is_string'));
    sort($values);
    $config = $this->config('responsive_photo_gallery.settings')->set('allowed_media_types', $values);
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
