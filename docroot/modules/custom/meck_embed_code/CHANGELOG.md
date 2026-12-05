# Changelog

## 1.0.1 – Dec. 5, 2026

- Fix: the install's search for scripts used a literal `&lt;` in SQL, which
  Drupal refuses (";"); it now uses placeholders. Update 10002 runs the move
  again.

## 1.0.0 – Dec. 5, 2026

- New **Embed code** component (Meck Components): code pasted in a plain text
  box and output exactly as saved, scripts included, so CKEditor never
  strips it.
- Permission "Add and edit embed code" (restricted): Administrators,
  Developers and Webmasters. Anyone else does not see the block in Layout
  Builder's list and sees the code read-only.
- On install (and update 10001), every Meck Text block whose text holds a
  `<script>` (the widgets copied from the live sites, County form embeds) is
  turned into an Embed code block in its place, on node layouts and content
  type default layouts, as a new revision.
- `scripts/meck-www-sync.php` puts County form embeds in Embed code blocks.
