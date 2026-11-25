# Changelog

## 1.0.2

- Photos fill the full height of the card again (a theme image rule set
  their height back to auto).
- 3 per row from a 64rem wide region and 4 from 84rem, so each card keeps
  room for the photo beside the text; narrower regions show 2 per row.
- Role and title wrap between words, never inside a word.

## 1.0.1

- Links to county sites (*.mecknc.gov), like the bio pages on
  bocc.mecknc.gov, open in the same tab, matching the site's external link
  settings. Other links still open in a new tab.
- The "(opens in a new tab)" note is for screen readers only (it was showing
  on the button). The site's external link module skips these buttons, so the
  note is not read twice.
- 3 per row from a 48rem wide region (was 54rem), so the homepage column
  fits 3.

## 1.0.0

- New block: Commissioner cards. Rounded card with a party-color top bar and
  the photo down the left side; beside it a serif name, bold role, title,
  underline, party badge and district row, and a "View Biography" button
  (text is a block setting). 2, 3 or 4 cards per row.
- Optional: the Chair gets a row of its own with a larger photo (off by
  default; the Chair is otherwise a normal card).
- Bio page link required. Party colors carry white text at 6.0:1 or better
  (checked in tests).
