# Public-source provenance — 1.0.2 (November 7, 2026)

No EPA application-internal API, Google map scraping, credentials or tile harvesting used.

## Stations (bundled data/stations.json)
Official EPA AQS site metadata: https://aqs.epa.gov/aqsweb/airdata/aqs_sites.zip
Schema: https://aqs.epa.gov/aqsweb/airdata/FileFormats.html
Downloaded November7,2026; each selected record Extraction Date June26,2026; no Site Closed Date.
County station identities/purposes cross-checked with https://airquality.mecknc.gov/data/sites.
Exact current-feed site labels are aliases to these official AQS records, not fuzzy matches:

| Feed label | AQS ID | Official name | Source latitude,longitude | Source datum |
|---|---|---|---|---|
| Garinger |37-119-0041|Garinger High School|35.2401,-80.785683|WGS84|
| Remount |37-119-0045|Remount|35.213171,-80.874084|WGS84|
| University Meadows |37-119-0046|University Meadows|35.314158,-80.713469|WGS84|
| Ramblewood Park |37-119-0047|Ramblewood Park|35.123954,-80.907577|NAD83|
| Friendship Park |37-119-0048|Friendship Park|35.281791,-80.851473|NAD83|
| I-85 Equipment Drive |37-119-0050|Equipment Dr|35.278292,-80.796996|WGS84|

Equipment Dr's official address is4850 Equipment Drive; county description identifies the I-85 Equipment
Drive station near I-85. Garinger is the county high-school station. These explicit aliases are bundled.
Current feed returned Garinger,Remount,Friendship Park,Ramblewood Park,I-85 Equipment Drive; University
Meadows currently has no returned reading and is explicitly unavailable, not omitted/assigned zero.
Registry retains official IDs, source datum/name/address and provenance per station. Unmatched readings
remain in list and receive no fabricated location. Source metadata update date is not a measurement date.

## Reference geography (bundled data/mecklenburg.json)
U.S. Census Bureau 2024 generalized county cartographic boundary:
https://www2.census.gov/geo/tiger/GENZ2024/shp/cb_2024_us_county_500k.zip
Subset GEOID37119, Mecklenburg County, NC only. Generalized county boundary, not survey/legal boundary
or street network. U.S. federal government geographic data used with visible attribution; no commercial
basemap licence/key or tile-service assumption. Original geographic CRS NAD83, EPSG4269.
NAD83 coordinates transformed to EPSG4326 using PROJ operation "NAD83 to WGS 84 (1)" (4m stated accuracy;
no numerical displacement for these points). Source datum retained in registry. Boundary and all marker
positions share this reference. Rendering uses a local equirectangular projection with cosine latitude
correction, one uniform scale and fixed county extent; geometry never derived from fictional markers.

## Camera and reference images (linked, not copied into release)
Current JPEG: https://mecksusftp001.blob.core.windows.net/airquality/visibility_images/current_visibility_image.jpg
County good reference: https://mecknc.widen.net/content/wp53ujqwqm/web/Air-Monitoring-%20Good%20AQ%20Image
County landmark reference: https://mecknc.widen.net/content/u6qhympw8w/web/Air-Monitoring-Landmarks%20Image
All appear on https://airquality.mecknc.gov/data. Images read directly during this release investigation.
Current image visibly contains a date/time overlay but no verified timezone/freshness contract; do not
convert it or claim download time is capture time. References depict the same Charlotte skyline scene.
Landmark names/distances transcribed from the labelled reference, with the explicit qualification that
those are reference labels, not statements about what is visible in today's image. No dynamic atmospheric
assessment is generated. Fixed-scene alt/context is provided; unavailable current textual visibility
assessment is clearly disclosed. This limitation remains relevant to WCAG1.1.1 acceptance.

No claim the camera photograph/reference images are public-domain; the component uses the same existing
public county image URLs rather than redistributing copies or republishing them on an external platform.
