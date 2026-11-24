# Meck News Listing (meck_news_listing) 1.0.3

Layout Builder block "Meck News Listing" (category Mecklenburg Components).

- **Data:** the Datum view `views.view.news_listing` (Search API index
  `content`): News content, published, sorted by Published Date (newest
  first). Contextual filters, in Datum order: News Category, Facility (UUIDs,
  `+` = any), then the site hash. Layout 2x2 runs display `block_2` (4 items),
  3x2 `block_3` (6 items), Paged `block_1` (10 per page with a pager, the
  Datum "News listing" block).
- **Settings:** the Datum "Latest News listing" settings one for one (Display
  view title, News component title, title tag and tag style, Layout, News
  Category, Facility, Display images, Link, Teaser title tag and tag style).
  News Category lists the vocabulary's current terms every time the form
  opens; nothing is hardcoded.
- **Cards:** the Figma news card (node 15:751, see below), scoped to
  `.meck-news-listing`. No Grid/List toggle. Meck Colors tokens only; icons
  are meck_fontawesome webfont glyphs (decorative).

Requires meck_component_base 1.5.6+, meck_colors 1.1.2+, meck_fontawesome
1.0.2+, and the site's `news_listing` view (Datum). No API keys.

## Card style

Figma news card (node 15:751), same data as the Datum news card:
date pill (field_published_date), News Category tag (field_news_category),
title link; with "Display images" the item's Image (field_image) on top.
"Card-grid columns": 2, 3 or 4 (default 3); one column on phones.
The shared Meck Colors picker offers White (default for existing and new
placements) and County Blue. The date, category and title are separate rows.

The shared Meck Listings Date module formats the displayed dates in AP style.
