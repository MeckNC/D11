<?php

/**
 * @file
 * Post update functions for meck_commissioner_cards.
 */

declare(strict_types=1);

/**
 * Moves "Email: ..." and "Phone: ..." out of Short text into Email and Phone.
 *
 * 1.5.0 (Mike, Dec. 7, 2026). Short text is gone. For every Commissioner
 * cards block in a page's Layout Builder layout (the default revision and a
 * newer draft revision, if any) and in each content type's default layout,
 * the address and number are moved to the new fields. Any other text left
 * in a card is listed in the update output (page, card, text). Nodes 530
 * and 533 are not touched. Safe to run again: cards without Short text are
 * left as they are.
 */
function meck_commissioner_cards_post_update_email_phone(): string {
  // 1.5.0's first version looked for the cards in the wrong place and moved
  // nothing; email_phone_cards() below does the move.
  return 'Superseded by meck_commissioner_cards_post_update_email_phone_cards().';
}

/**
 * Moves "Email: ..." and "Phone: ..." from Short text to Email and Phone.
 *
 * 1.5.1: the cards are in the block's data.cards (1.5.0's update read the
 * wrong key and moved nothing). See email_phone() for what is moved.
 */
function meck_commissioner_cards_post_update_email_phone_cards(): string {
  $etm = \Drupal::entityTypeManager();
  $moved = 0;
  $left = [];
  $pages = [];
  $migrate = static function (array &$configuration, string $where) use (&$moved, &$left): bool {
    return _meck_commissioner_cards_migrate_configuration($configuration, $where, $moved, $left);
  };

  // Pages (Layout Builder overrides).
  if ($etm->hasDefinition('node') && \Drupal::database()->schema()->tableExists('node__layout_builder__layout')) {
    $ids = \Drupal::database()->query("SELECT DISTINCT entity_id FROM {node__layout_builder__layout} WHERE layout_builder__layout_section LIKE '%meck_commissioner_cards%'")->fetchCol();
    $storage = $etm->getStorage('node');
    foreach (array_diff(array_map('intval', $ids), [530, 533]) as $nid) {
      $node = $storage->load($nid);
      if (!$node) {
        continue;
      }
      $revisions = [$node];
      $latest = $storage->getLatestRevisionId($nid);
      if ($latest && $latest != $node->getRevisionId()) {
        $revisions[] = $storage->loadRevision($latest);
      }
      foreach ($revisions as $revision) {
        $changed = FALSE;
        $sections = $revision->get('layout_builder__layout')->getSections();
        foreach ($sections as $section) {
          foreach ($section->getComponents() as $component) {
            if ($component->getPluginId() !== 'meck_commissioner_cards') {
              continue;
            }
            $configuration = $component->get('configuration');
            if ($migrate($configuration, $node->toUrl()->toString() . ' (node ' . $nid . ')')) {
              $component->setConfiguration($configuration);
              $changed = TRUE;
            }
          }
        }
        if ($changed) {
          $revision->set('layout_builder__layout', $sections);
          $revision->setSyncing(TRUE);
          $revision->save();
          $pages[$nid] = $node->toUrl()->toString();
        }
      }
    }
  }

  // Default layouts of content types.
  if ($etm->hasDefinition('entity_view_display')) {
    foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
      $sections = $display->getThirdPartySetting('layout_builder', 'sections', []);
      $changed = FALSE;
      foreach ($sections as $section) {
        foreach ($section->getComponents() as $component) {
          if ($component->getPluginId() !== 'meck_commissioner_cards') {
            continue;
          }
          $configuration = $component->get('configuration');
          if ($migrate($configuration, 'default layout ' . $display->id())) {
            $component->setConfiguration($configuration);
            $changed = TRUE;
          }
        }
      }
      if ($changed) {
        $display->setThirdPartySetting('layout_builder', 'sections', $sections)->save();
        $pages[$display->id()] = 'default layout ' . $display->id();
      }
    }
  }

  $out = sprintf('Commissioner cards: %d card(s) moved to Email/Phone on %d page(s)%s.', $moved, count($pages), $pages ? ' (' . implode(', ', $pages) . ')' : '');
  if ($left) {
    $out .= ' Other Short text not kept (listed so nothing is lost silently): ' . implode('; ', $left) . '.';
    \Drupal::logger('meck_commissioner_cards')->warning('Short text not moved: @list', ['@list' => implode('; ', $left)]);
  }
  return $out;
}

/**
 * Splits "Email: x Phone: y" text into the email, the phone and the rest.
 *
 * @return string[]
 *   [email, phone, the rest ('' when nothing else is there)].
 */
function _meck_commissioner_cards_split_contact(string $text): array {
  $email = '';
  $phone = '';
  $rest = $text;
  if (preg_match('/(?:e-?mail\s*:?\s*)?([A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,})/i', $rest, $m) && filter_var($m[1], FILTER_VALIDATE_EMAIL)) {
    $email = $m[1];
    $rest = str_replace($m[0], ' ', $rest);
  }
  if (preg_match('/(?:phone|tel|telephone)?\s*:?\s*((?:\+?1[\s.-]?)?\(?\d{3}\)?[\s.-]?\d{3}[\s.-]\d{4}(?:\s*(?:ext\.?|x)\s*\d{1,6})?)/i', $rest, $m)) {
    $phone = trim($m[1]);
    $rest = str_replace($m[0], ' ', $rest);
  }
  $rest = trim((string) preg_replace('/\s+/u', ' ', $rest), " \t\n\r\0\x0B|,;·-–");
  // Labels left with nothing after them are not content.
  if (preg_match('/^(?:(?:e-?mail|phone|tel)\s*:?\s*)*$/i', $rest)) {
    $rest = '';
  }
  return [$email, $phone, $rest];
}

/**
 * Moves one block's cards from Short text to Email and Phone.
 *
 * @param array $configuration
 *   The block configuration (cards in data.cards), changed in place.
 * @param string $where
 *   The page, for the list of text not kept.
 * @param int $moved
 *   Count of cards that got an email or phone.
 * @param string[] $left
 *   Text not kept, one line per card.
 *
 * @return bool
 *   TRUE when a card had Short text.
 */
function _meck_commissioner_cards_migrate_configuration(array &$configuration, string $where, int &$moved, array &$left): bool {
  $changed = FALSE;
  // The block keeps its cards in configuration['data']['cards'].
  foreach ((array) ($configuration['data']['cards'] ?? []) as $i => $card) {
    // Only cards with Short text are changed: a page whose cards have none
    // (the county homepage) is not saved again.
    if (!is_array($card) || trim((string) ($card['text'] ?? '')) === '') {
      continue;
    }
    [$email, $phone, $rest] = _meck_commissioner_cards_split_contact((string) $card['text']);
    if ($email !== '' && trim((string) ($card['email'] ?? '')) === '') {
      $card['email'] = $email;
    }
    if ($phone !== '' && trim((string) ($card['phone'] ?? '')) === '') {
      $card['phone'] = $phone;
    }
    if ($rest !== '') {
      $left[] = sprintf('%s, card %d (%s): "%s"', $where, $i + 1, trim((string) ($card['name'] ?? '')), $rest);
    }
    if ($email !== '' || $phone !== '') {
      $moved++;
    }
    unset($card['text']);
    $configuration['data']['cards'][$i] = $card;
    $changed = TRUE;
  }
  return $changed;
}
