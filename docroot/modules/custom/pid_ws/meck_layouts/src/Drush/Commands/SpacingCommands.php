<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Drush\Commands;

use Drupal\meck_layouts\Exchange\JsonExchangeBase;
use Drupal\meck_layouts\Exchange\SpacingExchange;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Reads and writes spacing exchange files locally.
 */
final class SpacingCommands extends DrushCommands {

  public function __construct(private readonly SpacingExchange $exchange) {
    parent::__construct();
  }

  public static function create(ContainerInterface $container): self {
    return new self($container->get('meck_layouts.spacing_exchange'));
  }

  #[CLI\Command(name: 'meck-layouts:export')]
  #[CLI\Argument(name: 'path', description: 'New local file to write. Omit to print JSON.')]
  public function export(string $path = '-'): int {
    $json = $this->exchange->encode($this->exchange->export());
    if ($path === '-') {
      $this->output()->write($json);
      return self::EXIT_SUCCESS;
    }
    if (!$this->isLocal($path) || !$handle = @fopen($path, 'xb')) {
      $this->logger()->error('Choose a new, writable local file.');
      return self::EXIT_FAILURE;
    }
    $bytes = fwrite($handle, $json);
    fclose($handle);
    if ($bytes !== strlen($json)) {
      unlink($path);
      $this->logger()->error('Could not write the spacing file.');
      return self::EXIT_FAILURE;
    }
    return self::EXIT_SUCCESS;
  }

  #[CLI\Command(name: 'meck-layouts:import')]
  #[CLI\Argument(name: 'path', description: 'Local spacing export file.')]
  #[CLI\Option(name: 'apply', description: 'Apply the changes. Omit to preview them.')]
  public function import(string $path, array $options = ['apply' => FALSE]): int {
    if (!$this->isLocal($path) || !is_file($path)
      || ($raw = @file_get_contents($path, FALSE, NULL, 0, JsonExchangeBase::MAX_BYTES + 1)) === FALSE) {
      $this->logger()->error('Could not read the local spacing file.');
      return self::EXIT_FAILURE;
    }
    [$data, $errors] = $this->exchange->parse($raw);
    $errors = $errors ?: $this->exchange->validate($data);
    if ($errors) {
      foreach ($errors as $error) {
        $this->logger()->error($error);
      }
      return self::EXIT_FAILURE;
    }
    $diff = $options['apply'] ? $this->exchange->apply($data) : $this->exchange->diff($data);
    $this->output()->write($this->exchange->encode($diff['spacing_changes']));
    return self::EXIT_SUCCESS;
  }

  private function isLocal(string $path): bool {
    return $path !== '' && !str_contains($path, '://') && !str_contains($path, "\0");
  }

}
