# Reference descriptions — 1.0.5

Code-only replacement of meck_aq_data_widgets 1.0.4, then `drush cr` and fresh page/assets reload on MikeT IDE TEST. No uninstall, config import, updates, layout resave or key/settings changes. No installation was performed by this executor.

Inspected actual downloaded images with Read:
- /workspace/aq-camera-dx-2026-11-07/reference-good.body (2048x1536 WebP)
- /workspace/aq-camera-dx-2026-11-07/reference-landmarks.body (2048x1536 WebP)
Public source URLs remain unchanged in src/Camera.php.

Existing text had the five names/distances, but lacked left-to-right/leader-line relationships and the printed historical credit/date overlay. Original alt also carried lengthy prose. Both references now have short alt and adjacent, always-visible plain HTML descriptions; each image's aria-describedby points to its unique description ID. The diagram uses a native ordered list. No obsolete longdesc attribute, collapsed disclosure or JavaScript is needed to read descriptions. Two simultaneous blocks were rendered and their IDs/associations checked.

SC1.1.1: this addresses the identified missing non-text equivalent for these static references. It is NOT a blanket WCAG2.2AA conformance certification. All five diagram labels/distances were legible in the downloaded image. No compass direction, distance origin, capture timezone or current visibility assessment was inferred. The printed overlay is transcribed as source text, explicitly timezone-unknown and not a current observation.

Not verified: image-of-text acceptability under SC1.4.5, raster annotation/leader-line contrast at rendered sizes, white credit/time text over the photographic background, low-vision legibility on mobile, actual Meck theme text/focus contrast, real screen-reader association behavior and zoom/reflow. Plain HTML makes the information readable without relying on raster labels, but does not alone certify every aspect of the source image. These are parent IDE/manual review checks. The current-camera changing-information equivalence limitation remains explicit and unchanged; static descriptions do not replace changing live visibility.

Production delta only: Camera reference-description constants, reference section of Twig and version1.0.5. Current-camera fallback JavaScript/CSS are byte-identical to1.0.4; Google map, registry/JSON, Bar/Dial and other widget code remain unchanged. New rendered-description regression failed before implementation and passes on isolated Drupal10.6.20/11.4.11. Inherited11 camera JS cases,18 PHP AQ/feed/weather/camera/geography groups and6 viewport assertions pass. Browser/AT tests were not performed through Shell; no IDE/live changes or credentials accessed.
