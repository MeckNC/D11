These are selected quick notes for developers and administrators of the settings
form.

They are considered too small for a change record. See:
* The [list of change records](https://www.drupal.org/list-changes/samlauth)
  for (more info about) larger changes.
* The [release notes on drupal.org](https://www.drupal.org/project/samlauth/releases).

And developers extending code may want to check [COMPATIBILITY.md](COMPATIBILITY.md).

8.x-3.17:

* Code: fixes for custom classes that extend this module's classes and broke
  in 3.15. See [COMPATIBILITY.md](COMPATIBILITY.md) for details.
  - Return types that were added to overridable methods in 3.15 are removed.
  - Injected services are untyped properties again.
  - The two SamlController constructor arguments added in 3.15 are optional.
    Not passing them is deprecated.
  - SamlController::getUrlFromDestination() is restored (deprecated), as is
    the unused UserSyncEventSubscriber::$config property.
* Code: SamlController accepts any class for the `access_check.csrf` service.
  (3.15 caused a TypeError if another module replaced this service.)
* Behavior: tokens in `login_redirect_url` / `logout_redirect_url` are replaced
  after login / logout has finished, again. (3.15 replaced them before
  redirecting to the IdP, so e.g. `[current-user:uid]` did not work.) A
  configured URL containing tokens is not sent to the IdP as RelayState; the
  default destination is sent instead.

8.x-3.16:

* Behavior: The process of linking a new IdP login to a Drupal user account
  does stricter comparison. Before, comparison was done on the basis of the
  database collation, which could yield 'accent-insensitive' matches. From now,
  the comparison for matching username/email is case-insensitive but otherwise
  does not treat any characters as equivalent. The samlauth_user_fields
  submodule compares case-sensitively. Any fallout (false negatives in matching
  non-ASCII characters) will likely need to be mitigated through custom code,
  tweaking the character set used in SAML messages (if possible), or filing
  an issue in the module's issue queue.

8.x-3.15:

* POSSIBLY INCOMPATIBLE Behavior/code: /saml/logout now redirects to a
  confirmation form, unless a CSRF token is present. It is possible that this
  breaks some logout-related custom code / templates (just like Drupal Core
  10.3 did). See [Change Record](https://www.drupal.org/node/3636269).
* POSSIBLY INCOMPATIBLE Configuration: `security_reject_replayed_assertions`
  denies login if the assertion ID in a SAMLResponse was seen before. True by
  default: the added security is estimated to outweigh a low risk of breakage.
  Disable this (add value FALSE) if logins fail with logs mentioning "possible
  replay attack".
* Behavior: /saml/login and /saml/logout are now language aware paths. The
  post-ACS redirect destination (whether from the 'destination' URL parameter,
  the `login/out_redirect_url` configuration or the default destination) is now
  always propagated through the SAML conversation (via the RelayState URL
  parameter), retaining its (language) modifications until after login.
  - The default for /saml/login is the standard user page /user/UID, as before.
    Paths with a language prefix (/LANGCODE/saml/login) behave slightly
    differently: they redirect to /LANGCODE/user - which normally redirects to
    /LANGCODE/user/UID immediately. So there's one extra HTTP query/response on
    login, similar to how the standard Drupal login form behaves.
  - The `error_redirect_url` value still has no URL prefixes applied.
* Code: public SamlService::getRedirectUrl() added. (For use by any login/logout
  route logic. Logic was moved from / is called from SamlController.)
* Configuration: samlauth_user_fields: new option
  `samlauth_user_fields.mappings:multiple_values` updates user fields that can
  hold multiple values with _all_ values of the mapped SAML attribute(s).
  Enabled on new installations; existing installations keep old behavior
  (check/update only the first SAML attribute's value, against any field value).
  - If all attributes sent from the IdP (and used by the `samlauth_user_fields`
    module) are single-value, this option can safely be enabled without causing
    changes. The option (and its old value 'disabled') will likely be
    deprecated in the future.
  - Custom event subscribers that have extended UserFieldsEventSubscriber
    should be audited for impact, before enabling this option. (E.g. if
    `getUpdatableAttributeValue()` was overridden, check if
    `getUpdatableAttributeValues()` now needs to be overridden too.)
  - "Use for linking" also follows this option: matching is done using the same
    values that would be updated (i.e. "all the attribute's values" is the
    default for new installations).
* Logging mentioned at 3.13 is now actually enabled on new installations.

8.x-3.14:

* Code: SamlauthEvents::LIBRARY_CONFIG_ALTER event was added. See [README](README.md).
* Configuration: `sp_entity_id` can now contain the literal value
  `[site:base-url]`, to be replaced by the site's base URL. This can be useful
  to distinguish Entity IDs per deployment environment, without having to
  rewrite config. (No other 'token' substitution is supported.)

8.x-3.13:

* Logging: partial revert of 3.12: samlauth_user_roles now does not log unknown
  IdP role values anymore for existing installations. This logging is now
  configurable, and (PLANNED) enabled on new installations. To be warned when
  your IdP sends unknown roles on exising installations: configure
  `samlauth_user_roles.mapping:log_unknown` to be true.

8.x-3.12:

* Login / logout behavior:
  - The $return_to parameter to SamlService::login() / ::logout() can be a
    relative path. (This makes it more consistent with `login_redirect_url` /
    `logout_redirect_url` values.)
  - Valid RelayState parameter from IdP is always honored / cannot be
    overridden by setting a 'destination' parameter in hook_login() anymore.
    ([Change Record](https://www.drupal.org/node/3562907))

* Logging: samlauth_user_roles now logs a warning if a 'role value'
  received from the IdP cannot be mapped to a Drupal role. (This was -probably-
  always intended, but never done before.)

8.x-3.11:

* Login behavior:
  - Linking to an existing already-linked user is disallowed (again, as was
    the case with externalauth < 2.0.3).
  - Fixed linking to email address for logins where name is known.

8.x-3.10:

* Added /saml/reauth route. (No further documentation provided; expected to
  only be useful for testing.)

* SamlService::getAttributes() adds the NameID sent in the login response to
  the returned value, as a single-value array keyed by the value "!nameid".
  This is not expected to cause issues because the return value already was
  overloaded / did not _just_ contain a single copy of all attribute values.

* Initial setup improvements:
  * Metadata can be generated with only SP data configured.
  * Errors are logged in case of invalid metadata XML.
  * URL argument /saml/metadata?check=0 to view metadata anyway, if invalid.

* UI: config screen split in two; "SAML communcation" vs "the rest" (including
  SAML attributes), because things were just getting too big. No config
  changes here; both screens still save to the same configuration object.

* Configurable menu titles are properly translatable using config translation.

* Configuration: Added login_link_title (string), to show link to /saml/login
  on user login form. NOTE: there was a short-lived login_link_show (boolean)
  setting that also had to be enabled, but that was removed later.

* Configuration: Added login_auto_redirect (boolean), to automatically redirect
  /user/login to the IdP always.

* Configuration: Added login_error_keep_session (boolean, default true for new
  installs) to keep SAML logout (/saml/logout) working after successful SAML
  authentication followed by Drupal login failure.

* Configuration: values for sp_private_key / sp_x509_certificate /
  sp_new_certificate / idp_cert_encryption / idp_certs (sequence of strings)
  could already contain relative paths after "file:", but the edit form
  produced an error for them. The error is fixed.

* Configuration: drupal_login_roles / map_users_roles have zero values properly
  removed when saved through the UI. There's no behavior change, but exported
  config may show differences.

* Configuration: map_users_roles are retroactively defined as "must not contain
  the values 'anonymous' or 'authenticated'" (which was never possible through
  the configuration screen) -- except the new special one-element array value
  ['anonymous'], which now means "allow all Drupal users to be linked".

8.x-3.9:

* After processing login/logout, the ACS/SLS endpoints now refuse to redirect
  to URLS deemed unsafe. New configuration bypass_relay_state_check added, to
  enable reverting to the 8.x-3.8 behavior. It will disappear in the next major
  version. If your IDP sets the RelayState to an 'external' URL in their
  login / logout responses:
  * revert the behavior using the config option / setting only if you must;
  * longer term: either be sure that the corresponding hostnames are mentioned
    in the 'trusted_host_patterns' setting (see settings.php), or code your
    own solution if that's really impossible (see
    SamlController::ensureSafeRelayState()).

8.x-3.6:

* Fixed possible information disclosure caused by hardcoded (settings.php)
  configuration being saved into active (database) config. See
  https://www.drupal.org/node/3284901 about who is vulnerable / how to fix.

8.x-3.5:

* Some more error messages are now properly translatable.

8.x-3.4:

* Configuration: security_allow_repeat_attribute_name added.

8.x-3.3:

* Configuration: security_metadata_sign, security_nameid_encrypt,
  security_nameid_encrypted, security_encryption_algorithm added. (These
  settings were added to complete the known configurable options, not to cover
  any outstanding request / issue.)

* Configuration: sp_cert_folder has been removed. sp_private_key,
  sp_x509_certificate, (new) sp_new_certificate, idp_certs and
  idp_cert_encryption can now hold values with a 'file:' and 'key:' prefix
  (followed by respectively an absolute filename and an entity ID of a 'Key'
  entity, instead of the full contents of a key/certificate).

* Configuration: idp_x509_certificate, idp_x509_certificate_multi and
  idp_cert_type have been removed. idp_certs and idp_cert_encryption have been
  added (with the idp_x509_certificate value moving to idp_certs and
  idp_x509_certificate_multi moving to either idp_certs or idp_cert_encryption).

* SamlService::$samlAuth was changed into an array. (This is not considered
  part of the interface. SamlService::getSamlAuth(), which should be used for
  getting this object, is still backward compatible.) Passing the new argument
  to getSamlAuth() is recommended if you don't want keys to be read
  unnecessarily.

8.x-3.2:

* Some SamlService::acs() code was split off into linkExistingAccount().
