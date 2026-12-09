<?php

declare(strict_types=1);

namespace Drupal\meck_footer_blocks\Plugin\Block;

use Drupal\Component\Utility\EmailValidatorInterface;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;

/**
 * Meck office location: successor to datum_block:office-location.
 *
 * Same information as the Datum office-location component (title, office
 * label and address with an optional map link, hours, phone, email), as
 * plain block settings. Up to three offices (the approved footer shows two).
 */
#[Block(
  id: 'meck_office_location',
  admin_label: new TranslatableMarkup('Meck office location'),
  category: new TranslatableMarkup('Meck Components'),
)]
class MeckOfficeLocationBlock extends BlockBase {

  /**
   * Number of office address slots.
   */
  public const LOCATIONS = 3;

  /**
   * {@inheritdoc}
   */
  /**
   * Office 1: the Charlotte-Mecklenburg Government Center.
   */
  public const GOVERNMENT_CENTER = [
    'label' => 'Charlotte-Mecklenburg Government Center',
    'address1' => '600 E. Fourth St.',
    'address2' => '',
    'city' => 'Charlotte',
    'state' => 'NC',
    'zipcode' => '28202',
    'url' => '',
  ];

  /**
   * Office 2: Human Resources (as on hr.mecknc.gov).
   */
  public const HUMAN_RESOURCES = [
    'label' => 'Human Resources',
    'address1' => 'Judge Clifton E. Johnson Building',
    'address2' => '700 E. Fourth St., Suite 220',
    'city' => 'Charlotte',
    'state' => 'NC',
    'zipcode' => '28202',
    'url' => 'https://hr.mecknc.gov',
  ];

  public function defaultConfiguration(): array {
    $empty = [
      'label' => '',
      'address1' => '',
      'address2' => '',
      'city' => '',
      'state' => '',
      'zipcode' => '',
      'url' => '',
    ];
    // 1.0.3 (Mike, Dec. 6, 2026; #361): the Government Center and the
    // Human Resources office, instead of two identical "Business Office"
    // entries.
    $locations = array_fill(0, self::LOCATIONS, $empty);
    $locations[0] = static::GOVERNMENT_CENTER;
    $locations[1] = static::HUMAN_RESOURCES;
    return [
      'title' => 'Contact Us',
      // 1.1.0: the heading's level ('1' to '6') and style ('' as before,
      // '1' to '6', or 'hidden').
      'heading_level' => '2',
      'heading_display' => '',
      'locations' => $locations,
      'hours_label' => 'Business Hours',
      'hours' => 'Monday-Friday, 8 a.m.-5 p.m.',
      'contact_label' => 'Contact Info',
      'phone' => '',
      'email' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * The saved office list replaces the default offices. The parent's deep
   * merge appends numbered list items, so saved offices landed after the two
   * default ones and the form and footer kept showing the defaults.
   */
  public function setConfiguration(array $configuration) {
    parent::setConfiguration($configuration);
    if (isset($configuration['locations']) && is_array($configuration['locations'])) {
      $this->configuration['locations'] = array_values($configuration['locations']);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $config = $this->configuration;
    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#description' => $this->t('Shown above the offices. Leave empty for no heading.'),
      '#default_value' => $config['title'],
      '#maxlength' => 255,
    ];
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => static::headingLevel($config['heading_level'] ?? '2'),
      '#description' => $this->t('Pick the level that fits where the block sits on the page: one H1 per page; H2 for a main section; H3 inside an H2 section.'),
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => static::headingDisplay($config['heading_display'] ?? ''),
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['locations'] = [
      '#type' => 'container',
      '#tree' => TRUE,
    ];
    for ($i = 0; $i < self::LOCATIONS; $i++) {
      $location = ($config['locations'][$i] ?? []) + [
        'label' => '',
        'address1' => '',
        'address2' => '',
        'city' => '',
        'state' => '',
        'zipcode' => '',
        'url' => '',
      ];
      $form['locations'][$i] = [
        '#type' => 'details',
        '#title' => $this->t('Office @n', ['@n' => $i + 1]),
        '#open' => $i === 0 || $location['address1'] !== '',
      ];
      $form['locations'][$i]['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Office label'),
        '#description' => $this->t('For example Business Office.'),
        '#default_value' => $location['label'],
        '#maxlength' => 128,
      ];
      $form['locations'][$i]['address1'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Address line 1'),
        '#description' => $this->t('Building or street. An office with this empty is not shown.'),
        '#default_value' => $location['address1'],
        '#maxlength' => 255,
      ];
      $form['locations'][$i]['address2'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Address line 2'),
        '#description' => $this->t('AP style, for example 600 E. Fourth St.'),
        '#default_value' => $location['address2'],
        '#maxlength' => 255,
      ];
      $form['locations'][$i]['city'] = [
        '#type' => 'textfield',
        '#title' => $this->t('City'),
        '#default_value' => $location['city'],
        '#maxlength' => 128,
      ];
      $form['locations'][$i]['state'] = [
        '#type' => 'textfield',
        '#title' => $this->t('State'),
        '#default_value' => $location['state'],
        '#size' => 4,
        '#maxlength' => 16,
      ];
      $form['locations'][$i]['zipcode'] = [
        '#type' => 'textfield',
        '#title' => $this->t('ZIP code'),
        '#default_value' => $location['zipcode'],
        '#size' => 10,
        '#maxlength' => 10,
      ];
      $form['locations'][$i]['url'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Map link'),
        '#description' => $this->t('Optional. A full https:// address or a path on this site.'),
        '#default_value' => $location['url'],
        '#maxlength' => 2048,
      ];
    }
    $form['hours_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Hours label'),
      '#default_value' => $config['hours_label'],
      '#maxlength' => 128,
    ];
    $form['hours'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Office hours'),
      '#description' => $this->t('AP style, for example Monday-Friday, 8 a.m.-5 p.m.'),
      '#default_value' => $config['hours'],
      '#maxlength' => 255,
    ];
    $form['contact_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Contact label'),
      '#default_value' => $config['contact_label'],
      '#maxlength' => 128,
    ];
    $form['phone'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Phone number'),
      '#default_value' => $config['phone'],
      '#maxlength' => 64,
    ];
    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email'),
      '#default_value' => $config['email'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $email = trim((string) $form_state->getValue('email'));
    if ($email !== '' && !$this->emailValidator()->isValid($email)) {
      $form_state->setErrorByName('email', $this->t('Enter a valid email address.'));
    }
    foreach ((array) $form_state->getValue('locations') as $i => $location) {
      $url = trim((string) ($location['url'] ?? ''));
      if ($url !== '' && !self::isAllowedUrl($url)) {
        $form_state->setErrorByName("locations][$i][url", $this->t('Enter a full https:// address or a path that starts with /.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    foreach (['title', 'hours_label', 'hours', 'contact_label', 'phone', 'email'] as $key) {
      $this->configuration[$key] = trim((string) $form_state->getValue($key));
    }
    $this->configuration['heading_level'] = static::headingLevel($form_state->getValue('heading_level'));
    $this->configuration['heading_display'] = static::headingDisplay($form_state->getValue('heading_display'));
    $locations = [];
    $values = (array) $form_state->getValue('locations');
    for ($i = 0; $i < self::LOCATIONS; $i++) {
      $row = [];
      foreach (['label', 'address1', 'address2', 'city', 'state', 'zipcode', 'url'] as $key) {
        $row[$key] = trim((string) ($values[$i][$key] ?? ''));
      }
      $locations[$i] = $row;
    }
    $this->configuration['locations'] = $locations;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $config = $this->configuration;
    $locations = [];
    foreach ((array) $config['locations'] as $location) {
      if (trim((string) ($location['address1'] ?? '')) === '') {
        continue;
      }
      // "Charlotte, NC 28202" after the street, as in the approved footer.
      $place = trim(implode(' ', array_filter([
        trim((string) ($location['state'] ?? '')),
        trim((string) ($location['zipcode'] ?? '')),
      ])));
      $city_line = implode(', ', array_filter([
        trim((string) ($location['city'] ?? '')),
        $place,
      ]));
      $line2 = implode(', ', array_filter([
        trim((string) ($location['address2'] ?? '')),
        $city_line,
      ]));
      $url = trim((string) ($location['url'] ?? ''));
      $locations[] = [
        'label' => (string) ($location['label'] ?? ''),
        'line1' => (string) $location['address1'],
        'line2' => $line2,
        'url' => ($url !== '' && self::isAllowedUrl($url)) ? $url : '',
      ];
    }
    $phone = trim((string) $config['phone']);
    return [
      '#theme' => 'meck_office_location',
      '#title' => (string) $config['title'],
      '#heading_level' => (int) static::headingLevel($config['heading_level'] ?? '2'),
      '#heading_display' => static::headingDisplay($config['heading_display'] ?? ''),
      '#locations' => $locations,
      '#hours_label' => (string) $config['hours_label'],
      '#hours' => (string) $config['hours'],
      '#contact_label' => (string) $config['contact_label'],
      '#phone' => $phone,
      '#phone_href' => meck_footer_blocks_phone_href($phone),
      '#email' => trim((string) $config['email']),
      '#attached' => ['library' => ['meck_component_base/heading']],
    ];
  }

  /**
   * An allowed heading level ('1' to '6'), else '2' (1.1.0).
   */
  public static function headingLevel(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return isset(Heading::levelOptions()[$value]) ? $value : '2';
  }

  /**
   * An allowed heading style ('', '1' to '6' or 'hidden'), else '' (1.1.0).
   */
  public static function headingDisplay(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return isset(Heading::displayOptions()[$value]) ? $value : '';
  }

  /**
   * Allows https:// / http:// URLs and root-relative paths only.
   */
  public static function isAllowedUrl(string $url): bool {
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
      return TRUE;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['https', 'http'], TRUE) && UrlHelper::isValid($url, TRUE);
  }

  /**
   * The email validator.
   */
  protected function emailValidator(): EmailValidatorInterface {
    return \Drupal::service('email.validator');
  }

}
