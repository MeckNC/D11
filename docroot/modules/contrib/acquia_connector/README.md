# Acquia Connector

[Acquia cloud](https://docs.acquia.com/cloud-platform/onboarding) [1] enhances the Drupal experience by providing the support
and network services to operate a trouble-free Drupal website. Acquia cloud 
subscribers gain access to remote network services and documentation. Premium
subscriptions provide web-based support ticket management, as well as email and
telephone support.

These modules allow you to connect any Drupal 8.x site to Acquia Insight.

[1] https://docs.acquia.com/cloud-platform/onboarding

## Installation

Consult the [online documentation](https://docs.acquia.com/cloud-platform/onboarding/install) [2] for installation
instructions.

[2] https://docs.acquia.com/cloud-platform/onboarding/install

## Telemetry

The `acquia_connector.telemetry_service` service logs an anonymized inventory
of the enabled extensions so Acquia can see which modules and versions are in
use across the platform.

- Runs only on Acquia production environments.
- Sent automatically on `KernelTerminate`, **at most once every 24 hours**,
  and never from Drush or other CLI processes. A core lock serializes
  concurrent requests and the send time is recorded in State before logging,
  so duplicate reports are not possible.
- Reports enabled core and contrib modules, enabled themes and the install
  profile with their `info.yml` versions (`dev` when none is declared).
  Anything under a `custom/` directory is excluded.
- Reports whether the site is Composer-built: the envelope carries the
  Composer root package name (`composer`, e.g.
  `drupal/recommended-project`; `drupal/drupal` for the drupal.org tarball or
  a core git clone; `null` when the Composer runtime API is unavailable), and
  an `unmanaged` category repeats every non-core extension whose
  `drupal/<project>` package Composer did not install. The `project` key that
  drupal.org packaging writes into `info.yml` is used, so submodules resolve to
  their parent package; extensions without it fall back to their machine name.
- Written as compact JSON, one log line per category (`core`, `contrib`,
  `themes`, `profiles`, `unmanaged`) on the `drupal_module_statistics` channel
  at INFO level. Every line repeats the site identity and a shared `batch` id:

  ```json
  {"batch":"2026-10-13T06:00:00Z","site":"<hashed site uuid>","ah_site":"example","ah_env":"prod","drupal":"10.4.0","php":"8.3.12","composer":"drupal/recommended-project","category":"contrib","part":1,"parts":1,"items":{"acquia_connector":"4.2.0","pathauto":"1.13.0"}}
  ```

  Acquia truncates `drupal-watchdog.log` messages at 15,384 characters, so a
  category whose line would exceed 12,000 characters is split into numbered
  parts (`part` of `parts`).
- Installing or uninstalling an Acquia extension (name contains `acquia`,
  `lightning_` or `sitestudio`, or is `cohesion`) logs an immediate
  `acquia_extensions_installed` / `acquia_extensions_uninstalled` event with
  the same envelope and an `installed` / `uninstalled` category.
- Other Acquia modules can log their own events through
  `send(string $event_type, array $items_by_category, array $options = [])`;
  see the class documentation for the `interval`, `force` and `extra` options.
  The older `sendTelemetry()` method still works but is deprecated.
- State keys: `acquia_connector.telemetry.{event}.timestamp` (last send time)
  and `acquia_connector.telemetry.loud` (set to TRUE to make failures throw
  instead of being swallowed).

### `drush acquia:telemetry-send` (alias: `ac-ts`)

Sends the telemetry report immediately, bypassing the 24-hour gate and
restarting the window. This is the only way to send telemetry from the
command line.

```bash
drush acquia:telemetry-send            # Acquia production environments only
drush acquia:telemetry-send --force    # send from any environment
drush acquia:telemetry-send --dry-run  # print the lines without logging them
```

## Maintainers

These modules are maintained by developers at Acquia. For more information on
the company and our offerings, see <https://www.acquia.com/>

## Issues

Contact Acquia Support if you have support questions regarding your site.

If you have issues with the submodules included in the Acquia 
Connector package, you are also welcome to submit issues at
<https://drupal.org/project/acquia_connector> (all submitted issues are public).
