<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Kernel;

use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Component\Utility\Html;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\samlauth\Event\SamlauthUserLinkEvent;
use Drupal\Tests\samlauth\SamlTestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests linking based on user fields in samlauth_user_fields module.
 *
 * This only checks the logic/behavior of the event listener. Actual linking
 * (based on name/email only) is tested in AcsUserSyncTest. So a minimal amount
 * of SamlService::acs() code around the 'map_users' config isn't covered; this
 * is not considered important. Below checks might be integrated into
 * AcsUserSyncTest if/when all linking code is moved to the same place.
 *
 * @group samlauth
 *
 * @see \Drupal\Tests\samlauth\Kernel\AcsUserSyncTest
 *
 * @todo remove '@group' above when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
class UserFieldsLinkTest extends KernelTestBase {

  use SamlTestTrait;
  use UserCreationTrait;

  /**
   * Modules to install.
   *
   * @var string[]
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'externalauth',
    'samlauth',
    'samlauth_user_fields',
  ];

  /**
   * Which config values should be reset at the end of a test iteration.
   */
  protected array $resetConfigKeys = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('externalauth', 'authmap');

    foreach ([
      'field_one' => 1,
      'field_two' => 2,
      'field_twoint:integer' => 2,
    ] as $field_name => $cardinality) {
      $pos = strpos($field_name, ':');
      if ($pos === FALSE) {
        $type = 'string';
      }
      else {
        $type = substr($field_name, $pos + 1);
        $field_name = substr($field_name, 0, $pos);
      }
      FieldStorageConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'user',
        'type' => $type,
        'cardinality' => $cardinality,
      ])->save();
      FieldConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'user',
        'bundle' => 'user',
      ])->save();
    }

    // Set up linkable users with static field values.
    $this->createUser([], 'user1', FALSE, [
      'field_one' => ['singleval'],
      'field_two' => ['multival1', 'multival2'],
      'field_twoint' => [1, 2],
    ]);
    $this->createUser([], 'user2', FALSE, [
      'field_one' => ['u2'],
    ]);
    $this->createUser([], 'userb', FALSE, [
      'status' => 0,
      'field_one' => ['ub'],
      'field_twoint' => [2],
    ]);

    // Very first initialization: make sure ignore_blocked gets set.
    $this->resetConfigKeys[] = 'ignore_blocked';
  }

  /**
   * Initialization that needs to be done on each test iteration.
   */
  private function initTestCase() {
    // Reset customizations from previous iterations.
    if ($this->resetConfigKeys) {
      $config = $this->config('samlauth_user_fields.mappings');
      foreach ($this->resetConfigKeys as $key) {
        // Make sure ignore_blocked=TRUE by default, because it makes test
        // cases easier to specify/read (given we have a static set of users).
        if ($key == 'ignore_blocked') {
          $config->set('ignore_blocked', TRUE);
        }
        else {
          $config->clear($key);
        }
      }
      $config->save();
    }

    $this->setupTestLogger(TRUE);
  }

  /**
   * Data provider for testUserSync(); data tested against a fixed set of users.
   *
   * @return array
   *   - Config: [attribute name => drupal field name], where the attribute name
   *     can have a 'weight:' prefix:
   *     - '*': this is NOT a mapping but a separate config value.
   *     - integer:, or '_:' meaning "this mapping isn't linking anything".
   *     - if integer: recommended to give all fields a prefix, for clarity.
   *       Same number == both conditions must match.
   *   - SAML attributes (simulating part of a received SAML message).
   *   - User account which is expected to be linked.
   *   - (Optional) expected logged message,
   */
  public static function providerUserLink(): array {
    return [
      // A mapping that does not have 'link(order)' configured, does not
      // match anything.
      [['_:a' => 'field_one'], ['a' => ['singleval']], ''],

      // Single value linking works - only when the correct value is provided.
      [['a' => 'field_one'], ['a' => ['singleval']], 'user1'],
      [['a' => 'field_one'], ['b' => ['singleval']], ''],
      [['a' => 'field_one'], ['a' => ['1']], ''],
      // Difference in collation or (unlike name/email) case should not match.
      [['a' => 'field_one'], ['a' => ['Singleval']], ''],
      [['a' => 'field_one'], ['a' => ['singlevâl']], ''],
      // Double-check: 'multiple_values' option does not influence these cases.
      // (Comparison code path is very slightly different.)
      [['*multiple_values' => TRUE, 'a' => 'field_one'], ['a' => ['singleval']], 'user1'],
      [['*multiple_values' => TRUE, 'a' => 'field_one'], ['b' => ['singleval']], ''],
      [['*multiple_values' => TRUE, 'a' => 'field_one'], ['a' => ['1']], ''],
      [['*multiple_values' => TRUE, 'a' => 'field_one'], ['a' => ['Singleval']], ''],
      [['*multiple_values' => TRUE, 'a' => 'field_one'], ['a' => ['singlevâl']], ''],
      // If 'multiple_values' is off, multivalue attributes match only
      // first attribute value, against any of the field values. (Side note:
      // Any configured 'link' also 'syncs' in the samlauth_user_fields
      // implementation, so a Drupal field [val1, val2] matching an attribute
      // [val2] would be immediately updated to be [val2]. Unless/until a
      // sync-first-time-only config options gets implemented.)
      [['a' => 'field_two'], ['a' => ['multival1']], 'user1'],
      [['a' => 'field_two'], ['a' => ['multival2']], 'user1'],
      // If 'multiple_values' is on (which is the default for new sites), the
      // full attribute is matched against the full field value. Order doesn't
      // matter.
      [['*multiple_values' => TRUE, 'a' => 'field_two'], ['a' => ['multival1']], ''],
      [['*multiple_values' => TRUE, 'a' => 'field_two'], ['a' => ['multival2']], ''],
      [['*multiple_values' => TRUE, 'a' => 'field_two'], ['a' => ['multival2', 'multival1']], 'user1'],
      // The values must match exactly, so an attribute value with more items
      // than the field cardinality never matches (unlike syncing, where the
      // following would not update the field value).
      [['*multiple_values' => TRUE, 'a' => 'field_two'], ['a' => ['multival2', 'multival1', 'multival1']], ''],
      [
        ['a' => 'field_two'], ['a' => ['multival1', 'multival2']], 'user1', [
          'SAML attribute <em class="placeholder">a</em> has multiple values; only the first one is used for linking users, or for synchronizing into a field that is not configured to receive all values: ' . Html::escape('["multival1","multival2"]') . '.',
          RfcLogLevel::DEBUG,
        ],
      ],
      [
        ['a' => 'field_two'], ['a' => ['nomatch', 'multival1']], '', [
          'SAML attribute <em class="placeholder">a</em> has multiple values; only the first one is used for linking users, or for synchronizing into a field that is not configured to receive all values: ' . Html::escape('["nomatch","multival1"]') . '.',
          RfcLogLevel::DEBUG,
        ],
      ],
      // Integer fields work.
      [['a' => 'field_twoint'], ['a' => ['1']], 'user1'],
      [['a' => 'field_twoint'], ['a' => [1]], 'user1'],
      [['a' => 'field_twoint'], ['a' => ['3']], ''],
      [['a' => 'field_twoint'], ['a' => [8]], ''],
      [['a' => 'field_twoint'], ['a' => ['WHAT']], ''],
      // Non-numeric string values are not converted to integer. (This is
      // description of behavior, NOT requirement. Changed in 3.15, noone
      // should depend on this).
      [['a' => 'field_twoint'], ['a' => ['1YES']], ''],
      // Sub-field linking is prohibited at the moment. (This is description
      // of behavior, NOT requirement; it may change at any time.)
      [
        ['a' => 'field_one:value'], ['a' => ['singleval']], '', [
          'Partially invalid <em class="placeholder">field_mappings</em> configuration value; user linking may be partially skipped.', RfcLogLevel::WARNING,
        ],
      ],

      // Multiple 'linking mappings' are fine (A=1 OR B=2); the one with lowest
      // 'weight' is evaluated first (and others are skipped if matching).
      [['a' => 'field_twoint', 'b' => 'field_one'], ['a' => ['1'], 'b' => ['singleval']], 'user1'],
      [['1:a' => 'field_twoint', '0:b' => 'field_one'], ['a' => ['1'], 'b' => ['u2']], 'user2'],
      // Compound 'linking mapping' (A=1 AND B=2):
      [['0:a' => 'field_twoint', '0:b' => 'field_one'], ['a' => ['1'], 'b' => ['singleval']], 'user1'],
      [['1:a' => 'field_twoint', '1:b' => 'field_one'], ['a' => ['1'], 'b' => ['singleva']], ''],
      // Multiple 'linking mappings' to the same field are strange, but work
      // (field1 = X OR field1 = Y). One 'linking mapping' containing the same
      // field twice (field1 = X AND field1 = Y) ignores the second one.
      [['a' => 'field_one', 'b' => 'field_one'], ['a' => ['no'], 'b' => ['singleval']], 'user1'],
      [
        ['1:a' => 'field_one', '1:b' => 'field_one'], ['a' => ['no'], 'b' => ['singleval']], '', [
          'Match attempt <em class="placeholder">1</em> for linking users has multiple SAML attributes tied to the same user field, which is impossible. We\'ll ignore attribute <em class="placeholder">b</em>.',
          RfcLogLevel::DEBUG,
        ],
      ],
      [
        ['1:b' => 'field_one', '1:a' => 'field_one'], ['a' => ['no'], 'b' => ['singleval']], 'user1', [
          'Match attempt <em class="placeholder">1</em> for linking users has multiple SAML attributes tied to the same user field, which is impossible. We\'ll ignore attribute <em class="placeholder">a</em>.',
          RfcLogLevel::DEBUG,
        ],
      ],

      // If ignore_blocked=FALSE, blocked users are included in query results.
      // (Outside this test, this is default behavior, so that duplicate users
      // are not created inadvertently, and blocked users stay blocked.)
      // ALSO: If multiple users are matched, an exception is thrown, except
      // when configured to link the semi-randomly-first user.
      [
        ['*ignore_blocked' => FALSE, 'a' => 'field_twoint'], ['a' => [2]], '', [
          '/^Denying login because SAML data match is ambiguous: 2 matching users \(user., user.\) found for field_twoint=2\.$/',
          RfcLogLevel::ERROR,
        ],
        'It is unclear which user should be logged in. Please contact an administrator.',
      ],
      [
        ['*link_first_user' => TRUE, '*ignore_blocked' => FALSE, 'a' => 'field_twoint'], ['a' => [2]], 'ANY', [
          '/^Selecting first of 2 matching users to link \(user., user.\) for field_twoint=2\.$/',
          RfcLogLevel::NOTICE,
        ],
      ],
    ];
  }

  /**
   * Tests user linking/creation, separately from interpreting SAML assertions.
   */
  public function testUserLink(): void {
    foreach ($this->providerUserLink() as $test_values) {
      $this->dotestUserLink($test_values[0], $test_values[1], $test_values[2], $test_values[3] ?? '', $test_values[4] ?? '');
    }
  }

  /**
   * Tests user linking/creation, separately from interpreting SAML assertions.
   *
   * The loop in testX() skips executing setUp() for every tested value. This
   * test can use a DataProvider, to better see which set of values fails.
   * (Move the DataProvider attribute down to above the function declaration,
   * comment testX() and rename dotestX() to testX().)
   * #[\PHPUnit\Framework\Attributes\DataProvider('providerUserLink')]
   */
  public function dotestUserLink(array $mapping_definition, array $attributes, string $linked_user, $log_message = '', $exception_message = ''): void {
    $this->initTestCase();
    $mappings = [];
    foreach ($mapping_definition as $attribute_name => $field_name) {
      if ($attribute_name[0] === '*') {
        // Set other config value.
        $key = substr($attribute_name, 1);
        $this->config('samlauth_user_fields.mappings')->set($key, $field_name)->save();
        $this->resetConfigKeys[] = $key;
        continue;
      }
      $pos = strpos($attribute_name, ':');
      if ($pos === FALSE) {
        $priority = count($mappings);
      }
      else {
        $priority = substr($attribute_name, 0, $pos);
        $attribute_name = substr($attribute_name, $pos + 1);
      }
      $mapping = ['attribute_name' => $attribute_name, 'field_name' => $field_name];
      if ($priority !== '_') {
        $mapping['link_user_order'] = $priority;
      }
      $mappings[] = $mapping;
    }
    $this->config('samlauth_user_fields.mappings')->set('field_mappings', $mappings)->save();

    $event = new SamlauthUserLinkEvent($attributes);
    try {
      $this->container->get('samlauth_user_fields.event_subscriber.user_sync')->onUserLink($event);
      $this->assertEmpty($exception_message, 'Expected an exception, but none was thrown.');
    }
    catch (\Throwable $e) {
      $this->assertEquals($exception_message, $e->getMessage(), 'Thrown exception/message was not as expected.');
    }

    if (is_array($log_message)) {
      $this->checkLoggedMesssages($log_message[0], $log_message[1]);
    }
    else {
      // -1: Also check debug messages.
      $this->checkLoggedMesssages($log_message, -1);
    }

    if ($linked_user) {
      $this->assertNotEmpty($event->getLinkedAccount(), "Linkable account should be found (with name: $linked_user).");
      if ($linked_user !== 'ANY') {
        $account = $event->getLinkedAccount();
        $this->assertSame($linked_user, $account->getAccountName(), "Linkable account should have name: $linked_user.");
      }
    }
    else {
      $this->assertEmpty($event->getLinkedAccount(), "No linkable account should be found. (Found: {$event->getLinkedAccount()?->getAccountName()}.)");
    }
  }

}
