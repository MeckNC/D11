# Meck Events Listing (meck_events_listing) 1.0.4

Layout Builder block "Meck Events Listing" (category Mecklenburg Components).

- **Data:** the Datum view `views.view.event_listing` (Search API index
  `content`): Event content, published, end date today or later, sorted by the
  next event date (ascending). Contextual filters, in Datum order: Event
  Category, Facility, Age Group, Program Type (UUIDs, `+` = any), then the site
  hash. "Pagination: No pager" runs display `block_2` (Datum "Events
  component"), "Pager" runs `block_1` (Datum "Event listing").
- **Settings:** the Datum settings one for one (Display view title, Events
  component title, Number to display, Event Category, Facility, Age groups,
  Program types, Display images, Display Address, Link) plus Pagination and
  Card-grid columns (2, 3 or 4; default 3). The
  three taxonomy filters list the vocabularies' current terms every time the
  form opens (`events_category`, `age_group`, `program_type`); nothing is
  hardcoded.
- **List view** (default, server-rendered, works without JavaScript): Figma
  event cards with linked facilities and address when available. With
  "Display images", the event's Image is at the top of the card.
- **Grid view** (JavaScript): desktop month `<table>` (one tab stop, arrow
  keys, Home/End, PageUp/PageDown; up to 3 pills a day or 2 and "+N more",
  which opens the day's list and moves focus to its heading); phones (48rem and
  below) get a week strip with Previous/Next week buttons (swipe is a shortcut
  only). View, month, week and day persist in localStorage and in the URL
  query (`events_view`, `events_month`, `events_week`, `events_day`,
  `events_more`) so Back restores them.
- **Card fields (existing Event fields only):** title; date and time from
  `event_date` (field_event_datetime); location = linked field_facility titles
  followed by field_event_address; image = field_image (media alt text, or
  decorative empty alt). Event Category remains a listing filter.
- **Looks:** the approved card and grid CSS, scoped to `.meck-events-listing`;
  Meck Colors tokens only; month Previous/Next are `.meck-button`
  (meck_buttons); icons are meck_fontawesome webfont glyphs (decorative).

Requires meck_component_base 1.5.6+, meck_colors 1.1.2+, meck_fontawesome
1.0.2+, meck_buttons 1.0.1+, and the site's `event_listing` view (Datum).
No API keys.

The shared Meck Listings Date module formats the displayed dates in AP style.
