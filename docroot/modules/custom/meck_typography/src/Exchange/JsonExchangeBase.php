<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Exchange;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * JSON export and import of a module's config entities and settings.
 *
 * Shared code: meck_colors and meck_typography each carry a copy of this
 * class that differs only in the namespace, so neither module depends on the
 * other. A subclass names the sections, their fields and the checks that
 * need to know the data (hex values, references between items).
 *
 * Rules:
 * - Nothing is written by export(), parse(), validate() or diff().
 * - apply() writes only items that are new or changed.
 * - Items on the site that are not in the file are kept, unless the caller
 *   passes $remove = TRUE (a separate, opt-in choice).
 *
 * Field types: string, int, bool, string_list, int_list, string_map and
 * mapping (an array with a 'fields' key).
 */
abstract class JsonExchangeBase {

  use StringTranslationTrait;

  /**
   * The JSON layout version this code writes and reads.
   */
  const SCHEMA_VERSION = 1;

  /**
   * Largest file accepted, in bytes (2 MB).
   */
  const MAX_BYTES = 2097152;

  /**
   * Most items accepted in one section.
   */
  const MAX_ITEMS = 5000;

  /**
   * Most errors listed for one file.
   */
  const MAX_ERRORS = 50;

  /**
   * Preview results.
   */
  const ADD = 'add';
  const CHANGE = 'change';
  const SAME = 'same';
  const KEEP = 'keep';
  const REMOVE = 'remove';

  /**
   * Top-level keys that only describe the file.
   */
  const META_KEYS = [
    'schema',
    'schema_version',
    'module',
    'module_version',
    'exported',
    'site_name',
  ];

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected ConfigFactoryInterface $configFactory,
    protected ModuleExtensionList $moduleList,
    protected TimeInterface $time,
  ) {}

  /**
   * The module machine name, such as "meck_colors".
   */
  abstract public function module(): string;

  /**
   * The value of the "schema" key, such as "meck_colors.export".
   */
  abstract public function schemaId(): string;

  /**
   * The name shown to people, such as "MeckNC Colors".
   */
  abstract public function title(): string;

  /**
   * Download file name prefix, such as "meck-colors".
   */
  abstract public function filePrefix(): string;

  /**
   * The route of the module's main admin page.
   */
  abstract public function overviewRoute(): string;

  /**
   * Sections in the order they are written.
   *
   * @return array
   *   Section key => [
   *     'entity_type' => entity type id,
   *     'label' => plural label,
   *     'id_pattern' => regular expression for the machine name,
   *     'fields' => field name => type (id and label are always included),
   *   ].
   */
  abstract public function sections(): array;

  /**
   * The settings config object name.
   */
  abstract public function settingsName(): string;

  /**
   * Settings keys => type.
   */
  abstract public function settingsFields(): array;

  /**
   * Checks that need the data, run only when the layout is valid.
   *
   * @param array $data
   *   The decoded file, canonical.
   * @param array $merged
   *   The site as it would be after the import: section => id => item, plus
   *   'settings' => settings.
   *
   * @return string[]
   *   Error messages.
   */
  abstract protected function domainErrors(array $data, array $merged): array;

  /**
   * Called after apply() wrote something (rebuild generated CSS, etc.).
   */
  protected function afterApply(): void {}

  /**
   * Turns equal values into one spelling (for example upper-case hex).
   */
  protected function canonicalItem(string $section, array $item): array {
    return $item;
  }

  /**
   * The installed module version.
   */
  public function moduleVersion(): string {
    $info = $this->moduleList->getExtensionInfo($this->module());
    return (string) ($info['version'] ?? '');
  }

  /**
   * Everything on this site, as the array that is written to JSON.
   */
  public function export(): array {
    $out = [
      'schema' => $this->schemaId(),
      'schema_version' => static::SCHEMA_VERSION,
      'module' => $this->module(),
      'module_version' => $this->moduleVersion(),
      'exported' => (new \DateTimeImmutable('@' . $this->time->getCurrentTime()))
        ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
        ->format(\DateTimeInterface::ATOM),
      'site_name' => (string) $this->configFactory->get('system.site')->get('name'),
      'settings' => $this->currentSettings(),
    ];
    foreach (array_keys($this->sections()) as $key) {
      $out[$key] = array_values($this->currentItems($key));
    }
    return $out;
  }

  /**
   * Item counts on this site: section key => count.
   */
  public function counts(): array {
    $out = [];
    foreach (array_keys($this->sections()) as $key) {
      $out[$key] = count($this->currentItems($key));
    }
    return $out;
  }

  /**
   * JSON text for an export() array (pretty printed, ends with a newline).
   */
  public function encode(array $data): string {
    $sections = $this->sections();
    if (isset($data['settings']) && is_array($data['settings'])) {
      $data['settings'] = $this->jsonShape($this->settingsFields(), $data['settings']);
    }
    foreach ($sections as $key => $section) {
      foreach ($data[$key] ?? [] as $i => $item) {
        $data[$key][$i] = $this->jsonShape($this->fieldTypes($key), $item);
      }
    }
    return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
  }

  /**
   * A download file name, such as "meck-colors-20261114-133000.json".
   */
  public function fileName(): string {
    $date = (new \DateTimeImmutable('@' . $this->time->getCurrentTime()))
      ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    return $this->filePrefix() . '-' . $date->format('Ymd-His') . '.json';
  }

  /**
   * Decodes JSON text.
   *
   * @return array
   *   [decoded array or NULL, error messages].
   */
  public function parse(string $raw): array {
    if (strlen($raw) > static::MAX_BYTES) {
      return [NULL, [(string) $this->t('The file is larger than 2 MB.')]];
    }
    if (str_starts_with($raw, "\xEF\xBB\xBF")) {
      $raw = substr($raw, 3);
    }
    if (trim($raw) === '') {
      return [NULL, [(string) $this->t('The file is empty.')]];
    }
    try {
      $data = json_decode($raw, TRUE, 64, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException $e) {
      $message = $this->t('The file is not valid JSON: @msg.', ['@msg' => $e->getMessage()]);
      return [NULL, [Html::decodeEntities((string) $message)]];
    }
    if (!is_array($data) || ($data !== [] && array_is_list($data))) {
      return [NULL, [(string) $this->t('The file must hold one JSON object (it starts with "{").')]];
    }
    return [$data, []];
  }

  /**
   * Checks a decoded file. Nothing is written.
   *
   * @return string[]
   *   Error messages as plain text (escape before printing them as HTML);
   *   empty when the file can be imported.
   */
  public function validate(array $data, bool $remove = FALSE): array {
    $errors = [];
    if (($data['schema'] ?? NULL) !== $this->schemaId()) {
      $errors[] = (string) $this->t('This is not a @title export: the "schema" value must be "@schema".', [
        '@title' => $this->title(),
        '@schema' => $this->schemaId(),
      ]);
      return $errors;
    }
    $version = $data['schema_version'] ?? NULL;
    if (!is_int($version) || $version < 1) {
      $errors[] = (string) $this->t('"schema_version" must be a whole number such as @v.', ['@v' => static::SCHEMA_VERSION]);
      return $errors;
    }
    if ($version > static::SCHEMA_VERSION) {
      $errors[] = (string) $this->t('The file uses schema version @file, made by a newer version of the module. This site reads version @site. Update the module first.', [
        '@file' => $version,
        '@site' => static::SCHEMA_VERSION,
      ]);
      return $errors;
    }
    $sections = $this->sections();
    $allowed = array_merge(static::META_KEYS, ['settings'], array_keys($sections));
    foreach (array_keys($data) as $key) {
      if (!in_array($key, $allowed, TRUE)) {
        $errors[] = (string) $this->t('Unknown top-level key "@key".', ['@key' => $key]);
      }
    }
    foreach (['module', 'module_version', 'exported', 'site_name'] as $key) {
      if (array_key_exists($key, $data) && !is_string($data[$key])) {
        $errors[] = (string) $this->t('"@key" must be text.', ['@key' => $key]);
      }
    }
    if (array_key_exists('settings', $data)) {
      if (!is_array($data['settings']) || ($data['settings'] !== [] && array_is_list($data['settings']))) {
        $errors[] = (string) $this->t('"settings" must be an object.');
      }
      else {
        foreach ($data['settings'] as $field => $value) {
          $fields = $this->settingsFields();
          if (!isset($fields[$field])) {
            $errors[] = (string) $this->t('settings: unknown field "@f".', ['@f' => $field]);
            continue;
          }
          if ($msg = $this->checkValue($fields[$field], $value)) {
            // $msg is already HTML-escaped text; decode it so @msg escapes it
            // once (1.0.4: no more &quot; in type errors).
            $errors[] = (string) $this->t('settings: "@f" @msg', ['@f' => $field, '@msg' => Html::decodeEntities($msg)]);
          }
        }
      }
    }
    foreach ($sections as $key => $section) {
      if (!array_key_exists($key, $data)) {
        $errors[] = (string) $this->t('The "@key" list is missing.', ['@key' => $key]);
        continue;
      }
      if (!is_array($data[$key]) || !array_is_list($data[$key])) {
        $errors[] = (string) $this->t('"@key" must be a list ([ ... ]).', ['@key' => $key]);
        continue;
      }
      if (count($data[$key]) > static::MAX_ITEMS) {
        $errors[] = (string) $this->t('"@key" has more than @max items.', ['@key' => $key, '@max' => static::MAX_ITEMS]);
        continue;
      }
      $types = $this->fieldTypes($key);
      $seen = [];
      foreach ($data[$key] as $i => $item) {
        $where = $key . '[' . $i . ']';
        if (!is_array($item) || ($item !== [] && array_is_list($item))) {
          $errors[] = (string) $this->t('@where must be an object.', ['@where' => $where]);
          continue;
        }
        $id = $item['id'] ?? NULL;
        if (!is_string($id) || strlen($id) > 128 || !preg_match($section['id_pattern'], $id)) {
          $errors[] = (string) $this->t('@where: "id" must be a machine name (lower-case letters, digits and underscores), not @v.', [
            '@where' => $where,
            '@v' => $this->show($id),
          ]);
          continue;
        }
        $where .= ' "' . $id . '"';
        if (isset($seen[$id])) {
          $errors[] = (string) $this->t('@where: the id is listed twice.', ['@where' => $where]);
        }
        $seen[$id] = TRUE;
        if (!is_string($item['label'] ?? NULL) || trim($item['label']) === '' || mb_strlen($item['label']) > 255) {
          $errors[] = (string) $this->t('@where: "label" is required (text, up to 255 characters).', ['@where' => $where]);
        }
        foreach ($item as $field => $value) {
          if ($field === 'id' || $field === 'label') {
            continue;
          }
          if (!isset($types[$field])) {
            $errors[] = (string) $this->t('@where: unknown field "@f".', ['@where' => $where, '@f' => $field]);
            continue;
          }
          if ($msg = $this->checkValue($types[$field], $value)) {
            $errors[] = (string) $this->t('@where: "@f" @msg', [
              '@where' => $where,
              '@f' => $field,
              '@msg' => Html::decodeEntities($msg),
            ]);
          }
        }
      }
    }
    if (!$errors) {
      $canonical = $this->canonical($data);
      $errors = $this->domainErrors($canonical, $this->merged($canonical, $remove));
    }
    // Plain text: callers escape it for HTML.
    $errors = array_map(static fn($e) => Html::decodeEntities((string) $e), $errors);
    if (count($errors) > static::MAX_ERRORS) {
      $more = count($errors) - static::MAX_ERRORS;
      $errors = array_slice($errors, 0, static::MAX_ERRORS);
      $errors[] = (string) $this->t('… and @n more.', ['@n' => $more]);
    }
    return $errors;
  }

  /**
   * What an import would do. Nothing is written.
   *
   * Call validate() first.
   *
   * @return array
   *   'sections' => key => list of rows [id, label, status, fields], and
   *   'settings' => [status, fields], 'counts' => status => number,
   *   'remove' => bool.
   */
  public function diff(array $data, bool $remove = FALSE): array {
    $data = $this->canonical($data);
    $out = [
      'sections' => [],
      'settings' => ['status' => static::SAME, 'fields' => []],
      'counts' => array_fill_keys([static::ADD, static::CHANGE, static::SAME, static::KEEP, static::REMOVE], 0),
      'remove' => $remove,
    ];
    foreach (array_keys($this->sections()) as $key) {
      $current = $this->currentItems($key);
      $rows = [];
      $in_file = [];
      foreach ($data[$key] as $item) {
        $id = $item['id'];
        $in_file[$id] = TRUE;
        if (!isset($current[$id])) {
          $rows[] = ['id' => $id, 'label' => $item['label'], 'status' => static::ADD, 'fields' => []];
          continue;
        }
        $changed = $this->changedFields($this->fieldTypes($key), $current[$id], $item);
        $rows[] = [
          'id' => $id,
          'label' => $item['label'],
          'status' => $changed ? static::CHANGE : static::SAME,
          'fields' => $changed,
        ];
      }
      foreach ($current as $id => $item) {
        if (!isset($in_file[$id])) {
          $rows[] = [
            'id' => $id,
            'label' => $item['label'],
            'status' => $remove ? static::REMOVE : static::KEEP,
            'fields' => [],
          ];
        }
      }
      foreach ($rows as $row) {
        $out['counts'][$row['status']]++;
      }
      $out['sections'][$key] = $rows;
    }
    if (isset($data['settings'])) {
      $changed = $this->changedFields($this->settingsFields(), $this->currentSettings(), $data['settings']);
      if ($changed) {
        $out['settings'] = ['status' => static::CHANGE, 'fields' => $changed];
        $out['counts'][static::CHANGE]++;
      }
    }
    return $out;
  }

  /**
   * TRUE when an import would change something.
   */
  public function hasChanges(array $diff): bool {
    return ($diff['counts'][static::ADD] + $diff['counts'][static::CHANGE] + $diff['counts'][static::REMOVE]) > 0;
  }

  /**
   * Writes a valid file to the site.
   *
   * @return array
   *   The diff that was applied.
   *
   * @throws \InvalidArgumentException
   *   When the file is not valid; nothing is written then.
   */
  public function apply(array $data, bool $remove = FALSE): array {
    $errors = $this->validate($data, $remove);
    if ($errors) {
      throw new \InvalidArgumentException(implode(' ', $errors));
    }
    $diff = $this->diff($data, $remove);
    if (!$this->hasChanges($diff)) {
      return $diff;
    }
    $data = $this->canonical($data);
    $sections = $this->sections();
    foreach ($sections as $key => $section) {
      $storage = $this->entityTypeManager->getStorage($section['entity_type']);
      $status = array_column($diff['sections'][$key], 'status', 'id');
      foreach ($data[$key] as $item) {
        $state = $status[$item['id']] ?? static::SAME;
        if ($state !== static::ADD && $state !== static::CHANGE) {
          continue;
        }
        $entity = $state === static::ADD ? $storage->create(['id' => $item['id']]) : $storage->load($item['id']);
        foreach ($item as $field => $value) {
          if ($field !== 'id') {
            $entity->set($field, $value);
          }
        }
        $entity->save();
      }
    }
    if ($diff['settings']['status'] === static::CHANGE) {
      $config = $this->configFactory->getEditable($this->settingsName());
      foreach ($data['settings'] as $field => $value) {
        $config->set($field, $value);
      }
      $config->save();
    }
    if ($remove) {
      foreach (array_reverse($sections, TRUE) as $key => $section) {
        $storage = $this->entityTypeManager->getStorage($section['entity_type']);
        foreach ($diff['sections'][$key] as $row) {
          if ($row['status'] === static::REMOVE && ($entity = $storage->load($row['id']))) {
            $entity->delete();
          }
        }
      }
    }
    $this->entityTypeManager->clearCachedDefinitions();
    $this->afterApply();
    return $diff;
  }

  /**
   * Human label for a diff status.
   */
  public function statusLabel(string $status): string {
    return (string) match ($status) {
      static::ADD => $this->t('Add'),
      static::CHANGE => $this->t('Change'),
      static::SAME => $this->t('No change'),
      static::KEEP => $this->t('Keep (not in the file)'),
      static::REMOVE => $this->t('Remove (not in the file)'),
      default => $status,
    };
  }

  /**
   * Field name => type for a section, with id and label.
   */
  public function fieldTypes(string $key): array {
    return ['id' => 'string', 'label' => 'string'] + $this->sections()[$key]['fields'];
  }

  /**
   * Items on the site: id => normalized values, in admin sort order.
   */
  public function currentItems(string $key): array {
    $section = $this->sections()[$key];
    $storage = $this->entityTypeManager->getStorage($section['entity_type']);
    $storage->resetCache();
    $entities = $storage->loadMultiple();
    $class = $this->entityTypeManager->getDefinition($section['entity_type'])->getClass();
    uasort($entities, [$class, 'sort']);
    $types = $this->fieldTypes($key);
    $out = [];
    foreach ($entities as $id => $entity) {
      $values = [];
      foreach ($types as $field => $type) {
        $values[$field] = $this->normalize($type, $entity->get($field));
      }
      $out[(string) $id] = $values;
    }
    return $out;
  }

  /**
   * Settings on the site, normalized.
   */
  public function currentSettings(): array {
    $config = $this->configFactory->get($this->settingsName());
    $out = [];
    foreach ($this->settingsFields() as $field => $type) {
      $out[$field] = $this->normalize($type, $config->get($field));
    }
    return $out;
  }

  /**
   * The site as it would be after the import.
   */
  protected function merged(array $data, bool $remove): array {
    $out = [];
    foreach ($this->sections() as $key => $section) {
      $current = $this->currentItems($key);
      if ($remove) {
        $current = array_intersect_key($current, array_flip(array_column($data[$key], 'id')));
      }
      $storage = $this->entityTypeManager->getStorage($section['entity_type']);
      foreach ($data[$key] as $item) {
        if (!isset($current[$item['id']])) {
          $defaults = [];
          $new = $storage->create(['id' => $item['id']]);
          foreach ($this->fieldTypes($key) as $field => $type) {
            $defaults[$field] = $this->normalize($type, $new->get($field));
          }
          $current[$item['id']] = $defaults;
        }
        $current[$item['id']] = array_merge($current[$item['id']], $item);
      }
      $out[$key] = $current;
    }
    $out['settings'] = array_merge($this->currentSettings(), $data['settings'] ?? []);
    return $out;
  }

  /**
   * The file with every value in its canonical form.
   */
  protected function canonical(array $data): array {
    foreach (array_keys($this->sections()) as $key) {
      $types = $this->fieldTypes($key);
      foreach ($data[$key] ?? [] as $i => $item) {
        foreach ($item as $field => $value) {
          $item[$field] = $this->normalize($types[$field] ?? 'string', $value);
        }
        $data[$key][$i] = $this->canonicalItem($key, $item);
      }
    }
    if (isset($data['settings'])) {
      $fields = $this->settingsFields();
      foreach ($data['settings'] as $field => $value) {
        $data['settings'][$field] = $this->normalize($fields[$field] ?? 'string', $value);
      }
    }
    return $data;
  }

  /**
   * Names of the fields in $new whose value differs from $old.
   */
  protected function changedFields(array $types, array $old, array $new): array {
    $changed = [];
    foreach ($new as $field => $value) {
      $type = $types[$field] ?? 'string';
      if ($this->normalize($type, $old[$field] ?? NULL) !== $this->normalize($type, $value)) {
        $changed[] = $field;
      }
    }
    return $changed;
  }

  /**
   * A value in one PHP shape per type.
   */
  protected function normalize(string|array $type, mixed $value): mixed {
    if (is_array($type)) {
      $value = is_array($value) ? $value : [];
      $out = [];
      foreach ($type['fields'] as $field => $sub) {
        $out[$field] = $this->normalize($sub, $value[$field] ?? NULL);
      }
      return $out;
    }
    return match ($type) {
      'int' => (int) $value,
      'bool' => (bool) $value,
      'string_list' => array_values(array_map('strval', is_array($value) ? $value : [])),
      'int_list' => array_values(array_map('intval', is_array($value) ? $value : [])),
      'string_map' => array_map('strval', is_array($value) ? $value : []),
      default => (string) ($value ?? ''),
    };
  }

  /**
   * Why a value does not fit its type, or NULL.
   *
   * The message is HTML-escaped text (from t()); callers decode it before
   * passing it on as a placeholder.
   */
  protected function checkValue(string|array $type, mixed $value): ?string {
    if (is_array($type)) {
      if (!is_array($value) || ($value !== [] && array_is_list($value))) {
        return (string) $this->t('must be an object.');
      }
      foreach ($value as $field => $sub) {
        if (!isset($type['fields'][$field])) {
          return (string) $this->t('has an unknown key "@k".', ['@k' => $field]);
        }
        if ($msg = $this->checkValue($type['fields'][$field], $sub)) {
          return '"' . Html::escape((string) $field) . '" ' . $msg;
        }
      }
      return NULL;
    }
    switch ($type) {
      case 'int':
        return is_int($value) ? NULL : (string) $this->t('must be a whole number, not @v.', ['@v' => $this->show($value)]);

      case 'bool':
        return is_bool($value) ? NULL : (string) $this->t('must be true or false, not @v.', ['@v' => $this->show($value)]);

      case 'string_list':
      case 'int_list':
        if (!is_array($value) || !array_is_list($value)) {
          return (string) $this->t('must be a list.');
        }
        foreach ($value as $v) {
          if ($type === 'int_list' ? !is_int($v) : !is_string($v)) {
            return $type === 'int_list'
              ? (string) $this->t('must list whole numbers only.')
              : (string) $this->t('must list text only.');
          }
        }
        return NULL;

      case 'string_map':
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
          return (string) $this->t('must be an object of "key": "text" pairs.');
        }
        foreach ($value as $v) {
          if (!is_string($v)) {
            return (string) $this->t('must be an object of "key": "text" pairs.');
          }
        }
        return NULL;

      default:
        if (!is_string($value)) {
          return (string) $this->t('must be text, not @v.', ['@v' => $this->show($value)]);
        }
        return mb_strlen($value) > 4000 ? (string) $this->t('is too long.') : NULL;
    }
  }

  /**
   * Values ready for json_encode(): empty maps become {} instead of [].
   */
  protected function jsonShape(array $types, array $values): array|\stdClass {
    foreach ($values as $field => $value) {
      $type = $types[$field] ?? 'string';
      if (is_array($type) && is_array($value)) {
        $values[$field] = $this->jsonShape($type['fields'], $value);
      }
      elseif ($type === 'string_map' && $value === []) {
        $values[$field] = new \stdClass();
      }
    }
    return $values;
  }

  /**
   * A short, safe rendering of a value for an error message.
   */
  protected function show(mixed $value): string {
    $text = is_string($value) ? '"' . $value . '"' : json_encode($value);
    $text = (string) $text;
    return mb_strlen($text) > 60 ? mb_substr($text, 0, 57) . '…' : $text;
  }

}
