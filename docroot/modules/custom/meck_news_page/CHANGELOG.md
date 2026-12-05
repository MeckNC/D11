# Changelog

## 1.3.0 – Dec. 5, 2026

- Update 10102 (and install): the "content" search index gets `departments_uuid` (the
  Departments field's term UUIDs), and every news story and event is queued for indexing, so
  listings can keep County News and Calendar items to a department.

## 1.2.0 – Dec. 5, 2026

- A program brings its department: saving a story or event tagged with a
  program (for example Storm Water Services) also tags its department
  (LUESA), and any department above that.

## 1.1.0 – Dec. 5, 2026

- **Departments** (`field_departments`, several per item) replaces the single
  Department on Meck News and Meck Event: a story or event can belong to
  more than one department or program. Update 10101 moves the values over
  and removes `field_department` from news and events (Meck Service keeps
  its own).
- Meck Event: **Event category** allows several categories per event, like
  News category on news (already several).

## 1.0.0 – Dec. 5, 2026

- **Department** on Meck News and Meck Event (`field_department`, the main
  Departments list; programs are sub-items). New items start with this
  site's department (Meck Regions › "This site is"). On install, existing
  news and events without one get the site's department (not on County,
  which has no single department).
- **Meck News:** Banner buttons (up to three, each a label and link), Featured
  image title and Featured image caption, all optional.
