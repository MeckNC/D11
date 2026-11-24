<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream;

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes live-status flips (and a one-time baseline) to watchdog and a file.
 *
 * Only Recorded↔Live changes are logged, never every poll. The first
 * successful read for a channel writes a short "baseline …" line so admins
 * can see the logger is alive.
 */
final class StatusChangeLogger {

  /**
   * State key prefix for the last known live value per channel.
   */
  public const STATE_PREFIX = 'ravnur_live_stream.last_live.';

  /**
   * State key listing channels that have a stored baseline.
   */
  public const STATE_INDEX = 'ravnur_live_stream.last_live_channels';

  /**
   * Log directory under the stream wrapper root.
   */
  public const LOG_DIR = 'ravnur_live_stream';

  /**
   * Log file name.
   */
  public const LOG_FILE = 'status-changes.log';

  /**
   * Rotate when the log reaches this many bytes (~1 MB).
   */
  public const MAX_BYTES = 1048576;

  /**
   * Source label written into each log line.
   */
  public const SOURCE_ACTIVE_EVENT = 'channel list activeEventId';

  public function __construct(
    protected StateInterface $state,
    protected FileSystemInterface $fileSystem,
    protected LoggerInterface $logger,
  ) {}

  /**
   * Records a resolved status; logs only a baseline or a flip.
   *
   * @param string $channel
   *   Ravnur channel id.
   * @param bool $live
   *   TRUE = Live, FALSE = Recorded.
   * @param string $source
   *   Short label for how the value was decided.
   */
  public function observe(string $channel, bool $live, string $source = self::SOURCE_ACTIVE_EVENT): void {
    if ($channel === '') {
      return;
    }
    $this->rememberChannel($channel);
    $key = self::STATE_PREFIX . $channel;
    $previous = $this->state->get($key);
    $label = $live ? 'Live' : 'Recorded';
    if ($previous === NULL) {
      $this->state->set($key, $live);
      $line = $this->formatLine($channel, sprintf('baseline %s', $label), $source);
      $this->write($line, 'Baseline live status for channel @channel: @status (@source)', [
        '@channel' => $channel,
        '@status' => $label,
        '@source' => $source,
      ]);
      return;
    }
    $was_live = (bool) $previous;
    if ($was_live === $live) {
      return;
    }
    $this->state->set($key, $live);
    $from = $was_live ? 'Live' : 'Recorded';
    $line = $this->formatLine($channel, sprintf('%s → %s', $from, $label), $source);
    $this->write($line, 'Live status changed for channel @channel: @from → @to (@source)', [
      '@channel' => $channel,
      '@from' => $from,
      '@to' => $label,
      '@source' => $source,
    ]);
  }

  /**
   * Absolute URI of the active log file, or empty when it cannot be prepared.
   */
  public function logUri(): string {
    $dir = $this->preferredDirectory(FALSE);
    if ($dir === '') {
      return '';
    }
    return $dir . '/' . self::LOG_FILE;
  }

  /**
   * Whether a readable log file currently exists.
   */
  public function logExists(): bool {
    $uri = $this->logUri();
    if ($uri === '') {
      return FALSE;
    }
    $path = $this->fileSystem->realpath($uri);
    return ($path && is_file($path)) || is_file($uri);
  }

  /**
   * Deletes the log and its rotated copy.
   */
  public function clearLog(): void {
    $base = $this->logUri();
    if ($base === '') {
      return;
    }
    foreach ([$base, $base . '.1'] as $uri) {
      $path = $this->fileSystem->realpath($uri);
      if (($path && is_file($path)) || is_file($uri)) {
        try {
          $this->fileSystem->unlink($uri);
        }
        catch (\Throwable) {
          @unlink($path ?: $uri);
        }
      }
    }
  }

  /**
   * Clears remembered statuses so the next read writes a new baseline.
   */
  public function resetBaselines(): void {
    foreach ((array) $this->state->get(self::STATE_INDEX, []) as $channel) {
      if (is_string($channel) && $channel !== '') {
        $this->state->delete(self::STATE_PREFIX . $channel);
      }
    }
    $this->state->delete(self::STATE_INDEX);
  }

  /**
   * Tracks channels that have a baseline so clear can reset them.
   */
  protected function rememberChannel(string $channel): void {
    $index = (array) $this->state->get(self::STATE_INDEX, []);
    if (!in_array($channel, $index, TRUE)) {
      $index[] = $channel;
      $this->state->set(self::STATE_INDEX, array_values($index));
    }
  }

  /**
   * One log line with America/New_York timestamp.
   */
  protected function formatLine(string $channel, string $change, string $source): string {
    $tz = new \DateTimeZone('America/New_York');
    $stamp = (new \DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s T');
    return sprintf('%s | channel=%s | %s | source=%s', $stamp, $channel, $change, $source);
  }

  /**
   * Watchdog notice plus append to the text log.
   *
   * @param array<string, string> $context
   *   Watchdog placeholders.
   */
  protected function write(string $line, string $watchdog, array $context): void {
    $this->logger->notice($watchdog, $context);
    $this->appendFile($line);
  }

  /**
   * Appends one line; rotates to .1 when over MAX_BYTES.
   */
  protected function appendFile(string $line): void {
    $uri = $this->ensureLogFile();
    if ($uri === '') {
      return;
    }
    $path = $this->fileSystem->realpath($uri) ?: $uri;
    if (is_file($path) && filesize($path) >= self::MAX_BYTES) {
      $rotated = $uri . '.1';
      $rotated_path = $this->fileSystem->realpath($rotated) ?: $rotated;
      if (is_file($rotated_path)) {
        try {
          $this->fileSystem->unlink($rotated);
        }
        catch (\Throwable) {
          @unlink($rotated_path);
        }
      }
      try {
        $this->fileSystem->move($uri, $rotated, FileExists::Replace);
      }
      catch (\Throwable) {
        @rename($path, $rotated_path);
      }
      $uri = $this->ensureLogFile();
      if ($uri === '') {
        return;
      }
      $path = $this->fileSystem->realpath($uri) ?: $uri;
    }
    @file_put_contents($path, $line . "\n", FILE_APPEND | LOCK_EX);
  }

  /**
   * Creates the log directory and empty file; prefers private://.
   */
  protected function ensureLogFile(): string {
    $dir = $this->preferredDirectory(TRUE);
    if ($dir === '') {
      return '';
    }
    $uri = $dir . '/' . self::LOG_FILE;
    $path = $this->fileSystem->realpath($uri);
    if (!$path || !is_file($path)) {
      @file_put_contents($uri, '');
      $path = $this->fileSystem->realpath($uri);
      if ($path && !is_file($path)) {
        @file_put_contents($path, '');
      }
    }
    return $uri;
  }

  /**
   * private://ravnur_live_stream when private files exist, else public://.
   *
   * @param bool $create
   *   Prepare the directory when TRUE.
   */
  protected function preferredDirectory(bool $create): string {
    $candidates = [];
    if (Settings::get('file_private_path')) {
      $candidates[] = 'private://' . self::LOG_DIR;
    }
    $candidates[] = 'public://' . self::LOG_DIR;
    foreach ($candidates as $dir) {
      if (!$create) {
        // Prefer an existing directory; still report private when configured.
        $path = $this->fileSystem->realpath($dir);
        if ($path && is_dir($path)) {
          return $dir;
        }
        // Fall through so logUri() still names the preferred location.
        if ($dir === $candidates[0]) {
          return $dir;
        }
        continue;
      }
      if ($this->fileSystem->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
        return $dir;
      }
    }
    return '';
  }

}
