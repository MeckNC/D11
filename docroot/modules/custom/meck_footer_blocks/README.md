# Meck footer blocks 1.0.2

Two blocks with plain settings fields. They print the same information as the
Datum footer blocks, so Datum can be removed later:

| Block (plugin ID) | Replaces | Fields |
|---|---|---|
| Meck contact info (`meck_contact_info`) | `datum_block:contact-info` (WWW block ID `contactinfo`) | Office name, phone, email |
| Meck office location (`meck_office_location`) | `datum_block:office-location` (WWW block ID `officelocation`) | Heading, up to three offices (label, two address lines, city, state, ZIP, optional map link), hours label and hours, contact label, phone, email |

Requires Drupal 10.3, 11 or 12 and the core Block module. The block settings
have a config schema.

## Meck USWDS footer

Edit the local Meck office location block on each site under Block layout.
The default placement is in Footer about. Meck USWDS collects enabled,
accessible office blocks and prints them in the page footer. Each filled first
address line marks a primary office. The address list appears when at least two
offices are configured. Offices with different labels can share an address.
Contact details and hours come from the local block, and social links come
from the shared county footer region.

The update seeds missing placements, updates placements still using the former
defaults, and moves any office placements from the retired sidebar. Edited
contact settings are preserved.

Write hours and addresses in AP style, for example "Monday-Friday, 8 a.m.-5 p.m."
and "600 E. Fourth St." The defaults follow the approved footer mockup.

## Output
`meck-contact-info.html.twig` (`.meck-contact-info`) and
`meck-office-location.html.twig` (`.meck-office-location`, a `<dl>`). The theme
styles them. The only module CSS is
`components/meck_office_location/meck_office_location.css`, attached by the
office location SDC: it gives the `tel:` and `mailto:` links a target of at
least 24 by 24 CSS pixels (`display: inline-flex`, `min-height`, `min-width`)
and changes nothing else. Phone numbers link as `tel:` and emails as `mailto:`.
Map links accept `https://` or a path that starts with `/`.

## SDC notes (1.0.1)
The existing render paths now include core SDCs:
`components/meck_contact_info/meck_contact_info.component.yml` and `.twig`, and
`components/meck_office_location/meck_office_location.component.yml` and `.twig`.
Canvas can list and place both as "Meck contact info" and "Meck office location."
The block templates include the SDCs, and rendered HTML stays the same.

The office location SDC has one `locations` prop: a list of any length (0, 1,
2 or more; no `minItems`, no `maxItems`, not required) of offices, each
`{label, line1, line2, url}`. Offices with an empty `line1` are skipped, map
links keep the `https://` or `/` allowlist, and an empty `phone_href` still
falls back to a `tel:` link made from the phone. The block and theme hook pass
the composed `locations` list.

Canvas 1.13 cannot store a plain array-of-objects prop by itself, so the module
maps each office onto a hidden `meck_office` field type (`no_ui`, so it is not
offered in Manage fields) with a `meck_office_default` widget, in
`meck_footer_blocks_canvas_storable_prop_shape_alter()`. Canvas then stores
`locations` as an unlimited multi-value list, and authors add offices with
"Add another item."
