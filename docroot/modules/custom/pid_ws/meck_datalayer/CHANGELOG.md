# Changelog

## 1.0.0 (2026-11-16)
- New module. Pushes contentType, nodeId, siteHost and per-vocabulary term names
  (tags_<vocabulary>) to window.dataLayer in the head of public node pages, before GTM.
- No output on admin, node edit/layout/revisions, user or other non-node pages; nothing personal.
- Page cache / Varnish safe: route + url.site contexts, node + term cache tags.
