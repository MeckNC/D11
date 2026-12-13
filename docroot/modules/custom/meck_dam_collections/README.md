# Meck DAM Collections

Lets a component list an Acquia DAM (Widen) collection and follow it: an
editor picks the collection once, then adds, removes and replaces files in
Widen, and the website follows without anyone editing the block again.

Used by **Document List** (1.7.0, "Documents: An Acquia DAM collection")
and **Photo Gallery** (collection source).

## How it works

- **Picking.** The block's collection field suggests collections by title
  (all 991 global collections, read from `GET /v2/collections`, cached 15
  minutes). The block stores the collection's **ID**, so renaming the
  collection in Widen does not break it.
- **Reading.** A collection's files are read the way Widen links them from the
  collection itself: `GET /v2/assets/search?query=acn:({title})`, 100 a
  page, every page (checked live: 1,370 files in 14 pages, about 5 seconds).
  The current title is looked up by ID first. The site keeps a **copy**
  (key-value store `meck_dam_collections.snapshots`); visitors are served
  from that copy, so they never wait for the DAM and no DAM credentials or
  calls reach the browser.
- **Publishing only complete reads.** A new copy replaces the old one only
  when every page was read and the number of files matches the DAM's total.
  A failed or partial read keeps the last good copy (and is retried, waiting
  longer after each failure, up to 12 intervals). A collection that is
  confirmed empty clears the list; one the DAM no longer lists (deleted, or
  not shared with the site's DAM user) is published as empty and flagged.
- **What visitors see.** Only files that are released and not expired
  (`released_and_not_expired`), titled with their file name, linking to the
  original file of the current version
  (`https://mecknc.widen.net/content/{code}/original/{file}?v={version}`).
  No media entities are created, so there are no duplicates, and removing a
  file from a collection never deletes anything in Drupal.
- **Caching.** Listings carry `meck-dam-collection:{id}` and each file's
  `acquia-dam-asset:{id}` tag. A changed copy invalidates both (an unchanged
  read invalidates nothing). Purge (`purge`, `acquia_purge`) passes core
  cache-tag invalidations on to Varnish, so anonymous visitors get the change
  without clearing the site cache.

## When a listing changes

| Change in Widen | Picked up by | How fast |
| --- | --- | --- |
| An existing file added to or removed from the collection | Scheduled check (membership is compared, not dates) | Within the sync interval (5 minutes with the scheduled job below) |
| Metadata, a new version, release or expiration date, deletion | DAM webhook for that file (on the receiving site, then relayed; see Phase 2) and the scheduled check | Seconds with webhooks, else the interval |
| A new upload added to the collection | Scheduled check | Within the interval |
| The collection renamed | Scheduled check (looked up by ID) | Within 15 minutes |
| The collection deleted or emptied | Scheduled check | Within the interval |

The DAM sends **no event for collection membership** (the webhook events are
asset deleted, metadata value updated, version added, release and expiration
date updated, asset created), so additions and removals always come from the
scheduled check.

## Webhooks for every site

Acquia DAM allows only a few webhook registrations per account (the acquia_dam_webhooks README
states 10), shared by every site and environment. So only one site per environment registers:

1. **County receives.** acquia_dam_webhooks is enabled and registered on County only. After
   it accepts a delivery (its own signature check), this module re-reads County's affected
   collections and POSTs the event to `/meck-dam-collections/relay` on every other site of the
   environment (from `sites.php`, the `*.acquia-sites.com` address of each site folder; 8 at a
   time, 20-second limit).
2. **Every other site** checks the signature and age, answers 202, and after answering runs
   Acquia DAM's own processing for its media items (only if acquia_dam_webhooks is enabled on
   that site, without registering) and re-reads its collections that hold the file.
3. Sites that are down or miss an event catch up at their next scheduled check; failures are
   logged on County (channel `meck_dam_collections`).

Setup, per environment (Stage first):

- On County, Configuration > Meck Components > Keys and settings: set **DAM webhook relay key**
  to a random value of 32+ characters (`openssl rand -hex 32`). County saves it to the platform
  file, so every site of the environment reads the same key. Without it nothing is relayed and
  every relayed request gets 403.
- Register the DAM webhooks on County only (`drush --uri=<county> ad:wr`, with Mike's sign-off;
  it uses one of the account's registrations per environment). Do not register on other sites.
- A Stage database copied from Prod must not run `ad:wr --force` or `ad:wd`: that would change
  Prod's registration.
- `relay_role` in `meck_dam_collections.settings` can be `receiver` or `member` to override the
  automatic choice (County = the meck_keys parent site).

## Scheduling (Acquia)

A cache lifetime is not a sync. Collections are checked by:

1. **The scheduled job (recommended)**, every 5 minutes, in each environment
   (Acquia Cloud > environment > Scheduled jobs):

   ```
   bash /var/www/html/scripts/meo-dam-collections-sync.sh &>> /shared/logs/meo-dam-collections-sync.log
   */5 * * * *
   ```

   It runs `drush meck-dam:collections-sync` on every site; each site reads
   only its collections that are due.
2. **Drupal cron** (`meo-cron-all.sh`, every 30 minutes) does the same through
   `hook_cron` and the `meck_dam_collection_sync` queue. Without the job above
   changes still arrive, within 30 minutes.

The interval is `meck_dam_collections.settings:sync_interval` (seconds,
default 300, minimum 60):

```
drush cset meck_dam_collections.settings sync_interval 300 -y
```

### DAM API load

Per site and interval: the collection list once per 15 minutes (10 calls for
991 collections) plus, for each collection a block uses, one call per 100
files. The median collection holds 12 files (1 call); the largest 1,370 (14
calls). A site with 10 collections of normal size makes about 10 calls every
5 minutes. Each site reads its own collections; a collection used on several
sites is read by each of them (Phase 2's relay can carry one read to all).

## Commands

```
drush mdc-sync                 # sync the collections that are due (what cron does)
drush mdc-sync --all           # sync every collection a block uses, now
drush mdc-sync <collection-id> # sync one collection now
drush mdc-status               # collections in use: files, last good read, last problem
drush mdc-find "usdc reports"  # find a collection's ID by title
drush queue:list | grep meck_dam_collection_sync
```

Status page: **Configuration > Media > DAM collections**
(`/admin/config/media/meck-dam-collections`, permission "View the DAM
collection sync status").

## Troubleshooting

- **A list is empty right after picking the collection.** The block reads the
  collection when it is saved; if the DAM did not answer, the next scheduled
  check fills it. `drush mdc-sync <id>` shows the result.
- **A change in Widen does not show.** `drush mdc-status`: if "last good read"
  is old and there is a problem, the DAM is failing for this site (check that
  the site is connected to Acquia DAM, Configuration > Acquia DAM). If the read
  is recent, check that the file is released and not expired.
- **The page still shows the old list for visitors.** `drush p:queue-browse`
  (purge) should show the invalidated tags; `drush p:queue-work` sends them.
- **Recovery.** Copies are content: a cache rebuild keeps them. To read a
  collection from scratch: `drush mdc-sync <id>`.
