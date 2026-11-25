# Acquia DAM Migration Tools

Provides migration tools for moving from Drupal core media types (file, image, remote_video, etc.) to Acquia DAM media types. Migrations use a bundle-change approach that uploads assets, changes media bundles, and re-associates the same media entities — preserving node references and metadata.

This module can be disabled and uninstalled once the migration is complete.

## Documentation

For detailed information on the migration workflow, please refer to:
https://docs.acquia.com/acquia-dam/how-migrate-drupal-local-media-acquia-dam

## Requirements

- The `acquia_dam` module must be enabled and the site authenticated with Acquia DAM.
- Controlled vocabulary values referenced by mapped metadata fields must be synced to DAM before migration (see `sync-vocabulary` below) so metadata isn't silently dropped.

## Configuration

The migration can be run through the multi-step web wizard at **Administration > Configuration > Media > Acquia DAM > Drupal to DAM Migration**:
`/admin/config/acquia-dam/drupal-to-dam-migration`

The wizard walks through: selecting core media types → mapping DAM metadata fields → reviewing the summary → executing the migration.

## Drush Commands

```sh
# Sync controlled vocabulary values from Drupal to DAM
drush acquia-dam:sync-vocabulary
drush ad:sv  # Short alias

# Store media type mappings and queue all eligible media items
drush acquia-dam:queue-migration
drush ad:qm

# Process items from the migration queue (batch API)
drush acquia-dam:process-migration --batch-size=50
drush ad:pm

# Run the full migration in one command (vocab sync + queue + process)
drush acquia-dam:migrate --batch-size=50 --skip-vocabulary-sync
drush ad:m

# Display migration status and per-media-type progress
drush acquia-dam:migration-status
drush ad:ms

# Retry failed uploads (retained as a no-op; retries are automatic, up to 3 attempts per item)
drush acquia-dam:retry-failed-uploads
drush ad:rfu

# Reset the migration queue and progress
drush acquia-dam:migration-reset
drush ad:mr

# Clear stored migration configuration
drush acquia-dam:migration-clear-config
drush ad:mcc
```

**Options:**
- `--batch-size`: Items to process per batch operation (default: 50).
- `--skip-vocabulary-sync`: Skip the automatic vocabulary sync step in `acquia-dam:migrate`.

## Recommended Workflow

1. **Sync vocabularies** so metadata values exist in DAM:
   ```sh
   drush ad:sv
   ```
2. **Queue** all eligible media items:
   ```sh
   drush ad:qm
   ```
3. **Process** the queue in batches:
   ```sh
   drush ad:pm
   ```

Or run the whole thing in one command:

```sh
drush ad:m
```

Check progress with `drush ad:ms` and monitor logs with `drush ws` (filter by type `acquia_dam_migration_tools`). After a successful migration, **back up your database before** running it; verify media displays correctly, then uninstall the module: `drush pmu acquia_dam_migration_tools`.

## Architecture

Processing is orchestrated by the batch API via `MigrationProcessBatch` (static callbacks, `src/Batch/MigrationProcessBatch.php`), with the `MediaMigrationQueueWorker` plugin (`src/Plugin/QueueWorker/MediaMigrationQueueWorker.php`) handling individual items. Queue management, mapping and metadata-mapping helpers live under `src/Services/` (`MigrationQueueService`, `MigrationMetadataMapper`).

Migration state and progress are tracked in Drupal State (e.g. `acquia_dam.migration_queue_state`, `acquia_dam.migration_process_finished`, `acquia_dam.migrated_data`), and migrated media type mappings are stored in the `acquia_dam_migration_tools.migration_preferences` config object.
