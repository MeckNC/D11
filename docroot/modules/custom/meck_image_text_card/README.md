# Image text cards (meck_image_text_card) 1.2.0

The Meck Image Text Card component for Layout Builder, from Figma "Image Text
Card" (Final Meck Design Files).

Each card has:

- an optional **tag** in a colored band on top (for example New Service);
- an optional **image**, picked with the Meck media picker (Acquia DAM first).
  The block stores the media UUID; the alt text comes from the media item;
- a **title** (one heading level below the section heading; its look can be
  set with **Card title style**, 1.6.0);
- optional **text**;
- an optional **link** with its text (default Learn More) and a **style**:
  - **Learn More >**: the whole card is clickable and gets the hover tint;
  - or an approved **Meck Button** (Solid or White in the Meck Buttons tones).

The block also has an optional heading (with a **Heading level** and a
**Heading style**: how big it looks, the same as its level, like H1-H6 or
screen-reader only; 1.6.0) and intro, 2, 3 or 4 cards per row
(fewer in narrow sections, one on phones), one **card color** from the Meck
palette (Meck color picker; only colors dark enough for the white tag text),
and an optional "See More" link under the cards.

Block settings also offer a **Default image** (Meck media picker, Acquia DAM
first) shown, as a decorative image, on cards without their own image, and
**On phones**: one card per row, or a swipe-through carousel with Previous,
Next and "1 of N" (Figma "Mobile Click thru").

Variants from Figma map to what you fill in: no tag, no image, image and title
only, clickable or not.

Each card has no button, one or two: **Button 1** ("Learn More >" or a Meck
Button) and an optional **Button 2** (a Meck Button).

Cards: **Add card** adds one (up to 12) and **Remove card** takes one off,
right in the settings form.

Requires meck_component_base, meck_buttons (1.4.0+), meck_colors and
staff_directory (the shared image helpers).
