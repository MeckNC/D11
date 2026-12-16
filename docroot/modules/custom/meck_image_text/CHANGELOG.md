# Changelog

## 1.3.4 – Dec. 16, 2026

- The item markup is shared with the Drupal Canvas Image text item component. No change to pages.

## 1.3.3 – Dec. 15, 2026

- Cropped images keep the image's focal point in view, when an editor set one.

## 1.3.2 – Dec. 12, 2026

- Image Text titles take the font, size, weight and line height of their heading level from MeckNC Typography
  (theme meck_uswds 1.0.157, meck-headings.css); the component no longer sets its own heading
  size. Colors are unchanged.

## 1.3.1 – Dec. 10, 2026

UX/UI round 3 (Mike, Dec. 10):

- Card text line height 1.5 (A-7; was 1.33).

## 1.3.0 – Dec. 9, 2026

- Heading style: a Heading style choice next to the heading level (and an Item title style next to
  the item heading level), so the headings can look like any level (the heading can also be
  screen-reader only) wherever the block is placed. Saved blocks look the same.

## 1.2.1 – Dec. 7, 2026

- Card titles are kept whole (up to 255 characters, a page title's own limit). They were cut
  mid-word at a shorter limit when saved and when shown.

## 1.1.1 (Nov. 26, 2026)

- Renamed "Image text (2 col)" in Layout Builder, so it is not confused with "Image text cards".

## 1.1.0 (Nov. 26, 2026)

- Matches Figma "Image Text (1 Column)": new Card style setting (Rounded, the default, or Square: a white card with a grey border and the image filling its side; or No card), an optional Tag pill above each heading, a larger navy heading and 18px body text.
- The heading accent bar is optional and off for new items (Figma has none).

## 1.0.0 (Nov. 26, 2026)

- First release: Meck Image Text (www "image and text") as one block of
  items: DAM image left or right, heading with a Meck palette accent bar,
  text, and zero, one or two Meck Buttons. Add item / Remove item in the
  settings form; selectable heading levels; image width 40/50/60%.
