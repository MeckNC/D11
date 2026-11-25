# Acquia DAM

Provides integration between your Drupal site and Acquia DAM.

## Installation

Please refer to the Acquia DAM product documentation for up-to-date
installation documentation: https://community.widen.com/collective/s/article/How-do-I-configure-the-Drupal-module?

## Cron

Acquia DAM defines its own Cron job which will update DAM media entities
version id value based on the current finalised version set on the API.
On every cron run this custom cron will get the list of assets from the API,
which was edited / updated since the last cron run.
Once the items are gathered, those assets of needing an update will be queued
for processing.
Following command can be used to process those queue items alongside cron:

```sh
drush queue:run acquia_dam_media_item_update
```
## Adding an Entity revision reference (ERR) widget to include revisioning:
The module provides its own custom widget to deal with revision enabled.
In order to do so, the content type should have an ERR field.
Steps to create an ERR field:
- Go to **Structure > Content Type > {Content type name} > Manage field.**
- Click on add field. On the Add a new field dropdown search for the parent
option Reference revision and click its child other. Provide the label and
click save.
- On the next page under the Type of item to reference select Media. Click save.
- Just like how one deals with Entity Reference configuration, treat the
remaining steps as the same.
- Once the field is added go to the form display tab of the Manage content
type page. Enable the field and select the widget as Entity Revision Asset
Media Library.
- The configuration part is done save it. Now you can use the widget to
track asset's revision.

## Adding Metadata Fields to Asset Library View

The Acquia DAM Asset Library view can display metadata fields from your DAM assets.

### Adding a Metadata Field

1. Navigate to `/admin/structure/views/view/acquia_dam_asset_library/edit/widget_table`
2. Click "Add" button in the Fields section
3. Search for "DAM Metadata Field"
4. Click "Add and configure field"
5. Select the metadata field you want to display from the dropdown
6. Configure formatting options:
   - **Array fields** (keywords, categories): Choose separator, wrapper style, and limit
   - **Text fields**: Set maximum length and trimming behavior
   - **Date fields**: Choose date format
7. Click "Apply"

### Available Metadata Fields

The dropdown shows all metadata fields configured in your DAM instance. Common fields include:
- Description
- Keywords
- Alt text
- Copyright
- Credit line
- Categories
- Custom metadata fields

### Multiple Metadata Fields

You can add the "DAM Metadata Field" multiple times to show different metadata:
1. Add "DAM Metadata Field" → select "Description"
2. Add "DAM Metadata Field" again → select "Keywords"
3. Add "DAM Metadata Field" again → select "Alt text"

Each instance can have different formatting options.

### Hiding Empty Fields

By default, metadata fields are hidden when empty. To show a placeholder:
1. Edit the field settings
2. Uncheck "Hide if empty" under "No results behavior"
3. Add custom "No results text" if desired

## Additional Developer Information
You may find the need to retrieve URLs for assets in the DAM programmatically.
Here are some examples of how to do so:

### If you know the asset ID (no media entity in Drupal for it):
```php
$asset_data = \Drupal::service('acquia_dam.client.factory')->getSiteClient()->getAsset($asset_id);
$asset_url = $asset_data['embeds']['original']['url'] ?? '';
```

`getAsset()` throws `DamClientException`, `DamServerException`, or
`DamConnectException` on API errors.

### If you have a media entity:
```php
$media = \Drupal::entityTypeManager()->getStorage('media')->load($media_id);
if ($media !== NULL) {
  /** @var \Drupal\acquia_dam\Plugin\media\Source\Asset $source */
  $source = $media->getSource();
  $embed_codes = $source->getMetadata($media, 'embeds');
  $url = $embed_codes['original']['url'] ?? '';
}
```

### If you know the `asset_id` and the `version_id`, you can use the stream wrapper service:
```php
\Drupal::service('stream_wrapper_manager')->getViaUri('acquia-dam://<asset_id>/<version_id>')->getExternalUrl();
```

### If you are using the asset URL in Twig:
Resolve the URL in a preprocess function and pass it to the template (this keeps
the source-plugin lookup out of the template):

```php
function mytheme_preprocess_node(array &$variables): void {
  $variables['background_image'] = '';
  $media = $variables['node']->get('field_media')->entity ?? NULL;
  if ($media !== NULL) {
    $source = $media->getSource();
    if ($source instanceof \Drupal\acquia_dam\Plugin\media\Source\Asset) {
      $embeds = $source->getMetadata($media, 'embeds');
      $variables['background_image'] = $embeds['original']['url'] ?? '';
    }
  }
}
```

```twig
<div style="background-image: url('{{ background_image }}')">
```

Alternatively, the module provides the `[media:embed-code:url]` token, which
resolves to the same URL wherever tokens are supported.
