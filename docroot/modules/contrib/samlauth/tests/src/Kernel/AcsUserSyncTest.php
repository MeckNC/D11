<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Kernel;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\samlauth\SamlTestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\externalauth\ExternalAuth;
use Drupal\samlauth\SamlService;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests user creation / linking / synchronization upon Drupal login.
 *
 * Contains a single test function, that is changed in child classes.
 *
 * @group samlauth
 *
 * @todo remove '@dataProvider' when D11 is minimum Core version. (PHPUnit >=11)
 * @todo remove '@group' above when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
class AcsUserSyncTest extends KernelTestBase {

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
    'externalauth',
    'samlauth',
  ];

  /**
   * User entities created by setupUsers() call.
   */
  protected array $setupUsers = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    // User deletion fails unless users_data exists.
    $this->installSchema('user', ['users_data']);
    $this->installSchema('externalauth', 'authmap');
    $this->setupMockServices();
  }

  /**
   * Data provider for testUserLogin().
   *
   * Unless 'USERS' fake-config-value is specified: tests run against two
   * pre-created users: user1(@example.com) pre-linked, user2 not linked.
   *
   * @return array
   *   - Config values, plus optionally, 'USERS' represents users to pre-create
   *     (see example expressions in array definitions).
   *   - SAML attributes (simulating part of a received SAML message)
   *   - Two element array with expected name + email of the user, or string:
   *     expected exception message.
   */
  public static function providerUserLogin(): array {
    return [
      // Existing already-linked user can be logged in.
      [
        [],
        ['U' => 1, 'n' => 'user1', 'm' => 'user1@example.com'],
        ['user1', 'user1@example.com'],
      ],
      // Synchronizing name / email happens when configured; otherwise, only
      // the unique ID is used.
      [
        [],
        ['U' => 1, 'n' => 'newname', 'm' => 'new@example.com'],
        ['user1', 'user1@example.com'],
      ],
      [
        ['sync_name' => TRUE],
        ['U' => 1, 'n' => 'newname', 'm' => 'new@example.com'],
        ['newname', 'user1@example.com'],
      ],
      [
        ['sync_mail' => TRUE],
        ['U' => 1, 'n' => 'newname', 'm' => 'new@example.com'],
        ['user1', 'new@example.com'],
      ],
      // Existing user login works without any name attribute specified.
      [
        [],
        ['U' => 1],
        ['user1', 'user1@example.com'],
      ],
      [
        ['sync_name' => TRUE, 'sync_mail' => TRUE],
        ['U' => 1],
        ['user1', 'user1@example.com'],
      ],
      // When username already exists, an error is logged (which this test
      // doesn't check) and the old name is kept. When email already exists, it
      // is just changed anyway, so (/ because) two Drupal accounts can have
      // the same email address. Reasons:
      // - We do not cancel login while just synchronizing data for an existing
      //   account. (We might consider that in a later version.)
      // - Leaving the email unchanged is not better. (We only do that for name
      //   because there's no other way; name is unique, while email isn't.)
      // By comparison:
      // - Newly-linking an account by name and changing the email address to a
      //   duplicate at the same time is also allowed. (Tested further below,
      //   "duplicate email".)
      // - Creation of a new user with duplicate email address is forbidden
      //   (i.e. arguably inconsistent with this case here); see further below.
      [
        ['sync_name' => TRUE, 'sync_mail' => TRUE],
        ['U' => 1, 'n' => 'user2', 'm' => 'user2@example.com'],
        ['user1', 'user2@example.com'],
      ],
      // Blocked user cannot log in.
      [
        ['USERS' => 'b*:blocked'],
        ['U' => 'b'],
        'Requested account is blocked.',
      ],
      [
        ['USERS' => 'b*:blocked'],
        ['U' => 'b', 'n' => 'user1'],
        'Requested account is blocked.',
      ],

      // New user (i.e. unique ID does not exist) can be created and logged
      // in, if config allows it.
      [
        [],
        ['U' => 3, 'n' => 'newname', 'm' => 'new@example.com'],
        'No existing user account matches the unique ID in the SAML data. This authentication service does not create new accounts.',
      ],
      [
        ['create_users' => TRUE],
        ['U' => 3, 'n' => 'newname', 'm' => 'new@example.com'],
        ['newname', 'new@example.com'],
      ],
      // If no email adress is given and mail_attribute is set: error.
      [
        ['create_users' => TRUE],
        ['U' => 3, 'n' => 'newname'],
        'Error(s) encountered during SAML attribute synchronization: Email address is not provided in SAML attribute.',
      ],
      // Creating users without email address is allowed / all users are
      // created without email, if mail_attribute is not set.
      [
        ['create_users' => TRUE, 'user_mail_attribute' => ''],
        ['U' => 3, 'n' => 'newname', 'm' => 'new@example.com'],
        ['newname', NULL],
      ],
      [
        ['create_users' => TRUE, 'user_mail_attribute' => ''],
        ['U' => 3, 'n' => 'newname'],
        ['newname', NULL],
      ],
      // New account without name: never works. Error is ambiguous / might
      // be changed whenever needed.
      [
        [],
        ['U' => 3, 'm' => 'new@example.com'],
        'No existing user account matches the unique ID in the SAML data. This authentication service does not create new accounts.',
      ],
      [
        ['user_name_attribute' => ''],
        ['U' => 3, 'm' => 'new@example.com'],
        'No existing user account matches the unique ID in the SAML data. This authentication service does not create new accounts.',
      ],
      // If a name / email already exists: error. Note this exposes information
      // about the existence of existing users, but that is only an issue when
      // - the IdP is not trusted
      // - or unsigned SAML messages are allowed.
      [
        ['create_users' => TRUE],
        ['U' => 3, 'n' => 'user2', 'm' => 'new@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],
      [
        ['create_users' => TRUE],
        ['U' => 3, 'n' => 'newname', 'm' => 'user1@example.com'],
        'A local user account with your login email address already exists, and the current configuration disallows its use.',
      ],
      [
        ['create_users' => TRUE, 'USERS' => '3:blocked'],
        ['U' => 3, 'n' => 'user3', 'm' => 'user3@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],

      // Not pre-linked user can be linked and logged in, if config allows it.
      // Linking uses the fields for mapping only; other fields are only
      // updated if their 'sync' option is enabled.
      [
        [],
        ['U' => 2, 'n' => 'user2', 'm' => 'user2@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],
      [
        ['map_users_name' => TRUE],
        ['U' => 2, 'n' => 'user2'],
        ['user2', 'user2@example.com'],
      ],
      [
        ['map_users_name' => TRUE],
        ['U' => 2, 'n' => 'user2', 'm' => 'user1@example.com'],
        ['user2', 'user2@example.com'],
      ],
      // (Added because equivalent of below <= 3.9 bug.)
      [
        ['map_users_name' => TRUE],
        ['U' => 2, 'n' => 'user2', 'm' => 'user2@example.com'],
        ['user2', 'user2@example.com'],
      ],
      // Name is linked and email address is changed: this can end up being
      // a duplicate email, just like when logging in an already-linked user.
      [
        ['map_users_name' => TRUE, 'sync_mail' => TRUE],
        ['U' => 2, 'n' => 'user2', 'm' => 'user1@example.com'],
        ['user2', 'user1@example.com'],
      ],
      //
      // 4 email equivalents to above 4 name cases, plus extra sync-name tests.
      [
        ['map_users_mail' => TRUE],
        ['U' => 2, 'm' => 'user2@example.com'],
        ['user2', 'user2@example.com'],
      ],
      [
        ['map_users_mail' => TRUE],
        ['U' => 2, 'n' => 'newname', 'm' => 'user2@example.com'],
        ['user2', 'user2@example.com'],
      ],
      // user2 is not seen as a duplicate name while mapping only email. (This
      // was a bug in <= 3.9.)
      [
        ['map_users_mail' => TRUE],
        ['U' => 2, 'n' => 'user2', 'm' => 'user2@example.com'],
        ['user2', 'user2@example.com'],
      ],
      // Email is linked and name is changed: cannot end up being a duplicate
      // name (unlike "duplicate email" above).
      [
        ['map_users_mail' => TRUE, 'sync_name' => TRUE],
        ['U' => 2, 'n' => 'newname', 'm' => 'user2@example.com'],
        ['newname', 'user2@example.com'],
      ],
      [
        ['map_users_mail' => TRUE, 'sync_name' => TRUE],
        ['U' => 2, 'n' => 'user1', 'm' => 'user2@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],
      // The name in the SAML attribute is used for uniqueness checking, even
      // when it is not used for linking and 'sync_name' is off, so the
      // logged-in user would end up as ['user2', 'user2@example.com']. Reasons:
      // - It's too (potentially) confusing to let this through;
      // - If the existing user2 did not exist, a new user would be generated
      //   (if config allows it) and that one would clash. Better be consistent
      //   with that situation.
      // By comparison:
      // - Linking a user and changing the email to a duplicate IS possible.
      //   So, that is consistent with logging in an already-linked user (not
      //   with creating a new user), when sync_mail is enabled.
      [
        ['map_users_mail' => TRUE],
        ['U' => 2, 'n' => 'user1', 'm' => 'user2@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],
      // - When different unlinked users with the same name + email exist, the
      //   name is preferred for linking (or giving error). And if sync_mail is
      //   on, that would lead to a duplicate email, per above.
      // - Linking an account that is already linked to another unique ID
      //   throws an error.
      [
        ['map_users_name' => TRUE, 'map_users_mail' => TRUE],
        ['U' => 2, 'n' => 'user1', 'm' => 'user2@example.com'],
        'Your login data match an earlier login by a different SAML user.',
      ],
      [
        ['map_users_name' => TRUE, 'map_users_mail' => TRUE, 'USERS' => [1, 2]],
        ['U' => 2, 'n' => 'user1', 'm' => 'user2@example.com'],
        ['user1', 'user1@example.com'],
      ],
      // Linking a blocked account does not work.
      [
        ['map_users_mail' => TRUE, 'USERS' => '2:blocked'],
        ['U' => 2, 'n' => 'user2', 'm' => 'user2@example.com'],
        'Requested account is blocked.',
      ],

      // Incomplete configurations. Some of these are more like a spec /
      // explanation of how things work at the moment, than like tests, and
      // might change over time.
      //
      // Unique ID not provided: error (which changes based upon whether the
      // name/mail exists; this might change if needed).
      [
        [],
        ['n' => 'newname', 'm' => 'new@example.com'],
        'No existing user account matches the unique ID in the SAML data. This authentication service does not create new accounts.',
      ],
      [
        [],
        [],
        'No existing user account matches the unique ID in the SAML data. This authentication service does not create new accounts.',
      ],
      [
        [],
        ['n' => 'user2', 'm' => 'user2@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],
      [
        [],
        ['n' => 'newname', 'm' => 'user2@example.com'],
        'A local user account with your login email address already exists, and the current configuration disallows its use.',
      ],
      // Unique ID not configured: error says the same (and does not mention
      // the misconfiguration; this might change if needed).
      [
        ['unique_id_attribute' => ''],
        [],
        'No existing user account matches the unique ID in the SAML data. This authentication service does not create new accounts.',
      ],
      [
        ['unique_id_attribute' => ''],
        ['n' => 'user1', 'm' => 'user1@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],

      // Repeat most tests with ID '0' to shake out bugs because '0' == ''.
      // It should work; It's the IdP's business if that is disallowed.
      [
        ['USERS' => '0*'],
        ['U' => '0'],
        ['user0', 'user0@example.com'],
      ],
      [
        ['USERS' => '0*:blocked'],
        ['U' => '0', 'n' => 'user1', 'm' => 'user1@example.com'],
        'Requested account is blocked.',
      ],
      [
        ['create_users' => TRUE],
        ['U' => '0', 'n' => 'user0', 'm' => 'user0@example.com'],
        ['user0', 'user0@example.com'],
      ],
      [
        ['create_users' => TRUE, 'USERS' => '0'],
        ['U' => '0', 'n' => 'user0', 'm' => 'user0@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],
      [
        ['create_users' => TRUE, 'USERS' => '0*:blocked'],
        ['U' => '0', 'n' => 'user1', 'm' => 'user1@example.com'],
        'Requested account is blocked.',
      ],
      [
        ['create_users' => TRUE, 'USERS' => '0:blocked'],
        ['U' => '0', 'n' => 'user0', 'm' => 'user1@example.com'],
        'A local user account with your login name already exists, and the current configuration disallows its use.',
      ],
      [
        ['map_users_name' => TRUE, 'USERS' => '0'],
        ['U' => '0', 'n' => 'user0'],
        ['user0', 'user0@example.com'],
      ],
      [
        ['map_users_name' => TRUE, 'USERS' => '0:blocked'],
        ['U' => '0', 'n' => 'user0'],
        'Requested account is blocked.',
      ],
    ];
  }

  /**
   * Tests user linking/creation, separately from interpreting SAML assertions.
   *
   * @dataProvider providerUserLogin
   */
  #[DataProvider('providerUserLogin')]
  public function testUserLogin(array $config_values, mixed $saml_attributes, mixed $expected): void {
    /** @var \Drupal\externalauth\AuthmapInterface $authmap */
    $authmap = $this->container->get('externalauth.authmap');
    $saml = $this->container->get('samlauth.saml');
    // *** Below WOULD be necessary for the all-tests-in-one-loop trick. We
    // Can't do that here as long as static $recursion_detection exists. (It
    // can't be reset reliably when an exception is thrown.)
    //
    // Reset state for each test case: make samlauth_user_presave() not assume
    // we're logging in, while saving test users.
    // unset($saml->testAttributes[SamlService::NAMEID_MOCK_ATTRIBUTE_NAME]);
    // And delete all users created by previous test runs (or setupUsers()).
    // $storage = $this->container->get('entity_type.manager')->getStorage('user
    // $storage->delete($storage->loadMultiple());
    // $authmap->deleteProvider('samlauth');
    //
    // Not in function definition because of child class(es).
    assert(is_array($saml_attributes));

    // Default: user1 prelinked, user2 not linked.
    $precreate_users = isset($config_values['USERS'])
      ? is_array($config_values['USERS']) ? $config_values['USERS'] : [$config_values['USERS']]
      : ['1*', '2'];
    unset($config_values['USERS']);

    $this->setupUsers($precreate_users);
    $this->setupSamlConfig(['SKIP_VALID_ACS_SETUP'] + $config_values + [
      'create_users' => FALSE,
      'map_users' => FALSE,
      'map_users_mail' => FALSE,
      'map_users_name' => FALSE,
      'user_mail_attribute' => 'm',
      'user_name_attribute' => 'n',
      'unique_id_attribute' => 'U',
      'sync_mail' => FALSE,
      'sync_name' => FALSE,
    ]);

    // Test data is defined as simple values but SAML attributes are arrays.
    $saml_attributes = array_map(fn($v) => [$v], $saml_attributes);
    $saml->testAttributes = $saml_attributes
      + [SamlService::NAMEID_MOCK_ATTRIBUTE_NAME => ['nonEmptyForHookUserPresave']];
    $logged_in_account_or_exception = $this->doTestLogin($saml, is_string($expected));

    if (is_string($expected)) {
      // Expect a specific exception to be thrown, i.e. fail if there is no
      // exception or if the message differs. ($expected must not be empty.)
      $this->assertSame($expected, is_string($logged_in_account_or_exception) ? $logged_in_account_or_exception : '[No error; user ' . $logged_in_account_or_exception->getAccountName() . ' successfully logged in.]');
    }
    else {
      $this->assertTrue($logged_in_account_or_exception instanceof UserInterface);
      $this->assertNotEmpty($logged_in_account_or_exception, 'A user must be logged in at this point.');
      $this->assertSame($expected[0], $logged_in_account_or_exception->getAccountName(), "User name must be $expected[0].");
      $this->assertSame($expected[1], $logged_in_account_or_exception->getEmail(), "User e-mail must be $expected[1].");
      $authname = $authmap->get((int) $logged_in_account_or_exception->id(), 'samlauth');
      $this->assertEquals($saml_attributes['U'][0], $authname, "User must be registered in authmap table as {$saml_attributes['U'][0]}.");
    }
    // Maybe this would be nice for an extra check. Apparently I thought that
    // just checking the exception thrown, was enough, when I wrote the above.
    // $this->checkLoggedMesssages();
  }

  /**
   * Perform actual login.
   *
   * @return string|\Drupal\user\UserInterface
   *   Logged-in account, or exception message.
   */
  protected function doTestLogin(object $saml, bool $return_exception_message) {
    // Exercise the tested code. This first block is pretty much copied from
    // SamlService, instead of the original code being tested, because it's
    // inside acs() among the SAML assertion handling code.
    $account = NULL;
    $unique_id = $saml->getAttributeByConfig('unique_id_attribute');
    if (isset($unique_id)) {
      /** @var \Drupal\externalauth\ExternalAuth $ea */
      $ea = $this->container->get('externalauth.externalauth');
      $account = $ea->load((string) $unique_id, 'samlauth') ?: NULL;
    }

    try {
      $saml->doLogin($unique_id, $account);
    }
    catch (\Exception $e) {
      if (!$return_exception_message) {
        throw $e;
      }
      return $e->getMessage();
    }

    // doLogin() always results in a logged-in account or an exception, but
    // the logged-in account isn't necessarily in $account.
    return $saml->testLoginUser;
  }

  /**
   * Creates mock Externalauth and SamlService.
   */
  private function setupMockServices() {
    $externalauth = new class(
      $this->container->get('entity_type.manager'),
      $this->container->get('externalauth.authmap'),
      $this->container->get('logger.channel.samlauth'),
      $this->container->get('event_dispatcher'),
    ) extends ExternalAuth {

      /** @var \Drupal\user\UserInterface */
      public ?UserInterface $testLoginUser = NULL;

      /** {@inheritdoc}  */
      public function userLoginFinalize(UserInterface $account, string $authname, string $provider): UserInterface {
        // Don't actually log in. Keep the account here for below doLogin().
        $this->testLoginUser = $account;
        return $account;
      }

    };

    $saml = new class($this->container, $externalauth) extends SamlService {

      /** @var array */
      public array $testAttributes = [];

      /** @var \Drupal\user\UserInterface */
      public ?UserInterface $testLoginUser = NULL;

      public function __construct($container, $externalauth) {
        parent::__construct(
          $externalauth,
          $container->get('externalauth.authmap'),
          $container->get('config.factory'),
          $container->get('entity_type.manager'),
          $container->get('logger.channel.samlauth'),
          $container->get('event_dispatcher'),
          $container->get('request_stack'),
          $container->get('tempstore.private'),
          $container->get('flood'),
          $container->get('current_user'),
          $container->get('messenger'),
          $container->get('string_translation'),
          $container->get('path.validator'),
          $container->get('token'),
          $container->get('keyvalue.expirable'),
          $container->get('datetime.time'),
        );
      }

      /** Override attributes to always get the ones passed in. */
      public function getAttributes() {
        return $this->testAttributes;
      }

      /** Make dologin() public, for testing. */
      // phpcs:ignore Generic.CodeAnalysis.UselessOverridingMethod.Found
      public function doLogin($unique_id, ?AccountInterface $account = NULL): void {
        parent::doLogin($unique_id, $account);
        // doLogin() always results in a logged-in account or an exception, but
        // the logged-in account isn't necessarily in $account.
        $this->testLoginUser = $this->externalAuth->testLoginUser;
      }

    };

    // This is needed because samlauth_user_presave calls \Drupal::service().
    // (And also because the test code refers to this service now, but that
    // might be fixable in some way.)
    $this->container->set('samlauth.saml', $saml);
  }

  /**
   * Repeatable: set up users which should exist before testing starts.
   */
  protected function setupUsers(array $ids, array $properties = [], $reset_on_next_call = FALSE): void {
    // Delete previous users, allowing for multiple test case runs in one test.
    if ($this->setupUsers) {
      foreach ($this->setupUsers as $user) {
        $this->container->get('externalauth.authmap')->delete((int) $user->id(), 'samlauth');
      }
      $this->container->get('entity_type.manager')->getStorage('user')->delete($this->setupUsers);
      $this->setupUsers = [];
    }

    foreach ($ids as $id) {
      $user = $this->setupUser((string) $id, $properties);
      if ($reset_on_next_call) {
        $this->setupUsers[] = $user;
      }
    }
  }

  /**
   * Set up user that should exist before testing starts.
   *
   * @param string $id
   *   Specifications for user to create.
   *   1: [user1, user1@example.com].
   *   1*: Same, already linked in authmap.
   *   1*:blocked: linked in authmap and blocked.
   * @param array $properties
   *   Additional user properties.
   */
  protected function setupUser(string $id, array $properties = []): UserInterface {
    $block = str_ends_with($id, ':blocked');
    if ($block) {
      $id = substr($id, 0, strlen($id) - 8);
      $properties['status'] = 0;
    }
    $prelink = str_ends_with($id, '*');
    if ($prelink) {
      $id = substr($id, 0, strlen($id) - 1);
    }
    $properties['mail'] = "user$id@example.com";
    $user = $this->createUser([], "user$id", FALSE, $properties);
    if ($prelink) {
      $this->container->get('externalauth.authmap')->save($user, 'samlauth', $id);
    }

    return $user;
  }

  /**
   * Tests that database collation alone cannot establish a local identity.
   *
   * @dataProvider providerIdentityAccountLinking
   */
  #[DataProvider('providerIdentityAccountLinking')]
  public function testIdentityAccountLinking(string $value, bool $allowed, string $field, array $other_emails = []): void {
    foreach ($other_emails as $other_email) {
      $this->createUser([], NULL, FALSE, ['mail' => $other_email]);
    }
    $account = $this->createUser([], 'person@example.eu', FALSE, ['mail' => 'person@example.eu']);
    $this->setupSamlConfig(['SKIP_VALID_ACS_SETUP'] + [
      'map_users_mail' => $field !== 'name',
      'map_users_name' => $field === 'name',
      'create_users' => FALSE,
      'user_mail_attribute' => 'mail',
      'user_name_attribute' => 'name',
      'unique_id_attribute' => 'uid',
      'sync_mail' => FALSE,
      'sync_name' => FALSE,
    ]);
    $saml = $this->container->get('samlauth.saml');
    // Supply the attributes a validated response from a mock IdP would contain.
    $saml->testAttributes = ['uid' => ['remote-person'], $field === 'name' ? 'name' : 'mail' => [$value]];
    if (str_starts_with($field, 'mail_with_')) {
      $saml->testAttributes['name'] = [$field === 'mail_with_name' ? 'person@example.eu' : 'person@exâmple.eu'];
    }
    $result = $this->doTestLogin($saml, TRUE);
    $authname = $this->container->get('externalauth.authmap')->get((int) $account->id(), 'samlauth');
    if ($allowed) {
      $this->assertInstanceOf(UserInterface::class, $result);
      $this->assertSame($account->id(), $result->id());
      $this->assertSame('remote-person', $authname);
    }
    else {
      $this->assertTrue(is_string($result), 'An accented-domain identity must be denied.');
      $this->assertNull($saml->testLoginUser);
      $this->assertFalse($authname, 'The existing account must remain unlinked.');
    }
  }

  /**
   * Provides remote identifiers and whether they may link the local user.
   */
  public static function providerIdentityAccountLinking(): array {
    return [
      'exact email' => ['person@example.eu', TRUE, 'mail'],
      'email case difference' => ['PERSON@EXAMPLE.EU', TRUE, 'mail'],
      'accented email domain' => ['person@exâmple.eu', FALSE, 'mail'],
      'exact name' => ['person@example.eu', TRUE, 'name'],
      'name case difference' => ['PERSON@EXAMPLE.EU', TRUE, 'name'],
      'accented name domain' => ['person@exâmple.eu', FALSE, 'name'],
      'collation candidate first' => ['person@example.eu', TRUE, 'mail', ['person@exâmple.eu']],
      'duplicate exact emails' => ['person@example.eu', FALSE, 'mail', ['person@example.eu']],
      'duplicate case variants' => ['person@example.eu', FALSE, 'mail', ['PERSON@EXAMPLE.EU']],
      'unique email via name lookup' => ['person@example.eu', TRUE, 'mail_with_name', ['person@exâmple.eu']],
      'duplicate email via name lookup' => ['person@example.eu', FALSE, 'mail_with_name', ['person@example.eu']],
      'exact email with accented name' => ['person@example.eu', TRUE, 'mail_with_accented_name'],
    ];
  }

}
