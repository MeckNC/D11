# Changelog

## 1.1.1 – Dec. 11, 2026

- The Contents box really keeps its 22rem width at the right: the theme's full-width rule for `.meck-main` children (no max width, wide side padding) won over 1.1.0's rule. The rule is stronger now and takes the padding away.

## 1.1.0 – Dec. 11, 2026

- Contents box on wide screens (Mike, Dec. 11): once the page scrolls past it, it floats on an
  upper layer at the same place and width, always in view, without moving the page; long lists
  scroll inside it. The group of the part on screen opens by itself (the others close) and the
  part is highlighted, as on the old style guide page.
- The box keeps its 22rem width at the right: the theme's full-width rule for `.meck-main`
  children no longer stretches it across the page.

## 1.0.1 – Dec. 10, 2026

- Parts are the H2 Meck Headings that start with a number ("2. Colors"), numbered as written,
  so a demo H2 inside a part ("Serving Mecklenburg County Residents" in 3.1) is no longer listed
  and no longer shifts the groups by one. A page with no numbered H2s still lists every H2.
- Update 10001 rewrites the Contents groups help to match.

## 1.0.0 – Dec. 10, 2026

- New content type, Meck Style Guide: a copy of Meck Page (fields, form and view displays,
  Layout Builder with overrides and its block restrictions, Editorial workflow, and each
  role's Meck Page permissions), plus a Contents groups field.
- The Contents box is built by the site from the page's H2 Meck Headings, in page order, and
  added to the page's full view. It is not a Layout Builder block, so it can't be added, moved
  or removed in Layout Builder. It goes into the empty last column of the first multi-column
  section after the title band, or on its own under the title band.
- Links use each heading's anchor; a heading without one gets one (for example
  `sg-overview`). The link text is the heading up to its dash or colon.
- Contents groups: one line per group, "Group name | first part number"
  (for example "Design Foundations | 2").
- Wide screens: the box keeps its closed height, and an open group drops down over the content
  below with a shadow, so the page no longer moves (it moved 65–97px per open group). A click
  outside, Escape or following a link closes the groups.
- Phones and tablets: a bar with the Contents button and the current part sticks to the top
  once the page scrolls past it; the button opens the box as a panel from the right (Escape,
  the close button, the backdrop or a link closes it; focus stays in the panel while open).
- The part on screen is marked in the box (`aria-current="location"`).
- Turning the module on moves pages with the old embed-code Contents box (County's Style
  Guide) to the new type: a new node with the same title, owner, fields and layout minus the
  embed block, the old box's groups in Contents groups, and the URL alias, menu links and
  redirects. The old Meck Page is archived, not deleted. Each page moves once.
