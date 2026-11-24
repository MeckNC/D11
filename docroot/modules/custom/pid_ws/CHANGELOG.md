# Changelog

## 1.0.3 – Nov. 19, 2026

The red diagonal stripes on hidden blocks are back, over the whole block
(Mike, Round 2, revised Nov. 19).

- Request (Mike): bring back the red diagonal lines that 1.0.0 showed on
  hidden blocks in Layout Builder, in a MeckNC red, covering the whole
  hidden block, keeping the 1.0.2 dashed outline, white ring, Hidden label
  and pencil.
- Change: a `::after` layer over the whole block (inside the 1.0.2 white
  inner ring), on top of the content: -45deg, 10px County 2020 Poppy Red
  (adjusted) #d93838 stripes with 10px clear between them (the 1.0.0 angle
  and width). `pointer-events: none` and nothing focusable, so clicks and
  keyboard focus reach the content and the pencil. The Hidden label is
  stacked above it (z-index 2); the pencil already is (core z-index 500).
- Mike's accepted choice: text under the stripes may read below 4.5:1 in
  the Layout Builder editor only. Visitors get no markup for hidden blocks.
- Padding stays at the 1.0.2 value (0.75rem). No opacity, no filter on the
  content (1.0.2 rule kept). The "Hidden" label stays #fff on #5d594d.
- Windows high contrast: the stripes are switched off; the dashed outline
  and the label use system colors (unchanged). Nothing animates.
- Unchanged: the dashed #000000/#ffffff outline, the label and its screen
  reader text, the pencil (Configure, Move, Remove block), visitors get no
  markup, the `route` cache context, and the saved flag
  `additional.third_party_settings.meck_lb_hide.hidden`. No PHP change, no
  update hook and no config changes.
- Replaces the first 1.0.3 build (Nov. 18, a striped ring inside the
  outline with 1.5rem padding), which was never installed.

## 1.0.2 – Nov. 17, 2026

Hidden components are no longer dimmed.

- Bug (accessibility review, Nov. 17): the 0.85 opacity on hidden blocks
  in Layout Builder blended the components' own colors, so text dropped
  below 4.5:1 (WCAG 1.4.3) in Recent air quality, Page not found feedback,
  Ordinance listing, Page feedback and Hero search. The light stripes behind the
  content (#f3f2f0) were also not a MeckNC color.
- Fix: no opacity and no background on the hidden block, so it reads the
  same as a visible block in Layout Builder. Hidden is shown
  without relying on color: a dashed outline plus the "Hidden" label.
  Screen readers still hear "Hidden: visitors do not see this component".
- Colors (WCAG 2.2 AA, MeckNC Colors only): outline County 2027 Black
  #000000 dashes on a County 2027 White #ffffff ring (on any background one
  of them is at least 4.58:1, so the outline is above 3:1 on light, dark and
  colored sections); "Hidden" label County 2020 Dark Grey #5d594d with
  white text (7.0:1). Windows high contrast uses system colors.
- Hide checkbox group in the tray: box #ffffff (was #fff7f7) and text
  County 2020 Black #333333 (was #1b1b1b), both MeckNC Colors.
- Unchanged: the pencil (Configure, Move, Remove block), visitors still get
  no markup, the `route` cache context, and the saved flag
  `additional.third_party_settings.meck_lb_hide.hidden`. No update hook and
  no config changes.

## 1.0.1 – Nov. 17, 2026

Hidden components keep their Layout Builder pencil.

- Bug (Mike, Nov. 17; IDE homepage News Listing and Events): a block set to
  "Hide this component from visitors" was hidden for visitors, but in Layout
  Builder it showed with no contextual pencil, so there was no Configure to
  un-hide it. Cause: the editor build wrapped the block in a plain container.
  Layout Builder puts the pencil (#contextual_links) and
  data-layout-block-uuid on the top of the component build, and only a
  themed block prints the pencil, so the container dropped it.
- Fix: in the editor the hidden block keeps its own block build (its
  wrapper, attributes and pencil: Configure, Move, Remove block). It gets
  the dimmed class, and the "Hidden" label goes inside it before the
  content. Screen readers hear "Hidden: visitors do not see this component".
  Visitors still get no markup.
- Cache: hidden components vary by route (cache context `route`), so the
  editor preview and the visitor page never share a render cache entry.
- Colors (WCAG 2.2 AA, MeckNC Colors): "Hidden" label County 2020 Dark Grey
  #5d594d with white text (7.0:1), Poppy Red (adjusted) #d93838 dashed
  outline, light stripes behind the content, which is dimmed to 0.85.
- The Hide checkbox group in the Layout Builder tray kept its light box but
  lost its styling to core's off-canvas reset, so the label and help text
  were too light on it in some themes. It now sets its own text colors
  (#1b1b1b, help #5d594d); the "New" tag is County Dark Blue #213f7d with
  white text.
- Saved values unchanged: the flag is still
  `additional.third_party_settings.meck_lb_hide.hidden` (1 or 0). No update
  hook, no config change.
- Tests: kernel HiddenComponentPreviewTest (pencil, label, route cache
  context, visitor build, saved value); tests/hide-setting.php updated.
- Install: replace this module's own files at the root of pid_ws (the other
  module folders in pid_ws are not part of this module), then
  `drush updb -y` and `drush cr`.

## 1.0.0 – Nov. 9, 2026

- Add a yes/no "Hide this component from visitors" checkbox to every Layout Builder add-block and configure-block form. No start or end date.
- Store the flag as 1 or 0 on the block placement (`additional.third_party_settings.meck_lb_hide.hidden`).
- Visitors receive no markup for a hidden block. The Layout Builder preview keeps the block, dimmed with stripes and a Hidden badge, so Configure and Move still work.
