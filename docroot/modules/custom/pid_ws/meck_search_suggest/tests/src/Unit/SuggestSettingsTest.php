<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_search_suggest\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_search_suggest\Env;
use Drupal\meck_search_suggest\SuggestSettings;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The 15 Keys and settings entries (lock section 4) and their checks.
 *
 * @group meck_search_suggest
 */
#[Group('meck_search_suggest')]
class SuggestSettingsTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $container = new ContainerBuilder();
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
  }

  /**
   * Ids, labels, secret flags and group exactly as locked.
   */
  public function testDefinitions(): void {
    $defs = SuggestSettings::definitions();
    $expected = [
      'meck_search_suggest.autosuggest_endpoint_dev' => ['SearchStax auto-suggest endpoint (Dev)', FALSE],
      'meck_search_suggest.autosuggest_endpoint_stage' => ['SearchStax auto-suggest endpoint (Stage)', FALSE],
      'meck_search_suggest.autosuggest_endpoint_prod' => ['SearchStax auto-suggest endpoint (Prod)', FALSE],
      'meck_search_suggest.autosuggest_token_dev' => ['SearchStax read-only search token (Dev)', TRUE],
      'meck_search_suggest.autosuggest_token_stage' => ['SearchStax read-only search token (Stage)', TRUE],
      'meck_search_suggest.autosuggest_token_prod' => ['SearchStax read-only search token (Prod)', TRUE],
      'meck_search_suggest.tracking_key_dev' => ['SearchStax search tracking key (Dev)', TRUE],
      'meck_search_suggest.tracking_key_stage' => ['SearchStax search tracking key (Stage)', TRUE],
      'meck_search_suggest.tracking_key_prod' => ['SearchStax search tracking key (Prod)', TRUE],
      'meck_search_suggest.index_token_dev' => ['SearchStax read and write token (indexing) (Dev)', TRUE],
      'meck_search_suggest.index_token_stage' => ['SearchStax read and write token (indexing) (Stage)', TRUE],
      'meck_search_suggest.index_token_prod' => ['SearchStax read and write token (indexing) (Prod)', TRUE],
      'meck_search_suggest.popular_api_url' => ['SearchStax Popular Search API URL', FALSE],
      'meck_search_suggest.popular_app_id' => ['SearchStax app ID for popular searches', FALSE],
      'meck_search_suggest.popular_api_key' => ['SearchStax Popular Search API key', TRUE],
    ];
    $this->assertSame(array_keys($expected), array_keys($defs));
    foreach ($expected as $id => [$title, $secret]) {
      $this->assertSame($title, (string) $defs[$id]['title'], $id);
      $this->assertSame($secret, $defs[$id]['secret'], $id);
      $this->assertSame(SuggestSettings::GROUP, (string) $defs[$id]['group'], $id);
    }
  }

  /**
   * Validation rules; messages never repeat the value.
   */
  public function testValidate(): void {
    $ok = 'https://searchcloud-34-us-east-1.searchstax.com/12345/countydev-12686/emsuggest';
    $this->assertNull(SuggestSettings::validateEndpoint($ok));
    foreach ([
      'http://searchcloud-34-us-east-1.searchstax.com/1/c/emsuggest',
      'https://searchstax.com.evil.example/1/c/emsuggest',
      'https://searchcloud-34-us-east-1.searchstax.com/1/c/select',
      'https://user:pw@searchcloud-34-us-east-1.searchstax.com/1/c/emsuggest',
      'not a url secretvalue',
    ] as $bad) {
      $error = SuggestSettings::validateEndpoint($bad);
      $this->assertNotNull($error, $bad);
      $this->assertStringNotContainsString('secretvalue', $error);
      $this->assertStringNotContainsString('evil', $error);
    }
    $this->assertNull(SuggestSettings::validatePopularUrl('https://app.searchstax.com/api/v1/'));
    $this->assertNotNull(SuggestSettings::validatePopularUrl('https://app.searchstax.co/api'));
    $this->assertNotNull(SuggestSettings::validatePopularUrl('http://app.searchstax.com/api'));
    $this->assertNull(SuggestSettings::validateAppId('12694'));
    $this->assertNotNull(SuggestSettings::validateAppId('12a94'));
  }

  /**
   * Without the Acquia detector the env is local, which reads _dev.
   *
   * The auto-suggest entries follow the collection it searches (_prod).
   */
  public function testEnvFallback(): void {
    $env = new Env();
    if (!class_exists(Env::DETECTOR)) {
      $this->assertSame('local', $env->name());
    }
    $this->assertContains($env->suffix(), ['dev', 'stage', 'prod']);
    $this->assertSame('dev', Env::SUFFIX['local']);
    $this->assertSame(['local' => 'prod', 'dev' => 'dev', 'stage' => 'prod', 'prod' => 'prod'], Env::SEARCH_SUFFIX);
    $this->assertContains($env->searchSuffix(), ['dev', 'prod']);
  }

}
