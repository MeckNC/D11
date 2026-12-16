# Changelog

## 1.6.3 – Dec. 16, 2026

- The date and video handling can be used by other modules (the Drupal Canvas trial). No change to
  what pages show.

## 1.6.2 – Dec. 12, 2026

- #987: story subheads use the MeckNC Typography H2 and H3 sizes (32 and 24px) through the
  theme's text heading rules; the 20px "news H2" was the page feedback question (fixed in Page
  Feedback 1.4.1).

## 1.6.1 – Dec. 10, 2026

- Calendar events at the site root too (Mike, Dec. 10): /criminal-justice-advisory-group-cjag-13,
  not /event/criminal-justice-advisory-group-cjag-13. On Calendar only, update 10106 points the
  "Meck Event path" pattern at `/[node:title]` and moves every Meck Event aliased `/event/<slug>`
  to `/<slug>`, slug unchanged, with a 301 from the old address (taken slugs get `-0`). On Stage,
  all 63 events were under /event/, none clashing. `NewsPaths` is now `RootPaths`, one rule per
  site (County News and Calendar); updates 10105 and 10106 share it.

## 1.6.0 – Dec. 10, 2026

- County News stories at the site root (Mike, Dec. 10): news.mecknc.gov/story, not
  news.mecknc.gov/news/story. The /news segment made the breadcrumb repeat the site name
  ("Mecklenburg County News Releases > Mecklenburg County News Releases > story"). On County
  News only, update 10105 (`NewsPaths`, now `RootPaths`):
  - points the "News path" pattern at Meck News with `/[node:title]` (it still named the old
    "news" type, so new Meck News stories got no pattern at all);
  - moves every Meck News story aliased `/news/<slug>` to `/<slug>`, slug unchanged, with a 301
    from the old address (Redirect's auto_redirect, or added here). A slug already taken gets
    pathauto's suffix (`-0`); the update lists them. `/news` itself (the listing) stays.
  Other sites are untouched; config/default is unchanged. On Stage, 168 of 750 stories were
  still under /news/. Listings on other sites link through the search index, which Stage reads
  from production, so they keep /news/ links (now 301s) until the cutover reindex.

## 1.5.2 – Dec. 10, 2026

- Responsive Table Builder on County News pages (Mike, Dec. 10): editors can add the Responsive
  Table Builder block in Layout Builder on Meck News pages. The display's Layout Builder
  Restrictions settings were saved before the "Mecklenburg Components" category existed, so
  the whole category was blocked. Update 10104 (`NewsBlockRestrictions::allowTableBuilder()`)
  allows just the table block from that category on every site, and renames the two allowed
  content fields from the old "news" bundle to `meck_news`. Other Meck components stay off for
  news pages. config/default matches.

## 1.5.1 – Dec. 10, 2026

UX/UI round 3 (Mike, Dec. 10):

- One centered reading column (C-7): the story is one column (52rem) centered on the page; the
  lead image comes before the text and floats at its right on wider screens, and the text runs
  under it once it ends, instead of a blank right column below the image.

## 1.5.0 – Dec. 9, 2026

- Breadcrumb in the standard place (visual round 2): the title band can print the site's
  standard breadcrumb above the H1 (`breadcrumb`, set by the meck_uswds theme 1.0.145), as on
  every other page. The story then leaves out its own "News" breadcrumb under the band
  (`breadcrumb_in_header`). Without the theme's breadcrumb nothing changes.

## 1.4.6 – Dec. 9, 2026

- The news header and the story use the page column (`--meck-page-inset`), the
  same width and gutter as the navigation bar. Story links, including the News
  breadcrumb, use the theme link color and an underline.

## 1.4.5 – Dec. 7, 2026

- #587: the date line on news pages is AP style, like the news listing teasers: weekday, AP month
  ("Sept. 28", "July 24"), no ordinal, and the year only when it isn't this year ("Monday,
  Nov. 30"; "Monday, April 1, 2024"). Uses meck_component_base's ApDate.

## 1.4.4 – Dec. 6, 2026

- The title band shows a date only when the story has a Published date (not the date it was
  created), so evergreen pages such as Inclement Weather show none.

## 1.4.3 – Dec. 6, 2026

- YouTube iframes in the story text are shown as the Responsive YouTube component (facade,
  captions, privacy-enhanced), in place; a generic "YouTube video player" title becomes
  "Video: <story title>" (#408). Rendered on the fly; the stored text is unchanged.

## 1.4.2 – Dec. 6, 2026

- Videos in the story text get an iframe title ("Video: <story title>" when they have none)
  and fill the column at 16:9 instead of 300 by 150 (#399).

## 1.4.1 – Dec. 6, 2026

- Share on news opens the same dialog as events (LinkedIn, WhatsApp, X, Facebook, Threads,
  Email, copy the address), from Meck Event page 1.1.2.

## 1.4.0 – Dec. 6, 2026

- **The Figma news page** ("News Pg"), as the Meck News default layout (update 10103):
  - **Meck news title band** block: the story title as the page's H1, the published date, the
    story's banner buttons (up to three) and **Share** (the phone's share sheet on phones; a
    menu of Facebook, X, LinkedIn, Email and Copy link elsewhere).
  - **Meck news story** block: a "News" breadcrumb, the story text with the featured image on
    the right (its title and caption under it), and the photo gallery.
- **Photo gallery** field on Meck News (image media, any number), shown with Responsive Photo
  Gallery under the story.
- Stories that keep their own layout (every story copied from the old sites) are not changed
  by this; switching them to the default is a separate, approved step.

## 1.3.0 – Dec. 5, 2026

- Update 10102 (and install): the "content" search index gets `departments_uuid` (the
  Departments field's term UUIDs), and every news story and event is queued for indexing, so
  listings can keep County News and Calendar items to a department.

## 1.2.0 – Dec. 5, 2026

- A program brings its department: saving a story or event tagged with a
  program (for example Storm Water Services) also tags its department
  (LUESA), and any department above that.

## 1.1.0 – Dec. 5, 2026

- **Departments** (`field_departments`, several per item) replaces the single
  Department on Meck News and Meck Event: a story or event can belong to
  more than one department or program. Update 10101 moves the values over
  and removes `field_department` from news and events (Meck Service keeps
  its own).
- Meck Event: **Event category** allows several categories per event, like
  News category on news (already several).

## 1.0.0 – Dec. 5, 2026

- **Department** on Meck News and Meck Event (`field_department`, the main
  Departments list; programs are sub-items). New items start with this
  site's department (Meck Regions › "This site is"). On install, existing
  news and events without one get the site's department (not on County,
  which has no single department).
- **Meck News:** Banner buttons (up to three, each a label and link), Featured
  image title and Featured image caption, all optional.
