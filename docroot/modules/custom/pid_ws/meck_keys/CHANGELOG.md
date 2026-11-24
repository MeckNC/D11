# Changelog

## 1.0.0 (Nov 17, 2026)
- New: Configuration > Meck Components (section) > Keys and settings
  (`/admin/config/meck-components/keys`, permission `administer meck keys`, restricted).
- New: `meck_keys.store` service (`get`, `set`, `has`, `clear`, `status`, `definitions`) and
  `hook_meck_keys_info()` / `hook_meck_keys_info_alter()` so any Meck component lists its keys.
- Values in the key/value store (`meck_keys`), never in configuration; password fields, Set / Not
  set only, blank keeps the saved value, Clear checkbox, component validate callbacks.
- No configuration of its own; nothing to import or export.
