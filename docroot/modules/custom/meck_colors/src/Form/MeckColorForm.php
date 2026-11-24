<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Entity\MeckColorGroup;
use Drupal\meck_colors\TokenBuilder;

/**
 * Add or edit one color: hex typed or pasted, shades, hidden flag.
 *
 * Manual hex only (no Figma import), as Mike chose.
 */
class MeckColorForm extends EntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\meck_colors\Entity\MeckColorInterface $color */
    $color = $this->entity;
    $palette = \Drupal::service('meck_colors.palette');
    $form['#attached']['library'][] = 'meck_colors/admin';
    $form['#attributes']['class'][] = 'meck-colors-color-form';
    $form['#attributes']['data-solid-groups'] = implode(' ', array_keys(array_filter($palette->groups(TRUE), static fn($g) => !$g->hasShades())));

    $groups = $palette->groups(TRUE);
    $group_options = array_map(static fn($g) => $g->label(), $groups);
    $group_id = $color->isNew()
      ? (string) ($form_state->getValue('group') ?? $this->getRequest()->query->get('group') ?? $palette->defaultGroupId())
      : $color->getGroupId();
    if (!isset($groups[$group_id])) {
      $group_id = (string) array_key_first($groups);
    }
    $group = $groups[$group_id] ?? NULL;

    $form['group'] = [
      '#type' => 'select',
      '#title' => $this->t('Group'),
      '#options' => $group_options,
      '#default_value' => $group_id,
      '#required' => TRUE,
      '#disabled' => !$color->isNew(),
      '#description' => $color->isNew() ? $this->t('The group and machine name make the token name and cannot be changed later.') : $this->t('Locked: the token name depends on it.'),
    ];
    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#default_value' => $color->label(),
      '#required' => TRUE,
      '#maxlength' => 64,
    ];
    $form['color_key'] = [
      '#type' => 'machine_name',
      '#default_value' => $color->getColorKey(),
      '#maxlength' => 40,
      '#disabled' => !$color->isNew(),
      '#machine_name' => [
        'exists' => [$this, 'keyExists'],
        'source' => ['label'],
      ],
      '#description' => $this->t('Used in the token name, for example --meck-county-2027-<em>teal</em>.'),
    ];

    $hex = ColorMath::normalizeHex((string) ($form_state->getValue('hex') ?? $color->getHex())) ?? '#000000';
    $aa = ColorMath::bestText($hex);
    $form['hex_wrap'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-colors-hex']],
    ];
    $form['hex_wrap']['hex'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Hex'),
      '#parents' => ['hex'],
      '#default_value' => $color->isNew() ? '' : $color->getHex(),
      '#required' => TRUE,
      '#size' => 10,
      '#maxlength' => 9,
      '#placeholder' => '#337687',
      '#description' => $this->t('Type or paste a hex code, such as #337687 or 337687.'),
      '#attributes' => ['class' => ['meck-colors-hex__text'], 'spellcheck' => 'false', 'autocomplete' => 'off'],
    ];
    $form['hex_wrap']['native'] = [
      '#type' => 'color',
      '#title' => $this->t('Or pick it'),
      '#parents' => ['native'],
      '#default_value' => strtolower($hex),
      '#attributes' => ['class' => ['meck-colors-hex__native']],
    ];
    $form['hex_wrap']['aa'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-colors-aa'], 'aria-live' => 'polite', 'data-meck-colors-aa' => ''],
      'chip' => ['#markup' => Markup::create('<span class="mcp__chip mcp__chip--large" aria-hidden="true" style="background-color:' . $hex . ';color:' . $aa['text'] . '">Aa</span>')],
      'text' => ['#markup' => Markup::create('<span class="meck-colors-aa__text">' . $this->aaText($hex) . '</span>')],
    ];

    $has_shades = $group ? $group->hasShades() : TRUE;
    $generate = $form_state->get('generated') ?? ($this->getRequest()->query->get('generate') && !$form_state->isRebuilding());
    $shades = $color->getShades();
    if ($generate && !$color->isNew()) {
      $shades = ColorMath::shades($hex);
      $form_state->set('generated', TRUE);
      if (!$form_state->isRebuilding() && $this->getRequest()->query->get('generate')) {
        $this->messenger()->addStatus($this->t('Shades generated from @hex. Change any of them, then Save.', ['@hex' => $hex]));
      }
    }
    $form['shades'] = [
      '#type' => 'details',
      '#title' => $this->t('Shades: 6 darker and 6 lighter'),
      '#open' => TRUE,
      '#tree' => TRUE,
      '#access' => $has_shades,
      '#description' => $this->t('Each step mixes 10% more black (darker) or white (lighter). You can edit any shade. Leave all empty on a new color and they are generated on save.'),
    ];
    $form['shades']['generate'] = [
      '#type' => 'submit',
      '#value' => $this->t('Generate shades'),
      '#submit' => ['::generateShades'],
      '#validate' => ['::validateGenerate'],
      '#limit_validation_errors' => [['hex']],
      '#button_type' => 'small',
      '#weight' => -10,
    ];
    foreach (['dark' => $this->t('Darker'), 'light' => $this->t('Lighter')] as $dir => $dir_label) {
      $form['shades'][$dir] = [
        '#type' => 'fieldset',
        '#title' => $dir_label,
        '#attributes' => ['class' => ['meck-colors-shades']],
      ];
      for ($i = 1; $i <= ColorMath::STEPS; $i++) {
        $value = $shades[$dir][$i - 1] ?? '';
        $chip_hex = ColorMath::normalizeHex($value) ?? '#FFFFFF';
        $form['shades'][$dir][$i - 1] = [
          '#type' => 'textfield',
          '#title' => $this->t('@dir @n', ['@dir' => $dir_label, '@n' => $i]),
          '#default_value' => $value,
          '#size' => 9,
          '#maxlength' => 9,
          '#field_prefix' => Markup::create('<span class="mcp__chip mcp__chip--mini" aria-hidden="true" style="background-color:' . $chip_hex . '"></span>'),
          '#description' => Markup::create('<code>' . TokenBuilder::coreToken($group_id ?: 'group', $color->getColorKey() ?: 'color', $dir . '-' . $i) . '</code>'),
          '#attributes' => ['class' => ['meck-colors-shade'], 'spellcheck' => 'false', 'autocomplete' => 'off'],
        ];
      }
    }

    $form['hidden'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hidden'),
      '#default_value' => $color->isHidden(),
      '#description' => $this->t('Hidden colors are not offered in pickers. Blocks and pages that already use one keep working. Use this instead of deleting.'),
    ];
    $form['note'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Source note'),
      '#default_value' => $color->getNote(),
      '#maxlength' => 255,
      '#description' => $this->t('Optional, for example the Figma variable name.'),
    ];
    $form['weight'] = [
      '#type' => 'value',
      '#value' => $color->isNew() ? $this->nextWeight($group_id) : $color->getWeight(),
    ];
    return $form;
  }

  /**
   * "White text 5.1:1 (AA)".
   */
  protected function aaText(string $hex): string {
    $aa = ColorMath::bestText($hex);
    return (string) $this->t('@text (@level)', ['@text' => ucfirst($aa['label']), '@level' => $aa['level']]);
  }

  /**
   * The weight after the last color of a group.
   */
  protected function nextWeight(string $group_id): int {
    $colors = \Drupal::service('meck_colors.palette')->colors($group_id, TRUE);
    $max = -1;
    foreach ($colors as $c) {
      $max = max($max, $c->getWeight());
    }
    return $max + 1;
  }

  /**
   * Machine name "exists" callback: unique inside the group.
   */
  public function keyExists($value, array $element, FormStateInterface $form_state): bool {
    $group = (string) $form_state->getValue('group');
    return (bool) \Drupal::entityTypeManager()->getStorage('meck_color')->load($group . '__' . $value);
  }

  /**
   * "Generate shades" button: only the hex has to be valid.
   */
  public function validateGenerate(array &$form, FormStateInterface $form_state) {
    $raw = trim((string) $form_state->getValue('hex'));
    if (ColorMath::normalizeHex($raw) === NULL) {
      $form_state->setErrorByName('hex', $this->t('Enter a hex color first, such as #337687.'));
    }
  }

  /**
   * "Generate shades" button: fills the 12 fields from the hex.
   */
  public function generateShades(array &$form, FormStateInterface $form_state) {
    $hex = ColorMath::normalizeHex((string) $form_state->getValue('hex'));
    if ($hex) {
      $input = $form_state->getUserInput();
      $shades = ColorMath::shades($hex);
      foreach (['dark', 'light'] as $dir) {
        foreach ($shades[$dir] as $i => $value) {
          $input['shades'][$dir][$i] = $value;
        }
      }
      $form_state->setUserInput($input);
      $form_state->set('generated', TRUE);
      $this->messenger()->addStatus($this->t('Shades generated from @hex. Change any of them, then Save.', ['@hex' => $hex]));
    }
    $form_state->setRebuild();
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    $raw = trim((string) $form_state->getValue('hex'));
    $hex = ColorMath::normalizeHex($raw);
    if ($hex === NULL) {
      $form_state->setErrorByName('hex', $this->t('"@v" is not a hex color. Use 6 digits like #337687.', ['@v' => $raw]));
    }
    else {
      $form_state->setValue('hex', $hex);
    }
    foreach (['dark', 'light'] as $dir) {
      foreach ((array) $form_state->getValue(['shades', $dir], []) as $i => $value) {
        $value = trim((string) $value);
        if ($value === '') {
          continue;
        }
        $norm = ColorMath::normalizeHex($value);
        if ($norm === NULL) {
          $form_state->setErrorByName('shades][' . $dir . '][' . $i, $this->t('"@v" is not a hex color.', ['@v' => $value]));
        }
        else {
          $form_state->setValue(['shades', $dir, $i], $norm);
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function copyFormValuesToEntity($entity, array $form, FormStateInterface $form_state) {
    /** @var \Drupal\meck_colors\Entity\MeckColor $entity */
    $values = $form_state->getValues();
    if ($entity->isNew()) {
      $entity->set('group', $values['group']);
      $entity->set('color_key', $values['color_key']);
      $entity->set('id', $values['group'] . '__' . $values['color_key']);
    }
    $entity->set('label', $values['label']);
    $old_hex = $entity->getHex();
    $old_shades = $entity->getShades();
    $entity->set('hex', $values['hex']);
    $entity->set('hidden', (bool) $values['hidden']);
    $entity->set('note', (string) $values['note']);
    $entity->set('weight', (int) $values['weight']);
    $group = MeckColorGroup::load($entity->getGroupId());
    if ($group && $group->hasShades()) {
      $shades = ['dark' => [], 'light' => []];
      $any = FALSE;
      foreach (['dark', 'light'] as $dir) {
        for ($i = 0; $i < ColorMath::STEPS; $i++) {
          $v = ColorMath::normalizeHex((string) ($values['shades'][$dir][$i] ?? ''));
          $any = $any || $v !== NULL;
          $shades[$dir][$i] = $v ?? '';
        }
      }
      $generated = ColorMath::shades((string) $values['hex']);
      if (!$any) {
        $shades = $generated;
      }
      $shades = [
        'dark' => array_map(static fn($v, $g) => $v !== '' ? $v : $g, $shades['dark'], $generated['dark']),
        'light' => array_map(static fn($v, $g) => $v !== '' ? $v : $g, $shades['light'], $generated['light']),
      ];
      $entity->set('shades', $shades);
      if ($shades === $generated) {
        $entity->set('shade_source', 'generated');
      }
      elseif (!($shades === $old_shades && $old_hex === $values['hex'])) {
        $entity->set('shade_source', 'edited');
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $status = parent::save($form, $form_state);
    /** @var \Drupal\meck_colors\Entity\MeckColorInterface $color */
    $color = $this->entity;
    $this->messenger()->addStatus($this->t('Saved @name @hex. "Aa" check: @aa.', [
      '@name' => $color->label(),
      '@hex' => $color->getHex(),
      '@aa' => $this->aaText($color->getHex()),
    ]));
    $form_state->setRedirect('meck_colors.overview');
    return $status;
  }

}
