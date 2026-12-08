<?php

/**
 * Storybook fixtures, step 1 (every site): renders the first published use
 * of each Meck block on this site with its CSS and JavaScript, into
 * /shared/logs/sb/<site>--<block>.json. Run with drush php:script on each site.
 */

use Drupal\Core\Asset\AttachedAssets;

$host = \Drupal::request()->getHost(); $site = explode('-', $host)[0];
$dir = '/shared/logs/sb'; @mkdir($dir, 0775, TRUE);
$renderer = \Drupal::service('renderer'); $bm = \Drupal::service('plugin.manager.block'); $resolver = \Drupal::service('asset.resolver');
$theme = \Drupal::theme()->getActiveTheme();
$done = []; $n = 0; $err = [];
$ids = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('status', 1)->exists('layout_builder__layout')->sort('changed', 'DESC')->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach (\Drupal\node\Entity\Node::loadMultiple($chunk) as $node) {
    foreach ($node->get('layout_builder__layout')->getSections() as $section) {
      foreach ($section->getComponents() as $cp) {
        $pid = $cp->getPluginId();
        if (isset($done[$pid]) || !preg_match('/^(meck|staff|faq|fee|job|step|stat|doc|road|gallery|tracker|timeline|budget|board|holiday|due|plain|volunteer|contact|office|image|location|live|property|preparedness|page_feedback|responsive|cta|quick|icon|hero|heading|ordinance|language|pdf|youtube|google|not_found)/', $pid)) continue;
        try {
          $block = $bm->createInstance($pid, $cp->get('configuration'));
          $build = $block->build();
          if (!$build) continue;
          $html = (string) $renderer->renderInIsolation($build);
          if (strlen(trim(strip_tags($html, '<img><svg><iframe><input>'))) < 20) continue;
          $assets = AttachedAssets::createFromRenderArray($build);
          $assets->setLibraries(array_merge($theme->getLibraries(), $assets->getLibraries()));
          $css = array_values(array_map(fn($a) => $a['data'], array_filter($resolver->getCssAssets($assets, FALSE), fn($a) => $a['type'] === 'file')));
          [$head, $foot] = $resolver->getJsAssets($assets, FALSE);
          $js = array_values(array_map(fn($a) => $a['data'], array_filter(array_merge($head, $foot), fn($a) => $a['type'] === 'file')));
          $settings = $assets->getSettings();
          $def = $bm->getDefinition($pid);
          file_put_contents("$dir/$site--$pid.json", json_encode(['site' => $site, 'host' => $host, 'plugin' => $pid, 'label' => (string) ($def['admin_label'] ?? $pid), 'provider' => $def['provider'] ?? '', 'nid' => $node->id(), 'title' => $node->label(), 'html' => $html, 'css' => $css, 'js' => $js, 'settings' => $settings]));
          $done[$pid] = TRUE; $n++;
        } catch (\Throwable $e) { $err[$pid] = substr($e->getMessage(), 0, 80); }
      }
    }
  }
  \Drupal::entityTypeManager()->getStorage('node')->resetCache();
}
echo "R|$site|$n|" . implode(',', array_keys($done)) . "|ERR " . json_encode($err) . "\n";
