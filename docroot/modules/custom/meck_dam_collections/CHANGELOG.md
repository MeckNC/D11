# Changelog

## 1.1.0 – Dec. 12, 2026

- New: one site per environment receives the Acquia DAM webhooks and passes each event on to
  every other site (Mike, Dec. 12: County receives). The receiver is the meck_keys parent site
  (County) unless `relay_role` says otherwise. Events go to `POST /meck-dam-collections/relay`,
  signed (HMAC-SHA256 over time and body) with the shared key `meck_dam_collections.relay_key`
  and refused after 5 minutes; relayed events are never relayed again. Each site then runs
  Acquia DAM's own webhook processing for its media (when acquia_dam_webhooks is on there) and
  re-reads its collections that hold the file. Sites that miss an event catch up at their next
  scheduled check. See README.md, "Webhooks for every site".

## 1.0.0 – Dec. 12, 2026

- New (Mike, Dec. 12): keeps a copy of the Acquia DAM collections that Document List and Photo
  Gallery blocks list. A picker by title that stores the collection ID; complete reads only
  (`acn:({title})`, every page, count checked); released and not expired files; cache tags
  `meck-dam-collection:{id}` and `acquia-dam-asset:{id}`; scheduled checks (cron, queue
  `meck_dam_collection_sync`, `scripts/meo-dam-collections-sync.sh`); collections holding a file
  read again after a DAM webhook for it; status page and `drush mdc-sync`, `mdc-status`,
  `mdc-find`. See README.md.
