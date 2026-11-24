<?php

namespace Drupal\searchstax\Plugin\search_api_attachments;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Queue\DelayedRequeueException;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\search_api_attachments\Plugin\search_api\processor\FilesExtractor;
use Drupal\search_api_attachments\TextExtractorPluginBase;
use Drupal\searchstax\Exception\SearchStaxException;
use GuzzleHttp\ClientInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a text extractor that uses the SearchStax Document Extractor API.
 *
 * @see \Drupal\searchstax\Hook\AttachmentsExtractorSchema
 *
 * @SearchApiAttachmentsTextExtractor(
 *   id = "searchstax",
 *   label = @Translation("SearchStax Document Extractor"),
 *   description = @Translation("Uses the SearchStax Document Extractor API."),
 * )
 */
class SearchStaxExtractor extends TextExtractorPluginBase {

  /**
   * The file extensions currently supported by the Document Extractor.
   */
  public const SUPPORTED_EXTENSIONS = [
    '.csv',
    '.doc',
    '.docx',
    '.json',
    '.pdf',
    '.ppt',
    '.pptx',
    '.tsv',
    '.txt',
    '.xls',
    '.xlsx',
  ];

  /**
   * The name used for flood control events in this plugin.
   */
  public const FLOOD_CONTROL_EVENT_NAME = 'searchstax_document_extractor';

  /**
   * The HTTP client.
   */
  protected ClientInterface $httpClient;

  /**
   * The flood control service.
   */
  protected FloodInterface $flood;

  /**
   * {@inheritdoc}
   */
  public static function create(
    ContainerInterface $container,
    array $configuration,
    $plugin_id,
    $plugin_definition
  ): self {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->httpClient = $container->get('http_client');
    $instance->flood = $container->get('flood');
    $instance->configuration += $instance->defaultConfiguration();
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return parent::defaultConfiguration() + [
      'endpoint' => '',
      'token' => '',
      'timeout' => 30,
      'rate_limit' => 60,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form['endpoint'] = [
      '#type' => 'textfield',
      '#title' => t('Endpoint URL'),
      '#description' => t('The URL of the Document Extractor endpoint to use.'),
      '#default_value' => $this->configuration['endpoint'],
      '#required' => TRUE,
    ];

    $form['token'] = [
      '#type' => 'textfield',
      '#title' => t('Authentication token'),
      '#description' => t('The authentication token for the endpoint.'),
      '#default_value' => $this->configuration['token'],
      '#required' => TRUE,
    ];

    $form['timeout'] = [
      '#type' => 'number',
      '#min' => 1,
      '#max' => 180,
      '#title' => $this->t('Request timeout'),
      '#description' => $this->t('The timeout in seconds for requests sent to the extraction endpoint.'),
      '#default_value' => $this->configuration['timeout'],
      '#required' => TRUE,
    ];

    $form['rate_limit'] = [
      '#type' => 'number',
      '#min' => 1,
      '#max' => 60,
      '#title' => $this->t('Maximum requests per minute'),
      '#description' => $this->t('The maximum number of requests that will be sent to the extraction endpoint within one minute.'),
      '#default_value' => $this->configuration['rate_limit'],
      '#required' => TRUE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    $this->configuration['endpoint'] = $form_state->getValue(['text_extractor_config', 'endpoint']);
    $this->configuration['token'] = $form_state->getValue(['text_extractor_config', 'token']);
    $this->configuration['timeout'] = $form_state->getValue(['text_extractor_config', 'timeout']);
    $this->configuration['rate_limit'] = $form_state->getValue(['text_extractor_config', 'rate_limit']);
    parent::submitConfigurationForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function extract(File $file): string {
    // Bail early in case the given file extension is not supported.
    preg_match('#\.[^./]+$#', $file->getFileUri(), $matches);
    if (!in_array($matches[0] ?? NULL, self::SUPPORTED_EXTENSIONS, TRUE)) {
      return '';
    }

    // During initial configuration of the Search API Attachments settings the
    // config values might still be empty.
    $endpoint = $this->configuration['endpoint'] ?? NULL;
    if (!$endpoint) {
      throw new \Exception('No endpoint URL set for SearchStax Document Extractor.');
    }

    if (!$this->checkRateLimit($endpoint)) {
      return '';
    }

    $response = $this->httpClient->request('POST', $endpoint, [
      'timeout' => $this->configuration['timeout'],
      'multipart' => [
        [
          'name' => 'file',
          'contents' => fopen($file->getFileUri(), 'r'),
        ],
      ],
      'headers' => [
        'Authorization' => "Token {$this->configuration['token']}",
      ],
      // Disable Guzzle's automatic HTTP exceptions so we can create a custom
      // message in case of an error response.
      'http_errors' => FALSE,
    ]);

    $body = (string) $response->getBody();
    $data = json_decode($body, TRUE);
    if ($response->getStatusCode() === 200 && isset($data['text'])) {
      return $data['text'];
    }
    $message = "SearchStax Document Extractor failed with status code {$response->getStatusCode()}";
    if (!empty($data['message'])) {
      $message .= ": {$data['message']}";
    }
    if (!empty($data['code'])) {
      $message .= " [{$data['code']}]";
    }
    throw new \Exception($message);
  }

  /**
   * Checks the rate limit for the given endpoint.
   *
   * @param string $endpoint
   *   The endpoint.
   *
   * @return bool
   *   TRUE if the extraction can proceed, FALSE if the rate limit was reached
   *   but the file was added to the file extraction queue.
   *
   * @throws \Exception
   *   Thrown in case the rate limit was reached but the file could not be
   *   added to the file extraction queue.
   */
  public function checkRateLimit(string $endpoint): bool {
    $name = static::FLOOD_CONTROL_EVENT_NAME;
    $limit = $this->configuration['rate_limit'];
    $window = 60;
    if ($this->flood->isAllowed($name, $limit, $window, $endpoint)) {
      $this->flood->register($name, $window, $endpoint);
      return TRUE;
    }
    $message = 'SearchStax Document Extractor rate limit reached.';

    // Check whether we were called from within the FilesExtractor processor. In
    // that case, attempt to add the file to the file extraction queue directly,
    // without throwing an exception, to avoid a confusing error log message.
    // Otherwise (if called from within the queue or the form submission
    // handler), throwing an exception is fine.
    // phpcs:ignore PHPCompatibility.FunctionUse.ArgumentFunctionsReportCurrentValue
    $trace = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 3);
    $calling_object = $trace[2]['object'] ?? NULL;
    $arg_1 = $trace[2]['args'][0] ?? NULL;
    $arg_2 = $trace[2]['args'][1] ?? NULL;
    if (
      $calling_object instanceof FilesExtractor
      && $arg_1 instanceof EntityInterface
      && $arg_2 instanceof FileInterface
      && method_exists($calling_object, 'queueItem')
    ) {
      /* @see \Drupal\search_api_attachments\Plugin\search_api\processor\FilesExtractor::queueItem() */
      // Since the method is not that trivial, probably still the cleaner option
      // to use reflection and call it directly instead of duplicating the code
      // here.
      try {
        $method = new \ReflectionMethod($calling_object, 'queueItem');
        if (version_compare(PHP_VERSION, '8.1', '<')) {
          $method->setAccessible(TRUE);
        }
        // If FilesExtractor::queueItem() returns TRUE then the file has been
        // queued successfully and we can return FALSE to indicate this.
        // Otherwise, fall through to throwing an exception.
        if ($method->invoke($calling_object, $arg_1, $arg_2)) {
          return FALSE;
        }
      }
      // Since FilesExtractor::queueItem() is private we cannot rely on its
      // method signature being stable. To avoid potential fatal errors with
      // future releases of the module, we want to also catch TypeErrors here.
      catch (\ReflectionException | \TypeError $ignored) {
      }
      $message = 'SearchStax Document Extractor rate limit reached and file extraction could not be queued.';
    }

    // @todo Remove check once we depend on Drupal 9.1+.
    if (class_exists(DelayedRequeueException::class)) {
      throw new DelayedRequeueException($window, $message);
    }
    throw new SearchStaxException($message);
  }

}
