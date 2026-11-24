<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The note under the editor spacing settings (where the scale comes from).
 */
final class SpacingNote {

  public function __construct(
    private readonly SpacingFeed $feed,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * "The spacing scale is set on www under Appearance > Meck Layouts. ..."
   */
  public function text(): TranslatableMarkup {
    if ($this->feed->isSource()) {
      return new TranslatableMarkup('The spacing scale is set on this site under Appearance > Meck Layouts.');
    }
    $last = $this->feed->lastRead();
    if ($last === NULL) {
      return new TranslatableMarkup('The spacing scale is set on www under Appearance > Meck Layouts. This site has not read it from www yet.');
    }
    $timezone = (string) ($this->configFactory->get('system.date')->get('timezone.default') ?: date_default_timezone_get());
    return new TranslatableMarkup('The spacing scale is set on www under Appearance > Meck Layouts. Last read from www: @date', [
      // AP dates can end in "a.m."; end the sentence with one period.
      '@date' => rtrim(ApText::date($last, $timezone), '.') . '.',
    ]);
  }

  /**
   * A render array for forms.
   */
  public function build(): array {
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-lb-wwwnote']],
      '#weight' => 80,
      'text' => ['#markup' => $this->text()],
      '#cache' => ['max-age' => 0],
    ];
  }

}
