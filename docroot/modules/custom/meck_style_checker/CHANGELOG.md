# County Style Checker changelog

## 1.0.4 – Dec. 1, 2026

- Muted text uses the theme's muted color (var(--meck-block-muted, #5d594d))
  instead of a hard-coded gray, so it follows palette changes.

## 1.0.3 – Nov. 22, 2026

- Reuse the Meck Text AP transform for weekday, date and time suggestions
  in the existing Check style UI.
- Drop the current year in specific dates in paragraph copy, preserve
  month-year dates, and use hyphens for time ranges.
- Keep existing format assignments and AP group settings.
