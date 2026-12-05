<?php

/**
 * @file
 * Builds the 2027 county homepage design as a DRAFT of the /home page.
 *
 * Usage: drush php:script scripts/meck-homepage-2027.php
 *
 * Sections, top to bottom, all Meck components:
 * - Hero search, Photo design (meck_hero_search 1.6.0). The feature card and
 *   pills are carried over from the current homepage hero when it has them.
 *   Background photo: the first image media item whose name contains
 *   "skyline", if any; otherwise the tint only (pick a photo in the block).
 * - Popular Services ............ Icon cards, 8 cards + "Also popular" links
 * - News and Events ............. Tabs: News listing / Events listing (two
 *                                 disabled Block layout blocks the tabs show)
 * - Heating help + We're Hiring . CTA cards, 2 columns, on a light grey band
 * - Find a Department ........... Quick links, 12 tiles + Browse all
 * - Videos ...................... YouTube gallery, 6 hand-picked County
 *                                 videos, on a light grey band
 * - Watch MeckTV ................ Ravnur live stream card
 *
 * The page is saved as a new Draft revision of the /home page: the published
 * homepage does not change until an editor publishes the draft (or runs
 * this script with --publish: drush php:script scripts/meck-homepage-2027.php
 * -- --publish). Without a /home page it creates one, as a draft.
 * Re-running replaces the draft's layout.
 */

use Drupal\block\Entity\Block;
use Drupal\Component\Uuid\Php as Uuid;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_cta\CtaData;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_icon_card\IconCardData;
use Drupal\meck_quick_links\QuickLinksData;
use Drupal\meck_tabs\TabsData;
use Drupal\node\Entity\Node;
use Drupal\ravnur_live_stream\StreamData;

$publish = in_array('--publish', (array) ($extra ?? []), TRUE);
$uuid = new Uuid();
$alias = '/home';
$etm = \Drupal::entityTypeManager();

$component = static function (string $plugin, string $provider, string $label, array $config) use ($uuid): SectionComponent {
  return new SectionComponent($uuid->generate(), 'column_one', [
    'id' => $plugin,
    'label' => $label,
    'provider' => $provider,
    'label_display' => '0',
  ] + $config);
};

// The current homepage (to carry over the hero card and pills).
$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
$node = preg_match('~^/node/(\d+)$~', $path, $m) ? $etm->getStorage('node')->load($m[1]) : NULL;
$old_hero = [];
if ($node && $node->hasField('layout_builder__layout')) {
  foreach ($node->get('layout_builder__layout')->getSections() as $section) {
    foreach ($section->getComponents() as $c) {
      $conf = $c->get('configuration');
      if (($conf['id'] ?? '') === 'meck_hero_search' && !$old_hero) {
        $old_hero = (array) ($conf['data'] ?? []);
      }
    }
  }
}

// 1. Hero search, Photo design.
$hero_data = [
  'design' => 'photo',
  'heading' => 'How can we help you today?',
  'heading_level' => '1',
  'intro' => 'Pay taxes, find records, get health and human services, enjoy parks and follow your County government, all in one place.',
  'search_placeholder' => 'Try “pay property taxes” or “birth certificate”',
  'card_enabled' => TRUE,
  'card_tag' => 'Featured story',
  'card_heading' => 'HOMES: Apply by Nov. 20',
  'card_heading_level' => '2',
  'card_body' => 'The HOMES program provides economic assistance of up to $650 to qualifying Mecklenburg County homeowners. The last day to apply is Nov. 20.',
  'card_button_text' => 'Apply now',
  'card_button_link' => 'https://dcr.mecknc.gov/Housing/HOMES',
] + HeroSearchData::defaults();
// Keep what editors already set on the current hero: card, pills, search.
foreach ([
  'card_enabled', 'card_media', 'card_alt_mode', 'card_alt_text', 'card_heading', 'card_heading_level',
  'card_body', 'card_button_text', 'card_button_link', 'card_tag_color', 'card_button_color',
  'pills', 'pills_site', 'pills_sort', 'pills_source', 'auto_count', 'range_days', 'pills_heading',
  'search_label', 'search_placeholder', 'search_button', 'search_path', 'search_param', 'pill_color', 'button_color',
] as $key) {
  if (array_key_exists($key, $old_hero)) {
    $hero_data[$key] = $old_hero[$key];
  }
}
if (!empty($old_hero['card_tag']) && !preg_match('/^(Deadline|Announcement)\b/i', (string) $old_hero['card_tag'])) {
  $hero_data['card_tag'] = $old_hero['card_tag'];
}
$skyline = $etm->getStorage('media')->getQuery()->accessCheck(FALSE)
  ->condition('name', 'skyline', 'CONTAINS')->condition('status', 1)->range(0, 1)->execute();
if ($skyline) {
  $hero_data['bg_media'] = $etm->getStorage('media')->load(reset($skyline))->uuid();
}
$hero = $component('meck_hero_search', 'meck_hero_search', 'Hero search', ['data' => HeroSearchData::normalize($hero_data)]);

// 2. Popular Services (icon, title, text, link; colors alternate teal/orange).
$cards = [];
foreach ([
  ['credit-card', 'Pay Taxes and Fees', 'Pay property, vehicle and business taxes online, by phone or by mail.', 'https://tax.mecknc.gov/services/pay'],
  ['location-dot', 'Look Up a Property', 'Search parcels, owners, values and maps in Polaris 3G.', 'https://polaris3g.mecklenburgcountync.gov/'],
  ['phone', 'CharMeck 311', 'Call 311 (704-336-7600 outside the county), Monday–Friday, 7 a.m.–7 p.m.', 'https://www.mecknc.gov/CharMeck311'],
  ['briefcase', 'Work for the County', 'Browse open jobs, learn about benefits and apply online.', 'https://meckcounty.csod.com/ux/ats/careersite/1/home?c=meckcounty'],
  ['heart', 'Health and Human Services', 'Public health clinics, food and nutrition, child and adult services.', 'https://hhs.mecknc.gov'],
  ['tree', 'Park and Recreation', 'Parks, greenways, nature preserves, recreation centers and programs.', 'https://parkandrec.mecknc.gov'],
  ['tv', 'Watch a BOCC Meeting', 'Live and past Board of County Commissioners meetings on MeckTV.', 'https://watch.mecknc.gov'],
  ['file-lines', 'Birth and Death Certificates', 'Order certified copies from the Office of Vital Records.', 'https://rod.mecknc.gov'],
] as [$icon, $title, $text, $link]) {
  $cards[] = ['icon' => $icon, 'icon_style' => 'solid', 'title' => $title, 'description' => $text, 'link' => $link];
}
$also = [];
foreach ([
  ['Vote in Mecklenburg County', 'https://vote.mecknc.gov'],
  ['Marriage and divorce records', 'https://rod.mecknc.gov'],
  ['Recycle', 'https://wipeoutwaste.mecknc.gov/'],
  ['View arrest records', 'https://mecksheriffweb.mecklenburgcountync.gov/'],
  ['Request a public record', 'https://pi.mecknc.gov/Services/Public-Records-Requests'],
] as [$text, $link]) {
  $also[] = ['text' => $text, 'link' => $link];
}
$services = $component('meck_icon_card', 'meck_icon_card', 'Popular Services', ['data' => IconCardData::normalize([
  'heading' => 'Popular Services',
  'heading_level' => '2',
  'intro' => 'The tasks residents reach for most, one click away.',
  'all_text' => 'Search County services',
  'all_link' => '/services',
  'columns' => '4',
  'cards' => $cards,
  'also_label' => 'Also popular:',
  'also_links' => $also,
])]);

// 3. News and Events: two disabled Block layout blocks shown by the tabs.
$theme = \Drupal::config('system.theme')->get('default');
$listing = static function (string $id, string $plugin, string $label, array $settings) use ($theme): string {
  $block = Block::load($id) ?? Block::create(['id' => $id, 'theme' => $theme, 'plugin' => $plugin]);
  $block->set('region', 'content');
  $block->set('settings', ['id' => $plugin, 'label' => $label, 'label_display' => '0', 'provider' => $plugin] + $settings);
  $block->set('weight', 100);
  $block->setStatus(FALSE);
  $block->save();
  return 'block:' . $id;
};
$news_ref = $listing('meck_home_news', 'meck_news_listing', 'Homepage news (shown in News and Events tabs)', [
  'display_title' => FALSE,
  'title' => 'News',
  'title_tag' => '3',
  // The 4 newest stories; in the tabs they show as a headline list beside
  // the 4 events (Meck Tabs 1.3.3).
  'layout' => 'block_2',
  'columns' => 2,
  'link_title' => 'View All News',
  'link_url' => 'https://news.mecknc.gov',
  // The tab row's own "Read more news" link is the one shown (Dec. 4).
  'show_link' => FALSE,
]);
$events_ref = $listing('meck_home_events', 'meck_events_listing', 'Homepage events (shown in News and Events tabs)', [
  'display_title' => FALSE,
  'title' => 'Events',
  // 4 events, 2 per row; the tabs match the News panel's height.
  'num_display' => 4,
  'columns' => 2,
  'display_images' => FALSE,
  'display_address' => TRUE,
  'link_title' => 'View All Events',
  'link_url' => 'https://calendar.mecknc.gov/',
  'show_link' => FALSE,
]);
$tab = static fn(string $label, string $icon, string $intro, string $all, string $link, string $ref): array => [
  'label' => $label,
  'slug' => TabsData::slugify($label),
  'icon' => $icon,
  'intro' => $intro,
  'view_all_text' => $all,
  'view_all_link' => $link,
  'items' => [$ref],
] + TabsData::emptyTab();
$tabs = $component('meck_tabs', 'meck_tabs', 'News and Events', ['data' => TabsData::normalize([
  'heading' => 'News and Events',
  'heading_level' => '2',
  'tabs' => [
    // The listings print their own "View All" link, so the tabs have none.
    $tab('News', 'newspaper', 'The latest news releases from Mecklenburg County.', '', '', $news_ref),
    $tab('Events', 'calendar-days', 'Upcoming County events and public meetings.', '', '', $events_ref),
  ],
  'default_tab' => 'news',
  // The bar under the heading matches the other homepage sections.
  'accent_color' => 'park_and_rec/light_orange_darker',
])]);

// 4. Heating help and We're Hiring (CTA cards).
$cta = $component('meck_cta', 'meck_cta', 'Heating help and hiring', ['data' => CtaData::normalize([
  'columns' => '2',
  'heading_level' => '2',
  'cards' => [
    [
      'icon' => 'fire-flame-simple',
      'heading' => 'Need Help With Heating Costs?',
      'text' => 'The Low Income Energy Assistance Program (LIEAP) makes a one-time payment of $300, $400 or $500 directly to your utility company. You don’t need to be behind on your bill to apply.',
      'button_text' => 'Learn about LIEAP',
      'link' => 'https://hhs.mecknc.gov',
      'bg_color' => 'county_2020/teal',
      'trim_color' => 'county_2027/county_dark_blue',
      'button_color' => 'park_and_rec/light_orange_darker',
    ] + CtaData::emptyCard(),
    [
      'icon' => 'briefcase',
      'heading' => 'We’re Hiring!',
      'text' => 'Learn about the culture of Mecklenburg County, discover our employee benefits and apply for your dream job.',
      'button_text' => 'Visit Human Resources',
      'link' => 'https://hr.mecknc.gov',
    ] + CtaData::emptyCard(),
  ],
])]);

// 5. Find a Department (quick links).
$tiles = [];
foreach ([
  ['Health and Human Services', 'https://hhs.mecknc.gov'],
  ['Public Health', 'https://publichealth.mecknc.gov'],
  ['Office of Tax Administration', 'https://tax.mecknc.gov'],
  ['Park and Recreation', 'https://parkandrec.mecknc.gov'],
  ['Land Use and Environmental Services', 'https://luesa.mecknc.gov'],
  ['Board of Elections', 'https://vote.mecknc.gov'],
  ['Register of Deeds', 'https://rod.mecknc.gov'],
  ['Solid Waste and Recycling', 'https://wipeoutwaste.mecknc.gov/'],
  ['Board of County Commissioners', 'https://bocc.mecknc.gov/'],
  ['County Manager’s Office', 'https://www.mecknc.gov/Departments'],
  ['Economic Development', 'https://www.mecknc.gov/Departments'],
  ['GIS and Mapping', 'https://polaris3g.mecklenburgcountync.gov/'],
] as [$label, $link]) {
  $tiles[] = ['label' => $label, 'link' => $link];
}
$departments = $component('meck_quick_links', 'meck_quick_links', 'Find a Department', ['data' => QuickLinksData::normalize([
  'heading' => 'Find a Department',
  'heading_level' => '2',
  'intro' => 'Go straight to the County department or office you need.',
  // Three across: long department names wrap whole words.
  'columns' => '3',
  'tiles' => $tiles,
  'browse_enabled' => TRUE,
  'browse_label' => 'Browse all departments',
  'browse_link' => 'https://www.mecknc.gov/Departments',
])]);

// 6. Videos: six hand-picked County videos (youtube.com/user/meckgov),
// newest first. Specific videos show thumbnails without the YouTube API
// key; with the key they also get lengths and caption labels. Editors
// change the list in the block (Video source: Specific videos).
$picked = [];
foreach ([
  ['BRLwEuMaHv0', 'What’s Trending Mecklenburg 11/25/26'],
  ['u1rCC57Er6E', 'Recycle More at Mecklenburg County Solid Waste Centers'],
  ['eQC_BYXoUKA', 'Project BOAST: Helping Small Businesses and Nonprofits Prosper Through Change'],
  ['0pN_vSALNvg', 'Talking With Mike: Solid Waste Director Jeff Smithberger'],
  ['aGJmrWyu68w', 'Operation Green Light: Commissioner George Dunlap on Supporting Our Veterans'],
  ['a2urA47kZtM', 'BOCC 2026 Fall Retreat: Envisioning Mecklenburg County for a New Generation'],
] as [$id, $title]) {
  $picked[] = [
    'url' => 'https://www.youtube.com/watch?v=' . $id,
    'title' => $title,
    'description' => '',
    'captions_verified' => FALSE,
    'transcript_url' => '',
    'poster_uuid' => '',
    'cc' => 'auto',
  ];
}
$videos = $component('responsive_youtube_gallery', 'responsive_youtube_gallery', 'Videos', [
  'source' => 'videos',
  'videos' => $picked,
  'playlist' => ['id' => 'UUmRNAZal65rkbZKYnfN4N5A', 'max' => 6, 'refresh' => 21600, 'videos' => []],
  'gallery_key' => 'home-videos',
  'gallery' => ['columns_wide' => 3, 'columns_medium' => 2, 'columns_narrow' => 1, 'show_descriptions' => FALSE]
  + \Drupal\responsive_youtube_gallery\VideoGalleryBuilder::defaultSettings(),
  'heading' => 'Videos',
  'heading_level' => '2',
  'heading_display' => '',
  'heading_highlight' => '',
  'heading_center' => FALSE,
  'heading_none' => FALSE,
]);

// 7. Watch MeckTV.
$mecktv = $component('ravnur_live_stream', 'ravnur_live_stream', 'Watch MeckTV', [
  'stream' => [
    'host' => 'mecklenburg-embed.ravnur.com',
    'kind' => 'live',
    'stream_id' => 'ny1WRe',
    'title' => 'MeckTV live stream',
    'heading' => 'Watch MeckTV',
    'heading_level' => 'h2',
    'description' => 'Now streaming 24/7 programming about County services, initiatives and live Board of County Commissioners meeting coverage, in English and Spanish.',
    // Automatic Live / Recorded (watches the Board of County Commissioners
    // channel): red "Live" only while a meeting is on air, navy "Recorded"
    // otherwise. A fixed 'live' badge would say Live all the time.
    'badge' => 'none',
    'live_status' => TRUE,
    'layout' => 'media_right',
    'past_label' => 'Watch on MeckTV',
    'past_url' => 'https://watch.mecknc.gov',
    'agenda_label' => 'Agendas and minutes',
    'agenda_url' => 'https://mecklenburg.legistar.com/Calendar.aspx',
  ] + StreamData::defaults(),
]);

// Sections: [layout, components, background, spacing].
$grey = 'county_2020/overlay_gray';
$plan = [
  ['meck_full_width', [$hero], '', 'remove'],
  ['meck_one_column', [$services], '', 'lg'],
  ['meck_one_column', [$tabs], '', 'md'],
  ['meck_one_column', [$cta], $grey, 'lg'],
  ['meck_one_column', [$departments], '', 'lg'],
  ['meck_one_column', [$videos], $grey, 'lg'],
  ['meck_one_column', [$mecktv], '', 'lg'],
];
$sections = [];
foreach ($plan as [$layout, $components, $bg, $space]) {
  $section = new Section($layout, ['label' => '', 'bg_color' => $bg, 'spacing_outer' => $space, 'spacing_inner' => 'remove']);
  $section->setThirdPartySetting('lb_plus', 'uuid', $uuid->generate());
  foreach ($components as $w => $c) {
    $c->setWeight($w);
    $section->appendComponent($c);
  }
  $sections[] = $section;
}

// Save as a draft revision of /home (or a new draft page).
$new = !$node;
if ($new) {
  $node = Node::create(['type' => 'meck_page', 'uid' => 1, 'title' => 'Home']);
  $node->set('path', ['alias' => $alias, 'pathauto' => 0]);
}
$node->set('layout_builder__layout', $sections);
if ($node->hasField('field_page_title_color')) {
  $node->set('field_page_title_color', ['value' => NULL, 'hide_title' => 1]);
}
$state = $publish ? 'published' : 'draft';
if ($node->hasField('moderation_state')) {
  $node->set('moderation_state', $state);
}
elseif ($publish || $new) {
  $publish ? $node->setPublished() : $node->setUnpublished();
}
$node->setNewRevision(TRUE);
$node->setRevisionUserId(1);
$node->setRevisionLogMessage('2027 homepage design built by scripts/meck-homepage-2027.php');
$node->save();
if ($publish) {
  \Drupal::configFactory()->getEditable('system.site')->set('page.front', '/node/' . $node->id())->save();
}

$nid = $node->id();
echo ($new ? 'Created' : 'Updated') . " /home (node $nid) as a " . strtoupper($state) . " revision.\n";
echo $publish ? "Published and set as the front page.\n" : "The published homepage is unchanged. Preview: /node/$nid/latest\n";
echo $skyline ? "Background photo: media " . reset($skyline) . ".\n" : "No media named \"skyline\": pick the background photo in the hero block (Design and background photo).\n";
echo $old_hero ? "Carried over the current hero's card, pills and search settings.\n" : "No previous hero: used the HOMES card text.\n";

// An editor's unsaved Layout Builder copy would hide this draft in the editor.
$manager = \Drupal::service('plugin.manager.layout_builder.section_storage');
$repo = \Drupal::service('layout_builder.tempstore_repository');
$storage = $manager->load('overrides', ['entity' => \Drupal\Core\Plugin\Context\EntityContext::fromEntity($node)]);
if ($storage && $repo->has($storage)) {
  echo "Note: someone has unsaved Layout Builder changes on this page; the editor shows those until they are saved or discarded (Discard changes).\n";
}
