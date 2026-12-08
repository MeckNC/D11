<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Component\Utility\Html;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Email addresses and phone numbers in plain text, as links (1.6.6).
 *
 * Mike, Dec. 7, 2026: emails and phones in Staff directory and Commissioner
 * cards text showed as plain text. A valid email becomes a mailto: link and
 * a valid US phone number a tel: link (digits only in the href; the text is
 * unchanged). Each link adds visually hidden context ("email for NAME") so
 * a screen reader's links list says what it is. Everything else stays plain
 * text, escaped.
 */
final class ContactLinks {

  /**
   * An email address inside text.
   */
  public const EMAIL = '/(?<![\w.+-])([A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,})(?![\w-])/';

  /**
   * A US phone number inside text: (704) 336-1234, 704-336-1234,
   * 704.336.1234, +1 704 336 1234, with an optional extension.
   */
  public const PHONE = '/(?<![\w+])((?:\+?1[\s.-]?)?\(?([2-9]\d{2})\)?[\s.-]?(\d{3})[\s.-](\d{4}))(?:\s*(?:ext\.?|x|extension)\s*(\d{1,6}))?(?!\d)/i';

  /**
   * The text with its emails and phone numbers linked, as safe markup.
   *
   * @param string $text
   *   Plain text.
   * @param string $context
   *   Who or what the contact belongs to (a person's name), for the hidden
   *   link context; '' for none.
   */
  public static function markup(string $text, string $context = ''): Markup {
    $pattern = '/' . trim(self::EMAIL, '/') . '|' . trim(self::PHONE, '/i') . '/i';
    $out = '';
    $last = 0;
    if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
      foreach ($matches as $m) {
        [$whole, $offset] = $m[0];
        $out .= Html::escape(substr($text, $last, $offset - $last));
        $email = $m[1][0] ?? '';
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
          $out .= static::emailLink($email, $context);
        }
        elseif (($m[3][0] ?? '') !== '') {
          $digits = $m[3][0] . $m[4][0] . $m[5][0];
          $ext = $m[6][0] ?? '';
          $out .= static::phoneLink($whole, $digits, $ext, $context);
        }
        else {
          $out .= Html::escape($whole);
        }
        $last = $offset + strlen($whole);
      }
    }
    $out .= Html::escape(substr($text, $last));
    return Markup::create($out);
  }

  /**
   * A mailto: link with hidden context.
   */
  public static function emailLink(string $email, string $context = '', string $text = ''): string {
    $label = $context !== '' ? new TranslatableMarkup('email for @name', ['@name' => $context]) : new TranslatableMarkup('email');
    return '<a class="meck-contact-link" href="mailto:' . Html::escape($email) . '">' . Html::escape($text !== '' ? $text : $email) . '<span class="visually-hidden">, ' . Html::escape((string) $label) . '</span></a>';
  }

  /**
   * A tel: link (digits only in the href) with hidden context.
   */
  public static function phoneLink(string $shown, string $digits, string $ext = '', string $context = ''): string {
    $href = 'tel:' . $digits . ($ext !== '' ? ',' . $ext : '');
    $label = $context !== '' ? new TranslatableMarkup('phone for @name', ['@name' => $context]) : new TranslatableMarkup('phone');
    return '<a class="meck-contact-link" href="' . Html::escape($href) . '">' . Html::escape($shown) . '<span class="visually-hidden">, ' . Html::escape((string) $label) . '</span></a>';
  }

  /**
   * Digits for a tel: link from a whole phone value, or NULL when it is not
   * a valid US phone number.
   */
  public static function tel(string $phone): ?string {
    if (!preg_match('/^\s*' . trim(self::PHONE, '/i') . '\s*$/i', $phone, $m)) {
      return NULL;
    }
    return $m[2] . $m[3] . $m[4] . (($m[5] ?? '') !== '' ? ',' . $m[5] : '');
  }

}
