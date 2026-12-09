# Image text (2 col) (meck_image_text) 1.1.1

The Meck **Image Text** component for Layout Builder: www's "image and text"
sections as one block.

The block holds a list of **items** (add and remove them in the settings
form, up to 12). Each item is a two-column band:

- an optional **image**, picked with the Meck media picker (Acquia DAM
  first), on the **left or right** (new items alternate sides);
- a **heading** with an optional **accent bar** (Meck color picker);
- optional **text** (a blank line starts a new paragraph);
- **no button, one or two**: each a link, its text and an approved Meck
  Button style.

Block settings: an optional heading above the items, its **heading level**
and the **item heading level** (H2-H6, selectable), a **Heading style** and
an **Item title style** (how big each looks: the same as its level, like
H1-H6, or, for the heading only, screen-reader only; 1.3.0), and the
**image width** (40%, 50% or 60%). Phones and narrow sections show the image above the text.
Body text is left-aligned.

Requires meck_component_base, meck_buttons (1.4.0+), meck_colors and
staff_directory (the shared image helpers).
