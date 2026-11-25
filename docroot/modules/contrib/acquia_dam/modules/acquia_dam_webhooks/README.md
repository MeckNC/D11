# Acquia DAM Webhooks

Provides real-time synchronization between Acquia DAM (Widen) assets and Drupal media entities. Sends immediate notifications when assets are created, updated, or deleted, keeping content in sync without waiting for cron.

## Documentation

For detailed configuration and usage information, please refer to:
https://docs.acquia.com/acquia-dam/how-do-i-use-webhooks-feature-acquia-dam-drupal-module

## Requirements

- The `acquia_dam` module must be enabled and the site authenticated with Acquia DAM.
- The site must be reachable via a publicly accessible HTTPS URL (webhook delivery and signature validation require a public endpoint; `localhost` is not supported).

## Configuration

Configure the module at **Administration > Configuration > Media > Acquia DAM > Webhooks**, or:
`/admin/config/acquia-dam/webhooks` (requires the **Administer Acquia DAM** permission).

- Enable **webhook management** to have cron verify/repair registrations at the configured **health check frequency** (default: 1 day).
- Select the webhook event types to register.
- When **Asset created** is selected, configure automatic media creation (allow-all, or restrict by DAM asset group / media type).

> **Note:** Acquia DAM limits each account to **10 webhook configurations**. Prefer registering only essential events and register in production environments to avoid exhausting the shared account limit.

## Webhook Delivery

The receiver endpoint is `POST /acquia-dam/webhook`. Incoming requests are HMAC-authenticated using per-event-type secrets stored in Drupal State, so the raw request body must reach Drupal unmodified (no proxy/CDN rewriting).

## Drush Commands

```sh
# Register webhook configurations with DAM (find-or-claim strategy)
drush acquia-dam:webhook-register
drush ad:wr  # Short alias

# Deregister all webhooks and clear stored State/config
drush acquia-dam:webhook-deregister
drush ad:wd

# Reconcile stored webhook IDs with DAM (re-register missing)
drush acquia-dam:webhook-sync
drush ad:ws

# Ping each registered webhook to verify delivery URL reachability
drush acquia-dam:webhook-ping
drush ad:wp

# Display local webhook registration status (no API calls)
drush acquia-dam:webhook-status
drush ad:wst
```

**`webhook-register` options:**
- `--force`: Re-register even if a webhook ID is already stored (replaces the existing registration).
- `--essential`: Register only the 3 essential events (`asset_deleted`, `asset_metadata_value_updated`, `asset_version_added`).
- `--all_events`: Register all event types.
- `--type=evt1,evt2`: Register a comma-separated list of specific event types.

```sh
# Example: re-register after copying a database between environments
drush ad:wr --force
```

## Webhook Events

| Event | Processing | Registration |
|-------|-----------|--------------|
| `asset_deleted` | Inline | Essential |
| `asset_metadata_value_updated` | Inline | Essential |
| `asset_version_added` | Inline | Essential |
| `asset_expiration_date_updated` | Inline (when enabled) | Optional |
| `asset_release_date_updated` | Inline (when enabled) | Optional |
| `asset_created` | Background queue | Optional |

- **Essential events** directly affect content already in Drupal and are processed synchronously within the HTTP request (no cron needed).
- The two **optional date events** affect existing media in real time when enabled; when disabled, the parent module applies those changes via cron polling.
- **`asset_created`** fires for every upload in the DAM account and is processed through the background queue (`acquia_dam_webhook_asset_create`). Prefer the Acquia DAM Bulk Asset Import feature when importing many assets.

When the module is disabled or uninstalled, all webhook configurations are automatically deregistered and stored IDs/secrets are cleared from State.
