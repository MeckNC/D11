<?php

declare(strict_types=1);

namespace Drupal\contact_router;

use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Contact us router editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class ContactRouterSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Visitors pick a topic and see the department to contact, with phone, email, hours and links. Nothing is sent: it only shows contact details. Without JavaScript, every topic and its contacts are listed.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'picker' => [
          'title' => 'Topic picker wording',
          'open' => FALSE,
          'weight' => 20,
        ],
        'access' => [
          'title' => 'Interpreter and relay line',
          'open' => FALSE,
          'weight' => 30,
        ],
        'display' => [
          'title' => 'Colors and background',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 500,
          'default' => 'Pick the topic closest to your question to see who can help. This does not send a message.',
          'description' => 'Plain text. Keep "This does not send a message" so visitors know nothing is submitted.',
          'group' => 'intro',
        ],
        'legend' => [
          'type' => 'text',
          'title' => 'Question above the topics',
          'maxlength' => 120,
          'default' => 'What do you need help with?',
          'required' => TRUE,
          'description' => 'Screen readers read it with each topic.',
          'group' => 'picker',
        ],
        'empty_heading' => [
          'type' => 'text',
          'title' => 'Answer box heading before a topic is picked',
          'maxlength' => 80,
          'default' => 'Who to contact',
          'group' => 'picker',
        ],
        'empty_prompt' => [
          'type' => 'text',
          'title' => 'Answer box text before a topic is picked',
          'maxlength' => 200,
          'default' => 'Pick a topic to see the department, phone, email and hours.',
          'group' => 'picker',
        ],
        'access_show' => [
          'type' => 'checkbox',
          'title' => 'Show the interpreter and relay line',
          'default' => TRUE,
          'group' => 'access',
        ],
        'interpreter_text' => [
          'type' => 'text',
          'title' => 'Interpreter line (optional)',
          'maxlength' => 300,
          'default' => 'Need help in another language? Call [phone] and ask for an interpreter.',
          'description' => 'One sentence. Put [phone] where the interpreter number goes. Leave empty to hide this line.',
          'group' => 'access',
        ],
        'interpreter_phone' => [
          'type' => 'tel',
          'title' => 'Interpreter phone number (optional)',
          'maxlength' => 40,
          'size' => 24,
          'description' => 'Replaces [phone] in the interpreter line. For example 704-555-0123, or a short number like 311. Leave empty to hide the interpreter line.',
          'group' => 'access',
        ],
        'relay_text' => [
          'type' => 'text',
          'title' => 'Relay line (optional)',
          'maxlength' => 300,
          'default' => 'Deaf, hard of hearing or speech disabled? Dial [phone].',
          'description' => 'One sentence. Put [phone] where the relay number goes. Leave empty to hide this line.',
          'group' => 'access',
        ],
        'tty_number' => [
          'type' => 'text',
          'title' => 'Relay number',
          'maxlength' => 40,
          'size' => 24,
          'default' => '711',
          'description' => 'Usually 711 (North Carolina Relay). It replaces [phone] in the relay line. Leave empty to hide the relay line.',
          'group' => 'access',
        ],
        // 1.0.6: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField([
          'title' => 'Button color',
          'default' => '',
          'description' => 'For the form button (Primary) and the department page button (Secondary, outline). Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ]),
        // 1.0.6: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
        // 1.0.7: card top bar color (MeckNC Colors Addendum 17).
        CardBar::KEY => CardBar::field(),
      ],
      'lists' => [
        'topics' => [
          'label' => 'Topic',
          'plural' => 'Topics',
          'min' => 1,
          'max' => 20,
          'min_used' => 1,
          'fields' => [
            'label' => [
              'type' => 'text',
              'title' => 'Topic',
              'maxlength' => 100,
              'required' => TRUE,
              'description' => 'What the visitor needs, in their words, for example "Property tax bill or value".',
            ],
            'hint' => [
              'type' => 'text',
              'title' => 'Topic examples (optional)',
              'maxlength' => 160,
              'description' => 'Shown under the topic, for example "Appeals, payment plans, mailing address".',
            ],
            'department' => [
              'type' => 'text',
              'title' => 'Department or office',
              'maxlength' => 120,
              'required' => TRUE,
              'description' => 'The answer heading, for example "Assessor’s Office".',
            ],
            'office' => [
              'type' => 'text',
              'title' => 'Division or desk (optional)',
              'maxlength' => 160,
              'description' => 'For example "Customer Service" or "Valerie C. Woodard Center, 3205 Freedom Drive".',
            ],
            'phone' => [
              'type' => 'tel',
              'title' => 'Phone (optional)',
              'maxlength' => 40,
              'size' => 24,
              'description' => 'For example 704-555-0123, or a short number: 211, 311, 411, 511, 711 or 911. It becomes a link that phones can call.',
            ],
            'email' => [
              'type' => 'email',
              'title' => 'Email (optional)',
              'maxlength' => 254,
            ],
            'hours' => [
              'type' => 'text',
              'title' => 'Hours (optional)',
              'maxlength' => 160,
              'description' => 'For example "Monday to Friday, 8 a.m. to 5 p.m.".',
            ],
            'form_text' => [
              'type' => 'text',
              'title' => 'Online form button link text (optional)',
              'maxlength' => 60,
              'description' => 'Say what it does, for example "Request an appeal form".',
            ],
            'form_url' => [
              'type' => 'url',
              'title' => 'Online form link (optional)',
              'maxlength' => 2048,
            ],
            'page_text' => [
              'type' => 'text',
              'title' => 'Department page button link text (optional)',
              'maxlength' => 60,
              'default' => 'Department page',
            ],
            'page_url' => [
              'type' => 'url',
              'title' => 'Department page link (optional)',
              'maxlength' => 2048,
            ],
            'note' => [
              'type' => 'textarea',
              'title' => 'Good to know (optional)',
              'rows' => 2,
              'maxlength' => 400,
              'description' => 'For example "Have your parcel number ready."',
            ],
          ],
          'summary' => [
            'label',
            'department',
          ],
          'summary_join' => ' → ',
          'weight' => 0,
          'description' => 'Up to 20 topics, shown in this order. 4 to 8 is easiest to scan.',
        ],
      ],
    ];
  }

  /**
   * Extra validation.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Messages keyed by path (section.FIELD or lists.LIST.INDEX.FIELD).
   */
  public static function validate(array $section): array {
    $errors = [];
    // 1.0.7: the card top bar needs 3:1 (a chosen color only).
    if ($bar = CardBar::error($section[CardBar::KEY] ?? '', $section['background'] ?? '')) {
      $errors['section.' . CardBar::KEY] = $bar;
    }
    foreach ($section['topics'] ?? [] as $i => $t) {
      if (!is_array($t) || ContactRouterData::isEmptyItem('topics', $t)) {
        continue;
      }
      if (trim((string) $t['phone']) === '' && trim((string) $t['email']) === '' && trim((string) $t['form_url']) === '' && trim((string) $t['page_url']) === '') {
        $errors["lists.topics.$i.phone"] = new TranslatableMarkup('Add at least one way to reach @dept: a phone, an email, an online form or a department page.', ['@dept' => trim((string) $t['department']) ?: (string) new TranslatableMarkup('this department')]);
      }
      foreach (['form', 'page'] as $k) {
        $url = trim((string) $t[$k . '_url']);
        $text = trim((string) $t[$k . '_text']);
        if ($url !== '' && $text === '') {
          $errors["lists.topics.$i.{$k}_text"] = new TranslatableMarkup('Add the button text for this link, or clear the link.');
        }
        if ($url !== '' && preg_match('/^(mailto|tel):/i', $url)) {
          $errors["lists.topics.$i.{$k}_url"] = new TranslatableMarkup('Use the Phone or Email field for phone numbers and email addresses.');
        }
      }
    }
    if (!empty($section['access_show'])) {
      if (trim((string) $section['interpreter_phone']) !== '' && !PhoneNumber::isValid((string) $section['interpreter_phone'])) {
        $errors['section.interpreter_phone'] = new TranslatableMarkup('The interpreter phone must be a phone number, for example 704-555-0123, or a short number like 311.');
      }
      if (trim((string) $section['tty_number']) !== '' && !PhoneNumber::isValid((string) $section['tty_number'])) {
        $errors['section.tty_number'] = new TranslatableMarkup('The relay number must be a phone number, for example 711, or a short number like 311.');
      }
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {

  }

  /**
   * Editor notes for the Layout Builder preview.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes; visitors do not see them.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $topics = array_filter($section['topics'] ?? [], static fn (array $d): bool => !ContactRouterData::isEmptyItem('topics', $d));
    if (count($topics) === 1) {
      $notes[] = new TranslatableMarkup('Editor note: there is only 1 topic. A router helps when there are 2 or more; for one office, the Office hours card may fit better. Visitors do not see this note.');
    }
    if (!empty($section['access_show']) && trim((string) $section['interpreter_phone']) === '') {
      $notes[] = new TranslatableMarkup('Editor note: no interpreter phone number is set, so only the relay line shows. Visitors do not see this note.');
    }
    if (!empty($section['access_show']) && trim((string) $section['interpreter_phone']) !== '' && trim((string) $section['interpreter_text']) !== '' && stripos((string) $section['interpreter_text'], '[phone]') === FALSE) {
      $notes[] = new TranslatableMarkup('Editor note: the interpreter line has no [phone], so the number is shown at the end of the sentence. Put [phone] where it reads best. Visitors do not see this note.');
    }
    if (!empty($section['access_show']) && trim((string) $section['tty_number']) !== '' && trim((string) $section['relay_text']) !== '' && stripos((string) $section['relay_text'], '[phone]') === FALSE) {
      $notes[] = new TranslatableMarkup('Editor note: the relay line has no [phone], so the number is shown at the end of the sentence. Put [phone] where it reads best. Visitors do not see this note.');
    }
    $nophone = array_filter($topics, static fn (array $d): bool => trim((string) $d['phone']) === '');
    if ($nophone) {
      $notes[] = new TranslatableMarkup('Editor note: no phone for @list. Some visitors cannot use forms or email. Visitors do not see this note.', ['@list' => implode('; ', array_map(static fn (array $d): string => trim((string) $d['label']), $nophone))]);
    }
    return $notes;
  }

}
