# Changelog

## 1.0.4

- Moved Meck regions settings under Appearance and redirected the former URL.
- Added separate inheritance settings for the footer, social links, and utility links.

## 1.0.3 (Nov. 23, 2026)

- Used the county config split as the site role fallback and tagged role-dependent caches.

## 1.0.2

- Export structured banner links from the county menu. Department sites follow Main menu mode for banner links and use their local menu if the county feed fails or is invalid.
- Add a folding how-to panel to Regions settings. Place the video at `public://meck-regions/how-to.mp4`, with optional English captions at `public://meck-regions/how-to.vtt` and a transcript at `public://meck-regions/how-to.txt`.

## 1.0.1

- Configure an allowlisted county origin with automatic environment fallback.
- Share the Main navigation as anonymous structured JSON for the existing USWDS
  desktop and phone menu templates, or use the site's own Main navigation.
- Build all region feeds as the anonymous account.

## 1.0.0

- Add the environment site role, county source resolver, and county JSON feeds.

