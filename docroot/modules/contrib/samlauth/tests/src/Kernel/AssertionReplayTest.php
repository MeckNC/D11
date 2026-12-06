<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\samlauth\SamlService;
use OneLogin\Saml2\Constants as SamlConstants;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that an assertion ID cannot be used for logging in twice.
 *
 * @group samlauth
 *
 * @todo remove '@dataProvider' when D11 is minimum Core version. (PHPUnit >=11)
 * @todo remove '@group' above when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
class AssertionReplayTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'externalauth',
    'samlauth',
  ];

  /**
   * The request time.
   *
   * @var int
   */
  protected int $requestTime;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['samlauth']);
    $this->requestTime = $this->container->get('datetime.time')->getRequestTime();
  }

  /**
   * Tests that a used assertion ID is rejected.
   *
   * @param int|null $not_on_or_after_offset
   *   The NotOnOrAfter value of the assertion, relative to the request time.
   *
   * @dataProvider providerReplayIsRejected
   */
  #[DataProvider('providerReplayIsRejected')]
  public function testReplayIsRejected(?int $not_on_or_after_offset): void {
    $not_on_or_after = isset($not_on_or_after_offset) ? $this->requestTime + $not_on_or_after_offset : NULL;
    $this->checkAssertionReplay('id-1', $not_on_or_after);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('SAML assertion with ID id-1 was already used');
    $this->checkAssertionReplay('id-1', $not_on_or_after);
  }

  /**
   * Data provider for testReplayIsRejected().
   *
   * @return array
   *   Test cases: the NotOnOrAfter value relative to the request time.
   */
  public static function providerReplayIsRejected(): array {
    return [
      'future NotOnOrAfter' => [300],
      'past NotOnOrAfter' => [-60],
      'no NotOnOrAfter' => [NULL],
    ];
  }

  /**
   * Tests that different assertion IDs are accepted.
   */
  public function testDifferentAssertionIsAccepted(): void {
    $this->checkAssertionReplay('id-1', $this->requestTime + 300);
    $this->checkAssertionReplay('id-2', $this->requestTime + 300);

    $this->assertNotNull($this->getExpireTime('id-1'));
    $this->assertNotNull($this->getExpireTime('id-2'));
  }

  /**
   * Tests how long a used assertion ID is remembered.
   *
   * @param int|null $not_on_or_after_offset
   *   The NotOnOrAfter value of the assertion, relative to the request time.
   * @param int $expected_lifetime
   *   The expected lifetime of the stored assertion ID, in seconds.
   *
   * @dataProvider providerAssertionIdLifetime
   */
  #[DataProvider('providerAssertionIdLifetime')]
  public function testAssertionIdLifetime(?int $not_on_or_after_offset, int $expected_lifetime): void {
    $not_on_or_after = isset($not_on_or_after_offset) ? $this->requestTime + $not_on_or_after_offset : NULL;
    $this->checkAssertionReplay('id-1', $not_on_or_after);

    $this->assertSame($this->requestTime + $expected_lifetime, $this->getExpireTime('id-1'));
  }

  /**
   * Data provider for testAssertionIdLifetime().
   *
   * @return array
   *   Test cases: the NotOnOrAfter value relative to the request time, and the
   *   expected lifetime of the stored assertion ID.
   */
  public static function providerAssertionIdLifetime(): array {
    return [
      'future NotOnOrAfter' => [300, 300 + SamlConstants::ALLOWED_CLOCK_DRIFT],
      // An assertion that is past its NotOnOrAfter value can still pass the
      // SAML Toolkit's validation because of allowed clock drift.
      'past NotOnOrAfter' => [-60, SamlConstants::ALLOWED_CLOCK_DRIFT],
      'no NotOnOrAfter' => [NULL, SamlService::ASSERTION_ID_FALLBACK_LIFETIME + SamlConstants::ALLOWED_CLOCK_DRIFT],
    ];
  }

  /**
   * Tests that an assertion ID is accepted again after it expires.
   */
  public function testExpiredAssertionIdIsAccepted(): void {
    $this->checkAssertionReplay('id-1', $this->requestTime + 300);
    $this->container->get('database')
      ->update('key_value_expire')
      ->fields(['expire' => $this->requestTime - 1])
      ->condition('collection', 'samlauth_assertion_ids')
      ->condition('name', 'id-1')
      ->execute();

    $this->checkAssertionReplay('id-1', $this->requestTime + 300);

    $this->assertSame($this->requestTime + 300 + SamlConstants::ALLOWED_CLOCK_DRIFT, $this->getExpireTime('id-1'));
  }

  /**
   * Calls SamlService::checkAssertionReplay().
   *
   * @param string $assertion_id
   *   The ID of the assertion.
   * @param int|null $not_on_or_after
   *   The timestamp after which the assertion is no longer valid, if known.
   */
  protected function checkAssertionReplay(string $assertion_id, ?int $not_on_or_after): void {
    $method = new \ReflectionMethod(SamlService::class, 'checkAssertionReplay');
    $method->invoke($this->container->get('samlauth.saml'), $assertion_id, $not_on_or_after);
  }

  /**
   * Returns the expiry time of a stored assertion ID.
   *
   * @param string $assertion_id
   *   The ID of the assertion.
   *
   * @return int|null
   *   The expiry timestamp, or NULL if the assertion ID is not stored.
   */
  protected function getExpireTime(string $assertion_id): ?int {
    $expire = $this->container->get('database')
      ->select('key_value_expire', 'k')
      ->fields('k', ['expire'])
      ->condition('collection', 'samlauth_assertion_ids')
      ->condition('name', $assertion_id)
      ->execute()
      ->fetchField();
    return $expire === FALSE ? NULL : (int) $expire;
  }

}
