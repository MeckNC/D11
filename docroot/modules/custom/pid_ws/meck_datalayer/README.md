# Meck dataLayer (meck_datalayer) 1.0.0

Pushes page facts to the Google Tag Manager dataLayer on public node pages, in the page
`<head>` **before** the GTM container (google_tag module) loads, so GTM Data Layer Variables
can forward them to GA4 as custom dimensions. No settings, no keys, no calls to Google.

```js
window.dataLayer = window.dataLayer || [];
window.dataLayer.push({
  "contentType": "service",            // node bundle machine name
  "nodeId": "231",                     // node ID (string)
  "siteHost": "health.mecknc.gov",     // host name of the request
  "tags_department": ["Public Health"],                     // term names, one key per vocabulary
  "tags_service_tag": ["Vital Records", "Birth Certificates"]
});
```

## Where it runs
- Only the canonical node page (`entity.node.canonical`, e.g. `/node/231` or its alias) that
  is not an admin route.
- Nothing at all on admin pages, node add/edit/delete/layout/revisions/preview, user pages
  (`/user/*`, login, register, password), taxonomy term pages, Views pages, 403/404 pages or
  any other non-node page (choice: skipped entirely, not even siteHost).
- Logged-in visitors get the same page facts as anonymous visitors (nothing about the visitor).

## Values
- `contentType`: node bundle machine name (`service`, `article`, `page`, ...).
- `nodeId`: node ID as a string.
- `siteHost`: the request host, lower case, no port (`health.mecknc.gov`).
- `tags_<vocabulary machine name>`: names of the **published** terms referenced by the node's
  taxonomy reference fields, grouped by vocabulary (not by field), in field order, without
  duplicates, at most 10 names per vocabulary, 10 vocabularies, 100 characters per name.
  Vocabularies with no published term on the node are left out.

## Never personal
No user name, email, user ID, role, session, form input, query string or path. The values come
only from the node and its terms, so the same output is safe in the anonymous page cache and
Varnish.

## Caching
Cache contexts `route` and `url.site` (one cached copy per node per host); cache tags of the
node and every pushed term (editing a term name or the node updates cached pages).

## Safety
The values are JSON with `<`, `>`, `&`, `'` and `"` written as `\u` escapes, so a term name can
never close the script tag or inject markup. The script runs right after the charset meta tag
(head weight -999), before any library JavaScript, including google_tag's `gtm.js`.

## Install
`drush en meck_datalayer`, `drush cr`. No configuration, no update hooks. Uninstall removes it.
GTM variables and GA4 custom dimensions are set up in the GTM and GA4 web UIs (not by this
module).
