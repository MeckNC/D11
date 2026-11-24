<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\SemanticRoles;
use Drupal\meck_colors\TokenBuilder;

/**
 * Add or edit a color group: name, sites, shades and its semantic map.
 */
class MeckColorGroupForm extends EntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\meck_colors\Entity\MeckColorGroupInterface $group */
    $group = $this->entity;
    $palette = \Drupal::service('meck_colors.palette');
    $form['#attached']['library'][] = 'meck_colors/swatch';

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#default_value' => $group->label(),
      '#required' => TRUE,
      '#maxlength' => 64,
    ];
    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $group->id(),
      '#maxlength' => 32,
      '#disabled' => !$group->isNew(),
      '#machine_name' => [
        'exists' => '\Drupal\meck_colors\Entity\MeckColorGroup::load',
        'source' => ['label'],
      ],
      '#description' => $this->t('Used in token names, for example --meck-<em>county-2027</em>-teal. Cannot be changed later.'),
    ];
    $form['description'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Description'),
      '#default_value' => $group->getDescription(),
      '#maxlength' => 255,
    ];
    $sites = $group->getSites();
    $all = $group->isNew() ? FALSE : in_array('*', $sites, TRUE);
    $form['applies'] = [
      '#type' => 'radios',
      '#title' => $this->t('Applies to'),
      '#options' => [
        'all' => $this->t('All sites (default)'),
        'some' => $this->t('Only these sites'),
      ],
      '#default_value' => $all ? 'all' : 'some',
    ];
    $form['sites'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Site names'),
      '#default_value' => implode(', ', array_diff($sites, ['*'])),
      '#description' => $this->t('Site folder names, separated by commas (this site is "@site"). When the site default group is "Automatic", a site uses the first group that lists it, else the first group for all sites.', ['@site' => $palette->siteName()]),
      '#states' => [
        'visible' => [':input[name="applies"]' => ['value' => 'some']],
      ],
    ];
    $form['shades'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Offer shades'),
      '#default_value' => $group->isNew() ? TRUE : $group->hasShades(),
      '#description' => $this->t('Each color gets 6 darker and 6 lighter shades and pickers offer them. Turn off for solid colors only (County 2020: Visual Guidelines 2.2.4 allow tints only in illustrations).'),
    ];
    $form['hidden'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hidden'),
      '#default_value' => $group->isHidden(),
      '#description' => $this->t('Hidden groups are not offered in pickers. Their tokens still work.'),
    ];
    $form['weight'] = [
      '#type' => 'number',
      '#title' => $this->t('Weight'),
      '#default_value' => $group->getWeight(),
      '#description' => $this->t('Lower weights are listed first.'),
    ];

    // Semantic map. New groups start from the site default group's map.
    $map = $group->getSemantic();
    if ($group->isNew() && ($default = $palette->defaultGroupId())) {
      $source = \Drupal::entityTypeManager()->getStorage('meck_color_group')->load($default);
      foreach ($source ? $source->getSemantic() : [] as $role => $ref) {
        $p = NULL;
        try {
          $p = TokenBuilder::parseRef($ref, $default);
        }
        catch (\InvalidArgumentException) {
        }
        // Point plain refs at the source group explicitly.
        $map[$role] = ($p && $p['type'] === 'color') ? $p['group'] . '/' . $p['key'] . ($p['variant'] ? ':' . $p['variant'] : '') : $ref;
      }
    }
    $resolved = $group->isNew() ? [] : $palette->builder()->semanticMap((string) $group->id());
    $form['semantic'] = [
      '#type' => 'details',
      '#title' => $this->t('Semantic map'),
      '#open' => !$group->isNew(),
      '#description' => $this->t('Point each --meck-color-* role at a color in this group ("teal", "teal:dark-2"), at another group ("county_2027/amber"), at a hex ("#EFEEED"), or at "auto:button-bg" for white or black text, whichever passes on that role.'),
    ];
    $form['semantic']['map'] = [
      '#type' => 'table',
      '#header' => [$this->t('Role'), $this->t('Token'), $this->t('Points at'), $this->t('Now')],
      '#tree' => TRUE,
    ];
    foreach (SemanticRoles::ROLES as $role => [$label, $help]) {
      $now = $resolved[$role]['hex'] ?? NULL;
      $form['semantic']['map'][$role] = [
        'role' => ['#markup' => Markup::create('<strong>' . Html::escape($label) . '</strong><br><small>' . Html::escape($help) . '</small>')],
        'token' => ['#markup' => '<code>' . SemanticRoles::token($role) . '</code>'],
        'ref' => [
          '#type' => 'textfield',
          '#title' => $this->t('@role points at', ['@role' => $label]),
          '#title_display' => 'invisible',
          '#default_value' => $map[$role] ?? '',
          '#size' => 26,
          '#maxlength' => 64,
        ],
        'now' => ['#markup' => $now ? Markup::create('<span class="mcp__chip mcp__chip--mini" aria-hidden="true" style="background-color:' . $now . '"></span> <code>' . $now . '</code>') : '-'],
      ];
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    $id = (string) ($form_state->getValue('id') ?: $this->entity->id());
    $palette = \Drupal::service('meck_colors.palette');
    $groups = array_map(static fn($g) => $g->toBuilderArray(), $palette->groups(TRUE));
    $groups[$id] = [
      'id' => $id,
      'label' => (string) $form_state->getValue('label'),
      'shades' => (bool) $form_state->getValue('shades'),
      'semantic' => $this->mapValues($form_state),
    ];
    $colors = [];
    foreach (array_keys($groups) as $gid) {
      foreach ($palette->colors($gid, TRUE) as $c) {
        $colors[] = $c->toBuilderArray();
      }
    }
    $builder = new TokenBuilder(array_values($groups), $colors);
    foreach ($builder->semanticErrors($id) as $role => $message) {
      $form_state->setErrorByName('map][' . $role . '][ref', $this->t('@role: @msg', ['@role' => $role, '@msg' => $message]));
    }
    if (!$form_state->getErrors()) {
      foreach ($builder->contrastReport($id) as $r) {
        if (!$r['pass']) {
          $this->messenger()->addWarning($this->t('Contrast warning: @fg on @bg is @ratio (needs @min:1).', [
            '@fg' => $r['fg'],
            '@bg' => $r['bg'],
            '@ratio' => ColorMath::formatRatio($r['ratio']),
            '@min' => $r['min'],
          ]));
        }
      }
    }
  }

  /**
   * The submitted map without empty rows.
   */
  protected function mapValues(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue('map', []) as $role => $row) {
      $ref = trim((string) ($row['ref'] ?? ''));
      if ($ref !== '') {
        $out[$role] = $ref;
      }
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  protected function copyFormValuesToEntity($entity, array $form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    if ($entity->isNew()) {
      $entity->set('id', $values['id']);
    }
    $entity->set('label', $values['label']);
    $entity->set('description', (string) $values['description']);
    $sites = $values['applies'] === 'all' ? ['*'] : array_values(array_filter(array_map('trim', explode(',', (string) $values['sites'])), 'strlen'));
    $entity->set('sites', $sites);
    $entity->set('shades', (bool) $values['shades']);
    $entity->set('hidden', (bool) $values['hidden']);
    $entity->set('weight', (int) $values['weight']);
    $entity->set('semantic', $this->mapValues($form_state));
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $status = parent::save($form, $form_state);
    $this->messenger()->addStatus($this->t('Saved group @g.', ['@g' => $this->entity->label()]));
    $form_state->setRedirect('meck_colors.overview');
    return $status;
  }

}
