# Changelog

## 1.1.0 – Dec. 12, 2026

- Shared Facilities list (Mike, Dec. 12): "Where offered" picks from the Facilities vocabulary,
  kept on County (Structure > Taxonomy > Facilities) and followed by every site (meck_shared_terms
  1.4.0). Each term has the facility's page and address. A service stores the term's ID, the
  same on every site and in Stage and Prod, so renaming a facility or moving its page keeps every
  service's link. Before, the key was the facility page's address, read from Meck Listing
  Filter's facility list: it broke when a page moved and would not have matched on Prod.
- Update 10001 adds the vocabulary and its fields. `scripts/meck-facility-terms.php seed` makes
  County's terms from the facility pages; `move` changes existing services to the terms.

