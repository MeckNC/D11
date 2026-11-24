<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\PathProcessor;

use Drupal\Core\PathProcessor\InboundPathProcessorInterface;
use Drupal\meck_budget_book\Builder;
use Symfony\Component\HttpFoundation\Request;

/**
 * Preserves the module's path namespace through inbound alias processing.
 */
final class BudgetPathProcessor implements InboundPathProcessorInterface {

  private const ORIGINAL_PATH = '_meck_budget_book_original_path';

  public function __construct(private readonly bool $restore) {}

  /**
   * {@inheritdoc}
   */
  public function processInbound($path, Request $request): string {
    if (!$this->restore) {
      if ($path === Builder::BOOK_PATH || str_starts_with($path, Builder::BOOK_PATH . '/')) {
        $request->attributes->set(self::ORIGINAL_PATH, $path);
      }
      else {
        $request->attributes->remove(self::ORIGINAL_PATH);
      }
      return $path;
    }

    // Consume the stored path so a later pass cannot reuse it.
    $original = $request->attributes->get(self::ORIGINAL_PATH);
    $request->attributes->remove(self::ORIGINAL_PATH);
    return $original ?? $path;
  }

}
