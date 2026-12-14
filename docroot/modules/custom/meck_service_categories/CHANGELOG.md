# Changelog

## 1.3.0 – Dec. 14, 2026

- Meck Facility gets **Parent location** (Mike, Dec. 14). The question "Is this facility part of a parent location?" defaults to No. For Yes, editors pick the type (Facility, Park or Historic Property, offering only the types with pages on this site), then the page from that type's list. Example: a dog park inside a park. The field is `field_parent_location`, a single node reference using the new `meck_parent_location` widget. Update 10004 adds it.

## 1.2.0 – Dec. 13, 2026

- Facility category on Meck Facility is one dropdown per category, with **Add another item**
  (was a type-ahead box). The dropdown lists the Facility category taxonomy (County's shared
  categories and the site's own) as a tree, children indented under their parent (Park and Rec
  > Dog Parks); unpublished categories are left out, except one a page already has. New widget
  **Dropdown per term (Meck)**; update 10003 sets it.

## 1.1.0 – Dec. 13, 2026

- Two more shared lists on www: **Facility amenities** and **Regions** (starting with North,
  Central, South). Other sites read them with the rest; a www not updated yet still feeds the
  older lists.
- Meck Facility gets **Amenities** (checkboxes: www's list, plus Park amenities where the site
  has them, as on Park and Recreation) and **Region**, after Category on the edit form
  (`drush updb`: update 10002, safe to run again).

## 1.0.0

- First version: Appearance > Meck Service Categories (Departments,
  Categories, Audiences with fixed keys), the www feed, read-only copies on
  other sites, and matching vocabularies kept by key.
- This site's department: new Meck Service pages start with it; Department
  is required once it uses the shared list.
- "Add several at once" for long lists; TermMatcher suggestions for the
  mapping sheet (scripts/meck-service-terms-report.php) and the migration
  (scripts/meck-service-taxonomy.php).
