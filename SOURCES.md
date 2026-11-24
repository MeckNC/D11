# Magic Kingdom rides — Property Map demo sample data (sources)

**Research date:** 2026-11-06 (America/New_York)  
**Files:** `magic-kingdom-rides.json` (this notes file)  
**Scope:** Research-only sample for a **new** Drupal Layout Builder Property Map IDE test page. No module install, no Drupal page creation, no paid geocoding, no API keys, no signed-in scraping.

## Disclaimer

- This is **test/demo content** for UI (list + map, keyword search, category filter, Load more, colored pins + legend). It is **not** an official Disney page.
- Attraction **names** and **detail URLs** point at Walt Disney World Resort official pages. Disney marks and attraction names belong to Disney.
- **Category keys/labels/colors/letter codes** are an **editorial demo taxonomy** for Mecklenburg Property Map testing — **not** official Disney classifications.
- **Descriptions** are short **original** paraphrases for demo UX (height facts taken from public Disney pages). They are not copied marketing copy.
- **Images** are intentionally empty (`null`) to avoid copyrighted park photography.
- **Address** on every record is the park’s commonly listed physical address. It does **not** uniquely geocode each ride; map pins use per-ride public geodata instead.

## Park address

| Field | Value |
| --- | --- |
| Address used | Magic Kingdom Park, 1180 Seven Seas Drive, Lake Buena Vista, FL 32830 |
| OSM | [way/297428432](https://www.openstreetmap.org/way/297428432) — `addr:housenumber=1180`, `addr:street=Seven Seas Drive`, `addr:city=Lake Buena Vista`, `addr:state=FL`, `addr:postcode=32830`, `wikidata=Q1324340` |
| Other listing | Visit Orlando Magic Kingdom Park listing uses the same street address |
| Caveat | The same address is widely used for Magic Kingdom / Transportation & Ticket Center GPS routing. Do not treat it as a unique per-ride geocode. |

Park center (context only): Wikidata [Q1324340](https://www.wikidata.org/wiki/Q1324340) P625 ≈ 28.418611, −81.581111.

## Official name + URL sources

Primary index: [Magic Kingdom Attractions and Rides](https://disneyworld.disney.go.com/attractions/magic-kingdom/) (fetched 2026-11-06).

Each `detail_url` was HTTP GET–verified as **200** on 2026-11-06 (America/New_York). Slugs that 404’d and were corrected:

| Attempted slug | Result | Correct official slug |
| --- | --- | --- |
| `the-barnstormer` | 404 | `barnstormer-starring-great-goofini` |
| `peter-pans-flight` | 404 | `peter-pan-flight` |

Official attractions index also linked those corrected paths.

## Categories (demo only)

Accessible, distinguishable palette; pins should also show the **letter** (not color alone):

| key | label | letter | color |
| --- | --- | --- | --- |
| `coaster` | Coaster (demo category) | C | `#C2410C` |
| `boat_ride` | Boat ride (demo category) | B | `#1D4ED8` |
| `dark_ride` | Dark ride (demo category) | D | `#7C3AED` |
| `family_ride` | Family ride (demo category) | F | `#047857` |

## Coordinate methodology

1. Prefer **OpenStreetMap** objects inside the Magic Kingdom area (Bay Lake, FL), confirmed by `name` (and when present `wikidata` / `tourism` / `attraction` tags).
2. Cross-check with **Wikidata** `P625` when the item is Magic Kingdom–specific or clearly lists Florida coords.
3. Use **Nominatim** viewbox search bounded to approx. `28.415–28.424, −81.587–−81.574` only to discover OSM ids; then re-fetch the OSM object via `api.openstreetmap.org` for centroids.
4. **Never invent** coordinates. If only Disneyland / Paris / Shanghai coords existed on a shared type item, those were **rejected**.
5. No Google Geocoding / paid APIs / Disney private APIs.

### Rejected / caution examples

- Wikidata/OSM `P10689:824031784` for “Pirates of the Caribbean” resolves to **Disneyland, CA** — not used. MK pin uses OSM `way/310187834` in Bay Lake, FL (Wikipedia MK coords nearby as secondary confirmation).
- Wikidata `Q115857838` (Tiana’s Bayou Adventure) currently exposes Disneyland CA coords — not used; MK OSM `way/1286973606` used instead.
- Shared type items for Dumbo / Mad Tea Party / etc. often list California first — Florida OSM footprints used instead.

## Per-ride coordinate attribution (summary)

| slug | lat,lng | Primary source |
| --- | --- | --- |
| space-mountain | 28.419171, −81.577227 | OSM way/296326395 (+ Wikidata Q2306317) |
| big-thunder-mountain-railroad | 28.420264, −81.584672 | OSM way/324922684 (+ Wikidata Q85474505 / Q859406) |
| seven-dwarfs-mine-train | 28.420596, −81.580059 | OSM way/1313242613 (+ Wikidata Q2182970) |
| tron-lightcycle-run | 28.420385, −81.576734 | OSM way/804994339 (+ Wikidata Q123594444 nearby) |
| the-barnstormer | 28.420585, −81.578452 | OSM way/296370636 (+ Wikidata Q2884723) |
| pirates-of-the-caribbean | 28.417860, −81.584549 | OSM way/310187834 (Bay Lake); Wikipedia MK coords nearby |
| jungle-cruise | 28.417965, −81.583502 | OSM way/236952531 (`attraction=boat_ride`) |
| tianas-bayou-adventure | 28.419198, −81.585145 | OSM way/1286973606 (`attraction=log_flume`) |
| its-a-small-world | 28.420619, −81.582098 | OSM way/699034483 (+ Wikidata Q137529286) |
| haunted-mansion | 28.420695, −81.583009 | OSM way/41831418 (+ Wikidata Q2030983) |
| peter-pans-flight | 28.420250, −81.582054 | OSM way/296377266 |
| under-the-sea-journey-of-the-little-mermaid | 28.421387, −81.579899 | OSM way/296373910 (+ Wikidata Q3521602 MK P625 nearby) |
| many-adventures-of-winnie-the-pooh | 28.420030, −81.580310 | OSM way/296376464 (+ Wikidata Q2785728) |
| buzz-lightyear-space-ranger-spin | 28.417981, −81.579771 | OSM way/779986016 (+ Wikidata Q2916664) |
| dumbo-the-flying-elephant | 28.420445, −81.578927 | OSM way/1313879104 |
| mad-tea-party | 28.419985, −81.579756 | OSM way/296367720 |
| magic-carpets-of-aladdin | 28.418453, −81.583487 | OSM way/699096734 |
| prince-charming-regal-carrousel | 28.420135, −81.581200 | OSM way/296376958 |
| astro-orbiter | 28.418425, −81.579150 | OSM node/3000151783 (+ Wikidata Q2776790) |
| tomorrowland-speedway | 28.419744, −81.578964 | OSM way/296366634 (named track segment; approximate footprint) |
| tomorrowland-transit-authority-peoplemover | 28.418545, −81.578932 | OSM way/459326366 (+ Wikidata Q2908764) |

OpenStreetMap data © OpenStreetMap contributors, ODbL. Wikidata/Wikipedia under their respective licenses.

## Counts

- **21** rides total  
- **21** with sourced coordinates  
- **0** left null (all selected rides had usable MK OSM footprints)  
- Enough for **Load more** at 10/batch (≥2 batches) and multi-category filter testing  

Category spread: coaster 5 · boat_ride 4 · dark_ride 5 · family_ride 7.

## Constraints / out of scope (this research pass)

- No Property Map module changes, no IDE page creation, no Drupal config import.
- No Acquia DAM / Media images.
- No inventing of coordinates when public MK geodata was missing (none missing for the final 21).
- Seasonal overlays (e.g. Jingle Cruise) noted only in description where Disney’s public page said so; slug remains `jungle-cruise`.

## Suggested next step (parent agent)

Use `magic-kingdom-rides.json` to preload a **new** MikeT IDE Layout Builder test page Property Map block (locations in block config; geocode fields already filled — do not re-geocode with a paid key for this demo).
