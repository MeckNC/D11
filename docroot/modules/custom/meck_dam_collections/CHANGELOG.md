# Changelog

## 1.0.0 – Dec. 12, 2026

- New (Mike, Dec. 12): keeps a copy of the Acquia DAM collections that Document List and Photo
  Gallery blocks list. A picker by title that stores the collection ID; complete reads only
  (`acn:({title})`, every page, count checked); released and not expired files; cache tags
  `meck-dam-collection:{id}` and `acquia-dam-asset:{id}`; scheduled checks (cron, queue
  `meck_dam_collection_sync`, `scripts/meo-dam-collections-sync.sh`); collections holding a file
  read again after a DAM webhook for it; status page and `drush mdc-sync`, `mdc-status`,
  `mdc-find`. See README.md.
