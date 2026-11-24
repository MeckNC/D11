<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube_gallery\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\responsive_youtube_gallery\YouTubeData;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\responsive_youtube_gallery\ApDate;

/**
 * Site settings: the YouTube Data API key and how long details are kept.
 *
 * A key typed here is kept in State (not in exported configuration). It can
 * also come from settings.php ($settings['youtube_gallery_api_key'] or
 * $config['responsive_youtube_gallery.settings']['api_key']) or from the Key
 * module; then the field is locked. The key is never printed in the page:
 * the field holds a placeholder that ends in the key's last four characters.
 */
final class YouTubeGallerySettingsForm extends ConfigFormBase {

  /**
   * Placeholder for "keep the saved key".
   */
  private const MASK = '••••••••••••••••••••••••••••••••••••';

  /**
   * The id of the status message wrapper.
   */
  private const STATUS = 'ryg-key-status-wrapper';

  protected YouTubeData $youtubeData;

  protected StateInterface $state;

  protected DateFormatterInterface $dateFormatter;

  protected EntityTypeManagerInterface $entityTypeManager;

  protected ModuleHandlerInterface $moduleHandler;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->youtubeData = $container->get(YouTubeData::class);
    $instance->state = $container->get('state');
    $instance->dateFormatter = $container->get('date.formatter');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->moduleHandler = $container->get('module_handler');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'responsive_youtube_gallery_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['responsive_youtube_gallery.settings'];
  }

  /**
   * The placeholder shown for a saved key.
   */
  private static function mask(string $key): string {
    return self::MASK . mb_substr($key, -4);
  }

  /**
   * Formats a time in AP Style: "7:05 a.m. Oct. 27, 2026 EDT".
   */
  private function when(int $timestamp): string {
    $tz = date_default_timezone_get();
    return ApDate::dateTime($timestamp, FALSE, $tz) . ' ' . $this->dateFormatter->format($timestamp, 'custom', 'T', $tz);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('responsive_youtube_gallery.settings');
    $info = $this->youtubeData->keyInfo();
    $locked = in_array($info['source'], ['settings', 'key'], TRUE);
    $last4 = $info['key'] !== '' ? mb_substr($info['key'], -4) : '';

    $form['#attached']['library'][] = 'responsive_youtube_gallery/settings_form';
    $form['#attributes']['class'][] = 'ryg-settings';

    $form['status'] = $this->statusMessage($form_state, $info) + ['#weight' => -100];

    $form['api'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ryg-settings__card']],
      'heading' => [
        '#type' => 'html_tag',
        '#tag' => 'h2',
        '#value' => $this->t('YouTube Data API'),
      ],
    ];
    $form['api']['key_row'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ryg-key-row']],
    ];
    if ($locked) {
      $form['api']['key_row']['api_key_locked'] = [
        '#type' => 'textfield',
        '#title' => $this->t('YouTube API key'),
        '#id' => 'ryg-api-key',
        '#value' => $info['source'] === 'key'
          ? (string) $this->t('From the Key module: @label', ['@label' => $info['label']])
          : (string) $this->t('Set in settings file'),
        '#disabled' => TRUE,
        '#description' => $this->helpSteps(),
        '#after_build' => ['::describeKey'],
      ];
    }
    else {
      $form['api']['key_row']['api_key'] = [
        '#type' => 'password',
        '#title' => $this->t('YouTube API key'),
        '#id' => 'ryg-api-key',
        '#maxlength' => 128,
        '#size' => 46,
        '#attributes' => [
          'autocomplete' => 'off',
          'spellcheck' => 'false',
          'class' => ['ryg-api-key'],
        ] + ($last4 !== '' ? ['value' => self::mask($info['key'])] : []),
        '#description' => $this->helpSteps(),
        '#after_build' => ['::describeKey'],
      ];
      $form['api']['key_row']['buttons'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['ryg-key-buttons']],
        'show' => [
          '#type' => 'html_tag',
          '#tag' => 'button',
          '#value' => $this->t('Show key'),
          '#attributes' => [
            'type' => 'button',
            'class' => ['button', 'button--small', 'ryg-show-key'],
            'aria-pressed' => 'false',
            'aria-controls' => 'ryg-api-key',
            'data-ryg-show' => $this->t('Show key'),
            'data-ryg-hide' => $this->t('Hide key'),
            // Shown by script; without it the button would do nothing.
            'hidden' => 'hidden',
          ],
        ],
        'test' => [
          '#type' => 'submit',
          '#value' => $this->t('Test key'),
          '#name' => 'ryg_test_key',
          '#button_type' => 'small',
          '#attributes' => ['class' => ['button--small', 'ryg-test-key']],
          '#submit' => ['::testKeySubmit'],
          '#limit_validation_errors' => [['api_key']],
          '#ajax' => [
            'callback' => '::testKeyAjax',
            'wrapper' => self::STATUS,
            'progress' => ['type' => 'throbber', 'message' => $this->t('Testing the key with YouTube')],
          ],
        ],
      ];
    }
    if ($locked) {
      $form['api']['key_row']['buttons']['test'] = [
        '#type' => 'submit',
        '#value' => $this->t('Test key'),
        '#name' => 'ryg_test_key',
        '#attributes' => ['class' => ['button--small', 'ryg-test-key']],
        '#submit' => ['::testKeySubmit'],
        '#limit_validation_errors' => [],
        '#ajax' => [
          'callback' => '::testKeyAjax',
          'wrapper' => self::STATUS,
          'progress' => ['type' => 'throbber', 'message' => $this->t('Testing the key with YouTube')],
        ],
      ];
    }
    $status = match ($info['source']) {
      'site' => $this->t('Saved key ends in <strong>…@last4</strong>. Leave the field as it is to keep it; clear it and save to remove it.', ['@last4' => $last4]),
      'settings' => $this->t('The key is set in the settings file and ends in <strong>…@last4</strong>. Change it there.', ['@last4' => $last4]),
      'key' => $this->t('The key comes from the Key module key “@label” and ends in <strong>…@last4</strong>. Change it there.', ['@label' => $info['label'], '@last4' => $last4]),
      default => $this->t('No key is saved yet.'),
    };
    $form['api']['key_status'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['ryg-key-status'], 'id' => 'ryg-api-key-status'],
      '#value' => $status,
    ];

    if ($this->moduleHandler->moduleExists('key') && $this->entityTypeManager->hasDefinition('key') && $info['source'] !== 'settings') {
      $options = [];
      foreach ($this->entityTypeManager->getStorage('key')->loadMultiple() as $key) {
        $options[$key->id()] = $key->label();
      }
      $form['api']['key_id'] = [
        '#type' => 'select',
        '#title' => $this->t('Or use a key from the Key module'),
        '#options' => $options,
        '#empty_option' => $this->t('- Not used -'),
        '#default_value' => (string) ($config->get('key_id') ?? ''),
        '#description' => $this->t('When a Key module key is chosen, it is used instead of the key typed above.'),
      ];
    }

    $form['api']['needs'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ryg-needs']],
      'title' => [
        '#type' => 'html_tag',
        '#tag' => 'h3',
        '#value' => $this->t('What needs the key'),
      ],
      'list' => [
        '#theme' => 'item_list',
        '#items' => [
          ['#markup' => $this->t('<strong>Video length</strong> on thumbnails (for example 12:34)')],
          ['#markup' => $this->t('The automatic <strong>CC badge</strong> (editors can still turn it on or off by hand without a key)')],
          ['#markup' => $this->t('<strong>YouTube playlist</strong> as a video source')],
        ],
      ],
      'without' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Without a key, galleries keep working: videos show without length, the CC badge only shows where an editor turned it on, and playlist galleries show a “Watch the playlist on YouTube” link instead.'),
      ],
    ];

    $form['api']['cache_lifetime'] = [
      '#type' => 'select',
      '#title' => $this->t('Keep YouTube details for'),
      '#options' => $this->youtubeData->lifetimeOptions(),
      '#default_value' => $this->youtubeData->lifetime(),
      '#description' => $this->t('How long length and caption details are saved before checking YouTube again. Each playlist can set its own “Refresh every”. Google gives 10,000 free requests a day; a refresh uses about 1 to 3, so one key can serve all 43 sites.'),
    ];

    $form['api']['web_team'] = [
      '#type' => 'details',
      '#title' => $this->t('For the web team: one key for all 43 sites'),
      '#open' => FALSE,
      'text' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Set it once in a secrets or settings.php file instead of on each site. When it is set there, this field is locked and shows “Set in settings file”.'),
      ],
      'code' => [
        '#type' => 'html_tag',
        '#tag' => 'code',
        '#attributes' => ['class' => ['ryg-code']],
        '#value' => Html::escape("\$config['responsive_youtube_gallery.settings']['api_key'] = getenv('YOUTUBE_API_KEY');"),
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * After build: the key field is also described by the "Saved key" line.
   */
  public function describeKey(array $element, FormStateInterface $form_state): array {
    $element['#attributes']['aria-describedby'] = trim(($element['#attributes']['aria-describedby'] ?? '') . ' ryg-api-key-status');
    return $element;
  }

  /**
   * The steps to get a key (the field description).
   */
  private function helpSteps(): array {
    return [
      'intro' => ['#markup' => $this->t('A free key from Google that lets this site read public details about YouTube videos. It is not a password to the county’s YouTube channel and can’t change anything there. To get one:')],
      'steps' => [
        '#theme' => 'item_list',
        '#list_type' => 'ol',
        '#items' => [
          ['#markup' => $this->t('Sign in at <a href=":url">console.cloud.google.com</a> with a county Google account.', [':url' => 'https://console.cloud.google.com/'])],
          ['#markup' => $this->t('Create a project (for example “MeckNC website”).')],
          ['#markup' => $this->t('Go to APIs &amp; Services › Library, find <strong>YouTube Data API v3</strong> and choose Enable.')],
          ['#markup' => $this->t('Go to APIs &amp; Services › Credentials › Create credentials › API key.')],
          ['#markup' => $this->t('Choose Edit API key › API restrictions › Restrict key › YouTube Data API v3, then Save. Paste the key here.')],
        ],
      ],
    ];
  }

  /**
   * The message at the top: whether the key works.
   */
  private function statusMessage(FormStateInterface $form_state, array $info): array {
    $test = $form_state->get('responsive_youtube_gallery_test');
    if (!$test && $info['key'] !== '') {
      $saved = $this->state->get(YouTubeData::STATE_TEST);
      if (is_array($saved) && ($saved['hash'] ?? '') === hash('sha256', $info['key'])) {
        $test = $saved;
      }
    }
    if ($test && $test['ok']) {
      $count = $this->countGalleries();
      $type = 'status';
      $message = $this->t('<strong>The key works.</strong> Tested @when.', ['@when' => $this->when((int) $test['time'])]);
      if ($count !== NULL) {
        $message = $this->formatPlural($count, '<strong>The key works.</strong> Tested @when. 1 gallery on this site uses it.', '<strong>The key works.</strong> Tested @when. @count galleries on this site use it.', ['@when' => $this->when((int) $test['time'])]);
      }
    }
    elseif ($test) {
      $type = 'error';
      $message = $this->t('<strong>The key did not work</strong> when tested @when: @reason', [
        '@when' => $this->when((int) $test['time']),
        '@reason' => $test['message'],
      ]);
    }
    elseif ($info['key'] !== '') {
      $type = 'warning';
      $message = $this->t('A key is set but has not been tested yet. Choose “Test key” to check it with YouTube.');
    }
    else {
      $type = 'warning';
      $message = $this->t('No YouTube API key yet. Galleries keep working, without video length, the automatic CC badge or playlists.');
    }
    return [
      '#type' => 'container',
      '#attributes' => ['id' => self::STATUS],
      // Claro's message look without role="contentinfo", which must not
      // sit inside <main>.
      'message' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['messages', 'messages--' . $type, 'ryg-key-message']],
        'heading' => [
          '#type' => 'html_tag',
          '#tag' => 'h2',
          '#attributes' => ['class' => ['visually-hidden']],
          '#value' => match ($type) {
            'status' => $this->t('Status message'),
            'error' => $this->t('Error message'),
            default => $this->t('Warning message'),
          },
        ],
        'text' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#attributes' => ['class' => ['ryg-key-message__text']],
          '#value' => $message,
        ],
      ],
    ];
  }

  /**
   * How many gallery blocks the site has, or NULL if it can't tell.
   *
   * Counts placed blocks, gallery blocks in Layout Builder defaults and in
   * the current revision of Layout Builder overrides (first 500 entities per
   * type), and displays that use the gallery field formatter.
   */
  private function countGalleries(): ?int {
    try {
      $count = count($this->entityTypeManager->getStorage('block')->loadByProperties(['plugin' => 'responsive_youtube_gallery']));
      $layout_builder = $this->moduleHandler->moduleExists('layout_builder');
      $sections = [];
      foreach ($this->entityTypeManager->getStorage('entity_view_display')->loadMultiple() as $display) {
        $uses_layout_builder = method_exists($display, 'isLayoutBuilderEnabled') && $display->isLayoutBuilderEnabled();
        // Link fields shown with the gallery formatter count once per display.
        foreach ($uses_layout_builder ? [] : $display->getComponents() as $component) {
          if (($component['type'] ?? '') === 'responsive_youtube_gallery_link') {
            $count++;
          }
        }
        if ($layout_builder && $uses_layout_builder && method_exists($display, 'getSections')) {
          $sections = array_merge($sections, $display->getSections());
        }
      }
      $map = $layout_builder ? \Drupal::service('entity_field.manager')->getFieldMapByFieldType('layout_section') : [];
      foreach ($map as $entity_type_id => $fields) {
        if (!isset($fields['layout_builder__layout'])) {
          continue;
        }
        $storage = $this->entityTypeManager->getStorage($entity_type_id);
        $ids = $storage->getQuery()
          ->accessCheck(FALSE)
          ->condition('layout_builder__layout.section', '%responsive_youtube_gallery%', 'LIKE')
          ->range(0, 500)
          ->execute();
        $database = \Drupal::database();
        if (!$ids && $database->driver() === 'sqlite' && method_exists($storage, 'getTableMapping')) {
          // SQLite's LIKE stops at the NUL bytes in serialized sections.
          $definition = \Drupal::service('entity_field.manager')->getFieldStorageDefinitions($entity_type_id)['layout_builder__layout'];
          $mapping = $storage->getTableMapping();
          $table = $mapping->getDedicatedDataTableName($definition);
          $column = $mapping->getFieldColumnName($definition, 'section');
          $ids = $database->select($table, 't')
            ->fields('t', ['entity_id'])
            ->where("INSTR($column, :plugin) > 0", [':plugin' => 'responsive_youtube_gallery'])
            ->range(0, 500)
            ->execute()
            ->fetchCol();
        }
        foreach ($storage->loadMultiple($ids) as $entity) {
          foreach ($entity->get('layout_builder__layout') as $item) {
            $sections[] = $item->section;
          }
        }
      }
      foreach ($sections as $section) {
        foreach ($section->getComponents() as $component) {
          if ($component->getPluginId() === 'responsive_youtube_gallery') {
            $count++;
          }
        }
      }
      return $count;
    }
    catch (\Throwable $e) {
      return NULL;
    }
  }

  /**
   * The key to test: the one typed in the field, or the active key.
   */
  private function keyToTest(FormStateInterface $form_state): array {
    $info = $this->youtubeData->keyInfo();
    $typed = trim((string) $form_state->getValue('api_key', ''));
    if ($info['source'] === 'site' && $typed === self::mask($info['key'])) {
      $typed = '';
    }
    if (in_array($info['source'], ['settings', 'key'], TRUE) || $typed === '') {
      return [$info['key'], TRUE];
    }
    return [$typed, FALSE];
  }

  /**
   * Submit callback for "Test key".
   */
  public function testKeySubmit(array &$form, FormStateInterface $form_state): void {
    [$key, $active] = $this->keyToTest($form_state);
    $result = $this->youtubeData->test($key);
    $result['hash'] = hash('sha256', $key);
    if ($active && $key !== '') {
      $this->state->set(YouTubeData::STATE_TEST, $result);
    }
    $form_state->set('responsive_youtube_gallery_test', $result);
    $form_state->setRebuild();
  }

  /**
   * Ajax callback for "Test key": replaces and announces the message.
   */
  public function testKeyAjax(array &$form, FormStateInterface $form_state): AjaxResponse {
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#' . self::STATUS, $form['status']));
    $test = $form_state->get('responsive_youtube_gallery_test');
    if ($test) {
      $response->addCommand(new AnnounceCommand($test['ok']
        ? (string) $this->t('The key works.')
        : (string) $this->t('The key did not work: @reason', ['@reason' => $test['message']]), 'assertive'));
    }
    return $response;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $info = $this->youtubeData->keyInfo();
    if (!in_array($info['source'], ['settings', 'key'], TRUE)) {
      $typed = trim((string) $form_state->getValue('api_key', ''));
      if ($typed !== '' && $typed !== self::mask($info['key']) && !preg_match('/^[A-Za-z0-9_-]{20,128}$/', $typed)) {
        $form_state->setErrorByName('api_key', $this->t('That doesn’t look like a YouTube API key. Keys are letters, numbers, dashes and underscores, usually 39 characters starting with “AIza”.'));
      }
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $info = $this->youtubeData->keyInfo();
    $changed = FALSE;
    if (!in_array($info['source'], ['settings', 'key'], TRUE)) {
      $typed = trim((string) $form_state->getValue('api_key', ''));
      $old = (string) ($this->state->get(YouTubeData::STATE_KEY) ?? '');
      if ($old !== '' && $typed === self::mask($old)) {
        // The placeholder: keep the saved key.
      }
      elseif ($typed === '') {
        if ($old !== '') {
          $this->state->delete(YouTubeData::STATE_KEY);
          $this->state->delete(YouTubeData::STATE_TEST);
          $changed = TRUE;
          $this->messenger()->addStatus($this->t('The YouTube API key was removed.'));
        }
      }
      elseif ($typed !== $old) {
        $this->state->set(YouTubeData::STATE_KEY, $typed);
        $changed = TRUE;
        $test = $this->youtubeData->test($typed);
        $test['hash'] = hash('sha256', $typed);
        $this->state->set(YouTubeData::STATE_TEST, $test);
        if ($test['ok']) {
          $this->messenger()->addStatus($this->t('The YouTube API key was saved and works.'));
        }
        else {
          $this->messenger()->addWarning($this->t('The YouTube API key was saved, but YouTube did not accept it: @reason', ['@reason' => $test['message']]));
        }
      }
    }
    $config = $this->config('responsive_youtube_gallery.settings');
    $lifetime = (int) $form_state->getValue('cache_lifetime');
    $key_id = (string) ($form_state->getValue('key_id') ?? $config->get('key_id') ?? '');
    if ($lifetime !== (int) $config->get('cache_lifetime') || $key_id !== (string) $config->get('key_id')) {
      $changed = TRUE;
    }
    $config
      ->set('cache_lifetime', $lifetime)
      ->set('key_id', $key_id)
      ->save();
    if ($changed) {
      // Galleries are rebuilt with (or without) YouTube details.
      Cache::invalidateTags([YouTubeData::CACHE_TAG]);
    }
    parent::submitForm($form, $form_state);
  }

}
