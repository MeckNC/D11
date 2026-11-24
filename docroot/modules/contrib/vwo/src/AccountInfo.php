<?php

namespace Drupal\vwo;

use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;

/**
 * Fetches VWO account info and stores Wingify account flags.
 */
class AccountInfo {

  /**
   * Constructs an AccountInfo object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \GuzzleHttp\ClientInterface $httpClient
   *   The HTTP client.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ClientInterface $httpClient,
  ) {}

  /**
   * Whether the configured account is a Wingify account.
   *
   * @return bool
   *   TRUE when is_wingify_account is set in config.
   */
  public function isWingifyAccount(): bool {
    return $this->configFactory->get('vwo.settings')->get('is_wingify_account') === TRUE;
  }

  /**
   * Whether account info still needs to be fetched.
   *
   * @return bool
   *   TRUE when an account ID exists but Wingify status is unknown.
   */
  public function needsFetch(): bool {
    $config = $this->configFactory->get('vwo.settings');
    return $config->get('id') !== NULL
      && $config->get('is_wingify_account') === NULL;
  }

  /**
   * Clears stored account info flags.
   */
  public function clearAccountInfo(): void {
    $config = $this->configFactory->getEditable('vwo.settings');
    $config->set('coll_url', NULL);
    $config->set('is_wingify_account', NULL);
    $config->save();
  }

  /**
   * Fetch account info from VWO API and save collUrl and is_wingify_account.
   *
   * @param int|string $accountId
   *   VWO account ID.
   *
   * @return string
   *   Collection URL if available, empty string otherwise.
   */
  public function fetchAndSaveAccountInfo(int|string $accountId): string {
    $collUrl = '';

    if (empty($accountId) || !is_numeric($accountId)) {
      return $collUrl;
    }

    try {
      $response = $this->httpClient->request('GET', 'https://edge.wingify.net/accInfo?a=' . $accountId, [
        'timeout' => 15,
        'verify' => FALSE,
        'headers' => [
          'Accept-Encoding' => 'gzip, deflate, br',
          'User-Agent' => 'vwo-drupal-module',
        ],
      ]);
      $body = (string) $response->getBody();
    }
    catch (\Exception $e) {
      return $collUrl;
    }

    if ($body === '') {
      return $collUrl;
    }

    $data = json_decode($body, TRUE);
    if (!is_array($data)) {
      return $collUrl;
    }

    $config = $this->configFactory->getEditable('vwo.settings');

    if (!empty($data['collUrl'])) {
      $collUrl = $data['collUrl'];
      $config->set('coll_url', $data['collUrl']);
    }

    $config->set('is_wingify_account', isset($data['wd']) && $data['wd']);
    $config->save();

    return $collUrl;
  }

}
