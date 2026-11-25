<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Hook;

use Drupal\acquia_dam\Form\FocalPointMediaEditFormAlter;
use Drupal\acquia_dam\Form\MappedFieldMediaEditFormAlter;
use Drupal\acquia_dam\Form\MediaEmbedFormAlter;
use Drupal\acquia_dam\Form\MediaTypeFormAlter;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\acquia_dam\Plugin\Validation\Constraint\DamAssetMustBeAvailableConstraint;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Link;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\Render\Markup;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\media_library\Plugin\Field\FieldWidget\MediaLibraryWidget;
use Drupal\views\Form\ViewsForm;

/**
 * Form hook implementations for the Acquia DAM module.
 */
class AcquiaDamFormHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AcquiaDamFormHooks object.
   *
   * @param \Drupal\Core\DependencyInjection\ClassResolverInterface $classResolver
   *   The class resolver.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\Core\Extension\ExtensionList $moduleExtensionList
   *   The module extension list.
   */
  public function __construct(
    private readonly ClassResolverInterface $classResolver,
    private readonly MessengerInterface $messenger,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly AccountInterface $currentUser,
    private readonly ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Implements hook_form_FORM_ID_alter() for editor_media_dialog.
   */
  #[Hook('form_editor_media_dialog_alter')]
  public function formEditorMediaDialogAlter(array &$form, FormStateInterface $form_state): void {
    $form_alter = $this->classResolver->getInstanceFromDefinition(MediaEmbedFormAlter::class);
    assert($form_alter instanceof MediaEmbedFormAlter);
    $form_alter->formAlter($form, $form_state);
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for media_type_form.
   */
  #[Hook('form_media_type_form_alter')]
  public function formMediaTypeFormAlter(array &$form, FormStateInterface $form_state): void {
    $form_alter = $this->classResolver->getInstanceFromDefinition(MediaTypeFormAlter::class);
    assert($form_alter instanceof MediaTypeFormAlter);
    $form_alter->formAlter($form, $form_state);
  }

  /**
   * Implements hook_form_FORM_ID_alter() for media_acquiadam_config.
   */
  #[Hook('form_media_acquiadam_config_alter')]
  public function formMediaAcquiadamConfigAlter(array &$form, FormStateInterface $form_state): void {
    $form['authentication'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Authentication details'),
    ];
    $form['authentication']['redirect'] = [
      "#markup" => "The site credentials to your Acquia DAM account are now under " . Link::createFromRoute($this->t('Acquia DAM'), 'acquia_dam.config')->toString(),
    ];
  }

  /**
   * Alter the bulk form to add a more accessible label.
   *
   * @todo Remove in https://www.drupal.org/node/2983454
   */
  #[Hook('form_views_form_acquia_dam_asset_library_page_alter')]
  public function formViewsFormAcquiaDamAssetLibraryPageAlter(array &$form, FormStateInterface $form_state): void {
    if (isset($form['media_bulk_form']) && isset($form['output'])) {
      /** @var \Drupal\views\ViewExecutable $view */
      $view = $form['output'][0]['#view'];
      foreach (Element::getVisibleChildren($form['media_bulk_form']) as $key) {
        if (isset($view->result[$key])) {
          $media = $view->field['media_bulk_form']->getEntity($view->result[$key]);
          $form['media_bulk_form'][$key]['#title'] = $this->t('Select @label', [
            '@label' => $media->label(),
          ]);
        }
      }
    }
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for media_form.
   */
  #[Hook('form_media_form_alter')]
  public function formMediaFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $media_item = $form_state->getFormObject()->getEntity();
    assert($media_item instanceof MediaInterface);
    $asset = $media_item->getSource();

    if (!$asset instanceof Asset) {
      return;
    }

    assert($asset instanceof Asset);

    // Act only when editing a media item.
    if (str_ends_with($form_id, '_edit_form')) {
      $is_asset_available = $asset->getMetadata($media_item, 'is_asset_available');

      if (!$is_asset_available) {
        // Actualizing the publishing status widget on-the-fly.
        $constraint = new DamAssetMustBeAvailableConstraint();
        $constraint_message = str_replace(' %asset_id', '', $constraint->message);
        $form['status']['#disabled'] = TRUE;
        $form['status']['widget']['value']['#default_value'] = $is_asset_available;
        $form['status']['#attributes']['title'] = $constraint_message;
      }

      // React on when Focal Point is present. formAlter() also registers the
      // download-mode sync submit handler before its embed-only early return.
      $focal_point_installed = $this->moduleHandler->moduleExists('focal_point');
      if ($focal_point_installed && $asset->getDerivativeId() === 'image') {
        $form_alter = $this->classResolver->getInstanceFromDefinition(FocalPointMediaEditFormAlter::class);
        assert($form_alter instanceof FocalPointMediaEditFormAlter);
        $form_alter->formAlter($form, $form_state);
      }

      // Metadata-mapped fields are owned by DAM and only synced from it, so
      // they are not editable in the media edit form.
      $form_alter = $this->classResolver->getInstanceFromDefinition(MappedFieldMediaEditFormAlter::class);
      assert($form_alter instanceof MappedFieldMediaEditFormAlter);
      $form_alter->formAlter($form, $form_state);
    }
  }

  /**
   * Implements hook_form_alter().
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    // Add a process callback to ensure that the media library view's exposed
    // filters submit button is not moved to the modal dialog's button area.
    $form_object = $form_state->getFormObject();

    // Add class to the Media Library views form.
    if ($form_object instanceof ViewsForm && strpos($form_object->getBaseFormId(), 'views_form_acquia_dam_asset_library_widget') === 0) {
      // The conditional below exists because the media-library-views-form class
      // is currently added by Classy, but Umami will eventually not use Classy
      // as a base theme.
      // @todo remove conditional, keep class addition in
      //   https://drupal.org/node/3110137
      // @see https://www.drupal.org/node/3109287
      // @see classy_form_alter()
      if (!isset($form['#attributes']['class']) || !in_array('media-library-views-form', $form['#attributes']['class'])) {
        $form['#attributes']['class'][] = 'media-library-views-form';
      }
    }

    if ($form_id === 'views_exposed_form' && strpos($form['#id'], 'views-exposed-form-acquia-dam-asset-library-widget') === 0) {
      $form['#after_build'][] = [self::class, 'afterBuildMediaLibraryExposedForm'];
      // Button or action #type won't work because that might trigger their own
      // request. Thereby breaking the view with empty conditions.
      // @see Drupal.views.ajaxView.prototype.attachExposedFormAjax.
      // @see https://www.drupal.org/project/drupal/issues/2804277.
      $form['clear'] = [
        '#type' => 'markup',
        '#markup' => '<a href="#" class="button views-exposed-form__item views-exposed-form__item--actions  acquia-dam-clear-filter">Clear Filter</a>',
      ];
    }
  }

  /**
   * Form #after_build callback for the media library view's exposed filters.
   *
   * Removes .form-actions from the exposed filter actions to prevent the
   * "Apply" submit button from being moved into the dialog's button area.
   *
   * @see \Drupal\Core\Render\Element\Actions::processActions
   * @see Drupal.behaviors.dialog.prepareDialogButtons
   * @todo Remove after https://www.drupal.org/project/drupal/issues/3089751.
   */
  public static function afterBuildMediaLibraryExposedForm(array $form, FormStateInterface $form_state): array {
    if (($key = array_search('form-actions', $form['actions']['#attributes']['class'])) !== FALSE) {
      unset($form['actions']['#attributes']['class'][$key]);
    }
    return $form;
  }

  /**
   * Implements hook_field_widget_single_element_form_alter().
   */
  #[Hook('field_widget_single_element_form_alter')]
  public function fieldWidgetSingleElementFormAlter(array &$element, FormStateInterface $form_state, array $context): void {
    if ($context['widget'] instanceof MediaLibraryWidget && is_array($element['selection'])) {
      $selections = Element::children($element['selection']);
      $element['#attached']['library'][] = 'acquia_dam/acquia_dam.expired_assets';
      $current_time = \Drupal::time()->getCurrentTime();
      $svg = file_get_contents($this->moduleExtensionList->getPath('acquia_dam') . '/images/alert-red.svg');
      foreach ($selections as $selection) {
        /** @var \Drupal\media\Entity\Media $media */
        $media = $element['selection'][$selection]['rendered_entity']['#media'];
        $media = $media->isLatestRevision() ? $media : Media::load($media->id());
        if (!$media->getSource() instanceof Asset) {
          continue;
        }
        $expiry_date = $media->get('acquia_dam_expiry_date')->getValue();
        if (!$expiry_date) {
          continue;
        }
        if ((int) $expiry_date[0]['value'] < $current_time) {
          $expiry_build = [
            '#type' => 'inline_template',
            '#template' => '<div class="acquia-dam-expired-asset-container"><div class="acquia-dam-expired-asset">{{ svg }}<div class="acquia-dam-asset-expired__popper">{{ description }}</div></div></div>',
            '#context' => [
              'description' => $this->t("The media is expired and won't be seen by content viewers. Please remove existing media and add new media."),
              'svg' => Markup::create($svg),
            ],
          ];
          array_unshift($element['selection'][$selection], $expiry_build);
        }
      }
    }
  }

}
