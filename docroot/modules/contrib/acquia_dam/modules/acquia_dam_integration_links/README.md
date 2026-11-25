# Acquia DAM - Enhanced Integration Links

## Overview

This submodule extends the base Acquia DAM module by providing
**comprehensive tracking** of DAM asset usage across your Drupal site.
While the parent module's `IntegrationLinkRegister` handles basic media entity
tracking, this submodule adds **deep discovery** capabilities to detect
DAM assets embedded in entity reference fields, paragraphs, media embeds in
text fields, Canvas component trees, and Site Studio layout canvases.

---

## What This Submodule Does

Automatically detects Acquia DAM assets used in:
- **Media reference fields** - Entity reference fields point to media entities
- **Paragraph fields** - Recursive detection through nested paragraph entities
- **Text fields with embedded media** - `<drupal-media>` embeds in WYSIWYG editors
- **Canvas component trees** - Media referenced by Drupal Canvas components
- **Site Studio layout canvases** - Media referenced by Site Studio components and reusable components
- **All content entity types** - Nodes, taxonomy terms, custom entities, etc.

When content is created, updated, or deleted:
- Scans all fields for DAM asset references
- Registers/updates integration links with Acquia DAM API
- Removes outdated integration links automatically
- Handles title changes by re-registering with updated descriptions

---

## Parent Module vs Submodule

| Aspect        | Parent Module          | This Submodule                                                   |
|---------------|------------------------|------------------------------------------------------------------|
| **Tracks**    | Media entities only    | All content entities with DAM references                         |
| **Detection** | Direct media hooks     | Multi-field, multi-type scanning                                 |
| **Supports**  | Media entities         | Entity references, paragraphs, media embeds, Canvas, Site Studio |
| **Use Case**  | Simple media galleries | Complex nested content structures                                |
| **Required**  | Always                 | Optional for complex sites                                       |

### Parent Module Example
```
Media Entity → DAM Asset → Creates integration link
```

### Submodule Example
```
Article Node
  → Hero Image (entity reference) → Media → DAM Asset
  → Body (embedded media) → Media → DAM Asset
  → All tracked with parent entity context

Drupal Canvas Page
  → Components → Media → DAM Asset
  → All tracked with the Canvas page as parent entity context
```

---

## When to Enable

### ✅ **Enable if you have:**
- Paragraphs with media references
- Embedded media in text fields (WYSIWYG)
- Complex nested content structures
- Need accurate usage tracking across all content

### ❌ **Skip if you have:**
- Only direct media entity usage
- Simple content structures (no paragraphs/embeds)
- Performance-critical requirements

---

## How It Works

```
Entity Save → Check Eligibility → Run Asset Detectors → Find Assets
  ↓
Compare Old vs New → Calculate Changes
  ↓
Queue Registration → Queue Removal → Parent Module Processes
```

**Key Point:** This submodule **discovers** assets, then delegates to the
parent module's `IntegrationLinkRegister` for actual API communication and
database operations.

---

## Installation

```bash
drush en acquia_dam_integration_links -y
drush cr
```

No UI configuration needed - works automatically once enabled.

---

## Performance

**Impact:** Adds processing overhead on entity save (field scanning,
recursive detection, database queries).

**Optimization:**
- Only processes eligible content entities
- Skips media entities on the direct hook (handled by the parent module)
- Drupal Canvas assets are found by `CanvasAssetDetector`
- Uses async queue for API operations
- Deduplicates assets before processing

**For high-volume sites:**
- Monitor entity save performance
- Process queue during off-peak: `drush queue:run acquia_dam_integration_links`
- Consider selective enablement if needed

---

## Troubleshooting

**Integration links not created?**
- Check: `drush queue:list`
- Process manually: `drush queue:run acquia_dam_integration_links`
- Verify parent module is configured

**Performance issues?**
- Monitor queue processing frequency
- Check entity save operation timing
- Review eligible entity types in `isEntityEligible()`

---

## Technical Details

**Entity Hooks:**
```php
hook_entity_insert()  → trackAssetUsage()
hook_entity_update()  → trackAssetUsage()
hook_entity_delete()  → removeAssetUsage()
```

**Services:**
```php
// Track assets (automatic on entity save)
\Drupal::service('acquia_dam_integration_links.enhanced_register')->trackAssetUsage($entity);

// Remove assets (automatic on entity delete)
\Drupal::service('acquia_dam_integration_links.enhanced_register')->removeAssetUsage($entity);
```

**Excluded Entities:**
- Media entities (handled by the parent module)
- Paragraph entities (not processed by the direct hook; their assets are found
  through the parent entity by `ParagraphsAssetDetector`)
- Non-content entities

Drupal Canvas pages are processed through their own component tree fields
(`CanvasAssetDetector`).

**In short:** The parent module provides the **foundation**
(API, database, queuing), while this submodule provides **intelligence**
(discovering assets in complex structures).

---

## Creating a Custom Asset Detector

A detector is a service tagged `asset_detector`. The submodule collects every
tagged service from enabled modules and runs it on each eligible entity save,
so supporting a new field type or third-party module needs no change here.

To add one:

1. Depend on `acquia_dam:acquia_dam_integration_links` in your module's info file.
2. Extend `AssetDetectorBase` (or implement `AssetDetectorInterface`) and
   return DAM asset uuids under `asset_to_register` (referenced now) and
   `assets_to_remove` (referenced before but no longer). Always return both.
3. Register the class as a service tagged `asset_detector`.
4. Rebuild caches.

To scan referenced entities (for example Drupal Canvas components), inject
`acquia_dam_integration_links.tracker` and call `runAssetDiscovery()`.

### Available to custom detectors

| Member                       | Provided by                 |
|------------------------------|-----------------------------|
| `discoverAsset()`            | `AssetDetectorInterface`    |
| `filterSupportedFields()`    | `AssetDetectorBase`         |
| `hasRelevantUpdates()`       | `AssetDetectorBase`         |
| `resolveAssetId()`           | `DamAssetResolverTrait`     |
| `resolveAssetIds()`          | `DamAssetResolverTrait`     |
| `resolveAssetIdsFromMedia()` | `DamAssetResolverTrait`     |
| `loadMedia()`                | `DamAssetResolverTrait`     |
| `extractEmbedUuid()`         | `MediaEmbedExtractionTrait` |
| `runAssetDiscovery()`        | `AssetTracker`              |

These are all supported API. Use them from inside your own detector
class via `extends` or `use`, except `runAssetDiscovery()`,
which is called on the injected `acquia_dam_integration_links.tracker` service.
The bundled detectors (for example `CanvasAssetDetector`) are `final` except
`ParagraphsAssetDetector`; extend `AssetDetectorBase` rather than a concrete
detector.
