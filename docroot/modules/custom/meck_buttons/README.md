# Meck Buttons (meck_buttons)

The MeckNC action buttons from Figma file P6cdTLB4o4MKf3zLsho4dK, page "DS / Components / Button"
(node 1518:36). Two styles (Solid, White) in nine tones: Blue, Green, Teal, Purple, Orange, Gold, and
(1.1.0) Red, Navy and Grey from the County 2020 palette.

Requires meck_colors >= 1.1.2 (palette, swatch picker) and meck_fontawesome >= 1.0.2 (which site is www,
its address and the 10-minute cache time).

## The admin page

Appearance > Meck Buttons (/admin/appearance/meck-buttons), permission "Administer Meck buttons".

- The variant matrix: every tone in Solid default, Solid hover, White default and White hover. The
  default samples are real buttons; the hover samples are static pictures of the hover look.
- On www: for each tone, pick the Fill (Solid button, White button outline and White hover), the Hover
  fill (Solid hover) and the White button text from the Meck Colors palette. Save is refused when a pair
  fails: white text on the fill or hover fill under 4.5:1, the White button text on white under 4.5:1,
  the outline on white under 3:1, or the focus ring's white band next to the fill under 3:1.
- On every other site the page is read-only: "These button styles are managed on www...".

Sizes are fixed (Figma): 183 x 50px minimum, 16px / 10px padding, 10px radius, Roboto SemiBold 20px,
line height 1. Long labels wrap; a button is never wider than its container.

## Sharing (the meck_fontawesome method)

www keeps the styles in State (`meck_buttons.styles`) and publishes the public, read-only feed
`/meck-buttons/styles.json` (palette color ids only, no key). Other sites read it on cron and when the
admin page opens, at most every 10 minutes, keep the last good copy in State (`meck_buttons.remote`) and
keep it if www can't be reached or sends anything that is not valid here. A site that has never read www
uses the standard (locked) styles. Every site uses the same colors.

## Using the buttons in a component

Render element:

```php
$build['apply'] = [
  '#type' => 'meck_button',
  '#label' => $this->t('Apply now'),
  // A Url or a string gives an <a>; without #url, a <button>.
  '#url' => Url::fromRoute('entity.node.canonical', ['node' => 12]),
  '#style' => 'white',   // solid (default) | white
  '#tone' => 'teal',     // blue (default) | green | teal | purple | orange | gold | red | navy | grey
  // '#button_type' => 'submit', for a <button> (default: button).
];
```

Twig include (add the cache tag `meck_buttons:styles` to the component):

```twig
{% include '@meck_buttons/meck-button.html.twig' with {
  label: 'Apply now'|t, url: path('entity.node.canonical', {node: 12}), style: 'white', tone: 'teal',
} only %}
```

Classes (attach the library `meck_buttons/buttons`): `.meck-button` plus `.meck-button--solid` or
`.meck-button--white` and `.meck-button--{tone}`. Optional: `.meck-button--small` (1.5.0: 44px high,
no minimum width, 16px label, for buttons inside components) and `.meck-button--phone-full` (full
width on phones).

Tokens: `--meck-button-{tone}-bg`, `-bg-hover`, `-label`, `-outline` (library `meck_buttons/tokens`) and
`--meck-button-width`, `-height`, `-padding-x`, `-padding-y`, `-radius`.

Nothing here touches USWDS `.usa-button` or the Meck Colors `--meck-color-button-*` tokens.

## SDC notes (1.0.4)

The existing render paths now include a core SDC (`components/meck_button/meck_button.component.yml`
and `meck_button.twig`), so Canvas can list and place the button as "Meck button"
(`sdc.meck_buttons.meck_button`). The render element, the theme hook and the Twig include all render
through it. Rendered HTML stays the same.

## Accessibility

- Real `<a>` and `<button>` elements; the label is the accessible name.
- Focus: on `:focus-visible`, 2px White next to the button and 2px Navy #001E62 outside it, on every
  button. One of the two bands reaches 3:1 on any background; the White band reaches 3:1 against every
  allowed fill.
- Hover is never the only cue: buttons look like buttons in every state.
- Targets are 183 x 50px or larger.
- Set `'#disabled' => TRUE` on the render element or `disabled: true` in Twig. Disabled
  buttons keep the pointer cursor, cannot activate and are skipped by Tab. Disabled links
  have no `href`, retain link semantics with `role="link"`, expose `aria-disabled="true"`
  and are removed from sequential focus with `tabindex="-1"`.
- Both disabled styles use County 2027 White Dark 1 fill, Black Light 3 text and Black
  Light 4 border. Appearance > Meck Buttons previews both disabled styles for every tone.
