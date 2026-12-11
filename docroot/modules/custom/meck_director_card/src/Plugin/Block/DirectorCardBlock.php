<?php

declare(strict_types=1);

namespace Drupal\meck_director_card\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_director_card\DirectorData;
use Drupal\meck_director_card\DirectorRenderer;
use Drupal\staff_directory\StaffDirectoryData;

/**
 * Department director card: photo, name, title, department, contact, workplan.
 */
#[Block(
  id: 'meck_director_card',
  admin_label: new TranslatableMarkup('Department director card'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class DirectorCardBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'label_display' => '0',
      'data' => DirectorData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * The normalized saved settings.
   */
  protected function data(): array {
    return DirectorData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * Palette refs whose color gives white text 4.5:1 or more.
   *
   * @return string[]
   *   Refs ("group/key"), the default first.
   */
  public static function colorRefs(): array {
    $refs = [DirectorData::DEFAULT_COLOR];
    if (!\Drupal::hasService('meck_colors.palette')) {
      return $refs;
    }
    $palette = \Drupal::service('meck_colors.palette');
    $groups = $palette->groups();
    foreach (DirectorData::GROUPS as $group) {
      if (!isset($groups[$group])) {
        continue;
      }
      foreach (array_keys($palette->colors($group)) as $key) {
        $ref = $group . '/' . $key;
        $hex = (string) ($palette->hex($ref) ?? '');
        if ($hex !== '' && DirectorData::whiteContrast($hex) >= DirectorData::MIN_CONTRAST) {
          $refs[] = $ref;
        }
      }
    }
    return array_values(array_unique($refs));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attributes']['class'][] = 'meck-dc-form';

    $form['person'] = ['#type' => 'details', '#title' => $this->t('Director'), '#open' => TRUE];
    $form['person']['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#default_value' => $d['name'],
      '#maxlength' => DirectorData::MAX_LENGTH['name'],
      '#required' => TRUE,
    ];
    $form['person']['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title (optional)'),
      '#default_value' => $d['title'],
      '#maxlength' => DirectorData::MAX_LENGTH['title'],
      '#description' => $this->t('Bold, under the name, for example "Director" or "Interim Director".'),
    ];
    $form['person']['department'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Department (optional)'),
      '#default_value' => $d['department'],
      '#maxlength' => DirectorData::MAX_LENGTH['department'],
      '#description' => $this->t('Shown beside the department icon, for example "Asset and Facility Management".'),
    ];
    $form['person']['icon'] = $this->iconField($d);
    $bundles = StaffDirectoryData::imageMediaTypes();
    $form['person']['photo'] = $this->photoField($bundles, $d['photo']);
    $media = $d['photo'] !== '' ? AltText::loadMedia($d['photo']) : NULL;
    $form['person'] += AltText::elements('photo_alt', 'photo_alt_text', $d['photo_alt'], $d['photo_alt_text'], AltText::mediaAlt($media), [
      'picked' => $media !== NULL,
      'id' => 'meck-dc-photo',
      'help' => $this->t('What a screen reader says for the photo. The first choice shows the alt text from the DAM; choose "Write alt text for this block only" to change it here.'),
    ]);

    $form['contact'] = ['#type' => 'details', '#title' => $this->t('Contact and workplan'), '#open' => TRUE];
    $form['contact']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email (optional)'),
      '#default_value' => $d['email'],
      '#maxlength' => DirectorData::MAX_LENGTH['email'],
      '#description' => $this->t('Shown as a round email icon in the card color that opens an email to this address. Screen readers hear "Email @name".', ['@name' => $d['name'] ?: $this->t('the director')]),
    ];
    $form['contact']['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Phone (optional)'),
      '#default_value' => $d['phone'],
      '#maxlength' => DirectorData::MAX_LENGTH['phone'],
      '#description' => $this->t('A 10-digit number, for example 980-314-2000. Shown as typed, as a link that calls it.'),
    ];
    $form['contact']['workplan'] = LinkField::element([
      '#title' => $this->t('Workplan link (optional)'),
      '#description' => $this->t("The department's workplan: a page on this site or a full address (a PDF in the DAM works too). Shown as a button in the card color."),
      '#required' => FALSE,
    ], $d['workplan']);
    $form['contact']['workplan_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Workplan button text'),
      '#default_value' => $d['workplan_text'],
      '#maxlength' => DirectorData::MAX_LENGTH['workplan_text'],
      '#description' => $this->t('For example "View Workplan" or "FY2027 Workplan". Screen readers also hear the name.'),
    ];

    $form['look'] = ['#type' => 'details', '#title' => $this->t('Look'), '#open' => TRUE];
    $form['look']['color'] = $this->colorField($d['color']);
    $form['look']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Name heading level'),
      '#options' => Heading::levelOptions(2),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('H2 on a bio page; H3 when the card sits under an H2 section heading.'),
    ];
    $form['look']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Name style'),
      '#options' => array_diff_key(Heading::displayOptions(), [Heading::HIDDEN => '']),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the name looks. It does not change the heading level.'),
    ];
    return $form;
  }

  /**
   * The card color: the Meck color picker, or a select without it.
   */
  protected function colorField(string $value): array {
    $refs = static::colorRefs();
    if (!in_array($value, $refs, TRUE)) {
      $value = DirectorData::DEFAULT_COLOR;
    }
    $title = $this->t('Card color');
    $help = $this->t('The top bar, underline, department icon, email icon and button. Default: County 2020 Purple (#211746). Only palette colors that keep white text readable (4.5:1) are offered.');
    if (\Drupal::service('element_info')->hasDefinition('meck_color_picker')) {
      return [
        '#type' => 'meck_color_picker',
        '#title' => $title,
        '#description' => $help,
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => FALSE,
        '#default_value' => $value,
        '#required' => TRUE,
        '#attributes' => ['class' => ['meck-component-color']],
      ];
    }
    return [
      '#type' => 'select',
      '#title' => $title,
      '#description' => $help,
      '#options' => array_combine($refs, $refs),
      '#default_value' => $value,
    ];
  }

  /**
   * The department icon: the Meck Font Awesome picker, or a name box.
   */
  protected function iconField(array $d): array {
    $help = $this->t('An icon for the department, for example "building" for Asset and Facility Management or "heart-pulse" for Public Health. It shows in a circle of the card color; screen readers skip it.');
    if (\Drupal::service('element_info')->hasDefinition('meck_fa_icon_picker')) {
      return [
        '#type' => 'meck_fa_icon_picker',
        '#title' => $this->t('Department icon'),
        '#description' => $help,
        '#title_display' => 'before',
        '#default_value' => ['icon' => $d['icon'], 'style' => $d['icon_style']],
      ];
    }
    return [
      '#type' => 'textfield',
      '#title' => $this->t('Department icon (Font Awesome name)'),
      '#description' => $help,
      '#default_value' => $d['icon'],
      '#maxlength' => 60,
    ];
  }

  /**
   * The photo picker (Acquia DAM first, then the Media Library).
   */
  protected function photoField(array $bundles, string $uuid): array {
    $id = $uuid !== '' ? StaffDirectoryData::mediaIdFromUuid($uuid) : NULL;
    if ($bundles && MediaPicker::available()) {
      return [
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Photo (optional)'),
        '#description' => $this->t('A head-and-shoulders photo. @how', ['@how' => MediaPicker::chooseHelp($bundles, TRUE)]),
        '#allowed_bundles' => $bundles,
        '#dam_default' => TRUE,
        '#default_value' => $id,
      ];
    }
    return [
      '#type' => 'item',
      '#title' => $this->t('Photo'),
      '#markup' => $this->t('The photo picker needs the Media Library module and an image media type on this site.'),
      'keep' => ['#type' => 'value', '#value' => $uuid],
    ];
  }

  /**
   * The media UUID from a picker value ("media:ID") or a kept UUID.
   */
  protected static function photoUuid(mixed $value): string {
    if (is_array($value) && isset($value['keep'])) {
      return (string) $value['keep'];
    }
    $target = is_array($value) ? (string) ($value['target_id'] ?? '') : (string) $value;
    if (preg_match('/^media:(\d+)$/', $target, $m)) {
      $media = \Drupal::entityTypeManager()->getStorage('media')->load((int) $m[1]);
      return $media ? (string) $media->uuid() : '';
    }
    return '';
  }

  /**
   * The submitted values as block data.
   */
  protected function submitted(FormStateInterface $form_state): array {
    $p = (array) $form_state->getValue('person');
    $c = (array) $form_state->getValue('contact');
    $l = (array) $form_state->getValue('look');
    return DirectorData::normalize([
      'name' => $p['name'] ?? '',
      'title' => $p['title'] ?? '',
      'department' => $p['department'] ?? '',
      'icon' => $p['icon'] ?? '',
      'photo' => static::photoUuid($p['photo'] ?? ''),
      'photo_alt' => $p['photo_alt'] ?? 'media',
      'photo_alt_text' => $p['photo_alt_text'] ?? '',
      'email' => $c['email'] ?? '',
      'phone' => $c['phone'] ?? '',
      'workplan' => $c['workplan'] ?? '',
      'workplan_text' => $c['workplan_text'] ?? '',
      'color' => is_array($l['color'] ?? NULL) ? ($l['color']['ref'] ?? '') : ($l['color'] ?? ''),
      'heading_level' => $l['heading_level'] ?? '2',
      'heading_display' => $l['heading_display'] ?? '',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $d = $this->submitted($form_state);
    foreach (DirectorData::errors($d) as $field => $message) {
      $group = in_array($field, ['email', 'phone'], TRUE) ? 'contact' : 'person';
      $form_state->setError($form[$group][$field], $message);
    }
    if (!in_array($d['color'], static::colorRefs(), TRUE)) {
      $form_state->setError($form['look']['color'], $this->t('Pick one of the offered colors; white text must stay readable on it.'));
    }
    if ($d['photo'] !== '') {
      $media = AltText::loadMedia($d['photo']);
      $error = AltText::error($d['photo_alt'], $d['photo_alt_text'], AltText::mediaAlt($media), $media !== NULL);
      if ($error && isset($form['person']['photo_alt'])) {
        $form_state->setError($form['person']['photo_alt'], $error);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = $this->submitted($form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = $this->data();
    return DirectorRenderer::build($data, 'block:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data)));
  }

}
