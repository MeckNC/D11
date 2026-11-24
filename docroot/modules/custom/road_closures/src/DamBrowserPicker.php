<?php

declare(strict_types=1);

namespace Drupal\road_closures;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Component\Uuid\Php as UuidGenerator;
use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\entity_browser\EntityBrowserInterface;
use Drupal\file\FileInterface;
use Drupal\image\ImageStyleInterface;
use Drupal\media\MediaInterface;
use Drupal\user\RoleInterface;

/**
 * Lets editors pick images with the site's DAM entity browser.
 *
 * The site's components pick images with the "rjsf_dam_image_browser" entity
 * browser. Its "rjsf_modal" display only works inside RJSF (React) component
 * forms: it renders no button and hands the selection to a React callback.
 * (Copied from responsive_photo_gallery 1.2.0, so each module installs on
 * its own; every copy creates and shares the same browser.)
 *
 * So this module opens the same view widget ("DAM Images") through a normal
 * Entity Browser modal display: the "meck_dam_image_modal_browser" browser,
 * which installBrowser() creates by copying the widgets of
 * rjsf_dam_image_browser (or from config/optional when that browser is
 * missing).
 *
 * When Entity Browser, the browser or its view is missing, available()
 * returns NULL and the form keeps the Media Library picker.
 *
 * The element value is an ordered list of media ids, each with optional alt
 * text and caption overrides; see values().
 */
final class DamBrowserPicker {

  /**
   * The browser this module installs and uses by default.
   */
  public const BROWSER = 'meck_dam_image_modal_browser';

  /**
   * The site's RJSF browser whose widgets are copied.
   */
  public const SOURCE_BROWSER = 'rjsf_dam_image_browser';

  /**
   * Entity Browser displays that work outside RJSF forms.
   */
  private const DISPLAYS = ['modal', 'iframe'];

  /**
   * Returns the usable browser id, or NULL to fall back to Media Library.
   *
   * @param string|null $browser_id
   *   The configured browser; empty means "always use Media Library".
   */
  public static function available(?string $browser_id): ?string {
    if ($browser_id === NULL || $browser_id === '' || !\Drupal::moduleHandler()->moduleExists('entity_browser')) {
      return NULL;
    }
    try {
      $config = \Drupal::config('entity_browser.browser.' . $browser_id);
      if ($config->isNew() || !in_array($config->get('display'), self::DISPLAYS, TRUE)) {
        return NULL;
      }
      $widgets = (array) $config->get('widgets');
      if (!$widgets) {
        return NULL;
      }
      $views = \Drupal::entityTypeManager()->getStorage('view');
      foreach ($widgets as $widget) {
        if (($widget['id'] ?? '') !== 'view') {
          continue;
        }
        /** @var \Drupal\views\ViewEntityInterface|null $view */
        $view = $views->load($widget['settings']['view'] ?? '');
        if (!$view || !$view->status() || !$view->getDisplay($widget['settings']['view_display'] ?? '')) {
          return NULL;
        }
      }
      // Throws when a display/widget plugin is missing.
      $browser = \Drupal::entityTypeManager()->getStorage('entity_browser')->load($browser_id);
      if (!$browser instanceof EntityBrowserInterface) {
        return NULL;
      }
      $browser->getDisplay();
      return $browser_id;
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  /**
   * Lists browsers whose display works outside RJSF forms.
   *
   * @return array<string, string>
   *   Labels keyed by browser id.
   */
  public static function browserOptions(): array {
    $options = [];
    if (!\Drupal::moduleHandler()->moduleExists('entity_browser')) {
      return $options;
    }
    foreach (\Drupal::configFactory()->listAll('entity_browser.browser.') as $name) {
      $config = \Drupal::config($name);
      if (in_array($config->get('display'), self::DISPLAYS, TRUE)) {
        $options[(string) $config->get('name')] = (string) $config->get('label');
      }
    }
    asort($options);
    return $options;
  }

  /**
   * Creates or refreshes the modal browser from the site's RJSF browser.
   *
   * Safe to call repeatedly. When rjsf_dam_image_browser exists, its
   * widgets, widget selector and selection display are copied (so the modal
   * shows exactly the same view and settings) and every role that may open
   * it may open the new one. Otherwise the copy in config/optional is
   * installed when its view exists.
   *
   * @param bool $refresh
   *   Overwrite the widgets of an existing modal browser.
   *
   * @return string
   *   What happened, for update hook messages.
   */
  public static function installBrowser(bool $refresh = FALSE): string {
    if (!\Drupal::moduleHandler()->moduleExists('entity_browser')) {
      return 'Entity Browser is not enabled; the Road closures block keeps the Media Library picker.';
    }
    $factory = \Drupal::configFactory();
    $source = $factory->get('entity_browser.browser.' . self::SOURCE_BROWSER);
    $target = $factory->getEditable('entity_browser.browser.' . self::BROWSER);
    $existed = !$target->isNew();
    if ($existed && !$refresh) {
      return 'The ' . self::BROWSER . ' entity browser already exists; left unchanged.';
    }

    if (!$source->isNew() && $source->get('widgets')) {
      $data = $existed ? $target->getRawData() : self::optionalConfig();
      $raw = $source->getRawData();
      $keys = [
        'widgets',
        'widget_selector',
        'widget_selector_configuration',
        'selection_display',
        'selection_display_configuration',
      ];
      foreach ($keys as $key) {
        if (array_key_exists($key, $raw)) {
          $data[$key] = $raw[$key];
        }
      }
      // "rjsf_modal" renders nothing outside RJSF; keep our modal display.
      $data['dependencies'] = ['module' => ['entity_browser']];
      foreach ($data['widgets'] as $widget) {
        if (($widget['id'] ?? '') === 'view' && !empty($widget['settings']['view'])) {
          $data['dependencies']['config'][] = 'views.view.' . $widget['settings']['view'];
          $data['dependencies']['module'][] = 'views';
        }
      }
      $data['dependencies']['module'] = array_values(array_unique($data['dependencies']['module']));
      if (!empty($data['dependencies']['config'])) {
        $data['dependencies']['config'] = array_values(array_unique($data['dependencies']['config']));
      }
      if (empty($data['uuid'])) {
        $data['uuid'] = (new UuidGenerator())->generate();
      }
      unset($data['_core']);
      $storage = \Drupal::entityTypeManager()->getStorage('entity_browser');
      $browser = $existed ? $storage->load(self::BROWSER) : NULL;
      if ($browser instanceof ConfigEntityInterface) {
        foreach ($data as $key => $value) {
          if (!in_array($key, ['uuid', 'name', 'langcode'], TRUE)) {
            $browser->set($key, $value);
          }
        }
      }
      else {
        $browser = $storage->create($data);
      }
      $browser->save();
      $roles = self::grantAccess();
      return 'Created the ' . self::BROWSER . ' entity browser from ' . self::SOURCE_BROWSER . ($roles ? ' and let these roles open it: ' . implode(', ', $roles) : '') . '.';
    }

    if ($existed) {
      return 'The ' . self::BROWSER . ' entity browser already exists and ' . self::SOURCE_BROWSER . ' was not found; left unchanged.';
    }
    $view = $factory->get('views.view.acquia_dam_asset_entity_browser');
    if ($view->isNew()) {
      return 'Neither ' . self::SOURCE_BROWSER . ' nor the acquia_dam_asset_entity_browser view exists; the Road closures block keeps the Media Library picker.';
    }
    $data = self::optionalConfig();
    $data['uuid'] = (new UuidGenerator())->generate();
    \Drupal::entityTypeManager()->getStorage('entity_browser')->create($data)->save();
    $roles = self::grantAccess();
    return 'Installed the ' . self::BROWSER . ' entity browser from config/optional' . ($roles ? ' and let these roles open it: ' . implode(', ', $roles) : '') . '.';
  }

  /**
   * Gives roles that may open the RJSF browser access to the modal one.
   *
   * @return string[]
   *   The role ids that were granted access.
   */
  private static function grantAccess(): array {
    $granted = [];
    $source = 'access ' . self::SOURCE_BROWSER . ' entity browser pages';
    $target = 'access ' . self::BROWSER . ' entity browser pages';
    /** @var \Drupal\user\RoleInterface $role */
    foreach (\Drupal::entityTypeManager()->getStorage('user_role')->loadMultiple() as $role) {
      if ($role->id() === RoleInterface::ANONYMOUS_ID || $role->isAdmin()) {
        continue;
      }
      // Permissions of a browser that is not loadable (missing RJSF plugin)
      // are not "defined", so read the raw list instead of hasPermission().
      if (in_array($source, (array) $role->get('permissions'), TRUE) && !in_array($target, (array) $role->get('permissions'), TRUE)) {
        $role->grantPermission($target)->save();
        $granted[] = (string) $role->id();
      }
    }
    return $granted;
  }

  /**
   * Reads the browser shipped in config/optional.
   *
   * @return array<string, mixed>
   *   The raw config.
   */
  private static function optionalConfig(): array {
    $path = dirname(__DIR__) . '/config/optional/entity_browser.browser.' . self::BROWSER . '.yml';
    return (array) \Drupal::service('serialization.yaml')->decode((string) file_get_contents($path));
  }

  /**
   * Builds the picker element.
   *
   * @param string $browser_id
   *   A browser id returned by available().
   * @param array<int, array{id: int|string, alt?: string, caption?: string}> $items
   *   The saved selection, in order.
   * @param array<string, mixed> $options
   *   Element options:
   *   - title, description: element texts.
   *   - cardinality: 1 or -1 (unlimited).
   *   - bundles: allowed media type ids (empty for any).
   *   - overrides: TRUE to offer alt text and caption override fields.
   *   - preview: callable(MediaInterface): array, a small render array.
   *   - alt: callable(MediaInterface): ?string, the media's own alt text.
   *   - rejected: message shown when a picked media type is not allowed.
   *
   * @return array<string, mixed>
   *   A form element; read its value with values().
   */
  public static function element(string $browser_id, array $items, array $options): array {
    return [
      '#type' => 'fieldset',
      '#title' => $options['title'] ?? new TranslatableMarkup('Images'),
      '#description' => $options['description'] ?? NULL,
      '#required' => !empty($options['required']),
      '#tree' => TRUE,
      '#dam_picker' => [
        'browser' => $browser_id,
        'items' => $items,
        'options' => $options + ['cardinality' => -1, 'bundles' => [], 'overrides' => TRUE],
      ],
      '#process' => [[self::class, 'process']],
      '#attached' => ['library' => ['road_closures/dam_picker']],
    ];
  }

  /**
   * Builds the selection table, the hidden value and the browser button.
   */
  public static function process(array $element, FormStateInterface $form_state, array &$complete_form): array {
    $settings = $element['#dam_picker'];
    $options = $settings['options'];
    $parents_key = implode('-', $element['#parents']);
    $wrapper_id = Html::getId('dam-picker-' . $parents_key);
    $element['#prefix'] = '<div id="' . $wrapper_id . '" class="dam-picker">';
    $element['#suffix'] = '</div>';
    $element['#attributes']['class'][] = 'dam-picker__fieldset';

    $items = self::currentItems($element, $form_state);
    $media = $items ? \Drupal::entityTypeManager()->getStorage('media')->loadMultiple(array_column($items, 'id')) : [];
    $kept = [];
    $rejected = [];
    foreach ($items as $item) {
      $entity = $media[$item['id']] ?? NULL;
      if ($entity instanceof MediaInterface && (!$options['bundles'] || in_array($entity->bundle(), $options['bundles'], TRUE))) {
        $kept[] = $item;
      }
      elseif ($entity instanceof MediaInterface) {
        // Said in the picker's live status, not as a page message: the
        // off-canvas tray would show a second contentinfo landmark.
        $rejected[] = $options['rejected'] ?? new TranslatableMarkup('%label was not added: only image media can be used here.', ['%label' => $entity->label()]);
      }
    }
    if ((int) $options['cardinality'] === 1 && count($kept) > 1) {
      // A single-image field: a new pick replaces the old one.
      $kept = [end($kept)];
    }
    $items = $kept;

    $hidden_id = Html::getId('dam-picker-value-' . $parents_key);
    $element['target_id'] = [
      '#type' => 'hidden',
      '#value' => implode(' ', array_map(static fn(array $item): string => 'media:' . $item['id'], $items)),
      '#id' => $hidden_id,
      // Hidden elements do not print #id, so set it for the browser JS too.
      '#attributes' => ['id' => $hidden_id, 'class' => ['dam-picker__value']],
      '#ajax' => [
        'callback' => [self::class, 'ajaxRefresh'],
        'wrapper' => $wrapper_id,
        'event' => 'entity_browser_value_updated',
        'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Adding the selected images')],
      ],
      '#limit_validation_errors' => [$element['#parents']],
      '#dam_picker_depth' => 1,
    ];

    $count = count($items);
    $status = $count
      ? \Drupal::translation()->formatPlural($count, '1 image selected.', '@count images selected.')
      : new TranslatableMarkup('No images selected yet.');
    $element['status'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => implode(' ', array_map('strval', array_merge(array_unique(array_map('strval', $rejected)), [$status]))),
      '#attributes' => [
        'class' => $rejected ? ['dam-picker__status', 'dam-picker__warning'] : ['dam-picker__status'],
        'aria-live' => 'polite',
      ],
    ];

    // One image has nothing to order: no Order column then.
    $single = (int) $options['cardinality'] === 1;
    if ($items) {
      $element['items'] = [
        '#type' => 'table',
        '#header' => array_filter([
          new TranslatableMarkup('Image'),
          new TranslatableMarkup('Details'),
          $single ? NULL : new TranslatableMarkup('Order'),
        ]),
        '#attributes' => ['class' => ['dam-picker__table']],
        '#tabledrag' => $count > 1 ? [[
          'action' => 'order',
          'relationship' => 'sibling',
          'group' => 'dam-picker-weight',
        ],
        ] : [],
      ];
      foreach ($items as $delta => $item) {
        $entity = $media[$item['id']];
        $label = (string) $entity->label();
        $own_alt = isset($options['alt']) ? ($options['alt'])($entity) : NULL;
        $row = [
          '#attributes' => ['class' => $count > 1 ? ['draggable'] : []],
          '#weight' => $delta,
        ];
        $row['preview'] = isset($options['preview']) ? ($options['preview'])($entity) : [];
        $row['preview']['#wrapper_attributes']['class'][] = 'dam-picker__preview';
        $row['details'] = [
          'name' => [
            '#type' => 'html_tag',
            '#tag' => 'p',
            '#value' => Html::escape($label),
            '#attributes' => ['class' => ['dam-picker__name']],
          ],
        ];
        if ($options['overrides']) {
          if (isset($options['alt']) && ($own_alt === NULL || trim($own_alt) === '') && trim($item['alt']) === '') {
            $row['details']['missing_alt'] = [
              '#type' => 'html_tag',
              '#tag' => 'p',
              '#value' => (string) new TranslatableMarkup('This image has no alt text. Add it below or in the DAM.'),
              '#attributes' => ['class' => ['dam-picker__warning']],
            ];
          }
          $row['details']['alt'] = [
            '#type' => 'textfield',
            '#title' => new TranslatableMarkup('Alt text override for @label', ['@label' => $label]),
            '#description' => $own_alt !== NULL && trim($own_alt) !== ''
              ? new TranslatableMarkup('Leave empty to use the DAM alt text: %alt', ['%alt' => $own_alt])
              : new TranslatableMarkup('Leave empty to use the alt text from the media item.'),
            '#default_value' => $item['alt'],
            '#maxlength' => 512,
          ];
          $row['details']['caption'] = [
            '#type' => 'textfield',
            '#title' => new TranslatableMarkup('Caption override for @label', ['@label' => $label]),
            '#description' => new TranslatableMarkup('Leave empty to use the caption source chosen in Gallery settings.'),
            '#default_value' => $item['caption'],
            '#maxlength' => 1024,
          ];
        }
        $row['details']['remove'] = [
          '#type' => 'submit',
          '#value' => new TranslatableMarkup('Remove'),
          '#name' => 'dam_picker_remove_' . md5($parents_key) . '_' . $item['id'],
          '#submit' => [[self::class, 'removeSubmit']],
          '#ajax' => [
            'callback' => [self::class, 'ajaxRefresh'],
            'wrapper' => $wrapper_id,
          ],
          '#limit_validation_errors' => [$element['#parents']],
          '#attributes' => [
            'class' => ['dam-picker__remove', 'button--small'],
            'aria-label' => (string) new TranslatableMarkup('Remove @label', ['@label' => $label]),
          ],
          '#dam_picker_id' => (string) $item['id'],
          '#dam_picker_depth' => 4,
        ];
        $row['weight'] = [
          '#type' => 'weight',
          '#title' => new TranslatableMarkup('Order of @label', ['@label' => $label]),
          '#title_display' => 'invisible',
          '#delta' => max(10, $count),
          '#default_value' => $delta,
          '#attributes' => ['class' => ['dam-picker-weight']],
        ];
        if ($single) {
          unset($row['weight']);
        }
        $element['items'][(string) $item['id']] = $row;
      }
    }

    $element['browser'] = [
      '#type' => 'entity_browser',
      '#entity_browser' => $settings['browser'],
      '#cardinality' => -1,
      '#selection_mode' => 'selection_append',
      '#custom_hidden_id' => $hidden_id,
      '#entity_browser_validators' => ['entity_type' => ['type' => 'media']],
      '#process' => [
        ['\Drupal\entity_browser\Element\EntityBrowserElement', 'processEntityBrowser'],
        [self::class, 'processBrowser'],
      ],
    ];
    return $element;
  }

  /**
   * Points the browser's JavaScript at this picker's hidden value.
   */
  public static function processBrowser(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $uuid = key($element['#attached']['drupalSettings']['entity_browser'] ?? []);
    if ($uuid) {
      $element['#attached']['drupalSettings']['entity_browser'][$uuid]['selector'] = '#' . $element['#custom_hidden_id'];
    }
    return $element;
  }

  /**
   * Returns the selection as the form currently holds it.
   *
   * @return array<int, array{id: string, alt: string, caption: string}>
   *   The items, in the order the editor arranged them.
   */
  private static function currentItems(array $element, FormStateInterface $form_state): array {
    $input = NestedArray::getValue($form_state->getUserInput(), $element['#parents']);
    if (!is_array($input) || !array_key_exists('target_id', $input)) {
      $items = [];
      foreach ($element['#dam_picker']['items'] as $item) {
        $items[] = [
          'id' => (string) $item['id'],
          'alt' => (string) ($item['alt'] ?? ''),
          'caption' => (string) ($item['caption'] ?? ''),
        ];
      }
      return $items;
    }
    $rows = is_array($input['items'] ?? NULL) ? $input['items'] : [];
    $ids = [];
    foreach (preg_split('/\s+/', trim((string) $input['target_id'])) ?: [] as $token) {
      if (preg_match('/^media:(\d+)$/', $token, $match) && !in_array($match[1], $ids, TRUE)) {
        $ids[] = $match[1];
      }
    }
    $position = array_flip($ids);
    // Rows the editor reordered keep their weights; new picks go last.
    usort($ids, static function (string $a, string $b) use ($rows, $position): int {
      $wa = isset($rows[$a]['weight']) ? (float) $rows[$a]['weight'] : 1000 + $position[$a];
      $wb = isset($rows[$b]['weight']) ? (float) $rows[$b]['weight'] : 1000 + $position[$b];
      return $wa <=> $wb ?: $position[$a] <=> $position[$b];
    });
    $items = [];
    foreach ($ids as $id) {
      $items[] = [
        'id' => $id,
        'alt' => (string) ($rows[$id]['details']['alt'] ?? ''),
        'caption' => (string) ($rows[$id]['details']['caption'] ?? ''),
      ];
    }
    return $items;
  }

  /**
   * Removes one image from the selection.
   */
  public static function removeSubmit(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_slice($trigger['#parents'], 0, -4);
    $input = &$form_state->getUserInput();
    $value = (string) NestedArray::getValue($input, array_merge($parents, ['target_id']));
    $tokens = array_diff(preg_split('/\s+/', trim($value)) ?: [], ['media:' . $trigger['#dam_picker_id']]);
    NestedArray::setValue($input, array_merge($parents, ['target_id']), implode(' ', $tokens));
    NestedArray::unsetValue($input, array_merge($parents, ['items', $trigger['#dam_picker_id']]));
    $form_state->setRebuild();
  }

  /**
   * Returns the rebuilt picker for AJAX.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state): array {
    $trigger = $form_state->getTriggeringElement();
    return NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1 * (int) $trigger['#dam_picker_depth']));
  }

  /**
   * Preview callback: the media thumbnail, 96 pixels square.
   *
   * The media name is printed next to it, so the image has empty alt text.
   */
  public static function thumbnail(MediaInterface $media): array {
    $file = $media->hasField('thumbnail') ? $media->get('thumbnail')->entity : NULL;
    if (!$file instanceof FileInterface) {
      return ['#markup' => ''];
    }
    $uri = (string) $file->getFileUri();
    $style = \Drupal::entityTypeManager()->getStorage('image_style')->load('thumbnail');
    $url = $style instanceof ImageStyleInterface
      ? $style->buildUrl($uri)
      : \Drupal::service('file_url_generator')->generateString($uri);
    return [
      '#type' => 'html_tag',
      '#tag' => 'img',
      '#attributes' => [
        'src' => $url,
        'alt' => '',
        'width' => 96,
        'height' => 96,
        'loading' => 'lazy',
        'class' => ['dam-picker__thumb'],
      ],
    ];
  }

  /**
   * Reads the picker's submitted value.
   *
   * @param mixed $value
   *   The element's value from the form state.
   *
   * @return array<int, array{id: string, alt: string, caption: string}>
   *   The chosen media ids with their overrides, in order.
   */
  public static function values(mixed $value): array {
    if (!is_array($value)) {
      return [];
    }
    $rows = is_array($value['items'] ?? NULL) ? $value['items'] : [];
    $items = [];
    foreach (preg_split('/\s+/', trim((string) ($value['target_id'] ?? ''))) ?: [] as $token) {
      if (preg_match('/^media:(\d+)$/', $token, $match)) {
        $items[$match[1]] = [
          'id' => $match[1],
          'alt' => trim((string) ($rows[$match[1]]['details']['alt'] ?? '')),
          'caption' => trim((string) ($rows[$match[1]]['details']['caption'] ?? '')),
        ];
      }
    }
    return array_values($items);
  }

}
