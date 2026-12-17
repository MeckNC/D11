# Changelog

## 1.4.5 – Dec. 16, 2026

- Photos from Acquia DAM use their DAM description as alt text, as in every Meck component. The
  Hero used the photo's file name when the DAM alt text field was empty.

## 1.4.4 – Dec. 16, 2026

- Acquia DAM photos are asked for at quality 80 (`ImageSizes::HERO_QUALITY`).

## 1.4.3 – Dec. 12, 2026

- The callout heading takes the font, size, weight and line height of its heading level from MeckNC Typography
  (theme meck_uswds 1.0.157, meck-headings.css); the component no longer sets its own heading
  size. Colors are unchanged.

## 1.4.2 – Dec. 9, 2026

- Colors (Mike, Dec. 9): the gradient and the band color beside the text offer every approved
  gradient and palette color again, and saved heroes show as saved. 1.4.1's theme-only limit is
  undone.

## 1.4.1 – Dec. 9, 2026

- The hero gradient and the beside-the-text band color use the theme palette
  (teal, orange, navy, blue). A stored gold, green, purple or other off-palette
  color falls back to Dark Blue, or to the gradient color for the band.

## 1.4.0 – Dec. 9, 2026

- **Band color and text color for the photo beside the text.** The Hero
  block form has two optional Meck color pickers, used when Photo placement
  is **Beside the text**: **Band color** (a palette color, with shades, in
  place of the gradient's solid color) and **Text color** (a palette color
  for the heading and text, in place of white). The form refuses a pair
  under 4.5:1, and a pair that later drops under it falls back to the
  gradient color and white. Saved as the palette refs `band_color` and
  `text_color`; empty keeps the look from 1.3.1. Rendered by meck_uswds
  1.0.131 (`--meck-hero-band`, `--meck-hero-text`).

## 1.3.1 – Dec. 9, 2026

- **The hero keeps its color on every screen size.** With the meck_uswds
  theme, phones and tablets showed the text band in the theme's bright blue
  whatever Gradient color the hero had, so a navy hero turned bright blue
  on a phone. The block now passes its solid color (`band`) for both photo
  placements, and meck_uswds 1.0.130 uses it for the band on phones and
  tablets.

## 1.3.0 – Dec. 8, 2026

- **Photo placement.** The Hero block form has a Photo placement choice:
  **Behind the text** (as before: the photo fills the hero under the
  gradient color) or **Beside the text** (the photo sits in its own 4:3
  frame with rounded corners to the right of the text, on a band in the
  gradient's solid color). Wide screens only; phones and tablets show the
  photo above the text either way. The photo focus still sets the crop.
  Saved as `photo_layout` (`background` or `beside`); heroes saved before
  1.3.0 stay behind the text.
- **Phones show the photo above the text**, for both placements. With the
  meck_uswds theme this was already so. The module's own markup (other
  themes) hid the photo on phones from 1.0.1 to 1.2.0; it now shows it,
  13.5rem tall and cropped around the photo focus, above the text band, and
  the 1x1 GIF `<source>` that kept phones from loading it is removed.
  There, **Beside the text** is side by side from 1024px; tablets stack the
  photo above the text box.
- **Block form:** the **Phone** preview shows the photo above the text band
  and follows the focus dot; the note reads "Phones show the photo above the
  text."
- The block passes `layout` and `band` (a `var(--meck-gradient-…-solid)`
  value) to the theme; meck_uswds 1.0.123 draws the layout.

## 1.2.0 – Dec. 4, 2026

- **Gradient color picker.** The Hero block form has a Gradient color (the
  Meck color picker with the approved meck_colors gradients), for the color
  over the photo on wide screens. A hero with no color saved follows the
  site's default hero gradient (Appearance › Meck page defaults); a color
  picked on the block always wins. Saved as `gradient` (a gradient id).
- The block passes the gradient to the theme as `gradient` (a CSS
  linear-gradient); meck_uswds 1.0.83 puts it on the hero as
  `--meck-hero-gradient`, falling back to its old blue.

## 1.0.4 – Nov. 26, 2026

- Hero buttons are Meck Buttons (Primary: Solid Orange, Secondary: White Orange) in a .meck-buttons group.

## 1.0.3

- The Photo focus icons come from Meck Font Awesome (`meck_fontawesome`) instead of the old meck theme's `icon-fa` library, so that theme can be retired. Without Meck Font Awesome the form uses the same icons as inline SVG, as before.

## 1.0.2

- The Photo picker is the Meck component image picker (opens on Acquia DAM), with the same photo focus controls under the picked photo (meck_component_base 1.5.11 `#mmp_extra`). The older Meck Hero picker remains only as a fallback.

## 1.0.1 - Oct. 30, 2026

- **Phones show the hero without the photo.** Below 640px (`max-width: 39.99em`, the theme's 40em breakpoint) the photo is hidden and the hero becomes a #211746 text band with white text, 12px corners and a 6px poppy red (#ef3e3d) top stripe, inside the page margins. Red is only the stripe, never behind text. Always on, no setting.
- **Phones don't download the photo.** The `<picture>` now has a `<source media="(max-width: 39.99em)">` with a 1x1 inline GIF before the `<img>`, so phones pick the GIF and never request the photo. The CSS also hides the picture. Tablets and desktops (640px and up) are unchanged: same photo, `srcset`, `sizes` and focus point.
- **Buttons on the band:** the primary button stays `usa-button usa-button--secondary` (white on #d93838, 4.59:1). The outline button, whose red text would be only 3.58:1 on purple, is white text with a white border on the band (16.46:1); hover is a white fill with #211746 text. The focus ring on the band is 3px white with a 2px offset.
- **Block form:** the **Phone** preview now shows the text band without the photo (it follows the Title field and hides the button bar when there are no buttons), and the note adds "Phones show the text band without the photo." The focus dot and the **Wide screen** (desktop) preview are unchanged; the focus point still sets the crop on tablets and desktops.
- Library versions are 1.0.1. No config, schema or update hook changes; clear caches after updating.

## 1.0.0 - Oct. 29, 2026

- **New Layout Builder block "Hero"** in **Mecklenburg Components**. It uses the meck theme hero markup and classes (`usa-hero`, `usa-hero__callout meckco-hero__callout`, `usa-hero__heading meckco-heading-N`, `usa-button-group`), so on the meck theme it looks just like the theme hero: a full-width photo with 12px corners and a white text box over it, on phones too.
- **Fields:** Title, Heading level (H1 to H6, default H1), Heading style (default 2), Text (plain text), Photo (Acquia DAM or image media, same small Media Library picker as Staff Directory), "The photo is decorative," and up to two buttons. The primary button is `usa-button usa-button--secondary` and the secondary is `usa-button usa-button--outline`. Links must start with `/`, `https://`, `mailto:` or `tel:`; `javascript:` and other schemes are rejected with a message, and button text without a link (or a link without text) is an error.
- **Photo:** the hero uses the uncropped image, never the theme's fixed 1408×600 and 1024×555 crops. Acquia DAM photos use the Widen URL with only `w=` added (480, 768, 1024, 1408 and 2048, never wider than the original); local files use scale-only image styles. The image has a `srcset` and `sizes`, `loading="eager"`, `fetchpriority="high"`, `width` and `height`, and is cropped in CSS with `object-fit: cover` and `object-position` from the photo focus (minimum height 34.5rem, like the theme). Alt text comes from the media item; a decorative photo gets `alt=""`.
- **Photo focus.** Under the photo picker a **Photo focus** fieldset shows the photo with a focus dot, a status line and side-by-side **Wide screen** (desktop) and **Phone** (375px) previews with the text box shaded where it covers the photo. When a photo is picked or changed, the editor's browser finds the faces and sets the focus:
  - One face: its center ("Face found, focus set automatically.").
  - Several faces: the center of all the faces ("3 faces found, focus set on the middle of the group.").
  - No face: centered, 50% 50% ("No face found, focus is centered. Drag the dot to set focus.").
  - Editors can drag the dot or select it and use the arrow keys (1% a step, Shift + arrow 10%, Home/End and Page Up/Page Down too). The status says "Focus set by hand." and **Reset to automatic** runs detection again.
- **Face detection runs only in the editor's browser**, the same way as Staff Directory 1.2.0: MediaPipe Tasks Vision 1.2.0 (Apache-2.0, SIMD build) is bundled in `js/vendor/mediapipe/` with the BlazeFace short-range model and, new for heroes, the BlazeFace **full-range** model (Apache-2.0, about 1 MB) for small faces in wide group and scene photos. The photo is checked whole and in overlapping tiles; matches are merged and a face must be found twice (or once with high confidence), which removes false hits such as hands. Loaded with a dynamic `import()` only after a photo is picked in the block form. No CDN, no API key, nothing is sent anywhere. Visitors load none of it.
- **Storage:** `focus_x`, `focus_y` (0 to 100, percent) and `focus_mode` (`auto`, `manual`, `none` or empty) in the block configuration, with config schema. No entity, media type, field or update hook.
- **Route** `/meck-hero/focus-image/{media}` streams the picked photo (at most 1600px wide) from this site so the browser can read its pixels. Editors only (layout or block permissions), CSRF token, image media the editor can view, `Cache-Control: private, max-age=300`. Acquia DAM: the uncropped Widen rendition over https (image types only, 8 MB cap, 10-second timeout, https redirects only), then the media thumbnail.
- **Theme fallback:** when the active theme is not meck, a small `meck_hero/theme_fallback` library copies the theme hero, heading and button look. Icons in the form use Font Awesome from the meck theme (`meck/icon-fa`), with inline SVG when it is missing.
- Accessibility: WCAG 2.1 AA. See `WCAG-2.1-AA-report.md`.
