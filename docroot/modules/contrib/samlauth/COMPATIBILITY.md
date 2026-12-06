## Code compatibility notes for developers (and maintainer)

In v(8.x-)3.x:

This module does not have official interfaces for its service(s), but tries to
make a reasonable effort to not break compatibility until version 4, for custom
code that overrides them. Discussion about this topic is welcome in the issue
queue.
Specifically:
* SamlService:
  * It is expected that people extend SamlService instead of fully
    reimplementing the code, and call parent::__construct() from their
    constructor. This enables a.o. adding new public methods and optional
    service / method parameters.
  * Added service parameters are optional and produce deprecation notices.
    * This was broken July 2026, but fixed before the next release (v3.15)
  * Type specifications have been added to method arguments over time, where
    passing different types would be very unrealistic. Return values have not
    been typed yet, as that would break inheritance, and argument types have
    generally not been 'broadened'.
    * v3.15 added return types to setKeyRepository() and to methods of other
      classes (event subscribers, events, SamlController,
      LoginLogoutMenuLink, UserVisibleException). These were removed again in v3.17.
  * Injected services are untyped properties, so that extending classes can
    redeclare them. (They were typed in v3.15 only.)
    * Inheritance was broken in v3.12 (December 2025) for doLogin() +
      reformatConfig(), to suppress warnings from PHP >8.4,
    * and in v3.8 (September 2022) for linkExistingAccount(), to fix a bug,
    * and in [October 2026](https://git.drupalcode.org/project/samlauth/-/commit/b63492ff8b6ca4d62b37a9a1e3f4629e008f2d90)
      (pre-v3.15), a method that was introduced in [July 2026](https://git.drupalcode.org/project/samlauth/-/commit/daf51a04c0b0b837cd92d3935ad849f90910d075)
      (post-v3.14) was fully deleted / renamed.
* SamlController:
  * Controllers are generally not expected to be extended, but this is one is
    fairly heavy on logic, so some effort is made to keep it compatible with
    extending code (i.e. not break existing public/protected methods).
  * Code has been moved from the controller into new SamlService methods. This
    should not cause breakage for SamlService subclasses (except, see v3.15 changelog).
  * Constructor arguments added in v3.15 are optional since v3.17 and produce
    deprecation notices when missing.
  * getUrlFromDestination() was removed in v3.15, and restored as a deprecated
    method in v3.17.
* UserFieldsEventSubscriber (and UserRolesEventSubscriber):
  * Contains protected methods that are not used anymore, but are kept until v4
    to not break extending classes.
  * v3.15 introduces a new config option that may warrant rewrites of classes
    that extend UserFieldsEventSubscriber (i.e. calling newer methods); see
    changelog.
* Other event subscribers: don't contain much functionality in protected
  methods, so it is not expected that these are extended.
* Plugins: when deprecated, kept until next major version.
* Administration forms: no 'contract'; these might be fully rewritten.
