<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\Element\EntityAutocomplete;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_not_found_feedback\ButtonStyles;
use Drupal\meck_not_found_feedback\Form\WidgetSettingsElements;
use Drupal\meck_not_found_feedback\HitRecorder;
use Drupal\meck_not_found_feedback\NotFoundPage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * "Page not found" block: search, popular links and an optional comment.
 *
 * Place it on the site's 404 page (Layout Builder or the block layout).
 * Every 404 is logged by the server whether or not this block is shown;
 * the block only adds the visitor's optional comment to that hit.
 */
#[Block(
  id: 'meck_not_found_feedback',
  admin_label: new TranslatableMarkup('Page not found (404 feedback)'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class NotFoundBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;

  /**
   * Most popular links per block.
   */
  public const MAX_LINKS = 8;

  /**
   * Default texts.
   */
  public const DEFAULT_HEADING = 'Sorry, we can’t find that page';
  public const DEFAULT_INTRO = 'The page may have moved, or the link may be old.';
  public const DEFAULT_LINKS_HEADING = 'Popular pages';
  public const DEFAULT_SEARCH_LABEL = 'Search this site';

  /**
   * Example path shown in previews.
   */
  public const PREVIEW_PATH = '/example-old-page';

  protected RequestStack $requestStack;
  protected RouteMatchInterface $routeMatch;
  protected EntityTypeManagerInterface $entityTypeManager;
  protected AccountInterface $currentUser;
  protected HitRecorder $recorder;
  protected NotFoundPage $notFoundPage;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $block = new self($configuration, $plugin_id, $plugin_definition);
    $block->requestStack = $container->get('request_stack');
    $block->routeMatch = $container->get('current_route_match');
    $block->entityTypeManager = $container->get('entity_type.manager');
    $block->currentUser = $container->get('current_user');
    $block->recorder = $container->get('meck_not_found_feedback.recorder');
    $block->notFoundPage = $container->get('meck_not_found_feedback.page');
    return $block;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The block prints its own heading.
      'label_display' => '0',
      'data' => [
        'heading' => '',
        'heading_level' => '2',
        'heading_display' => '',
        'heading_highlight' => 'primary-color-teal',
        'heading_center' => FALSE,
        'button_color' => '',
        'intro' => '',
        'only_404' => TRUE,
        'search_enabled' => TRUE,
        'search_label' => '',
        'search_path' => '/search',
        'search_param' => 'keyword',
        'links_heading' => '',
        'links' => [],
        'contact_url' => '',
      ],
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // meck_not_found_feedback/howto/meck_not_found_feedback.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'meck_not_found_feedback', $this->t('Page not found (404 feedback)'));
    $d = (array) $this->configuration['data'] + $this->defaultConfiguration()['data'];
    $form['data'] = ['#type' => 'container', '#tree' => TRUE];
    $form['data']['help'] = [
      '#markup' => '<p>' . $this->t('Every “page not found” hit is logged by the server, with or without this block. The comment box, the “You tried to open” line, the ignore list and retention are set in <a href=":url">Configuration › Content authoring › Page not found feedback</a>.', [':url' => Url::fromRoute('meck_not_found_feedback.settings')->toString()]) . '</p>',
    ];
    $form['data'] += WidgetSettingsElements::elements($d);
    $form['data']['heading']['#attributes']['placeholder'] = self::DEFAULT_HEADING;
    $form['data']['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro text'),
      '#default_value' => (string) $d['intro'],
      '#rows' => 2,
      '#maxlength' => 300,
      '#attributes' => ['placeholder' => self::DEFAULT_INTRO],
      '#description' => $this->t('Plain text. Empty: “@text”', ['@text' => self::DEFAULT_INTRO]),
      '#weight' => 1,
    ];
    $form['data']['only_404'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show only when the page was not found'),
      '#default_value' => !empty($d['only_404']),
      '#description' => $this->t('Recommended. On other pages the block is hidden, except on the page that holds it (for example the site’s 404 page opened directly) and when previewing the block as a Layout Builder component. Previews show an example address and do not save anything.'),
      '#weight' => 2,
    ];

    $form['data']['search'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced: search box'),
      '#open' => FALSE,
      '#weight' => 10,
    ];
    $form['data']['search']['search_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the search box'),
      '#default_value' => !empty($d['search_enabled']),
    ];
    $form['data']['search']['search_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Search label'),
      '#default_value' => (string) $d['search_label'],
      '#maxlength' => 80,
      '#attributes' => ['placeholder' => self::DEFAULT_SEARCH_LABEL],
      '#description' => $this->t('Plain text, for example “Search mecknc.gov”. Empty: “@text”', ['@text' => self::DEFAULT_SEARCH_LABEL]),
    ];
    $form['data']['search']['search_path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Search page'),
      '#default_value' => (string) $d['search_path'],
      '#maxlength' => 128,
      '#description' => $this->t('The site search page, starting with “/”. mecknc.gov: /search'),
    ];
    $form['data']['search']['search_param'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Keyword parameter'),
      '#default_value' => (string) $d['search_param'],
      '#maxlength' => 32,
      '#description' => $this->t('The name of the search page’s keyword field. mecknc.gov: keyword'),
    ];

    $form['data']['popular'] = [
      '#type' => 'details',
      '#title' => $this->t('Popular links'),
      '#open' => TRUE,
      '#weight' => 20,
      '#description' => $this->t('Up to @n links for this block. Drag to reorder (or use “Show row weights”). Rows without link text or a link are dropped; when there are none, the section is hidden.', ['@n' => self::MAX_LINKS]),
    ];
    $form['data']['popular']['links_heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => (string) $d['links_heading'],
      '#maxlength' => 80,
      '#attributes' => ['placeholder' => self::DEFAULT_LINKS_HEADING],
      '#description' => $this->t('Empty: “@text”', ['@text' => self::DEFAULT_LINKS_HEADING]),
    ];
    $table_id = Html::getUniqueId('mnf-links-table');
    $form['data']['popular']['links'] = [
      '#type' => 'table',
      '#header' => [$this->t('Link text'), $this->t('Link'), $this->t('Weight')],
      '#attributes' => ['id' => $table_id, 'class' => ['mnf-links-table']],
      '#tabledrag' => [[
        'action' => 'order',
        'relationship' => 'sibling',
        'group' => 'mnf-link-weight',
      ],
      ],
    ];
    $links = array_values((array) $d['links']);
    usort($links, static fn ($a, $b) => ((int) ($a['weight'] ?? 0)) <=> ((int) ($b['weight'] ?? 0)));
    for ($i = 0; $i < self::MAX_LINKS; $i++) {
      $link = $links[$i] ?? ['label' => '', 'uri' => '', 'weight' => $i];
      $n = $i + 1;
      $form['data']['popular']['links'][$i] = [
        '#attributes' => ['class' => ['draggable']],
        '#weight' => $i,
        'label' => [
          '#type' => 'textfield',
          '#title' => $this->t('Link text @n', ['@n' => $n]),
          '#title_display' => 'invisible',
          '#default_value' => (string) ($link['label'] ?? ''),
          '#maxlength' => 80,
          '#size' => 28,
        ],
        'uri' => [
          '#type' => 'entity_autocomplete',
          '#title' => $this->t('Link @n', ['@n' => $n]),
          '#title_display' => 'invisible',
          '#target_type' => 'node',
          // Accepts a page title (autocomplete), a path or a full URL.
          '#process_default_value' => FALSE,
          '#default_value' => self::displayUri((string) ($link['uri'] ?? '')),
          '#element_validate' => [[self::class, 'validateUri']],
          '#maxlength' => 2048,
          '#size' => 36,
          '#attributes' => ['data-autocomplete-first-character-blacklist' => '/#?'],
          '#description' => $n === 1 ? $this->t('Start typing a page title, or enter a path such as /parks or a full URL such as https://www.mecknc.gov/CharMeck311.') : '',
        ],
        'weight' => [
          '#type' => 'weight',
          '#title' => $this->t('Weight for link @n', ['@n' => $n]),
          '#title_display' => 'invisible',
          '#default_value' => $i,
          '#delta' => self::MAX_LINKS,
          '#attributes' => ['class' => ['mnf-link-weight']],
        ],
      ];
    }
    $form['data']['contact_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('“Contact us” link'),
      '#default_value' => (string) $d['contact_url'],
      '#maxlength' => 255,
      '#weight' => 30,
      '#description' => $this->t('A full URL or a path starting with “/”. Empty: the site setting (CharMeck 311).'),
    ];
    $form['#attached']['library'][] = 'meck_not_found_feedback/links_table';
    return $form;
  }

  /**
   * Converts the link field input to a URI, or sets an error.
   */
  public static function validateUri(array &$element, FormStateInterface $form_state): void {
    $input = trim((string) $element['#value']);
    if ($input === '') {
      $form_state->setValueForElement($element, '');
      return;
    }
    $uri = self::inputToUri($input);
    if ($uri === NULL) {
      $form_state->setError($element, new TranslatableMarkup('Link @title: enter a page title from the list, a path starting with “/”, or a full URL starting with https://.', ['@title' => $element['#title']]));
      return;
    }
    $form_state->setValueForElement($element, $uri);
  }

  /**
   * What an editor typed, as a stored URI (entity:, internal:, https:).
   */
  public static function inputToUri(string $input): ?string {
    $id = EntityAutocomplete::extractEntityIdFromAutocompleteInput($input);
    if ($id !== NULL && ctype_digit((string) $id)) {
      return 'entity:node/' . $id;
    }
    if ($input === '<front>') {
      return 'internal:/';
    }
    if ($input[0] === '/' && !str_starts_with($input, '//')) {
      return preg_match('/[\s<>"]/', $input) ? NULL : 'internal:' . $input;
    }
    if (preg_match('#^https?://#i', $input) && UrlHelper::isValid($input, TRUE)) {
      return $input;
    }
    if (preg_match('#^mailto:[^\s@]+@[^\s@]+$#i', $input)) {
      return $input;
    }
    return NULL;
  }

  /**
   * A stored URI as the editor sees it.
   */
  public static function displayUri(string $uri): string {
    if (preg_match('#^entity:node/(\d+)$#', $uri, $m)) {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load((int) $m[1]);
      return $node ? EntityAutocomplete::getEntityLabels([$node]) : '/node/' . $m[1];
    }
    if (str_starts_with($uri, 'internal:')) {
      $path = substr($uri, 9);
      return $path === '/' ? '<front>' : $path;
    }
    return $uri;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $contact = trim((string) $form_state->getValue(['data', 'contact_url']));
    if ($contact !== '' && self::inputToUri($contact) === NULL) {
      $form_state->setErrorByName('data][contact_url', $this->t('Enter a full URL (https://…) or a path starting with “/”.'));
    }
    $path = trim((string) $form_state->getValue(['data', 'search', 'search_path']));
    if ($path !== '' && ($path[0] !== '/' || str_starts_with($path, '//'))) {
      $form_state->setErrorByName('data][search][search_path', $this->t('The search page must be a path starting with “/”.'));
    }
    $param = trim((string) $form_state->getValue(['data', 'search', 'search_param']));
    if ($param !== '' && !preg_match('/^[A-Za-z0-9_\-\[\]]+$/', $param)) {
      $form_state->setErrorByName('data][search][search_param', $this->t('Use letters, numbers, “_” or “-” only.'));
    }
    foreach ((array) $form_state->getValue(['data', 'popular', 'links']) as $i => $row) {
      $label = trim((string) ($row['label'] ?? ''));
      $uri = trim((string) ($row['uri'] ?? ''));
      if (($label === '') !== ($uri === '')) {
        $form_state->setErrorByName('data][popular][links][' . $i . ($label === '' ? '][label' : '][uri'), $this->t('Popular link @n needs both link text and a link.', ['@n' => $i + 1]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $v = (array) $form_state->getValue('data');
    $data = WidgetSettingsElements::normalize($v);
    $links = [];
    $rows = (array) ($v['popular']['links'] ?? []);
    uasort($rows, static fn ($a, $b) => ((int) ($a['weight'] ?? 0)) <=> ((int) ($b['weight'] ?? 0)));
    foreach ($rows as $row) {
      $label = trim(strip_tags((string) ($row['label'] ?? '')));
      $uri = trim((string) ($row['uri'] ?? ''));
      if ($label !== '' && $uri !== '' && count($links) < self::MAX_LINKS) {
        $links[] = ['label' => mb_substr($label, 0, 80), 'uri' => $uri, 'weight' => count($links)];
      }
    }
    $search_path = trim((string) ($v['search']['search_path'] ?? ''));
    $this->configuration['data'] = $data + [
      'intro' => trim(strip_tags((string) ($v['intro'] ?? ''))),
      'only_404' => !empty($v['only_404']),
      'search_enabled' => !empty($v['search']['search_enabled']),
      'search_label' => self::plainText((string) ($v['search']['search_label'] ?? ''), 80),
      'search_path' => $search_path !== '' ? $search_path : '/search',
      'search_param' => trim((string) ($v['search']['search_param'] ?? '')) ?: 'keyword',
      'links_heading' => trim(strip_tags((string) ($v['popular']['links_heading'] ?? ''))),
      'links' => $links,
      'contact_url' => trim((string) ($v['contact_url'] ?? '')),
    ];
    $this->configuration['label_display'] = '0';
  }

  /**
   * Whether this response is a "page not found".
   */
  protected function isNotFound(): bool {
    return $this->notFoundPage->isNotFound();
  }

  /**
   * Whether this is the site 404 node or a direct view of a node holding the block.
   */
  protected function isHolderPage(): bool {
    $node = $this->notFoundPage->currentNode();
    if (!$node) {
      return FALSE;
    }
    return $this->notFoundPage->isNotFoundNode($node)
      || (!$this->notFoundPage->isNodeLayoutOverride() && NotFoundPage::layoutHolds($node, $this->getPluginId()));
  }

  /**
   * Text without tags, control characters or extra spaces.
   */
  public static function plainText(string $text, int $max): string {
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', $text));
    return mb_substr($text, 0, $max);
  }

  /**
   * Whether this is an editor's preview (Layout Builder, block demo).
   */
  protected function isPreview(): bool {
    return $this->inPreview || $this->routeMatch->getRouteName() === 'block.admin_demo';
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $d = (array) $this->configuration['data'] + $this->defaultConfiguration()['data'];
    $settings = $this->recorder->settings();
    $not_found = $this->isNotFound();
    $preview = !$not_found && ($this->isPreview() || $this->isHolderPage());
    $cache = [
      // The broken address differs per page, and the 404 page is rendered
      // in a subrequest, so the block itself is never render cached. The
      // whole page is still cached per address by the page cache.
      'max-age' => 0,
      'tags' => ['config:meck_not_found_feedback.settings', 'config:system.site'],
      // Preview visibility depends on the route and the note on permissions.
      'contexts' => ['route', 'user.permissions'],
    ];
    if (!$not_found && !$preview && !empty($d['only_404'])) {
      // 1.1.5: on an ordinary page the block shows nothing, and that is
      // cacheable. Max-age 0 here made every page using the theme
      // uncacheable once Cache Control Override was installed (Dec. 14,
      // 2026). 404s and previews keep max-age 0.
      $cache['max-age'] = Cache::PERMANENT;
      $cache['contexts'][] = 'url.path';
      return ['#cache' => $cache];
    }

    $tried = '';
    $ignored = FALSE;
    if ($not_found) {
      $main = $this->requestStack->getMainRequest();
      [$path, $query] = $this->recorder->normalize($main->getPathInfo(), (string) $main->getQueryString());
      // Addresses on the ignore list are never saved: no comment box.
      $ignored = $this->recorder->isIgnored($path);
      if ($settings->get('show_path')) {
        $tried = $path . ($query !== '' ? '?' . $query : '');
      }
    }
    elseif ($preview && $settings->get('show_path')) {
      $tried = self::PREVIEW_PATH;
    }

    // The block always has a heading (the default when empty).
    $heading = self::headingProps(array_merge($d, ['heading' => 'x']));
    $buttons = [];
    foreach (['search', 'send'] as $key) {
      $b = ButtonStyles::build('primary', (string) $d['button_color'], 'mnf');
      $buttons[$key] = ['classes' => implode(' ', $b['classes']), 'style' => $b['style']];
    }

    $links = [];
    $link_tags = [];
    foreach ((array) $d['links'] as $link) {
      $url = $this->linkUrl((string) ($link['uri'] ?? ''), $link_tags);
      if ($url !== NULL) {
        $links[] = ['title' => (string) $link['label'], 'url' => $url];
      }
    }

    $search = NULL;
    if (!empty($d['search_enabled'])) {
      try {
        $action = Url::fromUserInput((string) ($d['search_path'] ?: '/search'))->toString();
      }
      catch (\InvalidArgumentException) {
        $action = '/search';
      }
      // Blocks saved before 1.0.1 have an empty label: use the default.
      $label = self::plainText((string) ($d['search_label'] ?? ''), 80);
      $search = [
        'action' => $action,
        'param' => (string) ($d['search_param'] ?: 'keyword'),
        'label' => $label !== '' ? $label : (string) $this->t(self::DEFAULT_SEARCH_LABEL),
      ];
    }

    $contact = (string) ($d['contact_url'] ?: $settings->get('contact_url'));
    $contact_url = '';
    if ($contact !== '') {
      $contact_url = (string) $this->linkUrl((string) self::inputToUri($contact), $link_tags);
    }

    $id = Html::getUniqueId('mnf-' . substr(md5($this->getPluginId() . serialize($d)), 0, 8));
    $build = [
      '#type' => 'component',
      '#component' => 'meck_not_found_feedback:not-found',
      '#props' => [
        'id' => $id,
        'title' => (string) ($d['heading'] ?: $this->t(self::DEFAULT_HEADING)),
        'title_level' => $heading['level'],
        'sub_level' => $heading['sub_level'],
        'heading_classes' => $heading['classes'],
        // 1.1.0: a palette highlight's --meck-block-highlight ('' otherwise).
        'heading_style' => $heading['style'] ?? '',
        'intro' => (string) ($d['intro'] ?: $this->t(self::DEFAULT_INTRO)),
        'tried' => $tried,
        'search' => $search,
        'links_heading' => (string) ($d['links_heading'] ?: $this->t(self::DEFAULT_LINKS_HEADING)),
        'links' => $links,
        'comments' => (bool) $settings->get('comments_enabled') && (($not_found && !$ignored) || $preview),
        'contact_url' => $contact_url,
        'endpoint' => Url::fromRoute('meck_not_found_feedback.submit')->toString(),
        'token_url' => Url::fromRoute('system.csrftoken')->toString(),
        'live' => $not_found,
        'preview' => $preview,
        'preview_note' => $preview && $this->currentUser->hasPermission('administer 404 feedback') ? (string) $this->t('Preview: visitors see this on broken links.') : '',
        'buttons' => $buttons,
      ],
      '#attached' => self::headingAttached(),
      '#cache' => $cache,
    ];
    $build['#cache']['tags'] = Cache::mergeTags($build['#cache']['tags'], $link_tags);
    // 1.1.4: search suggestions, like every other site search box, when
    // Search suggest is installed and connected.
    if ($search !== NULL && \Drupal::hasService('meck_search_suggest.autosuggest')) {
      $combobox = \Drupal::service('meck_search_suggest.autosuggest')->attachments();
      $build['#cache']['tags'] = Cache::mergeTags($build['#cache']['tags'], $combobox['tags']);
      if (isset($combobox['attached'])) {
        $build['#attached'] = BubbleableMetadata::mergeAttachments($build['#attached'], $combobox['attached']);
        $build['#props']['search']['suggest'] = TRUE;
      }
    }
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'meck_not_found_feedback/button_fallback';
    }
    return $build;
  }

  /**
   * A link's URL string, or NULL when it is missing or not accessible.
   */
  protected function linkUrl(string $uri, array &$tags): ?string {
    if ($uri === '') {
      return NULL;
    }
    try {
      if (preg_match('#^entity:node/(\d+)$#', $uri, $m)) {
        $node = $this->entityTypeManager->getStorage('node')->load((int) $m[1]);
        if (!$node || !$node->access('view')) {
          return NULL;
        }
        $tags = Cache::mergeTags($tags, $node->getCacheTags());
        return $node->toUrl()->toString();
      }
      return Url::fromUri($uri)->toString();
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    return AccessResult::allowed();
  }

}
