# Changelog

## 1.6.0 – Dec. 5, 2026

- **Department sites get only their County News stories and Calendar events.** On a site
  other than County, County News and Calendar, news and events listings show County News /
  Calendar items only when tagged with the site's department (Meck Regions) or the block's
  **Departments** (index field `departments_uuid`); the site's own items always show. County
  still shows every County News story and Calendar event. Before, department sites showed all
  of them. Falls back to the old rule where the index has no departments yet.
- `SiteScope::departmentOptions()`: the shared Department list for the blocks, programs indented.
