<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Kernel;

use Drupal\Core\Logger\RfcLogLevel;
use Drupal\KernelTests\KernelTestBase;
use Drupal\samlauth\Event\SamlauthUserSyncEvent;
use Drupal\Tests\samlauth\SamlTestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests role synchronization during login.
 *
 * Fully covers Drupal\samlauth_user_roles\EventSubscriber.
 *
 * @group samlauth
 *
 * @todo remove '@group' above when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
class UserRolesSyncTest extends KernelTestBase {

  use SamlTestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'externalauth',
    'samlauth',
    'samlauth_user_roles',
  ];

  /**
   * Roles created by setupRoles() call.
   */
  protected array $setupRoleIds = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
  }

  /**
   * Data provider for testRoleSync().
   *
   * @return array
   *   - Array with samlauth_user_role config values;
   *   - Role attribute (as either array or string);
   *   - Expected roles for the user to have.
   *   - Optional: hints for user to precreate.
   *     - TRUE/unspecified: precreate user '1',  <<< CHANGE DESC
   *     - FALSE: do not precreate user
   *     - array: precreate user with specified roles.
   *   - Optional: expected warning log.
   */
  public static function providerRoleSync(): array {
    return [
      // Role adding works with and without mapping from attribute value.
      // Multiple roles can be mapped from one value.
      [
        [],
        'role1',
        ['role1'],
      ],
      [
        [
          'value_map' => [
            ['attribute_value' => 'My Role', 'role_machine_name' => 'role1'],
            ['attribute_value' => 'My Role', 'role_machine_name' => 'role2'],
          ],
        ],
        'My Role',
        ['role1', 'role2'],
      ],
      // Mapping multiple values: the SAML attribute can be an array value or
      // a single string with separator.
      [
        [],
        ['role1', 'role2'],
        ['role1', 'role2'],
      ],
      [
        [
          'value_map' => [
            ['attribute_value' => 'My Role', 'role_machine_name' => 'role1'],
            ['attribute_value' => 'My Role2', 'role_machine_name' => 'role2'],
          ],
        ],
        ['My Role', 'My Role2'],
        ['role1', 'role2'],
      ],
      // Separator works, and spaces around the separator are ignored.
      [
        [
          'saml_attribute_separator' => ',',
          'value_map' => [
            ['attribute_value' => 'My Role', 'role_machine_name' => 'role1'],
            ['attribute_value' => 'My Role2', 'role_machine_name' => 'role2'],
          ],
        ],
        ['My Role, My Role2'],
        ['role1', 'role2'],
      ],
      // Separator must be specified / unknown IDP roles log a warning.
      [
        [
          'value_map' => [
            ['attribute_value' => 'My Role', 'role_machine_name' => 'role1'],
            ['attribute_value' => 'My Role2', 'role_machine_name' => 'role2'],
          ],
        ],
        ['My Role, My Role2'],
        [],
      ],
      [
        [
          'value_map' => [
            ['attribute_value' => 'My Role', 'role_machine_name' => 'role1'],
            ['attribute_value' => 'My Role2', 'role_machine_name' => 'role2'],
          ],
          'log_unknown' => TRUE,
        ],
        ['My Role, My Role2'],
        [],
        TRUE,
        'Role <em class="placeholder">My Role, My Role2</em> from IdP is not present in <em class="placeholder">value_map</em> configuration value; role assignment was partially skipped.',
      ],
      [
        [
          'saml_attribute_separator' => ',',
          'value_map' => [
            ['attribute_value' => 'My Role', 'role_machine_name' => 'role1'],
            ['attribute_value' => 'My Role2', 'role_machine_name' => 'roleUNK'],
          ],
        ],
        ['My Role, My Role2'],
        ['role1'],
        TRUE,
        'Unknown/invalid role <em class="placeholder">roleUNK</em> in <em class="placeholder">value_map</em> configuration value; (partially?) skipping role assignment.',
      ],
      // Roles are not added to existing users, depending on config.
      [
        ['only_first_login' => TRUE],
        'role1',
        [],
      ],
      [
        ['only_first_login' => TRUE],
        'role1',
        ['role1'],
        FALSE,
      ],

      // Default assignment of roles.
      [
        ['default_roles' => ['role2', 'role3']],
        'role1',
        ['role1', 'role2', 'role3'],
      ],
      [
        ['default_roles' => ['role2', 'role3']],
        'role1',
        ['role1', 'role2', 'role3'],
        FALSE,
      ],
      // Not for existing users if only_first_login=TRUE.
      [
        ['default_roles' => ['role2', 'role3'], 'only_first_login' => TRUE],
        'role1',
        [],
      ],

      // Base test for user with existing roles: if no role specific settings
      // and no attributes sent, make no changes to the roles.
      [
        // Using these settings...
        [],
        // ...with this attribute being sent (for adding role),
        '',
        // ...expect the user to have these roles,
        ['role1'],
        // ...if they start out with these roles.
        ['role1'],
      ],

      // Unassigning specific roles before syncing/adding others:
      [
        // Unknown configured roles log a warning.
        ['unassign_roles' => ['role2', 'role1', 'role3']],
        '',
        [],
        ['role1', 'role2'],
        'Unknown/invalid role <em class="placeholder">role3</em> in <em class="placeholder">unassign_roles</em> configuration value; skipping part of role (un)assignment.',
      ],
      [
        ['unassign_roles' => ['role2', 'role1']],
        'role1',
        ['role1'],
        ['role1', 'role2'],
      ],
      // Not for existing users if only_first_login=TRUE.
      [
        ['unassign_roles' => ['role1'], 'only_first_login' => TRUE],
        '',
        ['role1', 'role2'],
        ['role1', 'role2'],
      ],
      // Combined addition / removal.
      [
        ['unassign_roles' => ['deleteme', 'delete_and_readd'], 'default_roles' => ['delete_and_readd', 'new_default']],
        '',
        ['delete_and_readd', 'new_default', 'unaffected'],
        ['deleteme', 'unaffected'],
      ],
    ];
  }

  /**
   * Tests role assignment.
   */
  public function testRoleSync(): void {
    foreach ($this->providerRoleSync() as $test_values) {
      $this->dotestRoleSync($test_values[0], $test_values[1], $test_values[2], $test_values[3] ?? TRUE, $test_values[4] ?? '');
    }
  }

  /**
   * Tests role assignment.
   *
   * The loop in testX() skips executing setUp() for every tested value. This
   * test could use a DataProvider (after commenting testX() + renaming
   * dotestX() to testX() and moving the Dataprovider attribute just above the
   * function declaration), to better see which set of values fails a test.
   * #[\PHPUnit\Framework\Attributes\DataProvider('providerRoleSync')]
   */
  public function dotestRoleSync(array $config_values, mixed $saml_attributes, mixed $expected, mixed $existing_user = TRUE, string $expected_warning = ''): void {
    $this->setupTestLogger(TRUE);

    $create_roles = $expected;
    if (isset($config_values['default_roles'])) {
      $create_roles = array_merge($create_roles, $config_values['default_roles']);
    }
    if (is_array($existing_user)) {
      $create_roles = array_merge($create_roles, $existing_user);
    }
    $this->setupRoles(array_unique($create_roles));

    $this->setupConfig(['saml_attribute' => 'r'] + $config_values);

    $properties = [
      'name' => 'user1',
      'status' => 1,
    ];
    if (is_array($existing_user)) {
      $properties['roles'] = $existing_user;
    }
    $user = User::create($properties);
    if ($existing_user) {
      $user->enforceIsNew(FALSE);
      $user->set('uid', 1);
    }

    // $saml_attributes is only the value of the role attribute.
    $saml_attributes = [
      'U' => ['1'],
      'r' => is_array($saml_attributes) ? $saml_attributes : [$saml_attributes],
    ];
    $event = new SamlauthUserSyncEvent($user, $saml_attributes, !$existing_user);
    $exception_message = '';
    try {
      $this->container->get('samlauth_user_roles.event_subscriber')->onUserSync($event);
    }
    catch (\Exception $e) {
      $exception_message = $e->getMessage();
    }

    if (is_string($expected)) {
      $this->assertSame($expected, $exception_message);
    }
    else {
      $this->assertEmpty($exception_message, "Unexpected exception: $exception_message");
      sort($expected);
      $actual = $user->getRoles(TRUE);
      sort($actual);
      $this->assertSame($expected, $actual, 'Roles are not synchronized correctly.');
    }

    $this->checkLoggedMesssages($expected_warning, $expected_warning ? RfcLogLevel::WARNING : RfcLogLevel::DEBUG);
  }

  /**
   * {@inheritdoc}
   */
  protected function setupConfig(array $config_values): void {
    /** @var \Drupal\Core\Config\Config $config */
    $config = $this->container->get('config.factory')->getEditable('samlauth_user_roles.mapping');
    foreach ($config_values + [
      'log_unknown' => FALSE,
      'only_first_login' => FALSE,
      'unassign_roles' => [],
      'default_roles' => [],
      'saml_attribute' => 'r',
      'saml_attribute_separator' => '',
      'value_map' => [],
    ] as $key => $value) {
      $config->set($key, $value);
    }
    $config->save();
  }

  /**
   * Repeatable: set up users which should exist before testing starts.
   */
  protected function setupRoles(array $rids): void {
    $deleteRoles = array_diff($this->setupRoleIds, $rids);
    if ($deleteRoles) {
      $storage = $this->container->get('entity_type.manager')->getStorage('user_role');
      $storage->delete($storage->loadMultiple($deleteRoles));
      $this->setupRoleIds = array_diff($this->setupRoleIds, $deleteRoles);
    }

    foreach (array_diff($rids, $this->setupRoleIds) as $rid) {
      $this->createRole([], $rid);
      $this->setupRoleIds[] = $rid;
    }
  }

}
