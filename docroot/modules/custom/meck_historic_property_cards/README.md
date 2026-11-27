# Meck Historic Property Cards

Layout Builder block **Meck Historic Property Cards** (Mecklenburg
Components): historic properties as **Wide (list)** cards or **Regular**
cards. It works exactly like **Meck Services Cards** (it extends that block
and uses its template and CSS), with historic properties in place of
services.

## Data

Live from the shared Search API index `content`, the same index the
services cards read:

- **hl.mecknc.gov's landmarks:** Facility items from that site (site hash
  `hlc`), where the Historic Landmarks Commission keeps them today.
- **This site's Meck Historic Property pages** (content type
  `meck_historic_property`).

A property on both shows once, with this site's page as the link (matched by
title). hl.mecknc.gov also stores its town
and neighborhood pages (Matthews, Plaza Midwood and so on) as Facilities: a
result with other results under its address is such a hub page, so it is
left out, and its title becomes the **Town or area** of the properties under
it.

hl.mecknc.gov indexes its images as paths on its own site; the block
makes them full addresses on hl.mecknc.gov (decorative, as the title names
the card), the same way services from other county sites show their images.

Unlike services, the listing does not depend on Configuration > Search >
Meck > Listing settings: it always reads hl.mecknc.gov and this site.

## Show

- **Historic properties** (default): one card per landmark, with its property
  types as tags and "Built …" when the page has a Year built.
- **Towns and districts:** one card per town or neighborhood (hl.mecknc.gov's
  hub pages, such as Matthews or Plaza Midwood), with its number of historic
  properties. Grouped by town, Charlotte's neighborhoods share a heading.

## Settings

The Meck Services Cards settings, with these differences:

- **Group results by:** None (A to Z) or **Town or area**: a heading for
  each, linked to its page on hl.mecknc.gov.
- **Filters:** Town or area. (Services' Department, Service type, Program
  type, Age group and Facility filters do not apply.)
- **Town or area colors** in place of Department colors.
- Not offered: department description and image, and "Show where each
  service is available".

Everything else is the same: heading, Properties shown (by filters or
hand-picked rows, where a property's page address shows it live), card type,
cards per row, number, short or whole summary, property image and default
image (Meck DAM picker), card color (Meck color picker), card title level and
the "See More" link.
