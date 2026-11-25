# Meck Services Cards

Layout Builder block **Meck Services Cards** (Mecklenburg Components): services as **Wide (list)** cards or **Regular** cards, from the Figma "Services Search" page.

## Settings

- **Heading** and its level (optional).
- **Card type:** Wide (list) or Regular cards; **Cards per row** (2–4) for Regular.
- **Number of services:** 3, 4, 6, 8, 9, 12 or All.
- **Show images:** the service's Image field. Services from another county site have no image here.
- **Filters:** Service type, Program type, Age group, Facility. Empty means every term.
- **"See More" link** (optional).

## Data

Runs `views.view.services_listing`, display `block_2` (Ungrouped, sorted by title), with its contextual filters (Age group, Program type, Facility, Service type, then the site hash). The site hash covers this site, or every county site when **Services listing** is set to all sites under Configuration > Search > Meck > Listing settings.
