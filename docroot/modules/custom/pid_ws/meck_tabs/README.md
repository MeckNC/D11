# Meck Tabbed (meck_tabs) 1.3.1

Meck Tabbed is a core Single Directory Component listed in Drupal Canvas as
`sdc.meck_tabs.meck_tabs`. In Canvas, set the tab labels and place content in the
corresponding panel slots (`panel_1` through `panel_6`). Layout Builder and Block layout
placements use the existing Meck Tabbed block and its allowed-components picker.

A tabbed section: a section heading (H1-H6, default H2), an optional intro line and 2 to 6 tabs.
Each tab has a label, an optional icon, an intro line and a View all link, and shows
**existing components only**. Layout Builder / Block layout block **Meck Tabbed** (category
Mecklenburg Components). Design: option C (homepage v16 tabs).

Requires: Drupal 10.3+ or 11, block, **meck_component_base 1.4.2+**, **meck_colors 1.0.2+**,
**meck_fontawesome 1.0.2+** (tab icons: self-hosted Font Awesome webfont and picker; no kit, CDN or key).
Views and Custom block (block_content) are used when enabled (optional).

## What a tab can show (existing components only)
Up to 4 items per tab, picked from one grouped list:
- **Listings (Views)**: every enabled Views *block* display (News, Events, Facilities, Services
  listings...). Saved as `views:<view>:<display>`.
- **Custom block library**: reusable custom blocks (text, card, button and other component
  blocks). Saved as `block_content:<uuid>`. Layout Builder inline blocks are not reusable, so they
  are not offered.
- **Blocks from Block layout**: blocks configured in Block layout, placed or disabled (any Meck
  component block). Saved as `block:<block id>`. Page furniture (main content, title, messages,
  tabs, breadcrumb, branding, help) is not offered.

Meck Tabbed blocks are never offered (no tabs inside tabs). Each item is rendered through its
own block plugin with its own access check and cache metadata; something an editor cannot see
is left out, and an empty tab says "Nothing to show here right now." The block's title (label)
of an item is not printed: the tab label and intro are the heading for its content.

## Meck Tabs settings: allowed components (1.3.0)
Appearance > **Meck Tabs settings** (`/admin/appearance/meck-tabs`; also a tab next to "Font
Awesome icons"). Permission **Choose allowed Meck Tabs components** (restricted; only the
Administrator role has it unless someone grants it).
- One checkbox per component type the picker can offer, in the picker's 3 groups (A to Z):
  Listings (Views) = one per view (all its block displays), Custom block library = one per
  block type, Blocks from Block layout = one per block kind (the block plugin without its
  derivative part, so every menu block is "Menu"). Only checked types appear in the tab picker.
  Meck Tabbed itself and page furniture are never listed or offered.
- **www.mecknc.gov sets the list for every county site** (the meck_fontawesome method). www keeps
  it in State and publishes it at the public, read-only feed `/meck-tabs/allowed.json`
  (component type names only; no key or token). Other sites read it on cron, when the page or a
  tab form opens (copy older than 10 minutes), or with **Load list**; a failed read keeps the
  last good copy. Which site is www, its address and the 10 minutes come from meck_fontawesome's
  settings (`source_url`, `$settings['meck_fontawesome_role']`, `cache_ttl`).
- Saved as the list of **unchecked** types: nothing saved, or a type turned on later, is allowed.
  A site that has not read www's list yet allows everything and says "Not read from www yet"
  (page and status report).
- www: Select all / Clear all (shown with JavaScript only; announced; nothing saved until Save).
  Saving with nothing checked is blocked. Save says "Saved. Editors can put X of Y components in
  a tab. Other county sites get this list within 10 minutes."
- Other sites: read-only (boxes turned off), "This list is managed on www.mecknc.gov. Changes
  made there reach this site within 10 minutes.", when it was last read, and **Load list**
  (result announced; focus stays on the button).
- A tab that already shows an unchecked type keeps it: it still shows to visitors, its picker
  reads "<item> (saved, not on the allowed list)" with the note "<item> is no longer on the
  allowed list. It still shows on the page. Use Remove to take it out.", it keeps Edit / Up /
  Down / Remove, and the block can be saved with it. It can't be newly added. Nothing is removed
  automatically and no saved value changes (no update hook).
- On Acquia Dev only, Shield lets `/meck-tabs/allowed.json` through (runtime override; keeps
  meck_fontawesome's own feed path; stored config untouched).
- Admin theme form parts only: no CSS from meck_tabs for this page or the note.

## Editor fields
- **What should tab N show?** (1.7.0): **News** or **Events** (the tab's own listing, saved with
  the tab) or **Other content** (existing components). News and Events open their filters:
  categories and departments add up (any ticked category or any ticked department; with no
  department ticked, a department site's own department), while facilities and, for Events, age
  groups and program types narrow the list. A sentence above the filters says what will show.
  Components can also be picked below a listing; the filters do not change them.
- **Section heading and intro**: heading (required; it also names the tab list for screen
  readers), level H1-H6 (default H2), intro (optional).
- **Tabs** (6 slots, a tab is used when it has a label): label, link name (for `?tab=`; empty =
  made from the label, lower case letters, numbers and hyphens, unique), icon (optional, from
  the meck_fontawesome visual icon picker, limited to icons allowed on www; decorative), intro line, content 1-4, View all text (default "View all") and link
  (page picker or https:// address; outside links open in a new tab and say so). The View all
  link shows at the right of the tab row while its tab is open; no link = no View all for that
  tab. Screen readers hear "View all <tab label>".
- **Tab color** (per tab, optional, 1.2.0): the MeckNC color picker, AA-passing colors only (the
  same 26 as the accent). While the tab is open it replaces the component accent for that tab:
  underline, focus ring and View all link. Empty = component accent, then
  Teal. Inactive tabs never show it (gray text, no underline).
- **Content rows** (1.2.0): each picked component has Edit (its own edit form in a modal dialog,
  only when you may edit it; focus returns to Edit when the dialog closes), Up, Down and Remove
  (with Undo remove). Names say the item and the tab, e.g. "Move News listing up in tab News".
  No dragging needed. Changes apply when you save the block.
- **Default tab and phone layout**: Open first (the default tab), On phones: **Swipe** (default,
  one scrolling row with a fade and arrow hint) or **Stack** (the tabs become a stacked list).
- **Colors** (MeckNC Colors palette only, the meck_colors picker dialog):
  - **Accent color** (default County 2020 Teal #00768A): the selected tab's underline and the
    View all link (and, as in 1.1.0, the focus ring and heading bar). Only colors whose View all
    text reaches 4.5:1 on white and whose underline reaches 3:1 (the MeckNC Colors module's
    ColorMath thresholds) are offered; saving a failing one is blocked (server side too).
  - **Section heading color** (default Teal): 4.5:1 on white.
  - Fixed: selected tab County 2020 Logo Blue, other tabs County 2020 Dark Grey, rule County 2020
    Cool Grey. The section paints no background (as in 1.1.0); contrast is checked against
    white. Panel content is not styled by this module.
  - The 1.0.0 underline color is kept as saved (not shown, not drawn).
- "Watch how to update this component" plays `howto/meck_tabs.mp4` (captions + transcript),
  served by the site itself.

Validation: at least 2 tabs, each used tab needs content, valid and unique link names, View all
text needs a link, safe links only, the default tab must be a used tab, colors must pass.

## Front end
- ARIA tabs: `role=tablist` named by the section heading, `role=tab` links with
  `aria-selected`, `aria-controls`, roving tabindex; `role=tabpanel` named by its tab.
- Keys: Left/Right (and Up/Down) previous/next with wrap, Home/End first/last, automatic
  activation; Tab moves from the selected tab into its panel. Visible 3px accent focus ring.
- Deep link: `?tab=<link name>` opens that tab. The server renders it (works without
  JavaScript and for crawlers); without JavaScript every tab is a plain `?tab=` link. With
  JavaScript a click switches without reload and updates `?tab=` in the address bar.
- No layout shift: all panels share one grid cell, so the section always has the height of the
  tallest panel; switching tabs never moves the page (CLS 0). Metric-matched local fallback
  fonts keep the heading and tabs from moving while the theme's web fonts load.
- Phones (600px and below): Swipe = scroll-snap row, tabs 48px tall, fade + chevron at the
  edge(s) where tabs are hidden; Stack = full-width list, `aria-orientation="vertical"`.
- Cache: context `url.query_args:tab`, palette tags, plus each item's own cacheability.

## Files
`src/Plugin/Block/TabsBlock.php` (form, validation), `TabsData` (defaults, normalize, link
names), `TabsContent` (service `meck_tabs.content`: options, access, rendering), `TabsColors`
(palette + contrast rules), `TabsIcons`, `TabsRenderer`, `templates/meck-tabs.html.twig`,
`css/meck-tabs.css`, `js/meck-tabs.js`, 1.3.0: `AllowedComponents` (service `meck_tabs.allowed`), `Form/AllowedComponentsForm`, `Controller/AllowedFeedController`, `Config/ShieldDevExclusion`, `js/meck-tabs-settings.js`, `config/schema`, `tests/` (Unit + Kernel), `howto/`.

## Tests
PHPUnit Unit + Kernel (D11.4 and D10.6), phpcs Drupal/DrupalPractice, Playwright e2e on
both sandboxes (axe at 1440 and 390, keyboard, CLS, deep link, no-JS, Swipe and Stack, editor
form validation). See WCAG-2.1-AA-report.md.
