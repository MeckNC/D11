# Meck Services Cards

Layout Builder block **Meck Services Cards** (Mecklenburg Components): services as **Wide (list)** cards or **Regular** cards, from the Figma "Services Search" page.

## Settings

- **Heading** and its level (optional).
- **Card type:** Wide (list) or Regular cards; **Cards per row** (2–4) for Regular.
- **Number of services:** 3, 4, 6, 8, 9, 12 or All.
- **Show images:** the service's Image field. Services from another county site have no image here.
- **Group services:** none (one A–Z list) or **By department**: a heading per department, departments A–Z; **Department heading level**.
- **Show where each service is available:** "This service is available at:" with a link to each facility in the service's Facility field.
- **Filters:** Service type, Program type, Age group, Facility, Department (matched by name across county sites). Empty means every term.
- **"See More" link** (optional).

## Data

Runs `views.view.services_listing`, display `block_2` (Ungrouped, sorted by title), with its contextual filters (Age group, Program type, Facility, Service type, then the site hash). The site hash covers this site, or every county site when **Services listing** is set to all sites under Configuration > Search > Meck > Listing settings.
