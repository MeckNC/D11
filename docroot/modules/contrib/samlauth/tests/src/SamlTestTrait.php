<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth;

use ColinODell\PsrTestLogger\TestLogger;
use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Config\Config;
use Drupal\Core\Config\FileStorage;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Common test methods for quicker development.
 *
 * Assumes the including test is extending KernelTestBase.
 */
trait SamlTestTrait {

  /**
   * Test logger.
   */
  protected TestLogger $testLogger;

  /**
   * Sets up configuration. Adds default config values to make ACS work.
   */
  protected function setUpSamlConfig(array $config = []): Config {
    // Some config is required for OneLogin\Auth not to throw exceptions.
    // 'Secret cheat code' skips it.
    if (($config[0] ?? '') == 'SKIP_VALID_ACS_SETUP') {
      unset($config[0]);
    }
    else {
      // Enable unsetting minimal config by passing NULL value.
      $config = array_filter(
        $config + [
          'sp_entity_id' => 'test-sp-entity-id',
          'idp_entity_id' => 'test-idp-entity-id',
          'idp_single_sign_on_service' => 'https://nonexistent.idp/sso-endpoint',
          'idp_single_log_out_service' => 'https://nonexistent.idp/slo-endpoint',
          'sp_x509_certificate' => 'test-cert',
          // Below are required for at least SamlServiceLibraryConfigAlterTest.
          'sp_private_key' => 'test-key',
          'idp_certs' => ['test-idp-cert'],
        ],
        fn($v) => isset($v));
    }

    $config_obj = $this->config('samlauth.authentication');
    foreach ($config as $key => $value) {
      $config_obj->set($key, $value);
    }
    $config_obj->save();

    return $config_obj;
  }

  /**
   * Sets up config with valid certs, from import file (not in a module).
   *
   * Maybe not needed, but enables quick switching from the above, to see if
   * valid certs help testing. (Update: no it doesn't, return value differs.
   * This method might still change; if needed, it likely needs to be called
   * from within setUpSamlConfig().)
   */
  protected function setUpSamlConfigValidCerts(array $extra_config = []): array {
    $import_dir = $this->container->get('module_handler')->getModule('samlauth')->getPath() . '/tests/fixtures';
    $source = new FileStorage($import_dir);
    $config = $source->read('samlauth.authentication.min');
    // Enable unsetting minimal config by passing NULL value.
    $config = array_filter($extra_config + $config, fn($v) => isset($v));
    $this->container->get('config.storage')->write('samlauth.authentication', $extra_config + $config);
    return $config;
  }

  /**
   * Sets up test logger. Must be done before executing any tested code.
   *
   * $reset must be passed explicitly, so multiple parameter-less calls don't
   * inadvertently hide logs.
   */
  protected function setupTestLogger($reset = FALSE): TestLogger {
    if (!isset($this->testLogger)) {
      $this->testLogger = new TestLogger();
      $this->container->get('logger.factory')->addLogger($this->testLogger);
    }
    elseif ($reset) {
      $this->testLogger->reset();
    }
    return $this->testLogger;
  }

  /**
   * Gets test logger.
   */
  protected function getTestLogger(): TestLogger {
    if (!isset($this->testLogger)) {
      // Don't initialize here. There's a separate setup function, specifically
      // so initialization is not forgotten at the start of the test. Otherwise,
      // checks for non-presence of a message could result in false positives.
      throw new \LogicException('setupTestLogger() must be called before executing testable code.');
    }
    return $this->testLogger;
  }

  /**
   * Dispatches a request to the HTTP kernel (simulates HTTP request).
   */
  protected function request(string $url_or_path_or_route, array $parameters = [], string $method = 'GET', array $headers = [], $content = NULL): Response {
    $url_options = [];
    // Shortcuts for sending JSON - just guessing, details may still change!
    // If content is sent: always POST/json.
    if ($content && $method === 'GET') {
      $method = 'POST';
      if (str_starts_with($content, '{')) {
        $headers['Content-Type'] = 'application/json';
      }
    }
    // Shortcut for parameter-less routes: pass route name prefixed with
    // 'route:'. If any route parameters/options (as opposed to request
    // query parameters): caller must convert it into URL/path.
    if (str_starts_with($url_or_path_or_route, 'route:')) {
      if (($headers['Content-Type'] ?? '') == 'application/json') {
        // Setting _format is always necessary, right? So now, we can pass just
        // 1 header - and for (POST) route with content, we don't even need to.
        $url_options['query']['_format'] = 'json';
      }
      $url_or_path_or_route = Url::fromRoute(substr($url_or_path_or_route, 6), [], $url_options)->toString(TRUE)->getGeneratedUrl();
    }
    $request = Request::create($url_or_path_or_route, $method, $parameters, content: $content);
    $request->headers->add($headers);

    $response = $this->container->get('http_kernel')->handle($request);

    // The container needs to have some state reset, before some next requests
    // can be processed successfully:
    //
    // Mixing different request formats (and methods, ...?) breaks, if
    // Router::$context isn't set to the 'request_context' service.
    // (RouterListener sets data in the service, before Router uses it.) E.g.
    // DefaultExceptionHtmlSubscriber calls Router::setContext(), breaking this.
    \Drupal::service('router.no_access_checks')->setContext(\Drupal::service('router.request_context'));
    //
    // Further URL:: calls in the caller would be unpredictable, because
    // outbound processing gets the default language from:
    // - the current request, which is left on the request stack;
    // - the language manager's default language, which is not reset.
    // Fix both things. (In D11 / since #2613044, I thought
    // container->get('http_kernel')->terminate() might fix at least the first
    // point, but that does not actually call DrupalKernel::terminate().
    // I don't know enough about kernel stuff yet, to see why.)
    /** @var \Symfony\Component\HttpFoundation\RequestStack $request_stack */
    $request_stack = $this->container->get('request_stack');
    while ($request_stack->getCurrentRequest() !== $request_stack->getMainRequest()) {
      $request_stack->pop();
    }
    /** @var \Drupal\Core\Language\LanguageManagerInterface $language_manager */
    $language_manager = $this->container->get('language_manager', ContainerInterface::NULL_ON_INVALID_REFERENCE);
    if ($language_manager) {
      // reset(TYPE_URL) is likely enough, but whatevs.
      $language_manager->reset();
    }

    return $response;
  }

  /**
   * Checks if a message was logged / no messages were logged.
   *
   * @param string|array $expected_message
   *   Messsage that should be logged. Interpreted as regexp if starting and
   *   ending with '/'. Can be an array of two-element arrays (message, level).
   *   Empty string (default) means no messages should be logged, ignoring
   *   those of level $expected_or_ignored_level.
   * @param int $expected_or_ignored_level
   *   Log level of expected message, if $expected_message is a nonempty string.
   *   ExceptionLoggingSubscriber / SamlContrl::handleExceptionInRenderContext()
   *   log a warning "... @message in %function" (line %line of %file) ...".
   *   If $expected_message is an empty string (default) or an array, pass -1
   *   to fail on any message being logged (instead of ignoring debug messages).
   */
  protected function checkLoggedMesssages(string|array $expected_message = '', int $expected_or_ignored_level = RfcLogLevel::DEBUG): void {
    $logger = $this->getTestLogger();
    if (!$expected_message || is_array($expected_message)) {
      $records = $logger->recordsByLevel;
      unset($records[$expected_or_ignored_level]);
      if (!$expected_message) {
        $this->assertEmpty($records, 'No messages are supposed to be logged. Found: ' . json_encode($records));
        return;
      }
      foreach ($expected_message as $message) {
        assert(is_array($message) && count($message) == 2);
      }
    }
    else {
      $expected_message = [[$expected_message, $expected_or_ignored_level]];
    }

    foreach ($expected_message as $message_data) {
      $logged_level = $message_data[1] === -1 ? RfcLogLevel::WARNING : $message_data[1];
      $this->assertTrue($logger->hasRecords($logged_level), "Expected log of level $logged_level: '{$message_data[0]}'. No logs of this level found.");
      $this->assertTrue(
        $logger->hasRecordThatPasses(
          $message_data[1] === -1 ?
            static function (array $rec) use ($message_data) {
              return isset($rec['context']['@message'])
                && $rec['context']['@message'] === $message_data[0];
            } :
            static function (array $rec) use ($message_data) {
              $logged_message = new FormattableMarkup($rec['message'], $rec['context']);
              if ($message_data[0][0] === '/') {
                return preg_match($message_data[0], (string) $logged_message);
              }
              return ((string) $logged_message === $message_data[0]);
            },
          $logged_level),
        "Expected log of level $logged_level: '$message_data[0]'. Got: " . json_encode($logger->recordsByLevel[$logged_level]),
      );
    }
    // The previous assert more or less assumes there's only one message.
    // Change this if ever needed.
    $expected_message_count = count($expected_message);
    $this->assertTrue(count($logger->recordsByLevel[$logged_level]) < $expected_message_count + 1, "There's supposed to be only $expected_message_count log message(s). Found: " . json_encode($logger->recordsByLevel[$logged_level]));
    $this->assertTrue(count($logger->records) < $expected_message_count + 1, "There are supposed to be zero unexpected logs. Expected $expected_message_count Found: " . json_encode($logger->records));
  }

}
