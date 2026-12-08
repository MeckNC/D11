# Mecklenburg County D11 Storybook

Meck colors, gradients, typography and buttons, and the D11 components as Drupal renders them
(replaces the D9 "meck" theme Storybook, Dec. 8, 2026). It is published at `/storybook/` on the
D11 sites (`docroot/storybook`, built from here) and loads the components' CSS and JavaScript from
the site it is on, so it always matches the deployed code.

- **Foundations** (`stories/foundations`): read from `fixtures/foundations.json`, County's Meck
  Colors, Meck Typography and Meck Buttons settings. `static/meck/*.css` are the CSS files those
  modules generate.
- **Components** (`stories/generated/components`): one story per Layout Builder block, up to three
  real samples from Stage pages (`fixtures/blocks.json`).
- **Building blocks** (`stories/generated/building-blocks`): Single Directory Components with the
  example values in their `component.yml` (`fixtures/templates.json`).

`stories/generated` is written by `npm run stories` (part of `npm run build`); don't edit it.

## Build

The **Build Storybook** GitHub Actions workflow installs, builds and opens a pull request with
`docroot/storybook`. Locally: `npm install && npm run build` (Node 20+), or `npm run storybook` for
the dev server (components then need a D11 site at the same address for their CSS).

## Refresh the samples

1. On Stage, run `scripts/fixtures/render-blocks.php` with `drush php:script` on every site and
   `scripts/fixtures/render-county.php` on County. Both write to `/shared/logs/sb/`.
2. Copy that folder here and run `python3 scripts/fixtures/make-fixtures.py <folder>`.
3. Build.
