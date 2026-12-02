<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Gradients;
use Drupal\meck_colors\Palette;
use Drupal\meck_colors\TokenBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration > MeckNC > MeckNC Colors: groups, colors, order, default.
 */
class ColorsOverviewForm extends FormBase {

  public function __construct(protected Palette $palette, protected ?Gradients $gradients = NULL) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static($container->get('meck_colors.palette'), $container->get('meck_colors.gradients'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_colors_overview';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attached']['library'][] = 'meck_colors/swatch';
    $form['#attributes']['class'][] = 'meck-colors-admin';
    $form['#cache']['tags'] = Palette::TAGS;
    $groups = $this->palette->groups(TRUE);
    $default = $this->palette->defaultGroupId();
    $chosen = (string) $this->config('meck_colors.settings')->get('default_group');

    $form['default'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-colors-admin__default']],
    ];
    $options = ['' => $this->t('Automatic (by site, now: @g)', ['@g' => $default && isset($groups[$default]) ? $groups[$default]->label() : '-'])];
    foreach ($groups as $gid => $g) {
      $options[$gid] = $g->label();
    }
    $form['default']['default_group'] = [
      '#type' => 'select',
      '#title' => $this->t('Site default group'),
      '#description' => $this->t('Sets the semantic tokens such as --meck-color-primary for this site (@site), and is listed first in color pickers.', ['@site' => $this->palette->siteName()]),
      '#options' => $options,
      '#default_value' => $chosen,
    ];

    foreach ($groups as $gid => $g) {
      $colors = $this->palette->colors($gid, TRUE);
      // Always derive the label from the same list the table renders.
      $color_count = count($colors);
      $sites = $g->getSites();
      $sites_text = in_array('*', $sites, TRUE) ? $this->t('All sites') : ($sites ? implode(', ', $sites) : $this->t('No sites listed'));
      $form['group_' . $gid] = [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['meck-colors-admin__group'],
          'data-meck-color-group' => $gid,
          'data-meck-color-count' => (string) $color_count,
        ],
      ];
      $heading_id = Html::getUniqueId('meck-colors-group-' . $gid);
      $form['group_' . $gid]['heading'] = [
        '#markup' => '<h2 class="meck-colors-admin__group-title" id="' . $heading_id . '">' . Html::escape((string) $g->label())
          . ($gid === $default ? ' <span class="meck-colors-admin__badge">' . $this->t('site default') . '</span>' : '')
          . ($g->isHidden() ? ' <span class="meck-colors-admin__badge meck-colors-admin__badge--hidden">' . $this->t('hidden') . '</span>' : '')
          . '</h2>',
      ];
      $meta = [
        $this->t('Applies to: @s', ['@s' => $sites_text]),
        $g->hasShades() ? $this->t('6 darker and 6 lighter shades') : $this->t('Solid colors only'),
        $this->formatPlural($color_count, '1 color', '@count colors'),
      ];
      $form['group_' . $gid]['meta'] = [
        '#markup' => '<p class="meck-colors-admin__meta">' . implode(' · ', array_map('strval', $meta)) . ($g->getDescription() ? '<br>' . Html::escape($g->getDescription()) : '') . '</p>',
      ];
      $form['group_' . $gid]['links'] = [
        '#theme' => 'links',
        '#links' => [
          'edit' => ['title' => $this->t('Edit group @g', ['@g' => $g->label()]), 'url' => $g->toUrl('edit-form')],
          'add' => ['title' => $this->t('Add color to @g', ['@g' => $g->label()]), 'url' => Url::fromRoute('entity.meck_color.add_form', [], ['query' => ['group' => $gid]])],
        ],
        '#attributes' => ['class' => ['meck-colors-admin__links', 'inline']],
      ];
      $weight_class = 'meck-color-weight-' . Html::getClass($gid);
      $table = [
        '#type' => 'table',
        '#attributes' => ['class' => ['meck-colors-admin__table'], 'aria-labelledby' => $heading_id],
        '#header' => [
          $this->t('Swatch'),
          $this->t('Name'),
          $this->t('Hex'),
          $this->t('Token'),
          $this->t('"Aa" contrast'),
          $this->t('Shades'),
          $this->t('Status'),
          $this->t('Weight'),
          $this->t('Operations'),
        ],
        '#empty' => $this->t('No colors yet.'),
        '#tabledrag' => [
          [
            'action' => 'order',
            'relationship' => 'sibling',
            'group' => $weight_class,
          ],
        ],
      ];
      foreach ($colors as $key => $c) {
        $hex = $c->getHex();
        $aa = ColorMath::bestText($hex);
        $row = [
          '#attributes' => ['class' => array_merge(['draggable'], $c->isHidden() ? ['meck-colors-admin__row--hidden'] : [])],
          '#weight' => $c->getWeight(),
        ];
        $row['swatch'] = [
          '#markup' => Markup::create('<span class="mcp__chip" style="background-color:' . $hex . ';color:' . $aa['text'] . '" aria-hidden="true">Aa</span>'),
        ];
        $row['name'] = [
          '#markup' => Markup::create('<strong>' . Html::escape((string) $c->label()) . '</strong>' . ($c->getNote() ? '<br><small>' . Html::escape($c->getNote()) . '</small>' : '')),
        ];
        $row['hex'] = ['#markup' => '<code>' . $hex . '</code>'];
        $row['token'] = ['#markup' => '<code>' . TokenBuilder::coreToken($gid, $key) . '</code>'];
        $row['contrast'] = [
          '#markup' => Markup::create(ucfirst($aa['label']) . ' <span class="meck-colors-admin__level">' . $aa['level'] . '</span>'),
        ];
        $row['shades'] = ['#markup' => $this->shadeSummary($g->hasShades(), $c->getShadeSource())];
        $row['status'] = ['#markup' => $c->isHidden() ? $this->t('Hidden') : $this->t('Visible')];
        $row['weight'] = [
          '#type' => 'weight',
          '#title' => $this->t('Weight for @c', ['@c' => $c->label()]),
          '#title_display' => 'invisible',
          '#default_value' => $c->getWeight(),
          '#delta' => 100,
          '#attributes' => ['class' => [$weight_class]],
        ];
        $ops = [
          'edit' => ['title' => $this->t('Edit'), 'url' => $c->toUrl('edit-form')],
        ];
        if ($g->hasShades()) {
          $ops['shades'] = ['title' => $this->t('Generate shades'), 'url' => $c->toUrl('edit-form', ['query' => ['generate' => 1]])];
        }
        $row['operations'] = [
          'links' => ['#type' => 'operations', '#links' => $ops],
          'toggle' => [
            '#type' => 'submit',
            '#value' => $c->isHidden() ? $this->t('Show') : $this->t('Hide'),
            '#name' => 'toggle__' . $c->id(),
            '#color_id' => $c->id(),
            '#submit' => ['::toggleHidden'],
            '#attributes' => ['aria-label' => ($c->isHidden() ? $this->t('Show @c', ['@c' => $c->label()]) : $this->t('Hide @c', ['@c' => $c->label()]))],
            '#button_type' => 'small',
          ],
        ];
        $table[$c->id()] = $row;
      }
      $form['group_' . $gid]['colors_' . $gid] = $table;
    }

    $form['gradients'] = $this->gradientsTable();

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save order and default group'),
      '#button_type' => 'primary',
    ];
    $form['tokens_link'] = [
      '#markup' => '<p>' . Link::createFromRoute($this->t('See every token and its value'), 'meck_colors.tokens')->toString() . '</p>',
    ];
    return $form;
  }

  /**
   * The gradient tokens (1.1.4): read-only list with left and right previews.
   */
  protected function gradientsTable(): array {
    $gradients = $this->gradients ? $this->gradients->all(TRUE) : [];
    $heading_id = Html::getUniqueId('meck-colors-gradients');
    $section = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-colors-admin__group', 'meck-colors-admin__gradients'],
        'data-meck-gradient-count' => (string) count($gradients),
      ],
      'heading' => [
        '#markup' => '<h2 class="meck-colors-admin__group-title" id="' . $heading_id . '">' . $this->t('Gradients') . '</h2>',
      ],
      'meta' => [
        '#markup' => '<p class="meck-colors-admin__meta">' . $this->t('Gradient Hero colors from Figma. Each stores the left-side CSS; the right side is the same gradient mirrored. Text sits on the solid color, so its contrast with white text is shown. Components read them from the meck_colors.gradients service.') . '</p>',
      ],
    ];
    $section['table'] = [
      '#type' => 'table',
      '#attributes' => ['class' => ['meck-colors-admin__table'], 'aria-labelledby' => $heading_id],
      '#header' => [
        $this->t('Left'),
        $this->t('Right'),
        $this->t('Mobile'),
        $this->t('Name'),
        $this->t('Solid color'),
        $this->t('White text contrast'),
        $this->t('Tokens'),
        $this->t('Status'),
      ],
      '#empty' => $this->t('No gradients yet. Run database updates (drush updb) to add them.'),
    ];
    foreach ($gradients as $id => $g) {
      $left = $g->getCss();
      $solid = Gradients::solidOf($left) ?? '#000000';
      $ratio = ColorMath::contrast('#FFFFFF', $solid);
      $chip = static fn(string $css, string $side) => Markup::create('<span class="mcp__chip mcp__chip--gradient" style="color:#FFFFFF;background-color:' . $solid . ';background-image:' . Html::escape($css) . '" aria-hidden="true" data-side="' . $side . '">Aa</span>');
      $section['table'][$id] = [
        'left' => ['#markup' => $chip($left, 'left')],
        'right' => ['#markup' => $chip(Gradients::mirror($left), 'right')],
        'mobile' => ['#markup' => $g->getCssMobile() !== '' ? $chip($g->getCssMobile(), 'mobile') : $this->t('None')],
        'name' => ['#markup' => Markup::create('<strong>' . Html::escape((string) $g->label()) . '</strong><br><code>' . Html::escape($id) . '</code>' . ($g->getNote() ? '<br><small>' . Html::escape($g->getNote()) . '</small>' : ''))],
        'solid' => ['#markup' => Markup::create('<span class="mcp__chip mcp__chip--mini" style="background-color:' . $solid . '" aria-hidden="true"></span> <code>' . $solid . '</code>')],
        'contrast' => ['#markup' => Markup::create(ColorMath::formatRatio($ratio) . ' <span class="meck-colors-admin__level">' . ColorMath::level($ratio) . '</span>')],
        'tokens' => ['#markup' => Markup::create('<code>' . Gradients::token($id, 'left') . '</code><br><code>' . Gradients::token($id, 'right') . '</code><br><code>' . Gradients::token($id, 'solid') . '</code>' . ($g->getCssMobile() !== '' ? '<br><code>' . Gradients::token($id, 'mobile') . '</code>' : ''))],
        'status' => ['#markup' => $g->isHidden() ? $this->t('Hidden') : $this->t('Visible')],
      ];
    }
    return $section;
  }

  /**
   * Plain words for the shade source.
   */
  protected function shadeSummary(bool $group_has_shades, string $source): string {
    if (!$group_has_shades) {
      return (string) $this->t('None (solid only)');
    }
    return (string) match ($source) {
      'figma' => $this->t('12, from Figma'),
      'edited' => $this->t('12, edited'),
      default => $this->t('12, generated'),
    };
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $changed = 0;
    foreach ($this->palette->groups(TRUE) as $gid => $g) {
      $rows = (array) $form_state->getValue('colors_' . $gid, []);
      foreach ($this->palette->colors($gid, TRUE) as $c) {
        $w = $rows[$c->id()]['weight'] ?? NULL;
        if ($w !== NULL && (int) $w !== $c->getWeight()) {
          $c->setWeight((int) $w)->save();
          $changed++;
        }
      }
    }
    $default = (string) $form_state->getValue('default_group');
    $config = $this->configFactory()->getEditable('meck_colors.settings');
    if ($config->get('default_group') !== $default) {
      $config->set('default_group', $default)->save();
      $this->messenger()->addStatus($this->t('Site default group saved.'));
    }
    $this->palette->reset();
    $this->messenger()->addStatus($changed ? $this->formatPlural($changed, 'Saved the order of 1 color.', 'Saved the order of @count colors.') : $this->t('Saved.'));
  }

  /**
   * Hides or shows one color.
   */
  public function toggleHidden(array &$form, FormStateInterface $form_state) {
    $id = $form_state->getTriggeringElement()['#color_id'] ?? NULL;
    $color = $id ? \Drupal::entityTypeManager()->getStorage('meck_color')->load($id) : NULL;
    if ($color) {
      $color->setHidden(!$color->isHidden())->save();
      $this->palette->reset();
      $this->messenger()->addStatus($color->isHidden()
        ? $this->t('@c is hidden. It is no longer offered in pickers; pages that already use it keep working.', ['@c' => $color->label()])
        : $this->t('@c is visible again.', ['@c' => $color->label()]));
    }
  }

}
