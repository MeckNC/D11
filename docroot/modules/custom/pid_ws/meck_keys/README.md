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

## Set once for every site (environment values, 1.1.0)

Keys typed on the page live in one site's database, so a reinstall or a new site starts empty.
To give every site in an Acquia environment the same values, set them in that environment's
secrets file, **outside the repository**:

```
/mnt/files/<AH_SITE_GROUP>.<AH_SITE_ENVIRONMENT>/secrets.settings.php
```

`factory-hooks/post-settings-php/secrets.php` loads it on every site. Start from
`docroot/sites/default/example.secrets.settings.php`, which lists every store id:

```php
$settings['meck_keys']['meck_reciteme.key'] = '...';
$settings['meck_keys']['meck_hero_search.ga4_key'] = file_get_contents('/mnt/files/<group>.<env>/ga4-service-account.json');
```

- A value set there wins over the site database. The page shows **Set for this environment**
  and disables that field and its Clear box.
- Never commit real values. On a local machine, put them in
  `docroot/sites/default/settings/local.settings.php`.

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
