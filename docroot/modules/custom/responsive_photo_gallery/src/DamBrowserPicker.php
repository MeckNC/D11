<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Component\Uuid\Php as UuidGenerator;
use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\entity_browser\EntityBrowserInterface;
use Drupal\media\MediaInterface;
use Drupal\user\RoleInterface;
use Drupal\views\ViewExecutable;

/**
 * Lets editors pick images with the site's DAM entity browser.
 *
 * The site's components pick images with the "rjsf_dam_image_browser" entity
 * browser. Its "rjsf_modal" display only works inside RJSF (React) component
 * forms: it renders no button and hands the selection to a React callback.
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
      return 'Entity Browser is not enabled; the photo gallery keeps the Media Library picker.';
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
      return 'Neither ' . self::SOURCE_BROWSER . ' nor the acquia_dam_asset_entity_browser view exists; the photo gallery keeps the Media Library picker.';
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
   *   - bundles: allowed media type ids (empty: every image media type).
   *     Passed to the pop-up, which lists and accepts only these types.
   *   - overrides: TRUE to offer alt text and caption override fields.
   *   - preview: callable(MediaInterface): array, a small render array.
   *   - alt: callable(MediaInterface): ?string, the media's own alt text.
   *   - info: callable(MediaInterface): array with "dam" (bool, a Widen
   *     image), "credit" and "credit_source" ("widen", "field" or ""). When
   *     set, rows also get a photo credit override field.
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
      '#attached' => ['library' => ['responsive_photo_gallery/dam_picker']],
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
    // Server-side check of what came back from the pop-up: only the allowed
    // media types (images when the caller gave none) are kept.
    $allowed = $options['bundles'] ?: self::imageMediaTypeIds();
    foreach ($items as $item) {
      $entity = $media[$item['id']] ?? NULL;
      if ($entity instanceof MediaInterface && in_array($entity->bundle(), $allowed, TRUE)) {
        $kept[] = $item;
      }
      elseif ($entity instanceof MediaInterface) {
        // Said in the picker's live status, not as a page message: the
        // off-canvas tray would show a second contentinfo landmark.
        $rejected[] = new TranslatableMarkup('%label was not added: only image media can be used here.', ['%label' => $entity->label()]);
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

    $missing = [];
    if ($items && $options['overrides'] && isset($options['alt'])) {
      foreach ($items as $delta => $item) {
        $entity = $media[$item['id']];
        $own_alt = ($options['alt'])($entity);
        if (($own_alt === NULL || trim($own_alt) === '') && trim($item['alt']) === '') {
          $missing[$item['id']] = $delta + 1;
        }
      }
    }
    if ($missing) {
      // The summary of photos still without alt text, with links to their
      // alt text fields. Alt text is required: the form will not save.
      $links = [];
      foreach ($missing as $id => $number) {
        $entity = $media[$id];
        $dam = isset($options['info']) && !empty(($options['info'])($entity, (array) ($options['info_settings'] ?? []))['dam']);
        $links[] = [
          '#type' => 'html_tag',
          '#tag' => 'a',
          '#value' => Html::escape((string) new TranslatableMarkup('@n. @label (@source): add alt text', [
            '@n' => $number,
            '@label' => $entity->label(),
            '@source' => $dam ? new TranslatableMarkup('Widen') : new TranslatableMarkup('Media Library'),
          ])),
          '#attributes' => ['href' => '#' . self::altId($element['#parents'], (string) $id)],
        ];
      }
      $element['missing_summary'] = [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['dam-picker__summary'],
          'id' => Html::getId('dam-picker-missing-' . $parents_key),
          'role' => 'group',
          'aria-labelledby' => Html::getId('dam-picker-missing-' . $parents_key) . '-title',
        ],
        'title' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => Html::escape((string) \Drupal::translation()->formatPlural(count($missing), '1 photo has no alt text', '@count photos have no alt text')),
          '#attributes' => [
            'class' => ['dam-picker__summary-title'],
            'id' => Html::getId('dam-picker-missing-' . $parents_key) . '-title',
          ],
        ],
        'text' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => Html::escape((string) new TranslatableMarkup('Alt text is required: the gallery can’t be saved until every photo has it. Screen reader users won’t know what these show. Add alt text in the row below, or fix it at the source so every page that uses the photo gets it.')),
        ],
        'list' => [
          '#theme' => 'item_list',
          '#list_type' => 'ol',
          '#items' => $links,
          '#attributes' => ['class' => ['dam-picker__summary-list']],
        ],
      ];
    }

    if ($items) {
      $element['items'] = [
        '#type' => 'table',
        '#header' => [
          new TranslatableMarkup('Image'),
          new TranslatableMarkup('Details'),
          new TranslatableMarkup('Order'),
        ],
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
        $info = isset($options['info']) ? (array) ($options['info'])($entity, (array) ($options['info_settings'] ?? [])) : [];
        $alt_id = self::altId($element['#parents'], (string) $item['id']);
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
          $has_own = $own_alt !== NULL && trim($own_alt) !== '';
          if (isset($options['alt']) && !$has_own && trim($item['alt']) === '') {
            $row['details']['missing_alt'] = [
              '#type' => 'html_tag',
              '#tag' => 'p',
              '#value' => Html::escape((string) (!empty($info['dam'])
                ? new TranslatableMarkup('No alt text: this photo has no description in Widen. Add alt text here, or a description in Widen.')
                : new TranslatableMarkup('No alt text. Add it here or on the media item.'))),
              '#attributes' => ['class' => ['dam-picker__warning'], 'id' => $alt_id . '--missing'],
            ];
          }
          $row['details']['alt'] = [
            '#type' => 'textfield',
            '#title' => $has_own
              ? new TranslatableMarkup('Alt text override for @label', ['@label' => $label])
              : new TranslatableMarkup('Alt text for @label (required)', ['@label' => $label]),
            '#description' => $has_own
              ? (!empty($info['dam'])
                ? new TranslatableMarkup('Leave empty to use the Widen description: %alt', ['%alt' => $own_alt])
                : new TranslatableMarkup('Leave empty to use the @source alt text: %alt', [
                  '@source' => new TranslatableMarkup('media'),
                  '%alt' => $own_alt,
                ]))
              : new TranslatableMarkup('Alt text is required, because this photo has none at the source. Describe what the photo shows.'),
            '#default_value' => $item['alt'],
            '#maxlength' => 512,
            // A fixed id, so the error links in the summary and in the
            // page messages still work after an AJAX rebuild.
            '#id' => $alt_id,
          ];
          $row['details']['caption'] = [
            '#type' => 'textfield',
            '#title' => new TranslatableMarkup('Caption override for @label', ['@label' => $label]),
            '#description' => new TranslatableMarkup('Leave empty to use the caption source chosen in Gallery settings.'),
            '#default_value' => $item['caption'],
            '#maxlength' => 1024,
          ];
          if (isset($options['info'])) {
            $credit = trim((string) ($info['credit'] ?? ''));
            $row['details']['credit'] = [
              '#type' => 'textfield',
              '#title' => new TranslatableMarkup('Photo credit for @label', ['@label' => $label]),
              '#description' => match (TRUE) {
                $credit !== '' && ($info['credit_source'] ?? '') === 'widen' => new TranslatableMarkup('Leave empty to use the credit from Widen: %credit', ['%credit' => $credit]),
                $credit !== '' => new TranslatableMarkup('Leave empty to use the credit from the Credit field: %credit', ['%credit' => $credit]),
                default => new TranslatableMarkup('No credit on this media item. Optional.'),
              },
              '#default_value' => $item['credit'] ?? '',
              '#maxlength' => 512,
            ];
          }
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
        $element['items'][(string) $item['id']] = $row;
      }
    }

    $element['browser'] = [
      '#type' => 'entity_browser',
      '#entity_browser' => $settings['browser'],
      '#cardinality' => -1,
      '#selection_mode' => 'selection_append',
      // The pop-up reads this to allow one image only (dam-browser.js). It is
      // the Entity Browser way to pass the field's cardinality (Entity Embed
      // does the same); the views select field also prints it as
      // entity_browser_select_form_metadata[cardinality]. #cardinality stays
      // -1 so the picker, not Entity Browser, replaces the current image.
      // The media types the pop-up lists and accepts (see filterBrowserView()
      // and validateBrowserSelection()).
      '#widget_context' => [
        'cardinality' => (int) $options['cardinality'] === 1 ? 1 : -1,
        self::BUNDLES_KEY => array_values($options['bundles'] ?: self::imageMediaTypeIds()),
      ],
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
   * Adds the selectable-card library to this browser's pop-up form.
   *
   * Called from
   * hook_form_entity_browser_meck_dam_image_modal_browser_form_alter()
   * (form ID "entity_browser_" . browser ID . "_form", see
   * EntityBrowserForm::getFormId()). Several Mecklenburg modules ship the same
   * library; the first one to run attaches it and the others skip.
   */
  public static function alterBrowserForm(array &$form, FormStateInterface $form_state): void {
    if (!empty($form['#meck_dam_browser'])) {
      return;
    }
    $form['#meck_dam_browser'] = 'responsive_photo_gallery';
    $form['#attributes']['class'][] = 'meck-dam-browser';
    $form['#attributes']['data-meck-dam-cardinality'] = (string) self::browserCardinality($form_state);
    // Stops browsers restoring old checkbox states when the pop-up reopens.
    $form['#attributes']['autocomplete'] = 'off';
    $form['#attached']['library'][] = 'responsive_photo_gallery/dam_browser';
    // Images only (or the picker's media types), checked on the server.
    $form['#validate'][] = [self::class, 'validateBrowserSelection'];
  }

  /**
   * Returns the picker's cardinality inside the browser pop-up.
   *
   * Sources, first match wins:
   * 1. "meck_dam_cardinality" in the pop-up URL (added by processBrowser());
   * 2. the widget context in form state: EntityBrowserForm::init() copies
   *    the persistent data that EntityBrowserElement::processEntityBrowser()
   *    stored for this pop-up ("uuid" query) into
   *    $form_state['entity_browser']['widget_context'];
   * 3. the same persistent data read directly from the
   *    "entity_browser.selection_storage" key-value store.
   *
   * @return int
   *   1 for one image, -1 for unlimited (also when unknown).
   */
  public static function browserCardinality(FormStateInterface $form_state): int {
    $request = \Drupal::request();
    $candidates = [$request->query->get('meck_dam_cardinality')];
    $candidates[] = $form_state->get(['entity_browser', 'widget_context', 'cardinality']);
    $uuid = $form_state->get(['entity_browser', 'instance_uuid']) ?: $request->query->get('uuid');
    if (is_string($uuid) && $uuid !== '' && \Drupal::hasService('entity_browser.selection_storage')) {
      $stored = \Drupal::service('entity_browser.selection_storage')->get($uuid);
      $candidates[] = is_array($stored) ? ($stored['widget_context']['cardinality'] ?? NULL) : NULL;
    }
    foreach ($candidates as $value) {
      if (is_numeric($value) && (int) $value !== 0) {
        return (int) $value === 1 ? 1 : -1;
      }
    }
    return -1;
  }

  /**
   * Points the browser's JavaScript at this picker's hidden value.
   *
   * Also adds the cardinality to the pop-up URL: Modal::openModal() uses the
   * value of the hidden "path" element as the iframe src.
   */
  public static function processBrowser(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $uuid = key($element['#attached']['drupalSettings']['entity_browser'] ?? []);
    if ($uuid) {
      $element['#attached']['drupalSettings']['entity_browser'][$uuid]['selector'] = '#' . $element['#custom_hidden_id'];
    }
    $path = $element['entity_browser']['path']['#value'] ?? NULL;
    if (is_string($path) && $path !== '' && !str_contains($path, 'meck_dam_cardinality=')) {
      $cardinality = (int) ($element['#widget_context']['cardinality'] ?? -1) === 1 ? 1 : -1;
      $element['entity_browser']['path']['#value'] = $path . (str_contains($path, '?') ? '&' : '?') . 'meck_dam_cardinality=' . $cardinality;
    }
    return $element;
  }

  /**
   * Returns the selection as the form currently holds it.
   *
   * @return array<int, array{id: string, alt: string, caption: string, credit: string}>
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
          'credit' => (string) ($item['credit'] ?? ''),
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
        'credit' => (string) ($rows[$id]['details']['credit'] ?? ''),
      ];
    }
    return $items;
  }

  /**
   * Returns the fixed id of a row's alt text field.
   *
   * @param string[] $parents
   *   The picker element's #parents.
   * @param string $media_id
   *   The media id of the row.
   */
  public static function altId(array $parents, string $media_id): string {
    return Html::getId('rpg-alt-' . implode('-', $parents) . '-' . $media_id);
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
   * Reads the picker's submitted value.
   *
   * @param mixed $value
   *   The element's value from the form state.
   *
   * @return array<int, array{id: string, alt: string, caption: string, credit: string}>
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
          'credit' => trim((string) ($rows[$match[1]]['details']['credit'] ?? '')),
        ];
      }
    }
    return array_values($items);
  }

  /**
   * Media types the pop-up lists and accepts (since the images-only fix).
   *
   * The picker passes its allowed media types to the pop-up in the Entity
   * Browser widget context under this key. When it is missing, the pop-up
   * uses every image media type. This is the filter parameter: the browser
   * itself is shared, the list of types comes from whoever opens it.
   */
  public const BUNDLES_KEY = 'meck_dam_bundles';

  /**
   * Id of the bundle filter added to the browser's view.
   */
  private const FILTER_ID = 'meck_dam_bundle';

  /**
   * Returns the media types the open pop-up may list and return.
   *
   * Read from the server side only, never from the URL: the widget context
   * in form state, else the same context in the Entity Browser selection
   * storage (keyed by the pop-up's "uuid"). Unknown types are dropped.
   *
   * @return string[]
   *   Media type ids. Empty only when the site has no image media type.
   */
  public static function browserBundles(?FormStateInterface $form_state = NULL): array {
    $context = $form_state ? (array) ($form_state->get(['entity_browser', 'widget_context']) ?? []) : [];
    if (!array_key_exists(self::BUNDLES_KEY, $context)) {
      $context = self::storedContext($form_state);
    }
    $bundles = array_values(array_filter((array) ($context[self::BUNDLES_KEY] ?? []), 'is_string'));
    if ($bundles) {
      $existing = array_keys(\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple());
      $bundles = array_values(array_intersect($bundles, array_map('strval', $existing)));
    }
    return $bundles ?: self::imageMediaTypeIds();
  }

  /**
   * Returns the widget context stored for the open pop-up, if any.
   *
   * @return array<string, mixed>
   *   The context the picker passed in #widget_context.
   */
  private static function storedContext(?FormStateInterface $form_state = NULL): array {
    $request = \Drupal::request();
    $uuid = ($form_state ? $form_state->get(['entity_browser', 'instance_uuid']) : NULL) ?: $request->query->get('uuid');
    if (!is_string($uuid) || $uuid === '' || !\Drupal::hasService('entity_browser.selection_storage')) {
      return [];
    }
    $stored = \Drupal::service('entity_browser.selection_storage')->get($uuid);
    return is_array($stored) && is_array($stored['widget_context'] ?? NULL) ? $stored['widget_context'] : [];
  }

  /**
   * Every media type whose source is an image.
   *
   * Detected, never hardcoded: core Image media, Acquia DAM image assets
   * ("acquia_dam_asset:image", embed or "Download and sync assets" mode) and
   * any source whose source field is an image field. PDFs, documents, video
   * and other DAM asset types are not images.
   *
   * @return string[]
   *   Media type ids.
   */
  public static function imageMediaTypeIds(): array {
    $types = [];
    if (!\Drupal::moduleHandler()->moduleExists('media')) {
      return $types;
    }
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $id => $type) {
      try {
        $source = $type->getSource();
        $definition = $source->getSourceFieldDefinition($type);
      }
      catch (\Throwable) {
        // A source plugin from an uninstalled module.
        continue;
      }
      if ($source->getPluginId() === 'image' || $type->get('source') === 'acquia_dam_asset:image' || ($definition !== NULL && $definition->getType() === 'image')) {
        $types[] = (string) $id;
      }
    }
    sort($types);
    return $types;
  }

  /**
   * Whether this request renders this browser's pop-up or its view.
   *
   * The pop-up page itself is the "entity_browser.BROWSER" route. Paging and
   * exposed filters reload the view through /views/ajax; core adds the
   * pop-up's query string there, so "meck_dam_cardinality" (added by
   * processBrowser()) or a stored widget context with BUNDLES_KEY marks it.
   */
  public static function inBrowserRequest(): bool {
    $route = (string) \Drupal::routeMatch()->getRouteName();
    if ($route === 'entity_browser.' . self::BROWSER) {
      return TRUE;
    }
    if ($route !== 'views.ajax') {
      return FALSE;
    }
    return \Drupal::request()->query->has('meck_dam_cardinality') || array_key_exists(self::BUNDLES_KEY, self::storedContext());
  }

  /**
   * Id of the where group added to the remote Acquia DAM query.
   */
  public const REMOTE_GROUP = 'meck_dam_types';

  /**
   * Search value that matches no DAM asset.
   *
   * Used when none of the allowed media types is a DAM type, so the remote
   * list is empty instead of listing every asset.
   */
  public const REMOTE_NONE = 'meck_dam_no_allowed_type';

  /**
   * Whether this view display is shown by this browser's view widget.
   *
   * TRUE only while the pop-up is open (its own route, or Views AJAX paging
   * from it) and only for the view and display named in the widgets of
   * meck_dam_image_modal_browser.
   */
  public static function isBrowserView(ViewExecutable $view, ?string $display_id): bool {
    if ($display_id === NULL || $display_id === '' || !self::inBrowserRequest()) {
      return FALSE;
    }
    foreach ((array) \Drupal::config('entity_browser.browser.' . self::BROWSER)->get('widgets') as $widget) {
      if (($widget['id'] ?? '') === 'view' && ($widget['settings']['view'] ?? '') === $view->id() && ($widget['settings']['view_display'] ?? '') === $display_id) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Limits a local media view to the allowed media types (images by default).
   *
   * Called from hook_views_pre_view(). Adds a bundle filter to views on
   * media_field_data (local media). Remote Acquia DAM views
   * ("acquia_dam_assets") only get their results cache turned off here and
   * are filtered in alterRemoteQuery() instead, because their rows come
   * from the DAM search API, not the media table. Only touches the view used by this
   * browser's view widget, and only inside this browser, so the same view
   * in other browsers (for example rjsf_dam_image_browser) and the Document
   * list and Project tracker document pickers (Media Library) are unchanged.
   * Several Mecklenburg modules ship this; the filter is added once.
   */
  public static function filterBrowserView(ViewExecutable $view, ?string $display_id): void {
    $base = $view->storage->get('base_table');
    if (!in_array($base, ['media_field_data', 'acquia_dam_assets'], TRUE) || !self::isBrowserView($view, $display_id)) {
      return;
    }
    if ($base === 'acquia_dam_assets') {
      // Remote DAM view: the type limit goes into the DAM search, see
      // alterRemoteQuery(). Views caches results by SQL query, which a remote
      // query does not have, so a cached list from another browser could be
      // served here (or ours there): no results cache in this pop-up. The
      // shipped acquia_dam views use no cache for the same reason.
      $view->setDisplay($display_id);
      $view->display_handler->setOption('cache', ['type' => 'none', 'options' => []]);
      return;
    }
    $view->setDisplay($display_id);
    if (isset($view->getHandlers('filter', $display_id)[self::FILTER_ID])) {
      return;
    }
    $bundles = self::browserBundles();
    // No image media type at all: list nothing rather than everything.
    $value = $bundles ? array_combine($bundles, $bundles) : ['meck_dam_none' => 'meck_dam_none'];
    $view->addHandler($display_id, 'filter', 'media_field_data', 'bundle', [
      'operator' => 'in',
      'value' => $value,
      'group' => 1,
      'entity_type' => 'media',
      'entity_field' => 'bundle',
      'plugin_id' => 'bundle',
    ], self::FILTER_ID);
  }

  /**
   * Limits a remote Acquia DAM view to the allowed asset types.
   *
   * Called from hook_views_pre_execute(). The DAM browser view in the site
   * ("acquia_dam_asset_entity_browser") is based on "acquia_dam_assets", a
   * Views Remote Data table: its rows come from the Acquia DAM (Widen)
   * search API, so a media bundle filter never reaches it.
   *
   * This adds one condition to the remote query, the same way acquia_dam's
   * own "FileType" contextual filter (AssetTypeArgument, used by the Media
   * Library) does: $query->addWhere(group, asset_search_key,
   * asset_search_value, '='), with the key and value taken from the
   * "acquia_dam_asset:*" media source definition of each allowed media type
   * (for Acquia DAM: Image that is "ft" and "image"). acquia_dam's
   * RemoteDataSubscriber::doQuery() turns it into "ft:(image)" in the
   * search expression it sends to the DAM, so the DAM returns images only
   * and the "Displaying 1 - 12 of N" count is the image count.
   *
   * Nothing is added when the view is not this browser's view, or when the
   * condition is already there (several Mecklenburg modules ship this).
   * Runs after the view is built and before the remote query is sent, so
   * it works whether or not the view has acquia_dam's "File type"
   * contextual filter; the condition is added at run time.
   */
  public static function alterRemoteQuery(ViewExecutable $view): void {
    $query = $view->query ?? NULL;
    if ($view->storage->get('base_table') !== 'acquia_dam_assets' || !is_object($query) || !method_exists($query, 'addWhere') || !property_exists($query, 'where')) {
      return;
    }
    if (isset($query->where[self::REMOTE_GROUP]) || !self::isBrowserView($view, $view->current_display)) {
      return;
    }
    $terms = self::remoteSearchTerms(self::browserBundles());
    if (count($terms) === 1) {
      // The same call AssetTypeArgument::query() makes.
      $query->addWhere(self::REMOTE_GROUP, $terms[0][0], $terms[0][1], '=');
    }
    elseif ($terms) {
      // Several DAM types: one OR group, passed through as search text.
      $parts = array_map(static fn (array $term): string => $term[0] . ':(' . $term[1] . ')', $terms);
      $query->addWhere(self::REMOTE_GROUP, 'search', '(' . implode(' OR ', $parts) . ')', '=');
    }
    else {
      // No allowed type is a DAM type (for example the 360 viewer when the
      // DAM is in embed mode): list nothing rather than everything.
      $query->addWhere(self::REMOTE_GROUP, 'ft', self::REMOTE_NONE, '=');
    }
  }

  /**
   * Maps media types to Acquia DAM search terms.
   *
   * Only media types whose source is "acquia_dam_asset:*" have a term; it
   * is the source definition's "asset_search_key" (default "ft") and
   * "asset_search_value", as in acquia_dam's AssetTypeArgument. Other types
   * (core Image, for example) are local and have no DAM term.
   *
   * @param string[] $bundles
   *   Media type ids.
   *
   * @return array<int, array{0: string, 1: string}>
   *   Unique [key, value] pairs, for example [['ft', 'image']].
   */
  public static function remoteSearchTerms(array $bundles): array {
    $terms = [];
    if (!$bundles || !\Drupal::moduleHandler()->moduleExists('media')) {
      return $terms;
    }
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple($bundles) as $type) {
      if (!str_starts_with((string) $type->get('source'), 'acquia_dam_asset:')) {
        continue;
      }
      try {
        $definition = $type->getSource()->getPluginDefinition();
      }
      catch (\Throwable) {
        continue;
      }
      $value = (string) ($definition['asset_search_value'] ?? '');
      if ($value === '') {
        continue;
      }
      $key = (string) ($definition['asset_search_key'] ?? 'ft');
      $terms[$key . ':' . $value] = [$key, $value];
    }
    ksort($terms);
    return array_values($terms);
  }

  /**
   * Drops remote rows whose media type is not allowed (safety net).
   *
   * Called from hook_views_post_execute(). acquia_dam has already turned
   * each DAM asset into an unsaved media item of the matching media type
   * (MediaTypeResolver). If the DAM ever returned a non-image despite the
   * search condition, that row is removed here, so a PDF never shows in
   * the pop-up. The pager count is not changed.
   */
  public static function pruneRemoteResults(ViewExecutable $view): void {
    if ($view->storage->get('base_table') !== 'acquia_dam_assets' || !$view->result || !self::isBrowserView($view, $view->current_display)) {
      return;
    }
    $bundles = self::browserBundles();
    $kept = [];
    foreach ($view->result as $row) {
      $entity = $row->_entity ?? NULL;
      if ($entity instanceof MediaInterface && in_array($entity->bundle(), $bundles, TRUE)) {
        $row->index = count($kept);
        $kept[] = $row;
      }
    }
    if (count($kept) !== count($view->result)) {
      $view->result = $kept;
    }
  }

  /**
   * Refuses a selection that is not an allowed media type (server side).
   *
   * Form validate handler of the pop-up: runs after Entity Browser's own
   * validation, before the selection is handed to the picker. Covers picks
   * the list no longer shows (an old tab, a changed URL or a crafted post).
   *
   * A row is "media:ID". In the remote DAM view the ID is the DAM asset id
   * (a UUID) of a media item that may not exist yet; its type is read from
   * the media item already imported for that asset, else from the DAM
   * (acquia_dam's client and MediaTypeResolver). When the DAM can't be
   * reached the pick is not refused here: the list itself is already
   * limited to images.
   */
  public static function validateBrowserSelection(array &$form, FormStateInterface $form_state): void {
    $input = $form_state->getUserInput()['entity_browser_select'] ?? NULL;
    if ($input === NULL || $input === '' || $input === []) {
      return;
    }
    $rows = is_array($input) ? array_values(array_filter($input, 'is_scalar')) : [$input];
    $bundles = self::browserBundles($form_state);
    $storage = \Drupal::entityTypeManager()->getStorage('media');
    $errors = [];
    foreach ($rows as $row) {
      $parts = explode(':', (string) $row, 2);
      if ((string) $row === '' || (string) $row === '0') {
        continue;
      }
      if (count($parts) === 2 && $parts[0] === 'media' && self::isAssetId($parts[1])) {
        $type = self::assetMediaType($parts[1]);
        if ($type === NULL) {
          continue;
        }
        if (!in_array((string) $type['bundle'], $bundles, TRUE)) {
          $errors[] = new TranslatableMarkup('%label (@type) is not an image, so it can’t be used here. Pick an image.', [
            '%label' => $type['label'],
            '@type' => $type['type'],
          ]);
        }
        continue;
      }
      $media = count($parts) === 2 && $parts[0] === 'media' && ctype_digit($parts[1]) ? $storage->load($parts[1]) : NULL;
      if (!$media instanceof MediaInterface) {
        $errors[] = new TranslatableMarkup('That item can’t be used here: only images can be picked.');
      }
      elseif (!in_array($media->bundle(), $bundles, TRUE)) {
        $type = $media->get('bundle')->entity;
        $errors[] = new TranslatableMarkup('%label (@type) is not an image, so it can’t be used here. Pick an image.', [
          '%label' => $media->label(),
          '@type' => $type ? $type->label() : $media->bundle(),
        ]);
      }
    }
    if ($errors) {
      $message = implode(' ', array_map('strval', array_unique(array_map('strval', $errors))));
      $element = $form['widget']['view']['entity_browser_select'] ?? NULL;
      if (is_array($element)) {
        $form_state->setError($form['widget']['view']['entity_browser_select'], new FormattableMarkup($message, []));
      }
      else {
        $form_state->setErrorByName('entity_browser_select', new FormattableMarkup($message, []));
      }
    }
  }

  /**
   * Whether a selection id is an Acquia DAM asset id (a UUID).
   */
  private static function isAssetId(string $id): bool {
    return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
  }

  /**
   * Finds the media type of a DAM asset picked in the remote view.
   *
   * First the media item already imported for the asset (acquia_dam's
   * AssetRepository::find()), else the asset from the DAM resolved with
   * acquia_dam's MediaTypeResolver, the same way the remote view does.
   *
   * @return array{bundle: string, label: string, type: string}|null
   *   NULL when acquia_dam is missing or the DAM can't be reached.
   */
  private static function assetMediaType(string $asset_id): ?array {
    if (!\Drupal::hasService('acquia_dam.asset_repository')) {
      return NULL;
    }
    try {
      $ids = \Drupal::service('acquia_dam.asset_repository')->find([$asset_id]);
      $media = $ids ? \Drupal::entityTypeManager()->getStorage('media')->load(reset($ids)) : NULL;
      if ($media instanceof MediaInterface) {
        $type = $media->get('bundle')->entity;
        return [
          'bundle' => $media->bundle(),
          'label' => (string) $media->label(),
          'type' => $type ? (string) $type->label() : $media->bundle(),
        ];
      }
      $asset = \Drupal::service('acquia_dam.client.factory')->getUserClient()->getAsset($asset_id);
      if (!is_array($asset) || !$asset) {
        return NULL;
      }
      $type = \Drupal::service('acquia_dam.media_type_resolver')->resolve($asset);
      $label = (string) ($asset['filename'] ?? $asset_id);
      if ($type === NULL) {
        return [
          'bundle' => '',
          'label' => $label,
          'type' => (string) ($asset['file_properties']['format_type'] ?? 'unknown'),
        ];
      }
      return ['bundle' => (string) $type->id(), 'label' => $label, 'type' => (string) $type->label()];
    }
    catch (\Throwable $e) {
      \Drupal::logger('meck_dam_picker')->warning('Could not check the type of DAM asset @id: @message', [
        '@id' => $asset_id,
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

}
