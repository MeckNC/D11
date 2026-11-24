<?php

namespace Drupal\meck_services_listing\Plugin\Rjsf\RenderPreprocess;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelTrait;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Url;
use Drupal\rjsf\Plugin\RenderPreprocessPluginBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Turn an array of UUIDs into a string.
 *
 * @RjsfRenderPreprocess(
 *  id = "meck_listintgs_view_arguments",
 *  label = @Translation("Meck listing view arguments"),
 * )
 */
class ViewArguments extends RenderPreprocessPluginBase {

  /**
   * Implode values.
   */
  public function preprocess($value, array $vars = [], array $schema = [], array $uiSchema = []) {
    $processed = 'all';

    if ($value) {
      $uuids = [];
      foreach ($value as $entity) {
        $uuids[] = $entity['uuid'];
      }

      $processed = implode('+', $uuids);
    }

    return $processed;
  }

}
