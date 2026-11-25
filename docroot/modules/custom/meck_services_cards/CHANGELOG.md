# Changelog

## 1.0.0

- New "Meck Services Cards" block (Mecklenburg Components), from the Figma "Services Search" page.
- Card type: Wide (list), one service per row with a navy border, or Regular cards in a grid of 2–4 per row. Regular cards have no date.
- Show images on or off. Images come from each service's Image field; services from another county site show none.
- Reads views.view.services_listing (Ungrouped, A–Z), so it searches this site or every county site per Configuration > Search > Meck > Listing settings (Services listing), filtered by Service type, Program type, Age group and Facility.
- Summaries are shown as plain text (old-site markup such as `<p>` and `&nbsp;` is cleaned), cut at about 220 characters. A service published on two sites shows once.
- Optional heading, number of services (3–12 or all) and "See More" link.
