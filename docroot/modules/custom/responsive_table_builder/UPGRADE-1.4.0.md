# Upgrading to 1.4.0

1.4.0 adds "Import from an Excel or CSV file" to the table builder. There is
no new entity, media type, field, config or database schema, and no update
hook.

## Steps (Acquia Cloud IDE or any Drupal 10.3+ / 11 site)

1. Back up the current module folder (for example
   `docroot/modules/custom/responsive_table_builder`).
2. Delete that folder and unzip `responsive_table_builder.zip` in
   `docroot/modules/custom/`, so you again have
   `docroot/modules/custom/responsive_table_builder/`. Deleting first
   avoids leftover files.
3. Run `drush cr`.
4. Optional: `drush updb` reports no pending updates; running it is harmless.
5. Commit the folder (including `libraries/sheetjs/`) and deploy as usual.

## Check

Edit a page or block with a Responsive Table, open **Paste or import from a
spreadsheet**, and confirm the **Import from an Excel or CSV file** box is
there.

## Notes

- `libraries/sheetjs/xlsx.core.min.js` is SheetJS Community Edition 0.20.3
  (Apache-2.0, license in `libraries/sheetjs/LICENSE`). It is served from the
  module; no CDN or Composer package is needed.
- The script is loaded on demand from the module path, so it is not part of
  Drupal's JS aggregation. If a Content Security Policy is in place, `self`
  scripts must be allowed (they already are for Drupal core).
- Rolling back: restore the 1.3.2 folder and run `drush cr`. Tables saved
  with 1.4.0 use the same data format and stay valid.
