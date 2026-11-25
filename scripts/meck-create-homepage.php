<?php

/**
 * @file
 * Builds the county homepage (Layout Builder) on a fresh site.
 *
 * Usage: drush php:script scripts/meck-create-homepage.php
 *
 * Mirrors the sections of www.mecknc.gov with the closest Meck components:
 * - Search MeckNC.gov ............ Hero search (meck_hero_search)
 * - Latest News .................. Meck News Listing (meck_news_listing)
 * - Events ....................... Meck Events Listing (meck_events_listing)
 * - Watch MeckTV ................. Ravnur Live Stream (ravnur_live_stream)
 * - We're Hiring! ................ CTA cards, 1 card (meck_cta)
 * - Meet your County Commissioners Meck Text intro + Commissioner cards,
 *                                  3 per row (meck_text,
 *                                  meck_commissioner_cards). Photos: the
 *                                  "Commissioner photo placeholder" media
 *                                  item if the site has one; replace them
 *                                  in Layout Builder.
 *
 * Re-running updates the same page (found by its path alias /home) instead of
 * creating another one. It publishes the page, hides the page title band (the
 * hero heading is the H1) and sets the page as the site front page.
 * The News and Events listings read the Search API "content" index (this
 * site's own news and event pages). They render nothing, and Drupal shows
 * "Cannot search on a disabled index", where that index is disabled (for
 * example the Acquia IDE, whose SearchStax server is off) or empty.
 */

use Drupal\Component\Uuid\Php as Uuid;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_commissioner_cards\CommissionerData;
use Drupal\meck_cta\CtaData;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_text\TextData;
use Drupal\node\Entity\Node;
use Drupal\ravnur_live_stream\StreamData;

$uuid = new Uuid();
$alias = '/home';

/**
 * One Layout Builder component.
 */
$component = static function (string $plugin, string $provider, string $label, array $config, string $region = 'column_one') use ($uuid): SectionComponent {
  return new SectionComponent($uuid->generate(), $region, [
    'id' => $plugin,
    'label' => $label,
    'provider' => $provider,
    'label_display' => '0',
  ] + $config);
};

/**
 * One CTA card.
 */
$card = static function (string $heading, string $text, string $button, string $link): array {
  return [
    'heading' => $heading,
    'text' => $text,
    'button_text' => $button,
    'link' => $link,
  ] + CtaData::emptyCard();
};

// 1. Search MeckNC.gov.
$hero = $component('meck_hero_search', 'meck_hero_search', 'Search MeckNC.gov', [
  'data' => [
    'heading' => 'Search MeckNC.gov',
    'heading_level' => '1',
    'intro' => '',
  ] + HeroSearchData::defaults(),
]);

// 1b. Popular Services (Meck Services Cards: regular cards, every county
// site per the Services listing setting).
$services = $component('meck_services_cards', 'meck_services_cards', 'Popular Services', [
  'title' => 'Popular Services',
  'title_tag' => '2',
  'card_title_tag' => '3',
  'layout' => 'cards',
  'columns' => 3,
  'limit' => 6,
  'display_images' => FALSE,
]);

// 2. Latest News.
$news = $component('meck_news_listing', 'meck_news_listing', 'Latest News', [
  'display_title' => TRUE,
  'title' => 'Latest News',
  'title_tag' => '2',
  'title_tag_style' => '2',
  'columns' => 3,
  'link_title' => 'View All News',
  'link_url' => 'https://news.mecknc.gov',
]);

// 3. Events.
$events = $component('meck_events_listing', 'meck_events_listing', 'Events', [
  'display_title' => TRUE,
  'title' => 'Events',
  'num_display' => 4,
  'columns' => 4,
  'display_images' => TRUE,
  'display_address' => TRUE,
  'link_title' => 'View All Events',
  'link_url' => 'https://calendar.mecknc.gov/',
]);

// 4. Watch MeckTV (same live channel as www).
$mecktv = $component('ravnur_live_stream', 'ravnur_live_stream', 'Watch MeckTV', [
  'stream' => [
    'host' => 'mecklenburg-embed.ravnur.com',
    'kind' => 'live',
    'stream_id' => 'ny1WRe',
    'title' => 'MeckTV live stream',
    'heading' => 'Watch MeckTV',
    'heading_level' => 'h2',
    'description' => 'Now streaming 24/7 programming about County services, initiatives, and LIVE BOCC meeting coverage.',
    'layout' => 'media_right',
    'past_label' => 'Watch Past BOCC Meetings',
    'past_url' => 'https://watch.mecknc.gov',
    'agenda_label' => '',
    'agenda_url' => '',
  ] + StreamData::defaults(),
]);

// 5. We're Hiring!
$hiring = $component('meck_cta', 'meck_cta', "We're Hiring!", [
  'data' => [
    'columns' => '1',
    'heading_level' => '2',
    'cards' => [
      $card("We're Hiring!", 'Learn about the culture of Mecklenburg County. Discover our employee benefits. Apply for your dream job!', 'Human Resources', 'https://hr.mecknc.gov'),
    ],
  ],
]);

// 6. Meet your County Commissioners.
// Left-aligned: body text is never centered.
$intro_html = '<h2>Meet your County Commissioners</h2>'
  . '<p>The <a href="https://bocc.mecknc.gov/">Mecklenburg Board of County Commissioners</a> is the governing body of Mecklenburg County, consisting of nine commissioners - six representing districts and three elected at-large. You can <a href="https://watch.mecknc.gov">watch BOCC meetings</a> live and <a href="https://mecklenburg.legistar.com/Calendar.aspx">view each meeting\'s agenda</a>.</p>';
$intro = $component('meck_text', 'meck_text', 'Meet your County Commissioners', [
  'data' => ['text' => ['value' => $intro_html, 'format' => 'full_html']] + TextData::defaults(),
]);
// Name, role (bold line; '' for none), district, bio page slug. In the
// order of the approved design; the Chair is a normal first card.
$commissioners = [
  ['Mark Jerrell', 'Chair', 'District 4', 'mark-jerrell'],
  ['Leigh Altman', 'Vice Chair', 'At-Large', 'leigh-altman'],
  ['Arthur Griffin', 'At-Large Commissioner', 'At-Large', 'arthur-griffin'],
  ['Yvette Townsend-Ingram', '', 'At-Large', 'yvette-townsend-ingram'],
  ['Elaine Powell', '', 'District 1', 'elaine-powell'],
  ['Vilma D. Leake', '', 'District 2', 'vilma-d-leake'],
  ['George Dunlap', '', 'District 3', 'George-Dunlap'],
  ['Laura Meier', '', 'District 5', 'laura-meier'],
  ['Susan Rodriguez-McDowell', '', 'District 6', 'susan-rodriguez-mcdowell'],
];
// Until the real photos are added, reuse the media item named
// "Commissioner photo placeholder" when the site has one.
$placeholder = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['name' => 'Commissioner photo placeholder']);
$photo = $placeholder ? reset($placeholder)->uuid() : '';
$cards = [];
foreach ($commissioners as [$name, $role, $district, $slug]) {
  $cards[] = [
    'photo' => $photo,
    'name' => $name,
    'role' => $role,
    'seat' => 'County Commissioner',
    'district' => $district,
    'party' => 'democrat',
    'chair' => $role === 'Chair',
    'link' => "https://bocc.mecknc.gov/$slug",
  ];
}
$bocc = [
  $component('meck_commissioner_cards', 'meck_commissioner_cards', 'County Commissioners', [
    'data' => CommissionerData::normalize([
      'columns' => '3',
      'heading_level' => '3',
      'button_text' => 'View Biography',
      'chair_featured' => FALSE,
      'cards' => $cards,
    ]),
  ]),
];

$sections = [];
foreach ([[$hero], [$services], [$news], [$events], [$mecktv], [$hiring], [$intro, ...$bocc]] as $i => $components) {
  // The hero search runs edge to edge; the rest sit in the content column.
  $section = new Section($i === 0 ? 'meck_full_width' : 'meck_one_column', ['label' => '']);
  // Layout Builder Plus needs a section UUID, or the editor re-saves a copy.
  $section->setThirdPartySetting('lb_plus', 'uuid', $uuid->generate());
  foreach ($components as $weight => $c) {
    $c->setWeight($weight);
    $section->appendComponent($c);
  }
  $sections[] = $section;
}

// Create or update the page.
$storage = \Drupal::entityTypeManager()->getStorage('node');
$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
$node = preg_match('~^/node/(\d+)$~', $path, $m) ? $storage->load($m[1]) : NULL;
if (!$node) {
  $node = Node::create(['type' => 'meck_page', 'uid' => 1]);
}
$node->setTitle('Home');
$node->set('layout_builder__layout', $sections);
if ($node->hasField('field_page_title_color')) {
  $node->set('field_page_title_color', ['value' => NULL, 'hide_title' => 1]);
}
$node->set('path', ['alias' => $alias, 'pathauto' => 0]);
if ($node->hasField('moderation_state')) {
  $node->set('moderation_state', 'published');
}
$node->setPublished();
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Homepage built by scripts/meck-create-homepage.php');
$node->save();

\Drupal::configFactory()->getEditable('system.site')->set('page.front', '/node/' . $node->id())->save();
echo 'Homepage: /node/' . $node->id() . " (alias $alias), set as the front page.\n";
