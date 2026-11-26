# Changelog

## 1.1.0

- Group services: "By department" shows a heading (with an accent bar in the card color) for each department, departments A to Z, as the old Services listing "Group results by: Department" did. Services with no department come last, with no heading. Heading level is its own setting.
- Department filter: matched by department name, so services from other county sites (whose term IDs differ) are included.
- "Show where each service is available": adds "This service is available at:" and a link to each facility in the service's Facility field (indexed facility title and absolute URL). Links sit above the card's whole-card link, so each is its own target. Only http(s) links are shown.
- To give one department another color (for example Initiatives in gold), place a second block filtered to that department.

## 1.0.1

- Default image: the Meck DAM image picker (Acquia DAM first, as in most Meck components). Shown on cards whose service has no image, including services from another county site. Decorative.
- Card color: the Meck color picker (County 2027 palette) for card borders, card titles and the See More link. Default County Blue.

## 1.0.0

- New "Meck Services Cards" block (Mecklenburg Components), from the Figma "Services Search" page.
- Card type: Wide (list), one service per row with a navy border, or Regular cards in a grid of 2–4 per row. Regular cards have no date.
- Show images on or off. Images come from each service's Image field; services from another county site show none.
- Reads views.view.services_listing (Ungrouped, A–Z), so it searches this site or every county site per Configuration > Search > Meck > Listing settings (Services listing), filtered by Service type, Program type, Age group and Facility.
- Summaries are shown as plain text (old-site markup such as `<p>` and `&nbsp;` is cleaned), cut at about 220 characters. A service published on two sites shows once.
- Optional heading, number of services (3–12 or all) and "See More" link.
