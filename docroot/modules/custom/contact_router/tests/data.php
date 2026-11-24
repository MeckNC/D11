<?php

/**
 * @file
 * Pure checks for the 1.0.4 [phone] sentences. Run with drush php:script.
 */

use Drupal\contact_router\ContactRouterData;
use Drupal\contact_router\ContactRouterRenderer;
use Drupal\contact_router\ContactRouterSpec;

/**
 * Reports one assertion and throws when it fails.
 */
function check($ok, $message) {
  if (!$ok) {
    throw new RuntimeException($message);
  }
  echo "PASS $message\n";
}

$legacy = ContactRouterData::migrateAccessLines([
  'interpreter_lead' => 'Need help in another language? Call',
  'interpreter_tail' => 'and ask for an interpreter.',
  'interpreter_phone' => '704-555-0123',
  'tty_label' => 'Deaf, hard of hearing or speech disabled? Dial',
  'tty_number' => '711',
]);
check($legacy['interpreter_text'] === 'Need help in another language? Call [phone] and ask for an interpreter.', 'legacy interpreter sentence');
check($legacy['relay_text'] === 'Deaf, hard of hearing or speech disabled? Dial [phone].', 'legacy relay sentence');

$kept = ContactRouterData::migrateAccessLines([
  'interpreter_text' => 'Call [phone] today.',
  'interpreter_lead' => 'ignored',
  'relay_text' => 'Relay is [phone].',
  'tty_label' => 'ignored',
]);
check($kept['interpreter_text'] === 'Call [phone] today.' && $kept['relay_text'] === 'Relay is [phone].', 'saved sentences are kept');

$phone_only = ContactRouterData::migrateAccessLines(['interpreter_phone' => '311', 'tty_number' => '711']);
check($phone_only['interpreter_text'] === '[phone]' && $phone_only['relay_text'] === '[phone]', 'number-only legacy becomes [phone]');

$empty = ContactRouterData::migrateAccessLines([]);
check($empty['interpreter_text'] === '' && $empty['relay_text'] === '', 'empty legacy stays empty');

$parts = ContactRouterRenderer::parts('Call [phone] today.');
check(
  count($parts) === 3
  && $parts[0] === ['text' => 'Call ', 'phone' => FALSE]
  && $parts[1]['phone'] === TRUE
  && $parts[2] === ['text' => ' today.', 'phone' => FALSE],
  'parts split on [phone]',
);
check(ContactRouterRenderer::parts('[PHONE]') === [['text' => '', 'phone' => TRUE]], 'parts is case-insensitive');

$line = ContactRouterRenderer::accessLine('Need help in another language? Call [phone] and ask for an interpreter.', '704-555-0123');
check($line['href'] === 'tel:+17045550123' && $line['text'] === '704-555-0123' && count($line['parts']) === 3, 'interpreter line link');

$relay = ContactRouterRenderer::accessLine('Deaf, hard of hearing or speech disabled? Dial [phone].', '711', TRUE);
check($relay['href'] === 'tel:711' && $relay['hint'] === 'TTY relay', '711 hint when the sentence does not say relay');

$quiet = ContactRouterRenderer::accessLine('For TTY or relay, call [phone].', '711', TRUE);
check($quiet['href'] === 'tel:711' && $quiet['hint'] === '', '711 hint omitted when the sentence already says relay or TTY');

check(ContactRouterRenderer::accessLine('Call [phone].', '') === NULL, 'no number, no line');
check(ContactRouterRenderer::accessLine('Call [phone].', 'not-a-number') === NULL, 'invalid number, no line');

$tail = ContactRouterRenderer::accessLine('Call this number.', '311');
check($tail['text'] === '311' && $tail['parts'][count($tail['parts']) - 1]['phone'] === TRUE, 'missing [phone] appends the number');

$raw = ContactRouterData::normalize([
  'interpreter_lead' => 'Call',
  'interpreter_tail' => 'for help.',
  'interpreter_phone' => '311',
  'tty_label' => 'Dial',
  'tty_number' => '711',
  'legend' => 'What do you need help with?',
]);
check($raw['interpreter_text'] === 'Call [phone] for help.' && $raw['relay_text'] === 'Dial [phone].', 'normalize migrates old keys');

$errors = ContactRouterSpec::validate([
  'access_show' => TRUE,
  'interpreter_phone' => 'abc',
  'tty_number' => 'nope',
  'topics' => [],
]);
check(isset($errors['section.interpreter_phone']) && isset($errors['section.tty_number']), 'both phone fields are validated');

echo "ALL PASS\n";
