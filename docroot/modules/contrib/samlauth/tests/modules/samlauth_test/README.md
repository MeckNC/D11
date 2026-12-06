This directory contains samlauth configuration used while testing the samlauth
module. Do not use this metadata and/or key pair in your real service provider
if you care about security. It's just not a good idea.

This test module is NOT USED by automatic CI runs. Its current code (in
event subscriber and hooks in .module) was created to be used during
manual runs:
- set state value 'samlauth_test_urltostring_mask'
- run tests, which will make a specific code 'pollute' the render context
- observe that protection against fatal errors is still in place.

Nowadays (after https://www.drupal.org/project/samlauth/issues/3486925 was
merged), this test likely never fails anymore, because executing just
`Url::fromRoute('<front>')->toString();` likely does not cause an exception
anymore.
TO DO:
- Reassess exactly what https://www.drupal.org/project/samlauth/issues/3486925
  changed.
- Change or remove this test code.
- Adjust https://www.drupal.org/project/samlauth/issues/3232577 accordingly.
