# Changelog

## 1.0.3 – Dec. 6, 2026

- Footer offices: the Charlotte-Mecklenburg Government Center (600 E. Fourth St.) and Human
  Resources (Judge Clifton E. Johnson Building, 700 E. Fourth St., Suite 220) instead of two
  identical "Business Office" entries (#361). Update 10002 changes placed blocks still on the
  old defaults.

## 1.0.2 (Nov. 26, 2026)

- Meck office location: saved offices now replace the two default offices.
  Before, Drupal appended them after the defaults, so edits to the offices
  were saved but the form and footer kept showing Business Office 1 and 2.

## 1.0.1 (Nov. 23, 2026)
- The existing render paths now include core SDCs, `components/meck_contact_info/`
  and `components/meck_office_location/` (`.component.yml` and `.twig` each), so
  Canvas can list and place both. The block templates now include the SDCs.
  Rendered HTML stays the same.
- The `meck_office_location` SDC `locations` prop is a list of any length of
  offices (`{label, line1, line2, url}`). For Canvas 1.13 the module maps each
  office onto a hidden (`no_ui`) `meck_office` field type and widget. The block
  still passes the composed `locations` list.
- The office location SDC attaches `meck_office_location.css`, which gives the
  `tel:` and `mailto:` links a target of at least 24 by 24 CSS pixels.

## 1.0.0 (Nov. 22, 2026)
- First release: Meck contact info and Meck office location blocks, successors
  to `datum_block:contact-info` and `datum_block:office-location`.
