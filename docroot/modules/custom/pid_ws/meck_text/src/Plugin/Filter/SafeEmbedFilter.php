<?php

declare(strict_types=1);

namespace Drupal\meck_text\Plugin\Filter;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Drupal\meck_text\SafeEmbed;

/**
 * Keeps only HTTPS iframes from the allowed sites, and removes script.
 *
 * The allowed sites are meck_text.settings:embed_hosts.
 */
#[Filter(
  id: 'meck_text_safe_embed',
  title: new TranslatableMarkup('Safe embeds: HTTPS iframes from allowed sites only, no script'),
  description: new TranslatableMarkup('Removes iframes that are not HTTPS or not from an allowed site, gives kept iframes a title, lazy loading and a sandbox, and removes script, event attributes and javascript: links.'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  weight: 20,
)]
final class SafeEmbedFilter extends FilterBase {

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode) {
    $hosts = (array) (\Drupal::config('meck_text.settings')->get('embed_hosts') ?? []);
    $result = new FilterProcessResult(SafeEmbed::clean((string) $text, $hosts));
    $result->addCacheTags(['config:meck_text.settings']);
    return $result;
  }

  /**
   * {@inheritdoc}
   */
  public function tips($long = FALSE) {
    $hosts = (array) (\Drupal::config('meck_text.settings')->get('embed_hosts') ?? []);
    return $this->t('Embeds (iframes) must be https:// and from: @hosts. Give each one a title that says what it is.', ['@hosts' => implode(', ', $hosts ?: SafeEmbed::DEFAULT_HOSTS)]);
  }

}
