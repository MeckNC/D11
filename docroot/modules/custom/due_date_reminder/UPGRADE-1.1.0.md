# Upgrading Due Date Reminder 1.0.x → 1.1.0

1. Back up the site (database + code).
2. Replace `web/modules/custom/due_date_reminder` with the 1.1.0 folder.
3. `drush cr`. (`drush updb` is safe but there is nothing to run: no update hook, no config keys renamed.)
4. Check one page with a Due date reminder.

## What changes for editors

- "Pay button text/link" is now **Primary button text/link**; "Second link text/Second link" is now **Secondary button text/link**. Saved values stay; how the buttons look does not change.
- **Details** and **If you are late** use CKEditor 5, default format **Full HTML**. Editors without Full HTML permission get their first allowed format (for example Basic HTML).

## Existing content

- Blocks saved by 1.0.x keep plain text. On the page they render as before (a `div.ddr__details` wrapper is added around Details).
- When an editor opens such a block, the text is shown in the editor as the same paragraphs and lists, with a note. Saving the block stores it as rich text from then on.
- Nothing is converted in bulk, so there is no risk of mass changes on update.

## Rolling back

Put the 1.0.1 folder back and `drush cr`. Blocks not re-saved under 1.1.0 are unaffected. Blocks saved under 1.1.0 hold `{value, format}`; 1.0.1 cannot print that and the page shows an error, so before rolling back re-save those blocks with empty Details/If you are late, or plan to re-enter the text.
