<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel;

use Psr\Log\LoggerInterface;
use Psr\Log\LoggerTrait;

/**
 * Captures log records in memory so tests can assert on them.
 *
 * Registered with the 'logger' tag, so the logger channel factory passes it
 * every record alongside dblog/syslog. The channel name arrives in
 * $context['channel'].
 */
final class MemoryLogger implements LoggerInterface {

  use LoggerTrait;

  /**
   * Captured records, each with 'level', 'message' and 'context' keys.
   *
   * @var array<int, array{level: mixed, message: string, context: array}>
   */
  public array $records = [];

  /**
   * When TRUE, every log call throws to simulate a failing logger.
   *
   * @var bool
   */
  public bool $throw = FALSE;

  /**
   * {@inheritdoc}
   */
  public function log($level, $message, array $context = []): void {
    if ($this->throw) {
      throw new \RuntimeException('Logger failure');
    }
    $this->records[] = [
      'level' => $level,
      'message' => (string) $message,
      'context' => $context,
    ];
  }

  /**
   * Gets the captured records, optionally limited to one channel.
   *
   * @param string|null $channel
   *   A channel name, or NULL for all records.
   *
   * @return array<int, array{level: mixed, message: string, context: array}>
   *   The matching records in the order they were logged.
   */
  public function getRecords(?string $channel = NULL): array {
    if ($channel === NULL) {
      return $this->records;
    }
    return array_values(array_filter($this->records, static function (array $record) use ($channel): bool {
      return ($record['context']['channel'] ?? NULL) === $channel;
    }));
  }

}
