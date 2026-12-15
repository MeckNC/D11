<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_typography\Accessibility;
use Drupal\meck_typography\ElementCatalog;
use Drupal\meck_typography\PaletteColor;
use Drupal\meck_typography\TokenBuilder;
use Drupal\meck_typography\Typography;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration > MeckNC > MeckNC Typography: Adobe Fonts-style admin page.
 */
class OverviewForm extends FormBase {

  public function __construct(protected Typography $typography) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static($container->get('meck_typography.typography'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_typography_overview';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attached']['library'][] = 'meck_typography/admin';
    $form['#attributes']['class'][] = 'meck-type-admin';
    $form['#attributes']['data-meck-type-admin'] = '1';
    $form['#cache']['tags'] = Typography::TAGS;

    $fonts = $this->typography->fonts(TRUE);
    $styles = $this->typography->styles(TRUE);
    $all = [];
    foreach ($styles as $s) {
      $all[$s->id()] = $s->toBuilderArray();
    }
    $order_warnings = array_merge(
      Accessibility::headingOrderWarnings($all, 'desktop'),
      Accessibility::headingOrderWarnings($all, 'mobile'),
    );

    // 1.1.0: the saved styles as the site renders them, in the front-end
    // theme (meck_uswds), above the specimen cards.
    $form['live'] = [
      '#type' => 'details',
      '#title' => $this->t('Live sample in the site theme'),
      '#open' => TRUE,
      '#weight' => -50,
      'intro' => [
        '#markup' => '<p>' . $this->t('Headings exactly as they appear on this site: in text (WYSIWYG fields) and as component section headings. It shows the saved styles; save your changes to update it.') . '</p>',
      ],
      'frame' => [
        '#type' => 'inline_template',
        '#template' => '<iframe class="meck-type-live__frame" title="{{ title }}" src="{{ src }}" loading="lazy" style="width:100%;height:68rem;border:1px solid #c6cace;border-radius:4px;background:#fff"></iframe>',
        '#context' => [
          'title' => $this->t('Live typography sample in the site theme'),
          'src' => Url::fromRoute('meck_typography.sample')->toString(),
        ],
      ],
    ];

    // 1.1.0: accent bar color classes, to recreate a component's bar color
    // on an H2 in a text editor.
    $bars = PaletteColor::barClasses();
    if ($bars) {
      $rows = [];
      foreach ($bars as $class => $c) {
        $rows[] = [
          ['data' => ['#markup' => '<span aria-hidden="true" style="display:inline-block;width:4.5rem;height:6px;border-radius:3px;vertical-align:middle;background:' . Html::escape($c['hex']) . '"></span>']],
          $c['label'],
          $c['group'],
          ['data' => ['#markup' => '<code>' . Html::escape($class) . '</code>']],
          ['data' => ['#markup' => '<code>' . Html::escape($c['hex']) . '</code>']],
        ];
      }
      $rows[] = ['', $this->t('No bar'), '', ['data' => ['#markup' => '<code>meck-bar-none</code>']], ''];
      $form['bars'] = [
        '#type' => 'details',
        '#title' => $this->t('H2 accent bar colors for text editors'),
        '#open' => FALSE,
        '#weight' => -49,
        'intro' => [
          '#markup' => '<p>' . $this->t('Every H2 in text gets the accent bar under it (Light Orange Darker by default), except in Meck Text blocks, where only an H2 with one of these classes has a bar. To match a component, add a class to the H2 in the editor’s Source view, for example <code>&lt;h2 class="meck-bar-county-2020-teal"&gt;News and Events&lt;/h2&gt;</code>. Classes are kept in Full HTML; Filtered HTML removes them.') . '</p>',
        ],
        'table' => [
          '#type' => 'table',
          '#header' => [$this->t('Bar'), $this->t('Color'), $this->t('Palette'), $this->t('Class'), $this->t('Hex')],
          '#rows' => $rows,
          '#attributes' => ['class' => ['meck-type-bars']],
        ],
      ];
    }

    $form['toolbar'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-type-toolbar'],
        'role' => 'region',
        'aria-label' => $this->t('Specimen preview controls'),
      ],
    ];
    $form['toolbar']['sample'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Sample text'),
      '#default_value' => ElementCatalog::FOX,
      '#attributes' => [
        'class' => ['meck-type-sample'],
        'autocomplete' => 'off',
      ],
      '#description' => $this->t('Updates every “fox” specimen at once. List, quote and table samples stay as they are.'),
    ];
    $form['toolbar']['scale'] = [
      '#type' => 'range',
      '#title' => $this->t('Preview size'),
      '#min' => 50,
      '#max' => 200,
      '#step' => 10,
      '#default_value' => 100,
      '#field_suffix' => $this->t('%'),
      '#attributes' => [
        'class' => ['meck-type-scale'],
        'aria-valuemin' => '50',
        'aria-valuemax' => '200',
        'aria-valuenow' => '100',
      ],
    ];
    $form['toolbar']['viewport'] = [
      '#type' => 'radios',
      '#title' => $this->t('Preview viewport'),
      '#options' => [
        'desktop' => $this->t('Desktop'),
        'mobile' => $this->t('Mobile'),
      ],
      '#default_value' => 'desktop',
      '#attributes' => ['class' => ['meck-type-viewport']],
    ];

    if ($order_warnings) {
      $form['order_warnings'] = [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['meck-type-banner', 'meck-type-banner--warn'],
          'role' => 'status',
        ],
        'title' => ['#markup' => '<p><strong>' . $this->t('WCAG 2.2 heading order') . '</strong></p>'],
        'list' => [
          '#theme' => 'item_list',
          '#items' => $order_warnings,
        ],
      ];
    }

    $form['actions_top'] = [
      '#theme' => 'links',
      '#links' => [
        'add_font' => [
          'title' => $this->t('Add font'),
          'url' => Url::fromRoute('entity.meck_font.add_form'),
          'attributes' => ['class' => ['button', 'button--primary']],
        ],
        'add_style' => [
          'title' => $this->t('Add style'),
          'url' => Url::fromRoute('entity.meck_type_style.add_form'),
          'attributes' => ['class' => ['button', 'button--primary']],
        ],
      ],
      '#attributes' => ['class' => ['meck-type-actions', 'inline']],
    ];

    $form['fonts_heading'] = [
      '#markup' => '<h2 class="meck-type-heading" id="meck-type-fonts">' . $this->t('Fonts') . '</h2>',
    ];
    $form['fonts'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#attributes' => [
        'class' => ['meck-type-grid', 'meck-type-grid--fonts'],
        'aria-labelledby' => 'meck-type-fonts',
      ],
    ];
    foreach ($fonts as $font) {
      $form['fonts'][$font->id()] = $this->fontCard($font);
    }

    $form['styles_heading'] = [
      '#markup' => '<h2 class="meck-type-heading" id="meck-type-styles">' . $this->t('Styles') . '</h2>',
    ];
    $form['styles'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#attributes' => [
        'class' => ['meck-type-groups'],
        'aria-labelledby' => 'meck-type-styles',
      ],
    ];

    $by_group = [];
    foreach ($styles as $style) {
      $catalog = ElementCatalog::get($style->getElement());
      $by_group[$catalog['group'] ?? 'custom'][] = $style;
    }
    foreach (ElementCatalog::GROUPS as $gid => $glabel) {
      if (empty($by_group[$gid])) {
        continue;
      }
      $hid = Html::getId('meck-type-group-' . $gid);
      $form['styles'][$gid] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-type-group'], 'aria-labelledby' => $hid],
      ];
      $form['styles'][$gid]['heading'] = [
        '#markup' => '<h3 class="meck-type-group__title" id="' . $hid . '">' . Html::escape($glabel) . '</h3>',
      ];
      $form['styles'][$gid]['cards'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-type-grid', 'meck-type-grid--styles']],
      ];
      foreach ($by_group[$gid] as $style) {
        $form['styles'][$gid]['cards'][$style->id()] = $this->styleCard($style, $fonts, $all);
      }
    }

    $form['preview_heading'] = [
      '#markup' => '<h2 class="meck-type-heading" id="meck-type-preview">' . $this->t('Full preview') . '</h2>',
    ];
    $form['preview'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-type-full'],
        'aria-labelledby' => 'meck-type-preview',
      ],
      'intro' => [
        '#markup' => '<p>' . $this->t('A CKEditor-style sample of every standard text element together, as on a real page. It lives in its own document so the specimen headings do not change this page’s heading outline. Toggle desktop or mobile above to restyle it.') . '</p>',
      ],
      'frame' => [
        // #markup is XSS-filtered and would strip the iframe.
        '#type' => 'inline_template',
        '#template' => '<iframe class="meck-type-full__frame" title="{{ title }}" srcdoc="{{ srcdoc }}"></iframe>',
        '#context' => [
          'title' => $this->t('Full typography preview'),
          'srcdoc' => $this->fullPreviewDocument($styles, $fonts),
        ],
      ],
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save styles'),
      '#button_type' => 'primary',
    ];
    return $form;
  }

  /**
   * One font family card.
   */
  protected function fontCard($font): array {
    $id = $font->id();
    $title_id = Html::getId('meck-font-' . $id);
    $token = TokenBuilder::fontToken($id);
    $stack_token = TokenBuilder::fontToken($id, TRUE);
    $weights = implode(', ', $font->getFontWeights());
    $edit = Url::fromRoute('entity.meck_font.edit_form', ['meck_font' => $id])->toString();
    $style = 'font-family: ' . $font->getStack() . '; font-weight: 400; font-size: 1.5rem; line-height: 1.4;';
    $card = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-type-card', 'meck-type-card--font'],
        'aria-labelledby' => $title_id,
        'data-meck-font' => $id,
      ],
    ];
    $card['title'] = [
      '#markup' => '<h3 class="meck-type-card__title" id="' . $title_id . '">' . Html::escape((string) $font->label()) . ($font->isHidden() ? ' <span class="meck-type-badge">' . $this->t('hidden') . '</span>' : '') . '</h3>',
    ];
    // 1.0.10: a render array, not #markup. The admin XSS filter on #markup
    // removes style attributes, so every sample showed the admin theme font.
    // data-meck-stack gives the style cards the same stack (see the JS).
    $card['specimen'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-type-specimen'],
        'aria-hidden' => 'true',
      ],
      'fox' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => Html::escape(ElementCatalog::FOX),
        '#attributes' => [
          'class' => ['meck-type-specimen__fox'],
          'data-meck-fox' => '',
          'data-meck-stack' => $font->getStack(),
          'style' => $style,
        ],
      ],
    ];
    $card['meta'] = [
      '#markup' => '<p class="meck-type-meta">' . $this->t('Family @family. Weights @weights. Tokens @token and @stack.', [
        '@family' => $font->getFamily(),
        '@weights' => $weights,
        '@token' => $token,
        '@stack' => $stack_token,
      ]) . '</p>',
    ];
    if ($font->getNote()) {
      $card['note'] = [
        '#markup' => '<p class="meck-type-note">' . Html::escape($font->getNote()) . '</p>',
      ];
    }
    $card['edit'] = [
      '#markup' => '<p class="meck-type-card__edit"><a href="' . Html::escape($edit) . '">' . $this->t('Edit @name', ['@name' => $font->label()]) . '</a></p>',
    ];
    return $card;
  }

  /**
   * One style card with live-editable fields.
   */
  protected function styleCard($style, array $fonts, array $all): array {
    $id = $style->id();
    $row = $style->toBuilderArray();
    $warnings = Accessibility::warnings($row);
    $title_id = Html::getId('meck-style-' . $id);
    $edit = Url::fromRoute('entity.meck_type_style.edit_form', ['meck_type_style' => $id])->toString();
    $font_options = ['' => $this->t('- None -')];
    foreach ($fonts as $fid => $font) {
      $font_options[$fid] = $font->label();
    }

    $card = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-type-card', 'meck-type-card--style'],
        'aria-labelledby' => $title_id,
        'data-meck-style' => $id,
        'data-meck-element' => $style->getElement(),
      ],
    ];
    $card['title'] = [
      '#markup' => '<h3 class="meck-type-card__title" id="' . $title_id . '">' . Html::escape((string) $style->label()) . ($style->isHidden() ? ' <span class="meck-type-badge">' . $this->t('hidden') . '</span>' : '') . '</h3>',
    ];
    $card['specimen'] = [
      '#markup' => $this->specimenMarkup($row, $fonts),
    ];
    $tokens = [
      ElementCatalog::token($id, 'size'),
      ElementCatalog::token($id, 'line-height'),
      ElementCatalog::token($id, 'weight'),
      ElementCatalog::token($id, 'family'),
    ];
    if ($id === 'paragraph') {
      $tokens[] = ElementCatalog::bodyAlias('size');
    }
    $card['tokens'] = [
      '#markup' => '<p class="meck-type-tokens-line"><code>' . Html::escape(implode(' ', $tokens)) . '</code></p>',
    ];

    $card['fields'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-type-fields']],
    ];
    $card['fields']['font'] = [
      '#type' => 'select',
      '#title' => $this->t('Family'),
      '#options' => $font_options,
      '#default_value' => $style->getFontId(),
      '#attributes' => ['data-meck-field' => 'font'],
    ];
    $card['fields']['font_weight'] = [
      '#type' => 'number',
      '#title' => $this->t('Weight'),
      '#default_value' => $style->getFontWeight(),
      '#min' => 100,
      '#max' => 900,
      '#step' => 100,
      '#attributes' => ['data-meck-field' => 'font_weight'],
    ];
    $card['fields']['font_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Style'),
      '#options' => ['normal' => $this->t('Normal'), 'italic' => $this->t('Italic')],
      '#default_value' => $style->getFontStyle(),
      '#attributes' => ['data-meck-field' => 'font_style'],
    ];
    $card['fields']['size_desktop'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Desktop size'),
      '#default_value' => $style->getSizeDesktop(),
      '#size' => 8,
      '#attributes' => ['data-meck-field' => 'size_desktop', 'inputmode' => 'text'],
    ];
    $card['fields']['size_mobile'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Mobile size'),
      '#default_value' => $style->getSizeMobile(),
      '#size' => 8,
      '#attributes' => ['data-meck-field' => 'size_mobile'],
    ];
    $card['fields']['line_height_desktop'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Desktop line height'),
      '#default_value' => $style->getLineHeightDesktop(),
      '#size' => 8,
      '#attributes' => ['data-meck-field' => 'line_height_desktop'],
    ];
    $card['fields']['line_height_mobile'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Mobile line height'),
      '#default_value' => $style->getLineHeightMobile(),
      '#size' => 8,
      '#attributes' => ['data-meck-field' => 'line_height_mobile'],
    ];
    $card['fields']['letter_spacing'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Letter spacing'),
      '#default_value' => (string) $style->get('letter_spacing'),
      '#size' => 8,
      '#attributes' => ['data-meck-field' => 'letter_spacing'],
    ];
    $card['fields']['text_transform'] = [
      '#type' => 'select',
      '#title' => $this->t('Transform'),
      '#options' => [
        'none' => $this->t('None'),
        'uppercase' => $this->t('Uppercase'),
        'lowercase' => $this->t('Lowercase'),
        'capitalize' => $this->t('Capitalize'),
      ],
      '#default_value' => (string) $style->get('text_transform'),
      '#attributes' => ['data-meck-field' => 'text_transform'],
    ];
    // 1.0.9: the MeckNC Colors button + dialog picker (palette colors),
    // still saved as the hex (see PaletteColor). One picker per style, so
    // base colors only here; shades are on the style's edit form.
    $card['fields']['color'] = PaletteColor::available()
      ? PaletteColor::element((string) $style->get('color'), (string) $style->label(), FALSE)
      : [
        '#type' => 'textfield',
        '#title' => $this->t('Color'),
        '#default_value' => (string) $style->get('color'),
        '#size' => 10,
        '#attributes' => ['data-meck-field' => 'color'],
      ];

    $card['warnings'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-type-wcag', $warnings ? 'meck-type-wcag--warn' : 'meck-type-wcag--ok'],
        'data-meck-wcag' => $id,
        'role' => 'status',
      ],
      'label' => [
        '#markup' => '<p class="meck-type-wcag__label"><strong>' . $this->t('WCAG 2.2') . '</strong> ' . ($warnings ? $this->t('Notes (saved anyway):') : $this->t('Looks good against the seeded checks.')) . '</p>',
      ],
    ];
    if ($warnings) {
      $card['warnings']['list'] = [
        '#theme' => 'item_list',
        '#items' => $warnings,
        '#attributes' => ['class' => ['meck-type-wcag__list']],
      ];
    }
    $card['edit'] = [
      '#markup' => '<p class="meck-type-card__edit"><a href="' . Html::escape($edit) . '">' . $this->t('Edit all settings for @name', ['@name' => $style->label()]) . '</a></p>',
    ];
    return $card;
  }

  /**
   * Visual specimen markup (aria-hidden so real headings do not affect the page).
   */
  protected function specimenMarkup(array $row, array $fonts): string {
    $catalog = ElementCatalog::get((string) $row['element']);
    $kind = $catalog['specimen'] ?? 'fox';
    $fox = Html::escape(ElementCatalog::FOX);
    $style_attr = Html::escape($this->inlineStyle($row, $fonts, 'desktop'));
    $inner = '';
    switch ($kind) {
      case 'list-ul':
        $inner = '<ul class="meck-type-specimen__el" style="' . $style_attr . '"><li data-meck-fox>' . $fox . '</li><li>Parks, greenways and recreation centers</li><li>Nested list<ul><li>Playgrounds</li><li>Picnic shelters</li></ul></li></ul>';
        break;

      case 'list-ol':
        $inner = '<ol class="meck-type-specimen__el" style="' . $style_attr . '"><li data-meck-fox>' . $fox . '</li><li>Apply for a permit</li><li>Nested steps<ol><li>Upload documents</li><li>Pay the fee</li></ol></li></ol>';
        break;

      case 'list-dl':
        $inner = '<dl class="meck-type-specimen__el" style="' . $style_attr . '"><dt>Park hours</dt><dd data-meck-fox>' . $fox . '</dd><dt>Admission</dt><dd>Free and open to the public</dd></dl>';
        break;

      case 'blockquote':
        $inner = '<blockquote class="meck-type-specimen__el" style="' . $style_attr . '"><p data-meck-fox>' . $fox . '</p><footer>— <cite>County sample citation</cite></footer></blockquote>';
        break;

      case 'table':
        $inner = '<table class="meck-type-specimen__el"><caption style="' . $style_attr . '">Park hours this week</caption><thead><tr><th scope="col">Day</th><th scope="col">Hours</th></tr></thead><tbody><tr><td>Saturday</td><td>8 a.m. to 8 p.m.</td></tr><tr><td>Sunday</td><td>8 a.m. to 6 p.m.</td></tr></tbody></table>';
        break;

      case 'form':
        $inner = '<div class="meck-type-specimen__el"><label style="' . $style_attr . '">Your email</label><input type="text" value="name@example.com" style="' . $style_attr . '" aria-hidden="true" tabindex="-1" readonly><p class="meck-type-specimen__help" style="' . $style_attr . '">We only use this to send a confirmation.</p></div>';
        break;

      case 'links':
        $inner = '<p class="meck-type-specimen__el"><a href="#meck-type-preview" style="' . $style_attr . '" tabindex="-1" data-meck-fox>' . $fox . '</a></p>';
        break;

      case 'code':
        $inner = '<p class="meck-type-specimen__el"><code style="' . $style_attr . '">const hours = "8am-8pm";</code></p><pre style="' . $style_attr . '">function greet(name) {' . "\n" . '  return name;' . "\n" . '}</pre>';
        break;

      case 'mark':
        $inner = '<p class="meck-type-specimen__el"><mark style="' . $style_attr . '" data-meck-fox>' . $fox . '</mark></p>';
        break;

      case 'component-heading':
        // The accent bar is drawn by the component (Meck Heading's picker
        // color); the sample uses the County homepage's default bar.
        $inner = '<h2 class="meck-type-specimen__el meck-type-specimen__fox meck-type-specimen__bar" style="' . $style_attr . '" data-meck-fox>' . $fox . '</h2>';
        break;

      case 'button':
        $inner = '<p class="meck-type-specimen__el"><button type="button" style="' . $style_attr . '" tabindex="-1" data-meck-fox>' . $fox . '</button></p>';
        break;

      default:
        $tag = preg_replace('/[^a-z0-9]/', '', (string) ($catalog['tag'] ?? 'p')) ?: 'p';
        $inner = '<' . $tag . ' class="meck-type-specimen__el meck-type-specimen__fox" style="' . $style_attr . '" data-meck-fox>' . $fox . '</' . $tag . '>';
        break;
    }
    return '<div class="meck-type-specimen" aria-hidden="true">' . $inner . '</div>';
  }

  /**
   * Inline CSS for a specimen at a viewport.
   */
  protected function inlineStyle(array $row, array $fonts, string $viewport): string {
    $size = $viewport === 'mobile' ? $row['size_mobile'] : $row['size_desktop'];
    $lh = $viewport === 'mobile' ? $row['line_height_mobile'] : $row['line_height_desktop'];
    $family = 'inherit';
    $fid = (string) ($row['font'] ?? '');
    if ($fid && isset($fonts[$fid])) {
      $family = $fonts[$fid]->getStack();
    }
    $parts = [
      'font-family: ' . $family,
      'font-weight: ' . (int) $row['font_weight'],
      'font-style: ' . ($row['font_style'] ?: 'normal'),
      'font-size: ' . $size,
      'line-height: ' . $lh,
      'letter-spacing: ' . ($row['letter_spacing'] ?: '0'),
      'text-transform: ' . ($row['text_transform'] ?: 'none'),
      'text-decoration: ' . ($row['text_decoration'] ?: 'none'),
      'text-align: ' . ($row['text_align'] ?: 'start'),
    ];
    if (!empty($row['color'])) {
      $parts[] = 'color: ' . $row['color'];
    }
    if (!empty($row['background'])) {
      $parts[] = 'background: ' . $row['background'];
    }
    if (!empty($row['max_width']) && $row['max_width'] !== 'none') {
      $parts[] = 'max-width: ' . $row['max_width'];
    }
    if (!empty($row['spacing_before']) && $row['spacing_before'] !== '0') {
      $parts[] = 'margin-top: ' . $row['spacing_before'];
    }
    if (!empty($row['spacing_after']) && $row['spacing_after'] !== '0') {
      $parts[] = 'margin-bottom: ' . $row['spacing_after'];
    }
    if (!empty($row['padding'])) {
      $parts[] = 'padding: ' . $row['padding'];
    }
    if (!empty($row['border'])) {
      $parts[] = 'border: ' . $row['border'];
    }
    if (!empty($row['list_indent'])) {
      $parts[] = 'padding-left: ' . $row['list_indent'];
    }
    if (!empty($row['list_marker'])) {
      $parts[] = 'list-style-type: ' . $row['list_marker'];
    }
    if (!empty($row['focus_outline'])) {
      $parts[] = 'outline: ' . $row['focus_outline'];
    }
    return implode('; ', $parts);
  }

  /**
   * HTML document for the full preview iframe.
   */
  protected function fullPreviewDocument(array $styles, array $fonts): string {
    $css = $this->typography->css()['css'];
    $by = [];
    foreach ($styles as $s) {
      $by[$s->getElement()] = $s->toBuilderArray();
    }
    $st = function (string $el) use ($by, $fonts) {
      return isset($by[$el]) ? $this->inlineStyle($by[$el], $fonts, 'desktop') : '';
    };
    $h = static fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Preview</title><style>'
      . $css
      . ' body{font-family:var(--meck-font-roboto-stack),sans-serif;margin:1.5rem;background:#fff;color:#333;}'
      . ' .meck-type-full-page{max-width:70ch;}'
      . '</style></head><body><div class="meck-type-full-page">';
    $html .= '<h1 style="' . $h($st('h1')) . '">Park Explorer</h1>';
    $html .= '<p class="lead" style="' . $h($st('lead')) . '">Searchable listings of parks and green spaces in Mecklenburg County.</p>';
    $html .= '<h2 style="' . $h($st('h2')) . '">A Saturday in the park</h2>';
    $html .= '<p style="' . $h($st('paragraph')) . '">' . $h(ElementCatalog::FOX) . ' This sample paragraph is here so you can judge measure, spacing and weight together. <a href="#" style="' . $h($st('link')) . '">A default link</a> sits in the sentence, with <strong style="' . $h($st('bold')) . '">bold</strong>, <em style="' . $h($st('italic')) . '">italic</em>, <u style="' . $h($st('underline')) . '">underline</u> and <mark style="' . $h($st('mark')) . '">highlighted</mark> text.</p>';
    $html .= '<p style="' . $h($st('paragraph_semibold')) . '">A semi-bold paragraph for emphasis that is still a short reading run.</p>';
    $html .= '<h3 style="' . $h($st('h3')) . '">Heading three</h3>';
    $html .= '<h4 style="' . $h($st('h4')) . '">Heading four</h4>';
    $html .= '<h5 style="' . $h($st('h5')) . '">Heading five</h5>';
    $html .= '<h6 style="' . $h($st('h6')) . '">Heading six</h6>';
    $html .= '<blockquote style="' . $h($st('blockquote')) . '"><p>' . $h(ElementCatalog::FOX) . '</p><footer>— <cite style="' . $h($st('citation')) . '">A sample citation</cite></footer></blockquote>';
    $html .= '<ul style="' . $h($st('ul')) . '"><li>Find a park near you</li><li>Amenities<ul><li>Playgrounds</li><li>Greenways</li></ul></li><li>Plan a picnic</li></ul>';
    $html .= '<ol style="' . $h($st('ol')) . '"><li>Choose a park</li><li>Check the hours<ol><li>Weekdays</li><li>Weekends</li></ol></li><li>Pack water</li></ol>';
    $html .= '<dl style="' . $h($st('dl')) . '"><dt>Admission</dt><dd>Free and open to the public</dd><dt>Hours</dt><dd>Sunrise to sunset</dd></dl>';
    $html .= '<p><small style="' . $h($st('small')) . '">Small print: hours change on county holidays.</small></p>';
    $html .= '<p>Inline code looks like <code style="' . $h($st('code')) . '">park.open === true</code>.</p>';
    $html .= '<pre style="' . $h($st('pre')) . "\">function isOpen(hour) {\n  return hour >= 8 && hour &lt; 20;\n}\n</pre>";
    $html .= '<figure><figcaption style="' . $h($st('figcaption')) . '">Figure: trail map of Freedom Park</figcaption></figure>';
    $html .= '<table><caption style="' . $h($st('caption')) . '">Trail distances</caption><thead><tr><th style="' . $h($st('table_header')) . '">Trail</th><th style="' . $h($st('table_header')) . '">Miles</th></tr></thead><tbody><tr><td style="' . $h($st('table_cell')) . '">Inner loop</td><td style="' . $h($st('table_cell')) . '">1.2</td></tr></tbody></table>';
    $html .= '<p><button type="button" style="' . $h($st('button')) . '">Find a park</button></p>';
    $html .= '<p><label style="' . $h($st('form_label')) . '">Keyword</label><br><input type="text" value="Freedom" style="' . $h($st('form_input')) . '"><br><span style="' . $h($st('form_help')) . '">Try a park name or an amenity.</span></p>';
    $html .= '</div></body></html>';
    return $html;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    if (!PaletteColor::available()) {
      return;
    }
    // 1.0.9: the picker submits a palette ref; the style keeps its hex.
    foreach ((array) ($form_state->getValue('styles') ?? []) as $gid => $group) {
      foreach ((array) ($group['cards'] ?? []) as $id => $card) {
        if (!is_array($card) || !isset($card['fields']['color'])) {
          continue;
        }
        $element = $form['styles'][$gid]['cards'][$id]['fields']['color'] ?? NULL;
        $saved = (string) ($element['#meck_typography_saved'] ?? '');
        $hex = PaletteColor::hexForValue((string) $card['fields']['color'], $saved);
        if ($hex === NULL) {
          $form_state->setErrorByName(implode('][', ['styles', $gid, 'cards', $id, 'fields', 'color']), $this->t('@style: choose one of the colors shown.', ['@style' => $id]));
          continue;
        }
        $form_state->setValue(['styles', $gid, 'cards', $id, 'fields', 'color'], $hex);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValue('styles') ?? [];
    $saved = 0;
    foreach ($values as $group) {
      $cards = $group['cards'] ?? [];
      foreach ($cards as $id => $card) {
        if (!is_array($card)) {
          continue;
        }
        $fields = $card['fields'] ?? $card;
        $style = MeckTypeStyle::load($id);
        if (!$style) {
          continue;
        }
        foreach ([
          'font',
          'font_weight',
          'font_style',
          'size_desktop',
          'size_mobile',
          'line_height_desktop',
          'line_height_mobile',
          'letter_spacing',
          'text_transform',
          'color',
        ] as $key) {
          if (isset($fields[$key])) {
            $style->set($key, $key === 'font_weight' ? (int) $fields[$key] : trim((string) $fields[$key]));
          }
        }
        $style->save();
        $saved++;
      }
    }
    $this->typography->invalidate();
    $this->messenger()->addStatus($this->t('Saved @count styles. The theme was not rewired; only the typography tokens changed.', ['@count' => $saved]));
  }

}
