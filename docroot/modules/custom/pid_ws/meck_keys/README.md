# Meck keys and settings (meck_keys)

One admin page, **Configuration > Meck Components > Keys and settings**
(`/admin/config/meck-components/keys`), where any Meck component keeps the keys and site settings
it needs. The module also adds the **Meck Components** section to Configuration.

- **Never exported.** Values live in the database key/value store (collection `meck_keys`), not in
  configuration, so `drush cex` never writes them to the repository. The key/value store is used
  directly (not State), so values are not copied into the State cache. Database dumps do contain
  them: treat dumps as secret.
- **Hidden after entry.** Keys are password fields. The page only says **Set** (with the date it
  was saved) or **Not set**. Leave a field empty to keep the saved value; tick **Clear the saved
  value** to remove it. Saved and entered keys are never put in form defaults, messages, errors,
  logs or exceptions.
- **Permission:** *Administer Meck keys and settings* (`administer meck keys`, restricted).
- Uninstalling the module forgets every value.

## For component developers

Register entries with `hook_meck_keys_info()` (see `meck_keys.api.php`), then read them with:

```php
$store = \Drupal::service('meck_keys.store');
$store->has('mymodule.api_key');
$store->get('mymodule.api_key');   // string|null
$store->set('mymodule.api_key', $value); // empty keeps the saved value
$store->clear('mymodule.api_key');
```

Ids are `module_name.key_name`. `secret: FALSE` makes a plain setting (text field that shows its
value). A `validate` callback returns a plain-words error that never quotes the value.

First user: Hero search 1.3.0 (`meck_hero_search.ga4_key`, the GA4 service-account key).
