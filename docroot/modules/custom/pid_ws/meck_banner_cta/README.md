# Banner CTA (meck_banner_cta)

A Layout Builder block, **Banner CTA** (Mecklenburg Components): one message and one button across the page.
The design is the Figma "Banner CTA" page.

The banner fills the section or column it is in. For a banner from edge to edge, use a **Meck full width**
section with inner spacing **None**.

## Editor fields
- **Heading**, its level (H1-H6, default H2) and its style (how big it looks, default H1 size as in Figma).
- **Subheading** (optional): one short line.
- **Button text**, **link** and **color**: the approved Meck Buttons (Solid or White).
- **Background color**: any Meck palette color or shade.
- **Heading color** and **Subheading color**: Automatic, or any palette color or shade with 4.5:1 or better on
  the background. Automatic is blue on light backgrounds, otherwise white or black.

Colors are saved as palette refs and printed as `--meck-*` tokens. Outside links open in a new tab and say so.
