# Meck Services Cards

Layout Builder block **Meck Services Cards** (Mecklenburg Components): services as **Wide (list)** cards or **Regular** cards, from the Figma "Services Search" page.

## Settings

Every option of the old "Services listing" block, plus a few:

- **Heading** and its level (optional).
- **Group results by:** None (one A–Z list) or **Department**: a heading per department, linked to its Department URL, departments A–Z. With Department: **Department heading level**, **Display department description**, **Display department image**.
- **Card type:** Wide (list) or Regular cards; **Cards per row** (2–4) for Regular.
- **Number of services:** 3, 4, 6, 8, 9, 12 or All (the old listing showed all).
- **Summary:** short (about 220 characters) or whole.
- **Display service image**, including services from other county sites; optional **Default image**.
- **Show where each service is available:** "This service is available at:" with a link to each facility in the service's Facility field.
- **Card color** and **Department colors** (Meck color picker). A department's color is, in order: this block's color for it, its Department term's Department color, else the Card color.
- **Filters:** Department (names from the index, so every county site's departments), Service type, Program type, Age group, Facility. Empty means every term.
- **"See More" link** (optional).

## Filter terms

Services on every county site are tagged with www's Age group, Program type and Service type terms, and the filters match them by UUID. Import them with their UUIDs:

```
drush php:script scripts/meck-www-terms.php -- --dry-run
drush php:script scripts/meck-www-terms.php
```

## Department metadata

Department headings use the index (the service's Department term on its own site). Where the index has no URL, description or image, the block uses this site's Department term of the same name. Its **Department color** field (`field_meck_color`, added by a post-update) sets the department's color.

Import the departments from www (and other county sites for departments www lacks, such as Initiatives):

```
drush php:script scripts/meck-www-departments.php -- --dry-run
drush php:script scripts/meck-www-departments.php -- --also=https://health.mecknc.gov
```

## Data

Runs `views.view.services_listing`, display `block_2` (Ungrouped, sorted by title), with its contextual filters (Age group, Program type, Facility, Service type, then the site hash). The site hash covers this site, or every county site when **Services listing** is set to all sites under Configuration > Search > Meck > Listing settings.
