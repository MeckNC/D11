<?php

declare(strict_types=1);

namespace Drupal\Tests\telephone\Functional\Update;

use Drupal\field\Entity\FieldConfig;
use Drupal\FunctionalTests\Update\UpdatePathTestBase;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the telephone module E.164 update path.
 */
#[Group('telephone')]
#[CoversFunction('telephone_post_update_add_e164_column')]
#[CoversFunction('telephone_post_update_disable_validation_on_existing_fields')]
#[CoversFunction('telephone_post_update_backfill_e164')]
#[RunTestsInSeparateProcesses]
class TelephoneE164UpdatePathTest extends UpdatePathTestBase {

  /**
   * The telephone field name on the test_content_type bundle.
   */
  protected const FIELD_NAME = 'field_test_7';

  /**
   * The dedicated data table for the telephone field.
   */
  protected const DATA_TABLE = 'node__field_test_7';

  /**
   * The dedicated revision table for the telephone field.
   */
  protected const REVISION_TABLE = 'node_revision__field_test_7';

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setDatabaseDumpFiles(): void {
    $this->databaseDumpFiles[] = $this->root . '/core/modules/system/tests/fixtures/update/drupal-11.3.0.filled.standard.php.gz';
  }

  /**
   * Tests the column add, validation flip, and data backfill.
   */
  public function testRunUpdates(): void {
    $database = $this->container->get('database');
    $schema = $database->schema();
    $field_column = self::FIELD_NAME . '_e164';

    // Pre-state: the e164 column does not exist on either dedicated table.
    $this->assertFalse($schema->fieldExists(self::DATA_TABLE, $field_column));
    $this->assertFalse($schema->fieldExists(self::REVISION_TABLE, $field_column));

    // Pre-state: the validate_phone_number setting is not present.
    $config = $this->config('field.field.node.test_content_type.' . self::FIELD_NAME);
    $this->assertNull($config->get('settings.validate_phone_number'));

    // Pick an existing test_content_type node that already has a row in the
    // dedicated table, then overwrite its value with a +-prefixed number so
    // libphonenumber can parse it without depending on default_country.
    $value_column = self::FIELD_NAME . '_value';
    $node_id = $database->select(self::DATA_TABLE, 'n')
      ->fields('n', ['entity_id'])
      ->condition('bundle', 'test_content_type')
      ->condition('deleted', 0)
      ->orderBy('entity_id')
      ->range(0, 1)
      ->execute()
      ->fetchField();
    $this->assertGreaterThan(0, $node_id);

    $database->update(self::DATA_TABLE)
      ->fields([$value_column => '+12025550100'])
      ->condition('entity_id', $node_id)
      ->execute();
    $database->update(self::REVISION_TABLE)
      ->fields([$value_column => '+12025550100'])
      ->condition('entity_id', $node_id)
      ->execute();

    // Run all pending updates including our three telephone post_updates.
    $this->runUpdates();

    // Post-state: e164 column now exists on both dedicated tables.
    $this->assertTrue($schema->fieldExists(self::DATA_TABLE, $field_column));
    $this->assertTrue($schema->fieldExists(self::REVISION_TABLE, $field_column));

    // Post-state: existing field config has validate_phone_number set to FALSE
    // to preserve backward-compatible behavior.
    $field_config = FieldConfig::load('node.test_content_type.' . self::FIELD_NAME);
    $this->assertNotNull($field_config);
    $this->assertFalse($field_config->getSetting('validate_phone_number'));

    // Post-state: the backfill hook populated e164 for the seeded row.
    $e164 = $database->select(self::DATA_TABLE, 'n')
      ->fields('n', [$field_column])
      ->condition('entity_id', $node_id)
      ->execute()
      ->fetchField();
    $this->assertSame('+12025550100', $e164);
  }

}
