<?php

namespace Drupal\meck_remote_person\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use GuzzleHttp\Exception\RequestException;
use Drupal\Core\Http\ClientFactory;
use Drupal\Core\Logger\LoggerChannelTrait;

/**
 * Provides a 'PersonsViews' Block.
 *
 * @Block(
 *  id = "persons_views_block",
 *  admin_label = @Translation("Remote Person"),
 * )
 */
class PersonsViewsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use LoggerChannelTrait;

  /**
   * The Guzzle client.
   *
   * @var \Drupal\Core\Http\ClientFactory
   */
  protected ClientFactory $client;

  /**
   * The logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelTrait
   */

  protected $logger;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new self($configuration, $plugin_id, $plugin_definition);
    $instance->client = $container->get('http_client_factory');
    $instance->logger = $container->get('logger.factory')->get('meck_remote_person');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $sites = $this->sites();
    $values = json_decode($this->configuration['filters']['value'] ?? '{}');

    $form['filters'] = [
      '#type' => 'rjsf_editor',
      '#server_validation' => TRUE,
      '#client_validation' => TRUE,
      '#schema' => [
        'type' => 'object',
        'required' => [
          'site_id',
          'person',
        ],
        'properties' => [
          'site_id' => [
            'type' => 'number',
            'title' => 'Site',
            'description' => 'Select the site to get the person from',
            'enum' => array_keys($sites),
            'enumNames' => array_values($sites),
            'default' => $values->site_id ?? [],
          ],
          'person' => [
            'title' => 'Remote person node id',
            'type' => 'integer',
            'default' => $values->person ?? [],
          ],
        ],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['filters'] = $form_state->getValue('filters');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $sites = $this->sites();
    $build = [];
    $img_uri = '';
    $values = json_decode($this->configuration['filters']['value'] ?? '{}');
    $host = 'https://' . $sites[$values->site_id];

    $client = $this->client->fromOptions([
      'verify' => FALSE,
    ]);

    $uri = $host . '/jsonapi/node/person?filter[drupal_internal__nid]=' . $values->person;
    $result = $this->apiResult($uri, $client);

    if ($result->data) {
      if ($result->data[0]->relationships->field_image->data->id) {
        $image_id = $result->data[0]->relationships->field_image->data->meta->drupal_internal__target_id;
        $meta_id = $result->data[0]->relationships->field_image->data->id;
        $image_uri = $host . '/jsonapi/media/acquia_dam_image/' . $meta_id . '/field_acquiadam_asset_image?resourceVersion=id:' . $image_id;
        $img_metadata = $this->apiResult($image_uri, $client);
        $img_uri = array_column($img_metadata->data->attributes->image_style_uri, '400x400')[0];
      }

      $build = [
        '#theme' => 'remote_person_block',
        '#data' => [
          'title' => $result->data[0]->attributes->title ?? '',
          'job_title' => $result->data[0]->attributes->field_job_title ?? '',
          'url' => $result->data[0]->attributes->absolute_url ?? '',
          'img' => $img_uri,
          'alt' => $result->data[0]->attributes->title ?? '',
        ],
      ];
    }
    else {
      $this->logger->warning("Remote Person: We weren't able to retrieve the person data for " . $values->person);
    }

    return $build;
  }

  /**
   * Return avaialable sites.
   */
  public function sites() {
    $sites = [];
    if (function_exists('gardens_site_data_load_file')) {
      $sitesData = gardens_site_data_load_file();

      foreach ($sitesData['sites'] as $site => $data) {
        $sites[$data['conf']['acsf_site_id']] = $site;
      }
    }
    return $sites;
  }

  /**
   * Return API Result.
   */
  public function apiResult($uri, $client) {
    try {
      $response = $client->get($uri, [
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
        'auth' => [
          'devsite',
          'devsite',
        ],
      ]);

      $data = json_decode((string) $response->getBody());

      if (empty($data)) {
        $result = '';
      }

      $result = $data;
    }
    catch (RequestException $e) {
      $result = '';
      $this->logger->warning('Remote Person: Failed with following message: @message', ['@message' => $e->getMessage()]);
    }
    return $result;
  }

}
