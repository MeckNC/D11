<?php

declare(strict_types=1);

namespace Drupal\meck_ordinance_listing;

use Drupal\Component\Utility\Html;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Sql\SqlEntityStorageInterface;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RequestStack;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the ordinance listing: search, Topic filter, Sort, cards and pager.
 *
 * Reads the Ordinance content type from meck_ordinance as it is:
 * - title: the ordinance name (searched).
 * - field_ord_summary: one-sentence summary (searched, shown on the card).
 * - field_ord_tags: Ordinance topics terms (Topic filter, shown on the card).
 * - field_ord_sections: articles, sections and subsections; the card shows
 *   the number of articles (or sections when there are no articles).
 * - changed: the date the page was last updated (there is no "last amended"
 *   field on the content type).
 * Any of the fields may be missing; that part of the card or filter is then
 * left out.
 */
final class OrdinanceListingBuilder {

  use HeadingSettingsTrait;
  use StringTranslationTrait;

  public const BUNDLE = 'ordinance';
  public const FIELD_SUMMARY = 'field_ord_summary';
  public const FIELD_TOPICS = 'field_ord_tags';
  public const FIELD_SECTIONS = 'field_ord_sections';
  public const VOCABULARY = 'ordinance_topics';

  /**
   * Longest search text used, in characters.
   */
  public const MAX_QUERY = 100;

  /**
   * Most search words used.
   */
  public const MAX_TERMS = 8;

  /**
   * Block settings and their defaults.
   */
  public const DEFAULTS = [
    'heading' => 'Find an ordinance',
    'heading_level' => '2',
    'heading_display' => '',
    'heading_highlight' => '',
    'heading_center' => FALSE,
    'heading_none' => FALSE,
    'search_hint' => 'Search by keyword or ordinance name. Matches are highlighted.',
    'items_per_page' => 24,
    'default_topic' => '',
  ];

  /**
   * Sort options (query value => label is built in sortOptions()).
   */
  public const SORTS = ['updated', 'az', 'za'];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityFieldManagerInterface $entityFieldManager,
    private readonly Connection $database,
    private readonly RequestStack $requestStack,
    private readonly PagerManagerInterface $pagerManager,
    private readonly DateFormatterInterface $dateFormatter,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Normalized block settings.
   */
  public static function normalize(array $conf): array {
    // Shared heading keys, including Hidden display style and No heading.
    // The old "Hide heading (screen readers still hear it)" checkbox maps
    // to Hidden, not to No heading. Heading::normalize does that when
    // heading_display is empty; when the old checkbox is set, force Hidden
    // even if a display style was also saved, so existing blocks stay
    // visually hidden.
    $out = Heading::normalize($conf, [
      'heading' => self::DEFAULTS['heading'],
      'heading_level' => self::DEFAULTS['heading_level'],
    ]);
    if (!empty($conf['heading_hidden'])) {
      $out['heading_display'] = Heading::HIDDEN;
      $out['heading_none'] = FALSE;
    }
    $out['search_hint'] = trim(strip_tags((string) ($conf['search_hint'] ?? self::DEFAULTS['search_hint'])));
    $out['items_per_page'] = max(1, min(50, (int) ($conf['items_per_page'] ?? self::DEFAULTS['items_per_page'])));
    $topic = trim(strip_tags((string) ($conf['default_topic'] ?? self::DEFAULTS['default_topic'])));
    $out['default_topic'] = ctype_digit($topic) ? $topic : '';
    return $out;
  }

  /**
   * Published topic terms used by the Topic filter, tid => name.
   *
   * @return array<string, string>
   *   Term names keyed by term ID, in vocabulary order.
   */
  public function topicOptions(): array {
    if (!$this->hasField(self::FIELD_TOPICS) || !$this->entityTypeManager->hasDefinition('taxonomy_term')) {
      return [];
    }
    $vocabularies = $this->topicVocabularies();
    $options = [];
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    foreach ($vocabularies as $vid) {
      foreach ($storage->loadTree($vid, 0, NULL, TRUE) as $term) {
        if ($term->isPublished()) {
          $options[(string) $term->id()] = (string) $term->label();
        }
      }
    }
    return $options;
  }

  /**
   * Render array for the block.
   *
   * @param array $conf
   *   Block settings, see DEFAULTS.
   * @param string $seed
   *   A string unique to this block placement, used for the HTML id.
   * @param bool $unique
   *   TRUE when the seed has no per-placement value: the id is then made
   *   unique on the page with Html::getUniqueId() (1.0.13).
   */
  public function build(array $conf, string $seed, bool $unique = FALSE): array {
    // 1.0.9: the card top bar color (kept out of normalize(), so the id
    // seed and every other setting stay as before).
    $bar_style = CardBar::style($conf[CardBar::KEY] ?? '');
    $conf = self::normalize($conf);
    $cache = new BubbleableMetadata();
    $cache->addCacheTags([
      'node_list:' . self::BUNDLE,
      'taxonomy_term_list:' . self::VOCABULARY,
      'config:system.date',
      'config:node.type.' . self::BUNDLE,
    ]);
    $cache->addCacheContexts(['url.path', 'url.query_args', 'user.node_grants:view', 'languages:language_content']);
    $id = 'meck-ol-' . substr(hash('sha256', $seed), 0, 8);
    if ($unique) {
      $id = Html::getUniqueId($id);
    }
    $heading = static::headingProps($conf);
    $limit = (int) $conf['items_per_page'];

    $exists = (bool) $this->entityTypeManager->getStorage('node_type')->load(self::BUNDLE);
    $topics = $exists ? $this->topicOptions() : [];
    $input = $this->input($conf, $topics);
    $terms = self::terms($input['q']);

    $total = 0;
    $all = 0;
    $cards = [];
    $pager = NULL;
    if ($exists) {
      $all = (int) $this->baseQuery()->count()->execute();
      $query = $this->baseQuery();
      foreach ($terms as $term) {
        $or = $query->orConditionGroup()->condition('title', $term, 'CONTAINS');
        if ($this->hasField(self::FIELD_SUMMARY)) {
          $or->condition(self::FIELD_SUMMARY, $term, 'CONTAINS');
        }
        $query->condition($or);
      }
      if ($input['topic'] !== '') {
        $query->condition(self::FIELD_TOPICS . '.target_id', (int) $input['topic']);
      }
      $total = (int) (clone $query)->count()->execute();
      // The core pager: ?page= (zero-based), clamped to the last page.
      $pager = $this->pagerManager->createPager($total, $limit);
      $page = $pager->getCurrentPage();
      if ($input['sort'] === 'az') {
        $query->sort('title', 'ASC');
      }
      elseif ($input['sort'] === 'za') {
        $query->sort('title', 'DESC');
      }
      else {
        $query->sort('changed', 'DESC')->sort('title', 'ASC');
      }
      $query->sort('nid', 'ASC');
      $ids = $total ? array_values($query->range($page * $limit, $limit)->execute()) : [];
      $cards = $this->cards(array_map('intval', $ids), $terms, $topics, $cache);
    }

    $page = $pager ? $pager->getCurrentPage() : 0;
    $start = $total ? $page * $limit + 1 : 0;
    $end = min($total, $page * $limit + $limit);
    $active = $input['q'] !== '' || $input['topic'] !== $input['default'] || $input['sort'] !== 'updated';
    // 1.0.6: the form, pager and Clear point at the results region, so a
    // reload without JavaScript lands on the results.
    $action = Url::fromRoute('<current>', [], ['fragment' => $id . '-results'])->toString(TRUE);
    $clear = Url::fromRoute('<current>', [], ['fragment' => $id . '-results'])->toString(TRUE);
    $cache->addCacheableDependency($action)->addCacheableDependency($clear);

    $build = [
      '#type' => 'component',
      '#component' => 'meck_ordinance_listing:ordinance-listing',
      '#props' => [
        'id' => $id,
        // 1.0.9: '' for the default card top bar color (same HTML as before).
        'bar_style' => $bar_style,
        'title' => !empty($conf['heading_none']) ? '' : $conf['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'card_level' => $heading['sub_level'],
        'action' => $action->getGeneratedUrl(),
        'clear_url' => $clear->getGeneratedUrl(),
        'search_label' => (string) $this->t('Search ordinances'),
        'search_hint' => $conf['search_hint'],
        'q' => $input['q'],
        'max_query' => self::MAX_QUERY,
        'topics' => $topics,
        'topic' => $input['topic'],
        'sorts' => $this->sortOptions(),
        'sort' => $input['sort'],
        'active' => $active,
        'total' => $total,
        'count_text' => $this->countText($start, $end, $total),
        'topic_name' => $topics[$input['topic']] ?? '',
        'cards' => $cards,
        'empty_title' => $all === 0 ? (string) $this->t('There are no ordinances to show yet.') : (string) $this->t('No ordinances match your search.'),
        'show_tips' => $all > 0,
        'pager' => $pager ? $this->pagerItems($pager->getCurrentPage(), $pager->getTotalPages(), $input, $id, $cache) : [],
      ],
      '#attached' => array_merge_recursive(static::headingAttached(), ['library' => ['meck_ordinance_listing/listing']]),
    ];
    $cache->addAttachments($build['#attached']);
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Published ordinances the visitor can see.
   */
  private function baseQuery() {
    return $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', self::BUNDLE)
      ->condition('status', 1);
  }

  /**
   * Search text, topic and sort from the URL.
   *
   * @return array{q: string, topic: string, sort: string, default: string}
   *   Checked values.
   */
  private function input(array $conf, array $topics): array {
    $query = $this->requestStack->getCurrentRequest()?->query->all() ?? [];
    $q = is_string($query['q'] ?? NULL) ? $query['q'] : '';
    $q = trim((string) preg_replace('/\s+/u', ' ', $q));
    if (!mb_check_encoding($q, 'UTF-8')) {
      $q = '';
    }
    $q = mb_substr($q, 0, self::MAX_QUERY);
    // An empty ?topic= is "All topics"; no ?topic at all uses the default.
    $topic = array_key_exists('topic', $query) ? (is_string($query['topic']) ? $query['topic'] : '') : $conf['default_topic'];
    if (!isset($topics[$topic])) {
      $topic = '';
    }
    $sort = is_string($query['sort'] ?? NULL) && in_array($query['sort'], self::SORTS, TRUE) ? $query['sort'] : 'updated';
    return [
      'q' => $q,
      'topic' => (string) $topic,
      'sort' => $sort,
      'default' => isset($topics[$conf['default_topic']]) ? $conf['default_topic'] : '',
    ];
  }

  /**
   * Search words, lowercased, unique, at most MAX_TERMS.
   *
   * @return string[]
   *   Words.
   */
  public static function terms(string $q): array {
    $words = preg_split('/\s+/u', mb_strtolower(trim($q))) ?: [];
    $words = array_values(array_unique(array_filter($words, static fn (string $w): bool => $w !== '')));
    return array_slice($words, 0, self::MAX_TERMS);
  }

  /**
   * Escapes text and wraps each search word in <mark>.
   *
   * The text is split on the raw words first and every piece is escaped, so
   * neither the text nor the search can add markup.
   */
  public static function highlight(string $text, array $terms): Markup {
    $terms = array_values(array_filter($terms, static fn ($t): bool => is_string($t) && $t !== ''));
    if ($text === '' || !$terms) {
      return Markup::create(Html::escape($text));
    }
    // Longest first, so "landfill" wins over "land".
    usort($terms, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
    $pattern = '/(' . implode('|', array_map(static fn (string $t): string => preg_quote($t, '/'), $terms)) . ')/iu';
    $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === FALSE) {
      return Markup::create(Html::escape($text));
    }
    $out = '';
    foreach ($parts as $i => $part) {
      $out .= $i % 2 ? '<mark>' . Html::escape($part) . '</mark>' : Html::escape($part);
    }
    return Markup::create($out);
  }

  /**
   * Card values for one page of node IDs, in the given order.
   */
  private function cards(array $ids, array $terms, array $topics, BubbleableMetadata $cache): array {
    if (!$ids) {
      return [];
    }
    $rows = $this->database->select('node_field_data', 'n')
      ->fields('n', ['nid', 'title', 'changed', 'langcode'])
      ->condition('n.nid', $ids, 'IN')
      ->condition('n.default_langcode', 1)
      ->execute()
      ->fetchAllAssoc('nid');
    $summaries = $this->fieldValues(self::FIELD_SUMMARY, 'value', $ids);
    $tags = $this->fieldValues(self::FIELD_TOPICS, 'target_id', $ids);
    $counts = $this->sectionCounts($ids);
    $tz = (string) ($this->configFactory->get('system.date')->get('timezone.default') ?: 'America/New_York');

    $cards = [];
    foreach ($ids as $nid) {
      if (!isset($rows[$nid])) {
        continue;
      }
      $row = $rows[$nid];
      $lang = (string) $row->langcode;
      $url = Url::fromRoute('entity.node.canonical', ['node' => $nid])->toString(TRUE);
      $cache->addCacheableDependency($url);
      $summary = trim((string) ($summaries[$nid][$lang][0] ?? ''));
      $names = [];
      foreach ($tags[$nid][$lang] ?? [] as $tid) {
        if (isset($topics[(string) $tid])) {
          $names[] = $topics[(string) $tid];
        }
      }
      $count = NULL;
      $levels = $counts[$nid][$lang] ?? [];
      if (!empty($levels['article'])) {
        $count = ['n' => $levels['article'], 'label' => $this->formatPlural($levels['article'], 'article', 'articles')];
      }
      elseif (!empty($levels['section'])) {
        $count = ['n' => $levels['section'], 'label' => $this->formatPlural($levels['section'], 'section', 'sections')];
      }
      $changed = (int) $row->changed;
      $cards[] = [
        'nid' => $nid,
        'url' => $url->getGeneratedUrl(),
        'title' => self::highlight((string) $row->title, $terms),
        'summary' => $summary === '' ? '' : self::highlight($summary, $terms),
        'topics' => $names,
        'date' => $changed ? [
          'iso' => $this->dateFormatter->format($changed, 'custom', 'Y-m-d', $tz),
          'text' => $this->dateFormatter->format($changed, 'custom', 'F j, Y', $tz),
        ] : NULL,
        'count' => $count ? ['n' => (string) $count['n'], 'label' => (string) $count['label']] : NULL,
      ];
    }
    return $cards;
  }

  /**
   * Whether the Ordinance content type has a field.
   */
  private function hasField(string $name): bool {
    return isset($this->entityFieldManager->getFieldDefinitions('node', self::BUNDLE)[$name]);
  }

  /**
   * Vocabularies the topic field may reference.
   *
   * @return string[]
   *   Vocabulary IDs.
   */
  private function topicVocabularies(): array {
    $field = $this->entityFieldManager->getFieldDefinitions('node', self::BUNDLE)[self::FIELD_TOPICS] ?? NULL;
    if (!$field || $field->getSetting('target_type') !== 'taxonomy_term') {
      return [];
    }
    $bundles = $field->getSetting('handler_settings')['target_bundles'] ?? [];
    return $bundles ? array_values(array_map('strval', $bundles)) : [self::VOCABULARY];
  }

  /**
   * Values of one column of a node field, [nid][langcode][] => value.
   */
  private function fieldValues(string $field, string $property, array $ids): array {
    $table = $this->dedicatedTable($field, $property);
    if (!$table) {
      return [];
    }
    [$name, $column] = $table;
    $result = $this->database->select($name, 'f')
      ->fields('f', ['entity_id', 'langcode', 'delta', $column])
      ->condition('f.entity_id', $ids, 'IN')
      ->condition('f.deleted', 0)
      ->orderBy('f.delta')
      ->execute();
    $out = [];
    foreach ($result as $row) {
      $out[(int) $row->entity_id][(string) $row->langcode][] = $row->{$column};
    }
    return $out;
  }

  /**
   * Number of items per level, [nid][langcode][level] => count.
   */
  private function sectionCounts(array $ids): array {
    $table = $this->dedicatedTable(self::FIELD_SECTIONS, 'level');
    if (!$table) {
      return [];
    }
    [$name, $column] = $table;
    $query = $this->database->select($name, 'f');
    $query->addField('f', 'entity_id');
    $query->addField('f', 'langcode');
    $query->addField('f', $column, 'level');
    $query->addExpression('COUNT(*)', 'n');
    $query->condition('f.entity_id', $ids, 'IN')
      ->condition('f.deleted', 0)
      ->groupBy('f.entity_id')
      ->groupBy('f.langcode')
      ->groupBy('f.' . $column);
    $out = [];
    foreach ($query->execute() as $row) {
      $out[(int) $row->entity_id][(string) $row->langcode][(string) $row->level] = (int) $row->n;
    }
    return $out;
  }

  /**
   * Table and column for a field property, or NULL when not available.
   *
   * @return array{0: string, 1: string}|null
   *   Table name and column name.
   */
  private function dedicatedTable(string $field, string $property): ?array {
    if (!$this->hasField($field)) {
      return NULL;
    }
    $storage = $this->entityTypeManager->getStorage('node');
    $definition = $this->entityFieldManager->getFieldStorageDefinitions('node')[$field] ?? NULL;
    if (!$storage instanceof SqlEntityStorageInterface || !$definition || !isset($definition->getColumns()[$property])) {
      return NULL;
    }
    $mapping = $storage->getTableMapping();
    if (!$mapping->requiresDedicatedTableStorage($definition)) {
      return NULL;
    }
    return [$mapping->getDedicatedDataTableName($definition), $mapping->getFieldColumnName($definition, $property)];
  }

  /**
   * Sort select options.
   */
  private function sortOptions(): array {
    return [
      'updated' => (string) $this->t('Recently updated'),
      'az' => (string) $this->t('A to Z'),
      'za' => (string) $this->t('Z to A'),
    ];
  }

  /**
   * The count line, for example "Showing 1 to 10 of 24 ordinances".
   */
  private function countText(int $start, int $end, int $total): string {
    if ($total === 0) {
      return (string) $this->t('Showing 0 ordinances');
    }
    if ($total === 1) {
      return (string) $this->t('Showing 1 ordinance');
    }
    return (string) $this->t('Showing @start to @end of @total ordinances', [
      '@start' => $start,
      '@end' => $end,
      '@total' => $total,
    ]);
  }

  /**
   * Pager links (USWDS pagination pattern) from the core pager state.
   *
   * @return array
   *   Items: type (prev, next, page, current, gap), n, url, label.
   */
  private function pagerItems(int $current, int $pages, array $input, string $id, BubbleableMetadata $cache): array {
    if ($pages < 2) {
      return [];
    }
    $link = function (int $page) use ($input, $id, $cache): string {
      $query = array_filter([
        'q' => $input['q'],
        'topic' => $input['topic'],
        'sort' => $input['sort'] === 'updated' ? '' : $input['sort'],
      ], 'strlen');
      // Keep "All topics" when the block has a default topic.
      if ($input['topic'] === '' && $input['default'] !== '') {
        $query['topic'] = '';
      }
      if ($page > 0) {
        $query['page'] = $page;
      }
      $url = Url::fromRoute('<current>', [], ['query' => $query, 'fragment' => $id . '-results'])->toString(TRUE);
      $cache->addCacheableDependency($url);
      return $url->getGeneratedUrl();
    };
    $items = [];
    $items[] = $current > 0
      ? ['type' => 'prev', 'url' => $link($current - 1), 'label' => (string) $this->t('Previous page')]
      : ['type' => 'prev', 'url' => '', 'label' => (string) $this->t('Previous page')];
    // First, last and up to two pages either side of the current one.
    $shown = [0, $pages - 1];
    for ($p = max(0, $current - 2); $p <= min($pages - 1, $current + 2); $p++) {
      $shown[] = $p;
    }
    $shown = array_values(array_unique($shown));
    sort($shown);
    $last = -1;
    foreach ($shown as $p) {
      if ($p - $last > 1) {
        $items[] = ['type' => 'gap', 'url' => '', 'label' => ''];
      }
      $items[] = [
        'type' => $p === $current ? 'current' : 'page',
        'n' => (string) ($p + 1),
        'url' => $p === $current ? '' : $link($p),
        'label' => (string) $this->t('Page @n', ['@n' => $p + 1]),
      ];
      $last = $p;
    }
    $items[] = $current < $pages - 1
      ? ['type' => 'next', 'url' => $link($current + 1), 'label' => (string) $this->t('Next page')]
      : ['type' => 'next', 'url' => '', 'label' => (string) $this->t('Next page')];
    return $items;
  }

}
