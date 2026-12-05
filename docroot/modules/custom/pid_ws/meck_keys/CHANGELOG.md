# Changelog

## 1.3.0 – Dec. 4, 2026

- **The parent site edits keys for every site.** On the Meck regions parent
  site (County), Keys and settings is open: what is saved there goes to a
  shared file beside secrets.settings.php
  (`/mnt/files/<group>.<env>/meck-keys.platform.json`, set as
  `$settings['meck_keys_platform_file']` in global.settings.php), which every
  site in the environment reads and which wins over secrets.settings.php.
  "Clear" there sends every site back to the secrets.settings.php value.
- Every other site's page is read-only ("Managed on the parent site").
- `$settings['meck_keys_parent'] = TRUE|FALSE` overrides which site is the
  parent. Without the shared file (local, CI) the page works as before.
- Values are never shown, logged or put in messages, as before.

## 1.2.1 – Nov. 30, 2026

- Keys and settings: each key sits in its own rounded box, and "Not set."
  is shown in red with a red bar beside it, so missing keys stand out.

## 1.2.0 (Nov 26, 2026)
- Keys and settings page: one tab per component (vertical tabs) instead of a long list of open sections. Field names and saved values are unchanged.

## 1.1.0 (Nov 24, 2026)
- New: environment values. `$settings['meck_keys']['<store id>'] = '...';` in settings.php, normally in the environment's `/mnt/files/<group>.<env>/secrets.settings.php`, which `factory-hooks/post-settings-php/secrets.php` loads on every site. A value set there wins over the site database, so every site and every new install has it without anyone re-entering it. The file stays outside the repository.
- Keys and settings page: an environment value shows **Set for this environment (secrets.settings.php)**, and its field and Clear box are disabled. Saving the page never writes an environment value to the database.
- `KeyStore::environmentValue()`, `KeyStore::fromEnvironment()`, and `status()['environment']`.
- Template with every current store id: `docroot/sites/default/example.secrets.settings.php`.

## 1.0.0 (Nov 17, 2026)
- New: Configuration > Meck Components (section) > Keys and settings
  (`/admin/config/meck-components/keys`, permission `administer meck keys`, restricted).
- New: `meck_keys.store` service (`get`, `set`, `has`, `clear`, `status`, `definitions`) and
  `hook_meck_keys_info()` / `hook_meck_keys_info_alter()` so any Meck component lists its keys.
- Values in the key/value store (`meck_keys`), never in configuration; password fields, Set / Not
  set only, blank keeps the saved value, Clear checkbox, component validate callbacks.
- No configuration of its own; nothing to import or export.
