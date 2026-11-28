Removes what was left of Acquia Site Factory, which the county no longer uses. MEO Stage and production deploy with the GitHub Actions workflow instead.

- Removed the Azure Pipelines definitions (`.azure-pipelines`), `scripts/azure` and the `scripts/manual-deploy-*.sh` scripts.
- Removed the Site Factory hooks that only ran there: `factory-hooks/db-update`, `factory-hooks/post-install` and `factory-hooks/post-site-install`.
- README and the Stage notes no longer point to them.

Kept: `factory-hooks/pre-settings-php`, `post-settings-php` and `post-sites-php`, which MEO still loads for settings (includes, memcache and secrets).

No code or configuration that runs on the sites changes.
