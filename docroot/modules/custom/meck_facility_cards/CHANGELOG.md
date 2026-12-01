# Changelog

## 1.0.4 – Dec. 1, 2026

- Depends on meck_component_base, so its blocks get the 1rem side gutter
  on phones in a full-width section, like the other Meck components.

## 1.0.3

- Each card lists every copy's address (`copies`), so scripts/meck-facility-archive.php can find the department-site copies of a building that has a www page.

## 1.0.2

- Partner sites left out by default: facilities whose only category is Ryan
  White Part A Subrecipients (partner clinics, listed with the Location
  directory and map block instead). New filter setting **Include partner
  sites**.

## 1.0.1

- One building under another name merges too: same address and the same
  first two words of the name (ada.mecknc.gov's "Valerie C. Woodard Center").
- Facilities with no category are grouped under "Other facilities" instead of
  a group with no heading.

## 1.0.0

- First release: Layout Builder block **Meck Facility Cards**, built on Meck
  Services Cards (1.3.0+): the same card types, settings, hand-picked rows
  and template, with facilities in place of services and Category in place
  of Department, and each facility's address (Directions link), place,
  category tags and the services offered there.
- One page per building: this site's Meck Facility page wins over the county
  copies; scripts/meck-facility-pages.php builds those pages, one per
  building, from the copy each card picks.
