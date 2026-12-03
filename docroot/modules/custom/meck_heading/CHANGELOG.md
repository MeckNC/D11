# Changelog

## 1.1.2 – Dec. 3, 2026

- Size, weight, line height and color come from the Typography H2 style (the Component heading style is gone in MeckNC Typography 1.1.0). A colored section's --meck-heading-color wins.

## 1.1.0 – Dec. 2, 2026

- The county homepage's section heading design: bold County 2020 Teal text
  at the Typography size of its level, with a 72px by 6px rounded accent
  bar under it (not the theme's older left bar). The bar color is any
  MeckNC Colors picker color (palette ref, printed as its token), default
  Park and Rec Light Orange Darker as on County; "No accent bar" leaves it
  off. Setting heading_highlight is replaced by accent.

## 1.0.0 – Dec. 2, 2026

- Meck Heading block (MeckNC Components): one heading, H1-H6, with the county
  site's heading classes (meckco-heading-N, Typography H1-H6 tokens), an
  accent bar color from the MeckNC Colors picker, "Look like" another level,
  centering and an optional anchor id. Built on meck_component_base Heading.
