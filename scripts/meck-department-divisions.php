<?php

/**
 * @file
 * Department Directory on County: divisions under their parents, and the new
 * Meck Department Listing block on the Directory page as a draft.
 *
 *   drush php:script scripts/meck-department-divisions.php              (dry run)
 *   drush php:script scripts/meck-department-divisions.php -- --apply
 *   drush php:script scripts/meck-department-divisions.php -- --apply --place=9
 *
 * --apply   Sets each division's parent term (and adds Fire Marshal's Office,
 *           which has no term yet). Divisions as on the Directory cards
 *           (Dec. 4, 2026).
 * --place=N Adds a Meck Department Listing section at the top of node N's
 *           layout as an unsaved Layout Builder draft (Save layout publishes
 *           it; Discard changes removes it). Leaves out departments that have
 *           no card on the Directory today. Refuses when node N already has a
 *           draft.
 */

use Drupal\Core\Plugin\Context\Context;
use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\Plugin\Context\EntityContext;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;

$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);
$place = NULL;
foreach ($args as $a) {
  if (str_starts_with($a, '--place=')) {
    $place = (int) substr($a, 8);
  }
}

$divisions = [
  'LUESA' => ['Air Quality', 'Code Enforcement', "Fire Marshal's Office", 'Geospatial Information Services', 'Solid Waste and Recycling', 'Storm Water Services'],
  "County Manager's Office" => ['Office of Management and Budget', 'Office of Strategy & Innovation'],
  'Office of Tax Administration' => ["County Assessor's Office", 'Office of the Tax Collector'],
];
$new_terms = [
  "Fire Marshal's Office" => 'https://firemarshal.mecknc.gov',
];
// Department terms with no card on the Directory today.
$not_on_directory = ['Office of Tax Administration', 'Environmental Health', 'Health and Human Services'];

$storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
$by_name = [];
foreach ($storage->loadTree('department', 0, NULL, TRUE) as $t) {
  $by_name[$t->label()] = $t;
}
echo ($apply ? 'APPLY' : 'DRY RUN') . ': ' . count($by_name) . " department terms\n";

foreach ($divisions as $parent_name => $children) {
  $parent = $by_name[$parent_name] ?? NULL;
  if (!$parent) {
    echo "  ! no term \"$parent_name\"; its divisions are left as they are\n";
    continue;
  }
  foreach ($children as $name) {
    $term = $by_name[$name] ?? NULL;
    if (!$term) {
      if (!isset($new_terms[$name])) {
        echo "  ! no term \"$name\"\n";
        continue;
      }
      echo "  new  $name (under $parent_name, {$new_terms[$name]})\n";
      if ($apply) {
        $term = Term::create(['vid' => 'department', 'name' => $name, 'parent' => [$parent->id()], 'field_department_url' => ['uri' => $new_terms[$name]], 'status' => 1]);
        $term->save();
        $by_name[$name] = $term;
      }
      continue;
    }
    $current = array_map('intval', array_column($term->get('parent')->getValue(), 'target_id'));
    if ($current === [(int) $parent->id()]) {
      echo "  have $name (already under $parent_name)\n";
      continue;
    }
    echo "  set  $name -> under $parent_name\n";
    if ($apply) {
      $term->set('parent', [$parent->id()])->save();
    }
  }
}

if ($place) {
  $node = Node::load($place);
  if (!$node || !$node->hasField('layout_builder__layout')) {
    echo "Node $place has no Layout Builder layout.\n";
    exit(1);
  }
  $manager = \Drupal::service('plugin.manager.layout_builder.section_storage');
  $section_storage = $manager->load('overrides', [
    'entity' => EntityContext::fromEntity($node),
    'view_mode' => new Context(new ContextDefinition('string'), 'default'),
  ]);
  $repo = \Drupal::service('layout_builder.tempstore_repository');
  if ($repo->has($section_storage)) {
    echo "Node $place already has an unsaved layout draft; nothing placed (save or discard it first).\n";
    exit(1);
  }
  $exclude = [];
  foreach ($not_on_directory as $name) {
    if (isset($by_name[$name])) {
      $exclude[] = $by_name[$name]->uuid();
    }
  }
  echo "Place on node $place (\"{$node->label()}\"): Meck Department Listing at the top, as an unsaved draft; leaving out: " . implode(', ', $not_on_directory) . "\n";
  if ($apply) {
    $draft = $repo->get($section_storage);
    $component = new SectionComponent(\Drupal::service('uuid')->generate(), 'column_one', [
      'id' => 'meck_department_listing',
      'label' => 'Department Listing',
      'label_display' => '0',
      'provider' => 'meck_department_listing',
      'heading' => '',
      'heading_level' => '2',
      'intro' => '',
      'columns' => '3',
      'sort' => 'name',
      'show_divisions' => TRUE,
      'exclude' => $exclude,
    ]);
    $draft->insertSection(0, new Section('meck_one_column', ['label' => 'Department Listing (new)'] + \Drupal::service('plugin.manager.core.layout')->createInstance('meck_one_column')->getConfiguration(), [$component]));
    $repo->set($draft);
    echo "Draft saved: open /node/$place/layout to review, then Save layout or Discard changes.\n";
  }
}
echo $apply ? "Done.\n" : "Dry run only; run again with --apply.\n";
