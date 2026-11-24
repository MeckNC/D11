<?php

declare(strict_types=1);

namespace Drupal\meck_buttons\Controller;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_buttons\Form\ButtonStylesForm;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Appearance > Meck Buttons (lock Q2, Q6, Q15).
 *
 * On www: the settings form. On every other site: the same variant matrix
 * and the colors in use, read-only (no form, nothing to submit), with where
 * they are managed and when they were last read from www.
 */
final class ButtonStylesPage implements ContainerInjectionInterface {

  use StringTranslationTrait;

  public function __construct(
    protected ButtonStyles $styles,
    protected FormBuilderInterface $formBuilder,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_buttons.styles'),
      $container->get('form_builder'),
      $container->get('date.formatter'),
    );
  }

  /**
   * The page.
   */
  public function page(): array {
    if ($this->styles->isSource()) {
      return $this->formBuilder->getForm(ButtonStylesForm::class);
    }
    // Re-reads www when the copy is older than 10 minutes.
    $current = $this->styles->current(TRUE);
    $build = [
      // The styles are re-read from www: never cache this page.
      '#cache' => ['tags' => [ButtonStyles::CACHE_TAG], 'max-age' => 0],
      '#attached' => ['library' => ['meck_buttons/admin']],
      'matrix' => [
        '#theme' => 'meck_buttons_matrix',
        '#tones' => ButtonStyles::TONES,
      ],
      'about' => [
        '#markup' => '<p>' . $this->t('These button styles are managed on @host. Changes made there reach this site within 10 minutes.', ['@host' => $this->styles->sourceHost()]) . '</p><p>' . $this->lastRead($current) . '</p>',
      ],
    ];
    $info = ButtonStylesForm::fieldInfo();
    // One list per tone: "Fill: Teal (#337687)" (text only, nothing to
    // change here).
    foreach (ButtonStyles::TONES as $tone => $name) {
      $items = [];
      foreach (ButtonStyles::FIELDS as $field) {
        $ref = (string) ($current['tones'][$tone][$field] ?? ButtonStyles::DEFAULTS[$tone][$field]);
        $color = $this->styles->color($ref);
        $items[$field] = $this->t('@field: @color', [
          '@field' => $info[$field][0],
          '@color' => $color ? $this->t('@name (@hex)', ['@name' => $color['label'], '@hex' => $color['hex']]) : $ref,
        ]);
      }
      $build['tones'][$tone] = [
        '#theme' => 'item_list',
        '#title' => $this->t('@tone buttons', ['@tone' => $name]),
        '#items' => $items,
      ];
    }
    return $build;
  }

  /**
   * The last-read line.
   */
  protected function lastRead(array $current): string {
    $status = $this->styles->status();
    $fetched = (int) ($current['fetched'] ?? 0);
    $text = $current['origin'] === 'feed' && $fetched > 0
      ? (string) $this->t('Last read from www: @when.', ['@when' => $this->dateFormatter->format($fetched, 'short')])
      : (string) $this->t('Not read from www yet. Until it is, this site uses the standard button styles.');
    if ($status['ok'] === FALSE) {
      $text .= ' ' . $this->t('The last try (@when) could not read them: @m. The last good copy is kept.', [
        '@when' => $this->dateFormatter->format((int) $status['checked'], 'short'),
        '@m' => $status['message'],
      ]);
    }
    return $text;
  }

}
