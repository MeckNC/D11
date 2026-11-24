<?php

declare(strict_types=1);

namespace Drupal\language_access_notice;

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Language access notice editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields. Every text
 * field here is plain text, so pasted Word or Outlook formatting is dropped.
 */
final class LanguageNoticeSpec {

  /**
   * Languages offered: code => [name in that language, name in English].
   */
  public const LANGUAGES = [
    'es' => [
      'Español',
      'Spanish',
    ],
    'vi' => [
      'Tiếng Việt',
      'Vietnamese',
    ],
    'zh-Hans' => [
      '简体中文',
      'Chinese (Simplified)',
    ],
    'zh-Hant' => [
      '繁體中文',
      'Chinese (Traditional)',
    ],
    'ar' => [
      'العربية',
      'Arabic',
    ],
    'fr' => [
      'Français',
      'French',
    ],
    'ko' => [
      '한국어',
      'Korean',
    ],
    'ru' => [
      'Русский',
      'Russian',
    ],
    'pt' => [
      'Português',
      'Portuguese',
    ],
    'ht' => [
      'Kreyòl ayisyen',
      'Haitian Creole',
    ],
    'hi' => [
      'हिन्दी',
      'Hindi',
    ],
    'ur' => [
      'اردو',
      'Urdu',
    ],
    'fa' => [
      'فارسی',
      'Persian (Farsi)',
    ],
    'he' => [
      'עברית',
      'Hebrew',
    ],
    'am' => [
      'አማርኛ',
      'Amharic',
    ],
    'ne' => [
      'नेपाली',
      'Nepali',
    ],
    'my' => [
      'မြန်မာဘာသာ',
      'Burmese',
    ],
    'sw' => [
      'Kiswahili',
      'Swahili',
    ],
    'so' => [
      'Soomaali',
      'Somali',
    ],
    'uk' => [
      'Українська',
      'Ukrainian',
    ],
    'ja' => [
      '日本語',
      'Japanese',
    ],
    'de' => [
      'Deutsch',
      'German',
    ],
    'tl' => [
      'Tagalog',
      'Tagalog',
    ],
    'lo' => [
      'ພາສາລາວ',
      'Lao',
    ],
    'km' => [
      'ខ្មែរ',
      'Khmer',
    ],
    'ps' => [
      'پښتو',
      'Pashto',
    ],
    'gu' => [
      'ગુજરાતી',
      'Gujarati',
    ],
    'bn' => [
      'বাংলা',
      'Bengali',
    ],
    'rw' => [
      'Kinyarwanda',
      'Kinyarwanda',
    ],
    'ti' => [
      'ትግርኛ',
      'Tigrinya',
    ],
  ];

  /**
   * Primary language subtags written right to left.
   */
  public const RTL = ['ar', 'fa', 'he', 'ur', 'ps', 'yi', 'dv', 'ckb', 'sd', 'ug'];

  /**
   * Sample notices for a new block (sample text: needs translator review).
   */
  public const SAMPLES = [
    [
      'code' => 'es',
      'other_code' => '',
      'native' => 'Español',
      'english' => 'Spanish',
      'text' => '¿Necesita ayuda en su idioma? Ofrecemos intérpretes gratis. Llame al [phone].',
      'link_url' => '',
      'link_text' => '',
    ],
    [
      'code' => 'vi',
      'other_code' => '',
      'native' => 'Tiếng Việt',
      'english' => 'Vietnamese',
      'text' => 'Bạn cần trợ giúp bằng ngôn ngữ của mình? Chúng tôi có thông dịch viên miễn phí. Hãy gọi [phone].',
      'link_url' => '',
      'link_text' => '',
    ],
    [
      'code' => 'zh-Hans',
      'other_code' => '',
      'native' => '简体中文',
      'english' => 'Chinese (Simplified)',
      'text' => '需要语言帮助吗？我们提供免费口译服务。请致电 [phone]。',
      'link_url' => '',
      'link_text' => '',
    ],
    [
      'code' => 'ar',
      'other_code' => '',
      'native' => 'العربية',
      'english' => 'Arabic',
      'text' => 'هل تحتاج إلى مساعدة بلغتك؟ نوفر مترجمين فوريين مجانًا. اتصل على [phone].',
      'link_url' => '',
      'link_text' => '',
    ],
    [
      'code' => 'fr',
      'other_code' => '',
      'native' => 'Français',
      'english' => 'French',
      'text' => 'Besoin d’aide dans votre langue ? Nous offrons des interprètes gratuits. Appelez le [phone].',
      'link_url' => '',
      'link_text' => '',
    ],
    [
      'code' => 'ko',
      'other_code' => '',
      'native' => '한국어',
      'english' => 'Korean',
      'text' => '모국어로 도움이 필요하십니까? 무료 통역 서비스를 제공합니다. [phone]로 전화하십시오.',
      'link_url' => '',
      'link_text' => '',
    ],
    [
      'code' => 'ru',
      'other_code' => '',
      'native' => 'Русский',
      'english' => 'Russian',
      'text' => 'Нужна помощь на вашем языке? Мы бесплатно предоставляем переводчика. Звоните: [phone].',
      'link_url' => '',
      'link_text' => '',
    ],
    [
      'code' => 'pt',
      'other_code' => '',
      'native' => 'Português',
      'english' => 'Portuguese',
      'text' => 'Precisa de ajuda no seu idioma? Oferecemos intérpretes gratuitos. Ligue para [phone].',
      'link_url' => '',
      'link_text' => '',
    ],
  ];

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'One entry per language. Each notice should say, in that language, that free interpreters are available and how to reach them.',
      'groups' => [
        'intro' => [
          'title' => 'Title, intro and phone',
          'open' => TRUE,
          'weight' => -50,
        ],
        'display' => [
          'title' => 'Layout and color',
          'open' => TRUE,
          'weight' => -45,
        ],
        'buttons' => [
          'title' => 'Buttons (optional)',
          'open' => FALSE,
          'weight' => 40,
        ],
      ],
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 600,
          'default' => 'Free interpreters are available for any county service, in person or by phone. Tell us the language you speak.',
          'description' => 'Plain text, in English. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'phone' => [
          'type' => 'tel',
          'title' => 'Interpreter phone number',
          'maxlength' => 25,
          'size' => 20,
          'description' => 'The county interpreter line, for example 704-555-0100. It replaces [phone] in each notice and is shown as a "call" link.',
          'group' => 'intro',
        ],
        'phone_label' => [
          'type' => 'text',
          'title' => 'Phone label',
          'maxlength' => 60,
          'size' => 30,
          'default' => 'Free interpreter line',
          'group' => 'intro',
        ],
        'sample' => [
          'type' => 'checkbox',
          'title' => 'Show the "Sample text" note',
          'default' => TRUE,
          'description' => 'Uncheck after a qualified translator has reviewed every notice. While checked, visitors see a note that the translations are sample text.',
          'group' => 'intro',
        ],
        'layout' => [
          'type' => 'select',
          'title' => 'Layout',
          'options' => [
            'full' => 'Full block (phone band and a card per language)',
            'banner' => 'Compact banner (one strip with the language names)',
          ],
          'default' => 'full',
          'group' => 'display',
        ],
        // 1.0.6: the three plain colors come from the MeckNC Colors palette
        // and are saved as theme names (the 1.0.5 short names are mapped by
        // language_access_notice_post_update_palette_colors() and on read).
        // The two edge styles are styles, not single colors: the picker
        // shows them in its own "Styles" group (1.1.0).
        'color' => ComponentColors::specField('accent', [
          'title' => 'Accent color',
          'default' => 'primary-color-purple',
          'color_aliases' => TRUE,
          'color_extra' => LanguageNoticeRenderer::STYLES,
          // 1.1.0: the two edge styles show in the color picker's "Styles"
          // group (white or faded purple with a gold or purple edge).
          'color_extra_swatches' => [
            'light-gold' => ['hex' => '#ffffff', 'edge' => '#c1962e'],
            'faded-purple' => ['hex' => '#f5f5fa', 'edge' => '#211746'],
          ],
          'description' => 'Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ], FALSE, LanguageNoticeRenderer::ACCENTS),
        'button1_text' => [
          'type' => 'text',
          'title' => 'Primary button link text (optional)',
          'maxlength' => 60,
          'size' => 30,
          'description' => 'For example: Request an interpreter',
          'group' => 'buttons',
        ],
        'button1_url' => [
          'type' => 'url',
          'title' => 'Primary button link (optional)',
          'maxlength' => 2048,
          'group' => 'buttons',
        ],
        'button1_color' => DisplayOptions::buttonColorField([
          'title' => 'Primary button color',
          'description' => NULL,
          'group' => 'buttons',
        ]),
        'button2_text' => [
          'type' => 'text',
          'title' => 'Secondary button link text (optional)',
          'maxlength' => 60,
          'size' => 30,
          'description' => 'For example: Language access services',
          'group' => 'buttons',
        ],
        'button2_url' => [
          'type' => 'url',
          'title' => 'Secondary button link (optional)',
          'maxlength' => 2048,
          'group' => 'buttons',
        ],
        'button2_color' => DisplayOptions::buttonColorField([
          'title' => 'Secondary button color',
          'description' => NULL,
          'group' => 'buttons',
        ]),
      ],
      'lists' => [
        'languages' => [
          'label' => 'Language',
          'plural' => 'Languages',
          'min' => 1,
          'max' => 24,
          'min_used' => 1,
          'fields' => [
            'code' => [
              'type' => 'select',
              'title' => 'Language',
              'options' => [
                'es' => 'Spanish (es)',
                'vi' => 'Vietnamese (vi)',
                'zh-Hans' => 'Chinese (Simplified) (zh-Hans)',
                'zh-Hant' => 'Chinese (Traditional) (zh-Hant)',
                'ar' => 'Arabic (ar)',
                'fr' => 'French (fr)',
                'ko' => 'Korean (ko)',
                'ru' => 'Russian (ru)',
                'pt' => 'Portuguese (pt)',
                'ht' => 'Haitian Creole (ht)',
                'hi' => 'Hindi (hi)',
                'ur' => 'Urdu (ur)',
                'fa' => 'Persian (Farsi) (fa)',
                'he' => 'Hebrew (he)',
                'am' => 'Amharic (am)',
                'ne' => 'Nepali (ne)',
                'my' => 'Burmese (my)',
                'sw' => 'Swahili (sw)',
                'so' => 'Somali (so)',
                'uk' => 'Ukrainian (uk)',
                'ja' => 'Japanese (ja)',
                'de' => 'German (de)',
                'tl' => 'Tagalog (tl)',
                'lo' => 'Lao (lo)',
                'km' => 'Khmer (km)',
                'ps' => 'Pashto (ps)',
                'gu' => 'Gujarati (gu)',
                'bn' => 'Bengali (bn)',
                'rw' => 'Kinyarwanda (rw)',
                'ti' => 'Tigrinya (ti)',
                'other' => 'Other (enter the code below)',
              ],
              'default' => 'es',
              'description' => 'Sets the lang attribute so screen readers use the right voice. Arabic, Persian, Urdu, Hebrew and Pashto are shown right to left.',
            ],
            'other_code' => [
              'type' => 'text',
              'title' => 'Other language code (ask the Language Access office)',
              'maxlength' => 35,
              'size' => 15,
              'description' => 'Only for "Other". For example "mh" for Marshallese.',
            ],
            'native' => [
              'type' => 'text',
              'title' => 'Language name in that language (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'For example: Español. Leave empty to use the usual name for the language chosen.',
            ],
            'english' => [
              'type' => 'text',
              'title' => 'Language name in English (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'Leave empty to use the English name of the language chosen.',
            ],
            'text' => [
              'type' => 'textarea',
              'title' => 'Notice in that language',
              'rows' => 3,
              'maxlength' => 1000,
              'description' => 'Plain text. Put [phone] where the interpreter number goes. Have a qualified translator write or check it.',
            ],
            'link_url' => [
              'type' => 'url',
              'title' => 'Link to a page in that language (optional)',
              'maxlength' => 2048,
            ],
            'link_text' => [
              'type' => 'text',
              'title' => 'Link text, in that language (optional)',
              'maxlength' => 80,
              'size' => 30,
              'description' => 'Needed for the full block when there is a link. The banner links the language name.',
            ],
          ],
          'summary' => [
            'code',
            'native',
          ],
          'weight' => 0,
        ],
      ],
    ];
  }

  /**
   * The lang code for a language item ('' when "Other" has no valid code).
   */
  public static function langCode(array $item): string {
    $code = (string) ($item['code'] ?? '');
    if ($code === 'other') {
      $code = trim((string) ($item['other_code'] ?? ''));
      return static::validCode($code) ? $code : '';
    }
    return isset(static::LANGUAGES[$code]) ? $code : '';
  }

  /**
   * TRUE for a BCP 47 style code: a 2 or 3 letter language and subtags.
   */
  public static function validCode(string $code): bool {
    return (bool) preg_match('/^[a-zA-Z]{2,3}(-[a-zA-Z0-9]{2,8})*$/', $code);
  }

  /**
   * Text direction for a lang code.
   */
  public static function dir(string $code): string {
    $primary = strtolower(explode('-', $code)[0]);
    // Some scripts change the direction, for example Uyghur in Latin.
    if (preg_match('/-(Latn|Cyrl)(-|$)/i', $code)) {
      return 'ltr';
    }
    return in_array($primary, static::RTL, TRUE) || preg_match('/-(Arab|Hebr|Thaa|Syrc)(-|$)/i', $code) ? 'rtl' : 'ltr';
  }

  /**
   * Extra validation.
   */
  public static function validate(array $section): array {
    $errors = [];
    foreach ($section['languages'] ?? [] as $i => $item) {
      if (LanguageNoticeData::isEmptyItem('languages', $item)) {
        continue;
      }
      $n = $i + 1;
      if ($item['code'] === 'other' && !static::validCode($item['other_code'])) {
        $errors["lists.languages.$i.other_code"] = new TranslatableMarkup('Language @n: enter a language code such as "mh" or "sr-Latn".', ['@n' => $n]);
      }
      if ($item['text'] === '' && $section['layout'] === 'full') {
        $errors["lists.languages.$i.text"] = new TranslatableMarkup('Language @n: Notice in that language is required.', ['@n' => $n]);
      }
      if ($item['code'] === 'other' && $item['native'] === '') {
        $errors["lists.languages.$i.native"] = new TranslatableMarkup('Language @n: give the language name in that language.', ['@n' => $n]);
      }
      if ($item['link_url'] !== '' && $item['link_text'] === '' && $section['layout'] === 'full') {
        $errors["lists.languages.$i.link_text"] = new TranslatableMarkup('Language @n: Link text: add the link text in that language, or clear the link.', ['@n' => $n]);
      }
    }
    foreach (['button1', 'button2'] as $b) {
      if ($section[$b . '_url'] !== '' && $section[$b . '_text'] === '') {
        $errors["section.{$b}_text"] = new TranslatableMarkup('Button link text: add the link text, or clear the link.');
      }
      if ($section[$b . '_text'] !== '' && $section[$b . '_url'] === '') {
        $errors["section.{$b}_url"] = new TranslatableMarkup('Button link: add the link, or clear the link text.');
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
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    if (!empty($section['sample'])) {
      $notes[] = new TranslatableMarkup('Editor note: "Show the Sample text note" is checked, so visitors see that the translations are sample text. Have a qualified translator review every notice, then uncheck it. Visitors do not see this editor note.');
    }
    if ($section['phone'] === '') {
      $notes[] = new TranslatableMarkup('Editor note: there is no interpreter phone number yet, so the notices show XXX-XXX-XXXX. Visitors do not see this note.');
    }
    $seen = [];
    foreach ($section['languages'] ?? [] as $item) {
      $code = static::langCode($item);
      if ($code !== '' && isset($seen[$code])) {
        $notes[] = new TranslatableMarkup('Editor note: @code is listed more than once. Visitors do not see this note.', ['@code' => $code]);
      }
      $seen[$code] = TRUE;
      if ($section['phone'] !== '' && $item['text'] !== '' && stripos($item['text'], '[phone]') === FALSE && $section['layout'] === 'full') {
        $notes[] = new TranslatableMarkup('Editor note: the @code notice has no [phone], so the number is shown on its own line under that card\'s text. Put [phone] in the sentence where it reads best. Visitors do not see this note.', ['@code' => $code ?: $item['code']]);
      }
    }
    return $notes;
  }

}
