# Meck hero

Version 1.0.1 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

A hero block for Layout Builder that looks just like the meck theme hero: a full-width photo with 12px corners, and a white text box over it with a title, short text and up to two buttons. What's new is **Photo focus**. The hero uses the whole, uncropped photo and crops it in the browser around a focus point, so the people or the subject stay in view on tablets and wide screens. On phones (below 640px) the photo is left out: the hero is a purple text band with a poppy red top stripe, and the photo is not downloaded. When an editor picks a photo, their browser finds the faces and sets the focus. Editors can move it by hand.

## Install

1. Copy `meck_hero` to `web/modules/custom/` and enable it (`drush en meck_hero`). It needs core Media and Image; Media Library is used for the photo picker when it is on.
2. In Layout Builder choose **Add block → Mecklenburg Components → Hero**.
3. Existing theme heroes are not changed. Editors swap them for this block page by page.
4. Run `drush cr` after updating.

No new entity, media type, field or update hook is created. Photos come from Acquia DAM (Widen) or core Image media.

## Editor form

| Field | Label | Notes |
|---|---|---|
| `title` | Title | The hero heading. |
| `heading_level` | Heading level | H1 to H6, **default H1** (a page has one H1; use H2 when the page already has one). |
| `heading_display` | Heading style | `meckco-heading-1` to `-6`, default 2. Size only. |
| `text` | Text | Plain text. A blank line starts a new paragraph. |
| `media_uuid` | Photo | Media Library picker (Acquia DAM image types first, then Image types), same as Staff Directory. Autocomplete when Media Library is off. |
| `decorative` | The photo is decorative | Empty alt text. Otherwise the media item's alt text is used. |
| `primary_text`, `primary_url` | Primary button: Button text, Link | `usa-button usa-button--secondary` |
| `secondary_text`, `secondary_url` | Secondary button: Button text, Link | `usa-button usa-button--outline` |
| `photo_layout` | Photo placement | `background` (default: the photo behind the text) or `beside` (the photo in a 4:3 frame next to the text, on a solid color band). Wide screens only; phones show the photo above the text either way. |
| `focus_x`, `focus_y`, `focus_mode` | Photo focus | 0 to 100 percent; `auto`, `manual`, `none` or empty. |

Links must be a page on this site starting with `/`, or start with `https://`, `mailto:` or `tel:`. Anything else (for example `javascript:`) is rejected with a message. Button text needs a link and a link needs text.

## Markup

```html
<section class="usa-hero meck-hero">
  <div><div><picture>
    <img class="meck-hero__img" src="…&w=1408" srcset="…&w=480 480w, … 2048w" sizes="…"
         width="1408" height="704" alt="From the media item" loading="eager"
         fetchpriority="high" style="object-position: 44.4% 35.5%">
  </picture></div></div>
  <div class="usa-hero__callout meckco-hero__callout">
    <h1 class="usa-hero__heading meckco-heading-2">Title</h1>
    <div><p>Text</p></div>
    <ul class="usa-button-group">
      <li class="usa-button-group__item"><a class="usa-button usa-button--secondary" href="/vote">Primary</a></li>
      <li class="usa-button-group__item"><a class="usa-button usa-button--outline" href="https://…">Secondary</a></li>
    </ul>
  </div>
</section>
```

The theme's hero CSS does the look. `css/meck-hero.css` only adds what the focus point needs: the image is a block, `object-fit: cover`, at least 34.5rem tall (as in the theme), and 1408:600 on wide screens. A hero without a photo shows the text box on its own. When the active theme is not meck, `css/hero-fallback.css` (library `meck_hero/theme_fallback`) copies the theme hero, heading and button styles so the block still looks right. Poppy red `#ef3e3d` is never used behind text: the buttons use the theme's #d93838 with white text (4.6:1).

### Phones (below 640px)

- Since 1.3.0 the photo sits above the text, 13.5rem tall and cropped around the photo focus, for both photo placements. (1.0.1 to 1.2.0 hid the photo on phones with a 1x1 GIF `<source>`; that `<source>` is gone.) With the meck_uswds theme, phones and tablets already showed the photo above the text.
- The text box becomes a band under the photo: #211746 background, white heading and text (16.46:1), 6px #ef3e3d top stripe, 12px corners, inside the page margins.
- The primary button is unchanged (`usa-button usa-button--secondary`, white on #d93838, 4.59:1). The outline button is white with a white border on the band (16.46:1); hover is a white fill with #211746 text. The focus ring on the band is 3px white.
- The phone rules use `.meck-hero.usa-hero` selectors so they win over the theme's hero CSS and the fallback CSS.
- Tablets (640px and up) keep the photo behind the text box; with **Beside the text** they stack the photo above the text box, and the side-by-side layout starts on desktops (1024px).

## Photo

- **Acquia DAM:** the uncropped Widen rendition, `https://…/content/{id}/web/{file}?v=…`, with only `w=` added: 480, 768, 1024, 1408 and 2048, never wider than the original (a smaller original is used as is for its own width). No `crop=yes` or `h=`, so the browser can crop around the focus.
- **Local image files:** scale-only image styles found on the site (no crop effects), plus the original.
- `sizes` makes sure a tablet gets an image big enough to cover the 34.5rem-tall hero. Phones below 640px pick a small width from the `srcset` (see **Phones** above).
- The hero image is the page's main image, so it loads with `loading="eager"` and `fetchpriority="high"`.

## Photo focus

The **Photo focus** fieldset appears under the picker once a photo is chosen:

- **Automatic:** when you pick or change a photo, your browser looks for faces.
  - One face: "Face found, focus set automatically."
  - Several faces: the focus is the middle of all of them. "3 faces found, focus set on the middle of the group."
  - No face: the focus is centered. "No face found, focus is centered. Drag the dot to set focus."
  - Dashed boxes show the faces that were found.
- **By hand:** drag the dot, or Tab to it (44×44px, 3px #1a4480 focus ring, `role="slider"`) and use the arrow keys: 1% a step, Shift + arrow 10%, Home/End and Page Up/Page Down too. The status says "Focus set by hand." and **Reset to automatic** appears.
- **Previews:** the **Wide screen** (desktop) preview updates as you move the dot. A shaded box shows about where the text box will cover the photo, and it grows as you type a longer title or text. The **Phone** preview shows the photo above the purple text band, with your title: "Phones show the photo above the text." The focus point sets the crop on every screen size.
- Changes are announced in a polite `aria-live` status line.

**How faces are found:** the BlazeFace short-range and full-range models check the whole photo, then overlapping square tiles (with a higher bar), so small faces in wide group and scene photos are found. Matches of the same face are merged. A face must be found at least twice, or once with a score of 0.85 or more, which drops false hits such as hands. Faces less than a quarter as wide as the largest face (people in the background) are ignored.

**Privacy:** detection runs entirely in the editor's browser with the bundled MediaPipe Tasks Vision 1.2.0 (SIMD build) and the BlazeFace short-range and full-range models (`js/vendor/mediapipe/`, Apache-2.0; see LICENSE.txt and NOTICE.txt there). No CDN, API key or outside service, and the photo is never uploaded. The files load with a dynamic `import()` only after a photo is picked in this form. Visitors load none of them; the front end adds only an inline `object-position`.

**Route:** `/meck-hero/focus-image/{media}?token=…` streams the photo (at most 1600px wide) from this site so the browser may read its pixels. It requires a layout or block permission (configure any layout, administer blocks, or a layout override permission), a CSRF token, and view access to an image media item. Responses are `Cache-Control: private, max-age=300`. For Acquia DAM media it fetches the uncropped Widen rendition over https (image types only, 8 MB cap, 10-second timeout, https redirects only), then falls back to the media thumbnail.

**Server requirements:**

- Content Security Policy: editor pages need `'wasm-unsafe-eval'` in `script-src`; the front end needs inline `style` attributes allowed (for `object-position`).
- MIME types: `.wasm` as `application/wasm`, `.mjs` as `text/javascript`. `js/vendor/mediapipe/.htaccess` sets them on Apache; add them on nginx or a CDN if needed.
- The wasm file is about 14 MB, downloaded once per editor (then cached) the first time a photo is picked. The runtime writes a few harmless lines to the editor's console ("Created TensorFlow Lite XNNPACK delegate for CPU", WebGL notes).

## Icons

Form icons (status line) are Font Awesome from the meck theme (`meck_hero/fontawesome` depends on `meck/icon-fa`; no CDN). When the theme or that library is missing, `meck_hero_library_info_alter()` drops the dependency and inline SVG icons are used.

## Files

- `src/Plugin/Block/MeckHeroBlock.php` – the block: form, validation, render array.
- `src/MeckHeroMedia.php` – picks the media, builds the uncropped DAM or local `src`/`srcset`/`sizes`, alt text.
- `src/MeckHeroFocus.php` – focus values, `object-position`, status messages and the Photo focus fieldset.
- `src/MeckHeroTheme.php` – is meck active; does `meck/icon-fa` exist.
- `src/Element/`, `src/MeckHeroMediaOpener.php` – the Media Library photo picker.
- `src/Controller/MeckHeroFocusImageController.php`, `meck_hero.routing.yml` – the editor-only focus image route.
- `templates/meck-hero.html.twig` – the hero markup.
- `css/` – `meck-hero.css` (front end), `hero-fallback.css` (non-meck themes), `face-focus.css` and `picker.css` (form).
- `js/face-focus.js` – Photo focus; `js/vendor/mediapipe/` – the bundled detector and models.
- `WCAG-2.1-AA-report.md` – test report.
