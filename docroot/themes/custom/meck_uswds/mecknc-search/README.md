# MeckNC search for the meck_uswds theme

A search page for mecknc.gov sites, built on SearchStax Site Search. It opens on the site
you're on, with a **Search within** choice of that site or all of MeckNC.gov, and uses the
Meck design tokens for its look.

This folder is everything Drupal needs. It's made by `npm run package` in the
`mecknc-search/search-ui` project; don't edit these files by hand (see
[Updating](#updating)).

## What's in this folder

| File | What it is |
|---|---|
| `mecknc-search.js` | The search page script. One self-contained file; it doesn't load anything else. |
| `mecknc-search.css` | Its styles. Every rule is scoped to the search area, so the rest of the page is untouched. |
| `mecknc-search-suggest.js` / `.css` | Suggestions for the search box in every page's header (3 KB). Loaded on every page. |
| `search-markup.html` | The empty boxes the script fills in. This is what goes on the page. |
| `test-block.html` | Ready to paste into a Full HTML block for testing: the stylesheet, the markup and the script. |
| `mecknc-search.libraries.yml` | The two library entries to add to `meck_uswds.libraries.yml` when it goes live. |
| `BUILD.txt` | When this package was built, and the SearchStax version inside it. |

The script and stylesheet are too big for a Full HTML field (about 252 KB and 71 KB), which is
why they live in the theme. The markup is under 1 KB.

## 1. Add the folder to the theme

In the Acquia Cloud IDE:

1. Find the meck_uswds theme: `docroot/themes/custom/meck_uswds/`.
2. Copy this whole folder in, so you have:
   ```
   docroot/themes/custom/meck_uswds/mecknc-search/mecknc-search.js
   docroot/themes/custom/meck_uswds/mecknc-search/mecknc-search.css
   ...
   ```
3. Commit, push and deploy the way you deploy other theme changes.

Adding the folder changes nothing on any site. No page loads these files until you add them
in step 2, and the script stops straight away on a page without the search markup.

If your theme is not at `/themes/custom/meck_uswds/`, change the two paths in `test-block.html`
before pasting it. (In the source project, change `THEME_PATH` in `scripts/package.mjs` and
re-run `npm run package`.)

## 2. Test it on one page

1. On the site you're testing, open an unlinked page (or make one) in Layout Builder.
2. Add a **Full HTML** text component and paste the whole of `test-block.html`.
3. Save, and open the page with a search in the address, the way the site's header search
   box sends people:
   ```
   https://<site>.mecknc.gov/<your-page>?keyword=vaccines
   ```

### What to check

- [ ] Results appear straight away, and the search box says "vaccines".
- [ ] **Search within** shows "Current site (<site>.mecknc.gov)" selected, then "All of MeckNC.gov".
- [ ] Choosing "All of MeckNC.gov" re-runs the search across every site.
- [ ] Clicking a result's title, its web address, or anywhere on the card opens that page.
- [ ] Tab to a result and press Enter: it opens too.
- [ ] The **Page Type** filter narrows the results.
- [ ] The site's own header, footer, menu and fonts look the same as on other pages.
- [ ] On a phone, the filters fold into a **Filter By** button.

### Testing on a site that isn't in use

- **"Current site" may show no results.** A site that isn't in use probably has few or no
  pages in the search index, so this is expected. To try it with real content, add
  `&site=health`; the page then acts as if it were on health.mecknc.gov:
  `?keyword=vaccines&site=health`. Any subdomain name works.
- **Test searches count in SearchStax analytics** on a live `*.mecknc.gov` address. A few
  are harmless. Test copies such as www-test.mecknc.gov don't count.

### Testing in the Cloud IDE preview

The IDE's preview address isn't `*.mecknc.gov`, so there's no "current site": the
**Search within** choice is hidden and searches cover all of MeckNC.gov. Add `?site=health` to
see it. Analytics stay off there.

## 3. Going live

When the test looks right, the new search replaces each site's `/search` page. Today that
page is a Drupal Views search, and the header search box sends people to it as
`/search?keyword=…`. The new page reads that same `keyword` value, so the header search box
doesn't need to change.

1. Add both entries from `mecknc-search.libraries.yml` to `meck_uswds.libraries.yml`, and add
   `- meck_uswds/mecknc-search-suggest` under `libraries:` in `meck_uswds.info.yml`, so the header search
   box gets suggestions on every page.
2. On the `/search` page only, attach the library and output the markup from
   `search-markup.html`. Two common ways:
   - a Twig template override for the search view's page, with
     `{{ attach_library('meck_uswds/mecknc-search') }}` and the markup; or
   - a block containing the markup, placed only on `/search`, with the library attached.
3. Remove or hide the old Views search results on that page.
4. Clear caches (`drush cr`) and check one site, then the rest.

Because every subdomain shares the theme, this turns the new search on everywhere at once,
and each site defaults to searching itself. www.mecknc.gov has no "current site", so there the
**Search within** choice is hidden and it searches all of MeckNC.gov.

Remove the test block from the test page once the real page is live; otherwise it keeps
loading its own copy of the files.

## Turning it on in meck_uswds (the switch)

The theme has a setting, off on every site unless set, that puts this search on a site's
`/search` page and in its search boxes in place of Drupal's own:

```
drush cset meck_uswds.settings meck_searchstax_ui dev -y && drush cr    # the Dev app copy (mecknc-search-dev/)
drush cset meck_uswds.settings meck_searchstax_ui prod -y && drush cr   # the production app copy (mecknc-search/)
drush cset meck_uswds.settings meck_searchstax_ui '' -y && drush cr     # off: Drupal's search page again
```

With it on, `/search` shows this search (the Drupal results, filters and "Search in" choices are
not printed), the header and hero search boxes get these suggestions, and Search suggest's own
suggestions script is left out so a box never has two lists.

## Things worth knowing

- **Search settings live in the SearchStax console, not here.** Filters (facets) and their
  labels, the result fields, and ranking (services boosted at 5, news at 1) are all set there,
  and changes apply without touching these files.
- **Result summaries are shown as plain text.** Drupal's summary field holds HTML, sometimes
  with styles pasted in from Word; the script strips that so every card looks the same, and
  stops long summaries at three lines.
- **Typos and duplicates come from the content.** If a result has a typo or appears twice
  (cloned pages), fix the page in Drupal; it's corrected in search at the next re-index.
- **Test copies search the real site.** An address with `-test`, `-dev` or `-stage` after the
  subdomain counts as that site: health-test.mecknc.gov searches health.mecknc.gov's pages, and
  www-test.mecknc.gov acts like www (no **Search within**, searches all of MeckNC.gov). The
  endings are listed in `src/config.ts`.
- **Analytics** run only on the live `*.mecknc.gov` addresses, not on test copies.
- **Autosuggest isn't limited to the current site**; it suggests terms from all of MeckNC.gov.

## If something goes wrong

| What you see | Likely cause |
|---|---|
| Empty space where the search should be | The script didn't load. Open the browser's developer tools, Network tab, reload, and look for `mecknc-search.js` with a 404: the path in the block doesn't match where the folder is. |
| Search works but looks unstyled | Same, for `mecknc-search.css`. |
| No results under "Current site" | The site has no indexed pages (see [Testing on a site that isn't in use](#testing-on-a-site-that-isnt-in-use)), or try "All of MeckNC.gov". |
| Changes to the files don't show | Drupal or the browser is serving the old copy. Clear Drupal caches and hard-refresh. |
| An error in the browser console mentioning SearchStax | Check that searchcloud-17-us-east-1.searchstax.com isn't blocked, and note the message for SearchStax support. |

## Updating

In the `mecknc-search/search-ui` project:

1. Change the source in `src/` (see that project's README).
2. Run `npm run package`. It rebuilds `package/mecknc-search/` and `package/mecknc-search.zip`.
3. Replace the folder in the theme with the new one, deploy, and clear caches.

The markup on the Drupal page doesn't change between versions.

## Changed in D11 (Mike, Dec. 8, 2026): no SearchStax keys in these files

meck_uswds 1.0.125 and meck_search_suggest 1.4.0 changed the settings block in
`mecknc-search.js` and `mecknc-search-suggest.js` (the built files) so the
search page asks the Drupal site, and the site asks SearchStax with the keys
kept in Meck keys (Configuration > Meck Components > Keys and settings):

| Setting | Was | Now |
|---|---|---|
| `searchURL` | the app's `…/emselect` address | `/meck-search/emselect` |
| `suggesterURL` | the app's `…_suggester/emsuggest` address | `/meck-search/emsuggest` |
| `searchAuth` | the Read Only token | `""` (the site adds the token) |
| `trackApiKey` | the tracking key | `drupalSettings.meckSearchstax.trackApiKey` (from Meck keys) |
| `relatedSearchesAPIKey` | a key | `""` (related searches are off) |

The site answers with SearchStax's own JSON, so nothing else changes. Which
collection is searched is decided on the server: each environment's
"Search API" address and Read Only token on its Keys and settings tab.

**Before the next `npm run package`:** make the same change in the
`search-ui` source (its app settings), or the build puts the keys back in the
browser and the site's routes stop being used.

Also changed in D11 (Mike, Dec. 9, 2026): the results summary ("Showing 1 - 10 of 340 results") is a `<div class="searchstax-feedback-container">`, not an `<h4>`: with no results it was an empty heading (WCAG 1.3.1). Carry this into the `search-ui` source's searchOverviewTemplate.
