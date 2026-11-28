Adds the listing filter pages, parks, and the shared service lists from docs/search-and-content-plan.md. Setup order is in scripts/STAGING.md.

**Meck Listing Filter** (new): filter pages from the Figma Services Search and Park Search designs.

- Keyword box with suggestions, filter groups with counts, Apply and Clear All (gray until something is chosen), sort, numbered pages, and a "Search the whole site" link when nothing matches.
- Services (from the index, refreshed hourly 8am to 6pm on weekdays), parks and historic properties (from their home site's own content, updated as soon as one is saved), facilities.
- Meck Listing Explorer block (Park Explorer) with Popular items from Google Analytics page views, using the GA4 key already saved for the Hero search.

**Meck Park** (new, parkandrec only): the Meck Park type, Amenities with icons and Park regions, and the Park Details layout.

**Meck Property Page** (new): property header and sidebar for parks and historic properties. Historic properties get the same layout; Historic area becomes Region.

**Meck Service Categories** (new): shared Departments, Categories and Audiences edited on www, this site's default department, and scripts to map and move existing services (dry run by default).

**Meck Service Locations** (new): "Where is this service offered?" checklist (Online plus facilities, with notes) and a "Where to go" list.

**Meck Global Content** (new): shared blocks and redirects from www, copied on every deploy (the Stage workflow now runs `drush meck-global:sync`) and with Run cron > Global content sync; never on a schedule.

**Meck Park fallback:** if the Park Details layout can't be installed (for example Layout Builder is off), park pages get a plain page (fields, then the park contact) instead of no display, and switch to the layout once it can be.

**Stage deploy: Turn on modules** (new option): `scripts/meck-modules.yml` lists which Meck modules each MEO site gets (shared modules everywhere, Meck Park and the property page on parkandrec, the property page on hl, service locations elsewhere). With the option ticked, the Deploy to MEO Stage workflow runs `drush en` with each site's list; it never runs `drush cim` and never turns modules off. Moving MEO to proper config splits is planned separately (docs/search-and-content-plan.md, section 8).

**Meck Global Alerts** (new): full-width alerts at the top of every page on every site, written only by www administrators (the global alert team); switched on or off everywhere within about a minute.

**Meck Page Alert** (new): USWDS in-page alert block for department editors.

Nothing is turned on by this PR. Adding the new service fields to the search index needs sign-off separately.


**Parks from the county data:** `scripts/meck-park-import.php` makes Draft Meck Park pages for the 161 parks with facilities on the Park and Rec park map (`scripts/data/park-regions.csv`), filled from the county GIS Park Locations layer (address, map location, hours, reservations, amenities). The park amenity list is now the 40 approved amenities from that layer, with a Park Type list (Neighborhood, Community, Regional, Town Park) and Park Type filter; the Amenities filter shows 20 before "Show more". The Stage workflow's **Park import** option runs it on parkandrec (list only, then apply). Park pages also get a map with directions (Meck Property Page 1.1.0).

**Also in this branch:** Meck Tabbed 1.3.4 (one tab shows without the tab bar), scripts/meck-facility-archive.php (archives department copies of buildings with a www page), scripts/meck-service-index-fields.php (shared service keys and locations in the index; Stage first) with Meck Services Cards 1.3.1.

**Font Awesome Pro and county icons** (Meck Font Awesome 1.1.0): the module now ships the county's licensed Font Awesome Pro 7.3.1 from the meck theme's build (Solid, Regular, Light, Thin, Duotone, Brands), copied by `scripts/meck-fa-from-theme.py`. The county's own icons from its Font Awesome Kit (Gazebo, Indoor Pavilion, Playground, Skatepark, Swings) are built into small fonts and added to the Solid, Regular and Duotone styles, and every site may use them. Font Awesome 7 duotone draws with its second layer in stylistic set 1; the 229 Pro icons with no duotone shape are left out of that style. Meck Park 1.0.1 gives Playground, Swings, Gazebo, Indoor Pavilion and Skate Park the county icons (an update moves terms still on the old icon).

**Checked:** unit and kernel tests for Meck Font Awesome (16), Meck Park (6) and Meck Listing Filter (17) pass. Nothing has been tried on Stage yet; the test plans cover it.
