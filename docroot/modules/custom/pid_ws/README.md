# Layout Builder Hide

`meck_lb_hide` adds one checkbox, **Hide this component from visitors**, to every Layout Builder block form (Add block and Configure). There is no date.

The value is stored on that block placement as `1` or `0` under `additional.third_party_settings.meck_lb_hide.hidden`. Drupal 10.6 keeps per-block extras on the component `additional` array; this uses the same shape as section third-party settings.

- Visitors get no markup, so the page closes up around the gap.
- In Layout Builder the block stays put, marked with a dashed black-and-white outline, red diagonal stripes over the whole block (since 1.0.3; editor only, they do not block clicks or focus and are off in Windows high contrast) and a "Hidden" label (since 1.0.2 it is not dimmed, so its colors keep their contrast) (screen readers: "Hidden: visitors do not see this component"). Since 1.0.1 it keeps its own pencil: Configure, Move and Remove block. Hidden blocks vary by route, so the editor and visitor builds are cached apart.

Update or Add block writes the tempstore. Click **Save layout** before leaving the editor so the public page picks it up.

## Install

1. On the Mecklenburg sites this module's files sit at the root of `docroot/modules/custom/pid_ws/` (`meck_lb_hide.info.yml` there). The folders next to them (meck_cta, meck_datalayer, meck_fontawesome, meck_hero_search, meck_icon_card, meck_quick_links, meck_tabs) are other modules; an update replaces only this module's files.
2. `drush en meck_lb_hide -y && drush cr`
3. Or import config that contains `meck_lb_hide: 0` in `core.extension.yml` after the code is deployed.
