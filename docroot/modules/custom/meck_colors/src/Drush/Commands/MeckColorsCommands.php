<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Drush\Commands;

use Drupal\meck_colors\Exchange\ColorsExchange;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for MeckNC Colors (Drush 12 and 13).
 */
final class MeckColorsCommands extends DrushCommands {

  public function __construct(protected ColorsExchange $exchange) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self($container->get('meck_colors.exchange'));
  }

  /**
   * Writes every color group, color, shade and setting as JSON.
   */
  #[CLI\Command(name: 'meck-colors:export', aliases: ['meck-colors-export'])]
  #[CLI\Argument(name: 'path', description: 'File to write. Leave out (or use -) to print the JSON.')]
  #[CLI\Option(name: 'overwrite', description: 'Replace the file if it already exists.')]
  #[CLI\Usage(name: 'drush meck-colors:export ../meck-colors.json', description: 'Write the JSON file one folder above the docroot.')]
  #[CLI\Usage(name: 'drush meck-colors:export > meck-colors.json', description: 'Print the JSON.')]
  public function export(string $path = '', array $options = ['overwrite' => FALSE]): int {
    $json = $this->exchange->encode($this->exchange->export());
    if ($path === '' || $path === '-') {
      $this->output()->write($json);
      return self::EXIT_SUCCESS;
    }
    if (file_exists($path) && empty($options['overwrite'])) {
      $this->logger()->error(dt('@path already exists. Choose another name or add --overwrite.', ['@path' => $path]));
      return self::EXIT_FAILURE;
    }
    if (!is_dir(dirname($path))) {
      $this->logger()->error(dt('Folder @dir does not exist.', ['@dir' => dirname($path)]));
      return self::EXIT_FAILURE;
    }
    if (file_put_contents($path, $json) === FALSE) {
      $this->logger()->error(dt('Could not write @path.', ['@path' => $path]));
      return self::EXIT_FAILURE;
    }
    $counts = $this->exchange->counts();
    $this->logger()->success(dt('Wrote @path: @groups groups, @colors colors, @bytes bytes, sha256 @sha.', [
      '@path' => $path,
      '@groups' => $counts['groups'],
      '@colors' => $counts['colors'],
      '@bytes' => strlen($json),
      '@sha' => hash('sha256', $json),
    ]));
    return self::EXIT_SUCCESS;
  }

}
