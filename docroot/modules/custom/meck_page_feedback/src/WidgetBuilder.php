<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\meck_page_feedback\Form\WidgetSettingsElements;
use Drupal\node\NodeInterface;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the widget render array (the page-feedback SDC component).
 *
 * The widget is visible only to anonymous users. Its cache varies by page
 * and by whether the current user is anonymous.
 */
class WidgetBuilder {

  use HeadingSettingsTrait;

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected RouteMatchInterface $routeMatch,
    protected FeedbackPlacement $placement,
    protected AccountInterface $currentUser,
  ) {}

  /**
   * Settings keys a block can override.
   */
  public const SECTION_KEYS = ['heading', 'heading_level', 'heading_display', 'heading_highlight', 'heading_center', 'button_color', 'text_size'];

  /**
   * The module-wide widget settings (used by automatic placement).
   */
  public function defaults(): array {
    $c = $this->configFactory->get('meck_page_feedback.settings');
    return [
      'heading' => (string) ($c->get('question') ?: 'Was this page helpful?'),
      'heading_level' => (string) ($c->get('heading_level') ?: '2'),
      'heading_display' => (string) $c->get('heading_display'),
      'heading_highlight' => (string) $c->get('heading_highlight'),
      'heading_center' => (bool) $c->get('heading_center'),
      'button_color' => (string) $c->get('button_color'),
      // Sites that have not run update 10102 yet keep the original look.
      'text_size' => WidgetSettingsElements::textSize($c->get('text_size'), 'large'),
    ];
  }

  /**
   * The widget.
   *
   * @param array $section
   *   Heading and button settings (see SECTION_KEYS); missing keys use the
   *   module settings.
   * @param \Drupal\node\NodeInterface|null $node
   *   The node the feedback is about, or NULL for the current page.
   * @param bool $auto
   *   TRUE for automatic placement (a hand-placed block wins in the browser).
   */
  public function build(array $section = [], ?NodeInterface $node = NULL, bool $auto = FALSE): array {
    $section += $this->defaults();
    $config = $this->configFactory->get('meck_page_feedback.settings');
    // The settings config (tag config:meck_page_feedback.settings) is a
    // dependency, so changing the text size or any other setting refreshes
    // every cached page that shows the widget.
    $cache = (new CacheableMetadata())
      ->addCacheableDependency($config)
      ->addCacheTags(['config:meck_page_feedback.settings'])
      ->addCacheContexts(['route', 'url.path', 'user.roles:anonymous']);

    $node = $node ?? $this->currentNode();
    if ($node) {
      $cache->addCacheableDependency($node);
      $path = $this->placement->nodePath($node);
    }
    else {
      $path = Url::fromRoute('<current>')->toString();
      $path = parse_url($path, PHP_URL_PATH) ?: '/';
    }

    $heading = self::headingProps($section);
    $color = ButtonStyles::color($section['button_color'] ?? '');
    $buttons = [];
    foreach (['yes' => 'secondary', 'no' => 'secondary', 'send' => 'primary', 'skip' => 'secondary'] as $key => $style) {
      $b = ButtonStyles::build($style, $color, 'mpf');
      $buttons[$key] = ['classes' => implode(' ', $b['classes']), 'style' => $b['style']];
    }
    $reasons = [];
    foreach (FeedbackStorage::reasons() as $key => $label) {
      $reasons[] = ['key' => $key, 'label' => (string) $label];
    }
    $contact = trim((string) $config->get('contact_url'));
    if ($contact !== '' && !UrlHelper::isValid($contact, TRUE) && !str_starts_with($contact, '/')) {
      $contact = '';
    }

    $title = trim((string) $section['heading']) ?: 'Was this page helpful?';
    // 1.4.0: a display-only sample (block setting) shows to everyone, with
    // its buttons turned off and no script, so nothing can be sent.
    $preview = !empty($section['display_only']);
    $build = [
      '#access' => $preview ? AccessResult::allowed() : AccessResult::allowedIf($this->currentUser->isAnonymous())
        ->addCacheContexts(['user.roles:anonymous']),
      '#type' => 'component',
      '#component' => 'meck_page_feedback:page-feedback',
      '#props' => [
        'id' => Html::getUniqueId('mpf'),
        'title' => $title,
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        // 1.2.0: a palette highlight's --meck-block-highlight ('' otherwise).
        'heading_style' => $heading['style'] ?? '',
        'endpoint' => Url::fromRoute('meck_page_feedback.submit')->toString(),
        'token_url' => Url::fromRoute('system.csrftoken')->toString(),
        'entity_type' => $node ? 'node' : '',
        'entity_id' => $node ? (string) $node->id() : '',
        'path' => $path,
        'contact_url' => $contact,
        'reasons' => $reasons,
        'buttons' => $buttons,
        'auto' => $auto,
        'size' => WidgetSettingsElements::textSize($section['text_size'] ?? '', 'large'),
        'preview' => $preview,
      ],
      '#attached' => self::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'meck_page_feedback/button_fallback';
    }
    $cache->applyTo($build);
    return $build;
  }

  /**
   * The node of the current node page, if any.
   */
  public function currentNode(): ?NodeInterface {
    $node = $this->routeMatch->getParameter('node');
    if (is_numeric($node)) {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load($node);
    }
    return $node instanceof NodeInterface ? $node : NULL;
  }

}
