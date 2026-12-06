# Meck CheckMeck Waste Search

Layout Builder block **CheckMeck Waste Search** (Mecklenburg Components): type
an item and see how to recycle or dispose of it.

- Items and answers: `data/items.json` (150 items from the old
  wipeoutwaste.mecknc.gov widget, Dec. 6, 2026). Edit that file to change them.
- Matching is the old widget's: at least three letters, common words ignored,
  up to two characters between typed letters; with no match it drops letters
  from the end ("battery" finds "Batteries").
- Accessible: visible label tied to the field, hint, Search button, results
  as buttons with the count announced (role=status), the answer gets focus.
- Settings: heading, heading level (H2–H4), intro.
