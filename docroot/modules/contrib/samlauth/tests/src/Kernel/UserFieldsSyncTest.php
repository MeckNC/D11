<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Core\Form\FormState;
use Drupal\samlauth\Event\SamlauthUserSyncEvent;
use Drupal\samlauth_user_fields\Form\SamlauthMappingListForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests synchronizing SAML attributes into user fields.
 *
 * @group samlauth
 *
 * @todo remove '@dataProvider' when D11 is minimum Core version. (PHPUnit >=11)
 * @todo remove '@group' above when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
class UserFieldsSyncTest extends KernelTestBase {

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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');

    // Fields with cardinality 1, 2 and unlimited.
    foreach (['field_single' => 1, 'field_two' => 2, 'field_multi' => -1] as $field_name => $cardinality) {
      FieldStorageConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'user',
        'type' => 'string',
        'cardinality' => $cardinality,
      ])->save();
      FieldConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'user',
        'bundle' => 'user',
      ])->save();
    }
  }

  /**
   * Data provider for testUserSync().
   *
   * @return array
   *   - Field mappings: list of [attribute name, field name].
   *   - Value of the 'multiple_values' option (synchronize all values); NULL
   *     for not set (as on sites installed before the option existed).
   *   - SAML attributes.
   *   - Existing field values (field name => list of values).
   *   - Expected field values after sync (field name => list of values).
   *   - Whether the account is expected to be marked changed.
   */
  public static function providerUserSync(): array {
    return [
      // Multi-value attribute into single-value field: first value only,
      // regardless of the 'multiple values' option.
      [
        [['a', 'field_single']],
        TRUE,
        ['a' => ['x', 'y']],
        [],
        ['field_single' => ['x']],
        TRUE,
      ],
      // Multi-value attribute into unlimited field: all values; empty strings
      // are skipped.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['x', '', 'y', 'z']],
        [],
        ['field_multi' => ['x', 'y', 'z']],
        TRUE,
      ],
      // First value being empty does not prevent synchronization.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['', 'y']],
        ['field_multi' => ['old']],
        ['field_multi' => ['y']],
        TRUE,
      ],
      // Existing values are replaced by the full list.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['x']],
        ['field_multi' => ['old1', 'old2']],
        ['field_multi' => ['x']],
        TRUE,
      ],
      // Values beyond the cardinality are ignored.
      [
        [['a', 'field_two']],
        TRUE,
        ['a' => ['x', 'y', 'z']],
        [],
        ['field_two' => ['x', 'y']],
        TRUE,
      ],
      // A field that already holds as many values as it can, which are all
      // among the attribute values, is not updated - regardless of the order
      // of the values. (Otherwise, the field value would oscillate if the IdP
      // changes the order.)
      [
        [['a', 'field_two']],
        TRUE,
        ['a' => ['x', 'y', 'z']],
        ['field_two' => ['y', 'z']],
        ['field_two' => ['y', 'z']],
        FALSE,
      ],
      [
        [['a', 'field_two']],
        TRUE,
        ['a' => ['z', 'x', 'y']],
        ['field_two' => ['x', 'y']],
        ['field_two' => ['x', 'y']],
        FALSE,
      ],
      [
        [['a', 'field_two']],
        TRUE,
        ['a' => ['x', 'x', 'y']],
        ['field_two' => ['x', 'x']],
        ['field_two' => ['x', 'x']],
        FALSE,
      ],
      // ...but it is updated if any of its values is not among the attribute
      // values (also counting duplicates), or if it holds fewer values than
      // it can.
      [
        [['a', 'field_two']],
        TRUE,
        ['a' => ['x', 'y', 'z']],
        ['field_two' => ['y', 'old']],
        ['field_two' => ['x', 'y']],
        TRUE,
      ],
      [
        [['a', 'field_two']],
        TRUE,
        ['a' => ['x', 'y', 'z']],
        ['field_two' => ['y', 'y']],
        ['field_two' => ['x', 'y']],
        TRUE,
      ],
      [
        [['a', 'field_two']],
        TRUE,
        ['a' => ['x', 'y', 'z']],
        ['field_two' => ['y']],
        ['field_two' => ['x', 'y']],
        TRUE,
      ],
      // A field without a cardinality limit that holds only some of the
      // attribute values is updated.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['x', 'y', 'z']],
        ['field_multi' => ['y', 'z']],
        ['field_multi' => ['x', 'y', 'z']],
        TRUE,
      ],
      // Unchanged values: account is not marked changed.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['x', 'y']],
        ['field_multi' => ['x', 'y']],
        ['field_multi' => ['x', 'y']],
        FALSE,
      ],
      // Changed order is not a change (because the order of SAML attribute
      // values is not significant); the field keeps its current order.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['x', 'y']],
        ['field_multi' => ['y', 'x']],
        ['field_multi' => ['y', 'x']],
        FALSE,
      ],
      // Duplicate values are preserved, and their number is significant.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['x', 'y', 'x']],
        ['field_multi' => ['x', 'x', 'y']],
        ['field_multi' => ['x', 'x', 'y']],
        FALSE,
      ],
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['x', 'x', 'y']],
        ['field_multi' => ['x', 'y', 'y']],
        ['field_multi' => ['x', 'x', 'y']],
        TRUE,
      ],
      // A changed set of values is written in the order received.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['z', 'x']],
        ['field_multi' => ['x', 'y']],
        ['field_multi' => ['z', 'x']],
        TRUE,
      ],
      // Absent / empty attribute does not clear the field.
      [
        [['a', 'field_multi']],
        TRUE,
        ['a' => ['', '']],
        ['field_multi' => ['old']],
        ['field_multi' => ['old']],
        FALSE,
      ],
      [
        [['a', 'field_multi']],
        TRUE,
        [],
        ['field_multi' => ['old']],
        ['field_multi' => ['old']],
        FALSE,
      ],
      // Multiple attributes mapped to the same field are combined.
      [
        [['a', 'field_multi'], ['b', 'field_multi']],
        TRUE,
        ['a' => ['x', 'y'], 'b' => ['z']],
        [],
        ['field_multi' => ['x', 'y', 'z']],
        TRUE,
      ],
      // 'Multiple values' option disabled (or absent, on sites installed
      // before the option existed): previous behavior, i.e. only the first
      // value is used. The field is reduced to that value if it differs from
      // the first field value, and left alone otherwise.
      [
        [['a', 'field_multi']],
        FALSE,
        ['a' => ['x', 'y']],
        [],
        ['field_multi' => ['x']],
        TRUE,
      ],
      [
        [['a', 'field_multi']],
        NULL,
        ['a' => ['x', 'y']],
        ['field_multi' => ['z', 'old']],
        ['field_multi' => ['x']],
        TRUE,
      ],
      [
        [['a', 'field_multi']],
        FALSE,
        ['a' => ['x', 'y']],
        ['field_multi' => ['x', 'old']],
        ['field_multi' => ['x', 'old']],
        FALSE,
      ],
    ];
  }

  /**
   * Tests synchronizing attributes into user fields.
   *
   * @dataProvider providerUserSync
   */
  #[DataProvider('providerUserSync')]
  public function testUserSync(array $mappings, ?bool $multiple_values, array $attributes, array $existing_values, array $expected_values, bool $expect_changed): void {
    $config = $this->config('samlauth_user_fields.mappings')
      ->set('field_mappings', array_map(fn($m) => [
        'attribute_name' => $m[0],
        'field_name' => $m[1],
      ], $mappings));
    if (isset($multiple_values)) {
      $config->set('multiple_values', $multiple_values);
    }
    $config->save();

    $account = $this->createUser([], 'user1', FALSE, $existing_values);

    $event = new SamlauthUserSyncEvent($account, $attributes);
    $this->container->get('samlauth_user_fields.event_subscriber.user_sync')->onUserSync($event);

    $this->assertSame($expect_changed, $event->isAccountChanged());
    foreach ($expected_values as $field_name => $values) {
      $this->assertSame($values, array_column($account->get($field_name)->getValue(), 'value'), "Values for $field_name.");
    }
  }

  /**
   * Tests the 'multiple values' option in the mapping list form.
   */
  public function testMappingListFormMultipleValues(): void {
    // Linking is disabled, so the linking options are not on the form.
    $this->config('samlauth_user_fields.mappings')
      ->set('link_first_user', TRUE)
      ->save();
    $form = $this->container->get('form_builder')->getForm(SamlauthMappingListForm::class);
    $this->assertFalse(isset($form['config']));
    $this->assertFalse((bool) $form['sync_config']['multiple_values']['#default_value']);

    $form_state = (new FormState())->setValues(['multiple_values' => 1]);
    $this->container->get('form_builder')->submitForm(SamlauthMappingListForm::class, $form_state);
    $this->assertSame([], $form_state->getErrors());
    $config = $this->config('samlauth_user_fields.mappings');
    $this->assertTrue($config->get('multiple_values'));
    // The linking options (which were not on the form) are not overwritten.
    $this->assertTrue($config->get('link_first_user'));

    $form = $this->container->get('form_builder')->getForm(SamlauthMappingListForm::class);
    $this->assertTrue($form['sync_config']['multiple_values']['#default_value']);
  }

  /**
   * Tests that the 'multiple values' option is enabled on new installations.
   */
  public function testMultipleValuesDefault(): void {
    $this->assertNull($this->config('samlauth_user_fields.mappings')->get('multiple_values'));
    $this->installConfig(['samlauth_user_fields']);
    $this->assertTrue($this->config('samlauth_user_fields.mappings')->get('multiple_values'));
  }

}
