# Changelog

## 1.7.1 – Dec. 16, 2026

- Drupal Canvas can offer this block (its settings are fully described). No change to pages.

## 1.7.0 – Dec. 15, 2026

- Easier to find and use filters for News and Events in a tab. Each tab now asks "What should
  tab N show?": News, Events or Other content. The filters open right under the choice; before,
  they were in a closed section and showed only after a listing was picked there.
- A sentence above the filters says what the tab will list, by the listings' own rule: categories
  and departments add up, and with no department ticked a department site's own department is
  used. Facilities, age groups and program types narrow the list, and their labels now say so.
- Long category and department lists have a Find box, show what is ticked above the list (pick
  one to untick it) and use columns.
- A shared News or Events listing picked as content says it can't be filtered for this tab, with
  a "Use filtered News instead" (or Events) button.
- Content rows: one free row shows at a time. Icon, color, intro and link name moved to one
  section at the end of the tab, open when an icon, color or intro is set.
- Saved tabs and what visitors see are unchanged; no update hook. Library `builder` 1.7.0.

## 1.6.0 – Dec. 14, 2026

- A tab's own News or Events listing (Mike, Dec. 14) gets the stand-alone listings' filters:
  Facilities, and for Events Age groups and Program types, next to the categories and
  departments; plus "Show the search bar" and, for Events, "Show addresses".
- "How many": 3 (one row) or 6 (two rows). News shows that many stories a page with page numbers
  below; Events shows the next ones with no pager, and keeps the List / Grid (calendar) toggle of
  the Meck Events Listing. Both say "Displaying 1 - 6 of 54" above the cards. Tabs saved before
  keep their count (news 4 or 10, events 1 to 12) until it is changed; news saved with 6 or 9 now
  pages through them.

## 1.5.1 – Dec. 10, 2026

- A tab's own listing: filters are inclusive (any ticked category OR any ticked department), as in the News and Events listings.

## 1.5.0 – Dec. 10, 2026

- A tab can hold its own News or Events listing (Mike, Dec. 10): in the tab's
  settings, "Tab N listing" picks News or Events, any News or Event
  categories, any departments, how many and whether to show images. The
  settings are saved with the tab, so tabs on different pages each show
  their own topic, and anyone who can edit the tabs can change them (no
  Block layout block to set up or share). Categories and departments both
  must match: any ticked category AND any ticked department. It shows above
  the tab's other content, through the Meck News Listing or Meck Events
  Listing block, with their title and View all link off (the tab has its
  own). A tab needs a listing or at least one picked component.
- Saved tabs are unchanged (no listing). Library `builder` 1.5.0.

## 1.4.0 – Dec. 9, 2026

- Heading style: a Heading style choice next to the heading level, so the
  section heading can look like any level (or be screen-reader only)
  wherever the block is placed. It does not change the heading level.
  Saved blocks look the same (empty style: no class). The Canvas component
  has the same optional Heading style prop. Content inside the tabs keeps
  its levels as before.

## 1.3.7 – Dec. 4, 2026

- The tab picker's "Blocks from Block layout" lists only blocks of the
  site's own theme; copies of the same block in other installed themes
  (Classy, USWDS) are no longer offered. Saved tabs are unchanged.
- Which component types are offered is still set on www at Appearance ›
  Meck Tabs (County limited it to listings and Meck components, Dec. 4).

## 1.3.6

- A picked heading color is also written as --meck-heading-color, which the theme's Typography heading rule (meck_uswds 1.0.80) reads.

## 1.3.5

- News in a tab keeps its own card grid (the block's layout and columns);
  1.3.3 forced it to one card per row. Library `tabs` 1.3.5.

- Headings inside tabs follow the tabs heading: each block in a tab is told
  where its headings start (configuration key `meck_heading_base`, one level
  below the section heading, or at its level when the heading is empty).
  Blocks that know the key number their headings from it (Meck News Listing
  1.0.8, Meck Events Listing 1.0.10); others ignore it. The block is cloned,
  so a Block layout block keeps its own settings elsewhere on the page.

## 1.3.4 (Nov. 27, 2026)

- One tab is allowed: it shows as a plain section (heading, intro, the tab's content and its View all link) without the tab bar or tab roles, for example a subscriptions page with only County Subscriptions. Add a second tab and the tab bar comes back.

## 1.3.3 (Nov. 26, 2026)

- News and Events tabs come out close in height: News in a tab is a headline list (one card per row), and Events drops the listing's tall minimum card height. The shorter panel's card rows stretch a little to fill the shared height, so there is no empty strip and switching tabs still moves nothing.

## 1.3.1 (Nov. 23, 2026)

- Meck Tabbed is a core Single Directory Component listed and enabled in Drupal Canvas
  as `sdc.meck_tabs.meck_tabs`, with six named panel slots.
- Layout Builder and Block layout placements render through the component with the
  existing tab markup, behavior and allowed-components settings.

## 1.3.0 (2026-11-19)
- New Appearance > Meck Tabs settings page (`/admin/appearance/meck-tabs`, tab next to "Font
  Awesome icons", restricted permission "Choose allowed Meck Tabs components"): checkboxes for
  every component type the tab picker can offer, in 3 group fieldsets (Listings (Views), Custom
  block library, Blocks from Block layout) inside "Components editors can put in a tab", A to Z.
  Only checked types are offered in the tab content picker. Feature lock: Mike, Nov 19 2026.
- www sets the list for all county sites (meck_fontawesome method): State on www, public feed
  `/meck-tabs/allowed.json`, other sites cache the last good copy (10 minutes, cron, page/form
  open, "Load list"), read-only page with turned-off boxes, last-read time. www/role/address
  settings reused from meck_fontawesome (now requires meck_fontawesome 1.0.2+).
- Saved as unchecked types; nothing saved, new types and "not read from www yet" = allowed.
- Select all / Clear all (JS only, announced); saving with nothing checked is blocked; save
  message with the X of Y count; status report line.
- Saved items whose type is unchecked keep showing, keep their picker (marked "(saved, not on the
  allowed list)") with a plain note and their Edit/Up/Down/Remove controls, and the block can be
  saved with them (the 1.2.0 "that content is not available" check no longer blocks them).
  Not-allowed items can't be newly added. Missing items still block saving, as in 1.2.0.
- Shield on Acquia Dev lets the new feed through (runtime override, keeps the Font Awesome path).
- No update hook, no config, no CSS, no change to the front end or the 1.2.0 how-to video.

## 1.2.0 (2026-11-18)
- Panel content renders exactly as in 1.1.0 (Mike, Nov 18 8:32 PM ET): the card grid, date
  pills, calendar icon, type label and headline styles for listings inside panels were removed,
  with the `meck-tabs__date` hook and the per-tab color on the panel. Panel CSS and Twig match
  1.1.0 except that the View all link now sits on the tab row. The section background added
  earlier in 1.2.0 was removed too (it painted behind the panels).
- Modern style (tabs-modern-reference-20261118): plain text tabs; the selected tab is County 2020
  Logo Blue (navy), bold, with an accent underline; other tabs County 2020 Dark Grey; a thin
  County 2020 Cool Grey rule under the row. Bold width is reserved so the row never moves.
- The View all link moves to the right end of the tab row and follows the open tab (one link per
  tab, only the open tab's is shown; a tab with no View all link shows none; no JavaScript: the
  server shows the open tab's link). Name: "View all News" (visible "View all" + visually hidden
  tab name, no colon). Uses the existing per-tab View all text (default "View all") and link
  fields; no new component, no new field.
- Accent color picker (queue item 36): the accent colors the selected underline, the View all
  link (and, as in 1.1.0, the focus ring and heading bar). Offered only when, by the MeckNC
  Colors module's own math and thresholds (ColorMath::AA 4.5, ColorMath::AA_LARGE 3.0), the View
  all text reaches 4.5:1 and the underline 3:1 on white (26 palette colors). Default County 2020 Teal (5.30:1).
  The "Selected tab" color becomes "Section heading color" (4.5:1 on white). The 1.0.0 underline
  color is kept as saved but no longer shown or drawn.
- Update `meck_tabs_update_10102`: saved blocks whose accent is the old default (Park & Rec Light
  Orange Darker), missing, or under the new rule get County 2020 Teal; the old value is kept in
  `accent_color_legacy`. A passing custom accent is kept. Nothing deleted, no new revisions.
- Reduced motion: the 0.15 s tab color fade is off under prefers-reduced-motion.
- Per-tab color (scope addition, Nov 18): each tab item has an optional **Tab color** (the
  meck_colors picker, `#type meck_color_picker`, the same palette source as every component).
  Offered only when View all text reaches 4.5:1 and the underline 3:1 on white
  (the same 26 colors as the accent). While that tab is open its color replaces the component
  accent for that tab only: its underline, focus ring and View all link. Empty = the component accent (then Teal). Saved in the tab item as `color`.
- Per-tab icon: unchanged from 1.1.0 (meck_fontawesome icon picker, the CTA / Icon Card
  pattern), still optional and before the label, decorative (`aria-hidden="true"`, no title,
  nothing focusable), so each tab's name is its label. The phone Swipe row now has
  `contain: inline-size`, so tabs with icons never widen the page at 320 px / 200% zoom.
- Update path for both: tabs saved before 1.2.0 have no `color` (and may have no icon); they are
  read with `color = ''` and render with the component accent. No stored content is rewritten
  for this (update 10102 only touches the component accent, as above).
- Editable embedded components (scope addition): every content row in the tab form has real
  controls named with the item and the tab: **Edit** ("Edit <item> in tab <tab>") opens the
  component's own edit form in a core modal dialog (route `meck_tabs.edit_item`, the entity's
  update access; Custom block library blocks and Block layout blocks; Delete is not offered
  there), saves over AJAX and closes; focus returns to the Edit link. Views listings link to
  Views UI when it is enabled (new tab), otherwise say "Listing: edit it in Views."
  **Up** / **Down** ("Move <item> up in tab <tab>") reorder without dragging; **Remove**
  ("Remove <item> from tab <tab>") has **Undo remove**. Focus follows the moved item / goes to
  Undo, and each change is announced. A new pick refreshes the row controls without moving
  focus. Nothing is saved until the block is saved; the saved data keeps its shape.

## 1.1.0 (2026-11-16)
- Tab icons now use meck_fontawesome (self-hosted Font Awesome webfont, no kit/CDN/key) and
  its visual icon picker instead of the 16 built-in SVG icons.
- Update `meck_tabs_update_10101` turns on meck_fontawesome and maps every saved tab icon
  (Block layout, Layout Builder defaults and overrides, current revisions) to its Font Awesome
  equivalent, e.g. news -> newspaper, calendar -> calendar-days, help -> circle-question,
  location -> location-dot. The 1.0.0 id is kept in `icon_legacy`; nothing deleted, no new
  revisions.

## 1.0.0 (2026-11-16)
- New block **Meck Tabbed**: section heading (H1-H6, default H2) + intro, 2-6 tabs with label,
  optional icon, intro and View all link.
- Tab content is existing components only: Views listing block displays, Custom block library
  blocks, blocks configured in Block layout (never Meck Tabbed itself). Access-checked, cache
  metadata kept.
- Full ARIA tabs with arrow/Home/End keys, visible focus ring, screen-reader names.
- Default tab picked by the editor; `?tab=<link name>` deep link, server-rendered (works without
  JavaScript).
- Phone layout setting: Swipe (default, scrolling row with fade + arrow hint) or Stack.
- MeckNC Colors palette for selected tab, underline and accent; failing contrast blocked.
- Reserved panel height (CLS 0 when switching tabs).
- How-to video (MP4 + captions + transcript) inside the module.
