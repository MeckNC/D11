<?php

/**
 * Storybook fixtures, step 2 (County): Meck colors, gradients, typography,
 * button tones and generated CSS, and every Single Directory Component with
 * the example values in its component.yml, into /shared/logs/sb/_county.json.
 */

use Drupal\Core\Asset\AttachedAssets;
$dir = '/shared/logs/sb'; @mkdir($dir, 0775, TRUE);
$fs = \Drupal::service('file_system');
$p = \Drupal::service('meck_colors.palette'); $out = ['palette' => [], 'gradients' => []];
foreach ($p->groups() as $gid => $g) { $cols = []; foreach ($p->colors($gid) as $key => $c) { $ref = "$gid/$key"; $cols[] = ['ref' => $ref, 'label' => method_exists($c, 'label') ? (string) $c->label() : $key, 'hex' => $p->hex($ref), 'var' => $p->cssVar($ref), 'aa' => $p->aa((string) $p->hex($ref))]; } $out['palette'][] = ['id' => $gid, 'label' => is_object($g) && method_exists($g, 'label') ? (string) $g->label() : (string) $gid, 'colors' => $cols]; }
try { $gr = \Drupal::service('meck_colors.gradients'); foreach ($gr->all() as $id => $g) $out['gradients'][] = ['id' => $id, 'label' => (string) $g->label(), 'css' => $gr->css($id)]; } catch (\Throwable $e) { $out['gradients_err'] = $e->getMessage(); }
$t = \Drupal::service('meck_typography.typography'); $b = $t->builder();
$out['fonts_url'] = $t->googleFontsUrl();
foreach ($b->styleIds() as $id) $out['type'][$id] = $b->style($id);
foreach ($b->fontIds() as $id) $out['fonts'][$id] = $b->font($id);
$out['elements'] = \Drupal\meck_typography\ElementCatalog::ELEMENTS; $out['groups'] = \Drupal\meck_typography\ElementCatalog::GROUPS;
$bs = \Drupal::service('meck_buttons.styles'); $out['tones'] = $bs->tones();
foreach (['colors' => $p->cssUri(), 'typography' => $t->cssUri(), 'buttons' => $bs->cssUri()] as $k => $uri) $out['cssfile'][$k] = $uri ? file_get_contents($fs->realpath($uri)) : NULL;
// Components with examples (site chrome and small pieces).
$sdc = \Drupal::service('plugin.manager.sdc'); $renderer = \Drupal::service('renderer'); $resolver = \Drupal::service('asset.resolver'); $theme = \Drupal::theme()->getActiveTheme();
foreach ($sdc->getDefinitions() as $id => $def) {
  $props = []; foreach ((array) ($def['props']['properties'] ?? []) as $k => $s) if (isset($s['examples'][0])) $props[$k] = $s['examples'][0];
  $slots = []; foreach ((array) ($def['slots'] ?? []) as $k => $s) if (isset($s['examples'][0])) $slots[$k] = ['#markup' => $s['examples'][0]];
  $build = ['#type' => 'component', '#component' => $id, '#props' => $props, '#slots' => $slots];
  try { $html = (string) $renderer->renderInIsolation($build); } catch (\Throwable $e) { $out['sdc'][$id] = ['error' => substr($e->getMessage(), 0, 200), 'name' => $def['name'] ?? $id]; continue; }
  $a = AttachedAssets::createFromRenderArray($build); $a->setLibraries(array_merge($theme->getLibraries(), $a->getLibraries()));
  $css = array_values(array_map(fn($x) => $x['data'], array_filter($resolver->getCssAssets($a, FALSE), fn($x) => $x['type'] === 'file')));
  [$h, $f] = $resolver->getJsAssets($a, FALSE); $js = array_values(array_map(fn($x) => $x['data'], array_filter(array_merge($h, $f), fn($x) => $x['type'] === 'file')));
  $out['sdc'][$id] = ['name' => $def['name'] ?? $id, 'description' => $def['description'] ?? '', 'group' => $def['group'] ?? '', 'provider' => $def['provider'] ?? '', 'props' => $props, 'html' => $html, 'css' => $css, 'js' => $js, 'settings' => $a->getSettings(), 'has_examples' => (bool) ($props || $slots)];
}
file_put_contents("$dir/_county.json", json_encode($out));
echo "CK palette " . count($out['palette']) . " gradients " . count($out['gradients']) . " type " . count($out['type'] ?? []) . " sdc " . count($out['sdc']) . " errs " . count(array_filter($out['sdc'], fn($x) => isset($x['error']))) . " " . ($out['gradients_err'] ?? '') . "\n";
