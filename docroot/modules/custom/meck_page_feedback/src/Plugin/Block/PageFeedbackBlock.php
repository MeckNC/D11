<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback\Plugin\Block;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_page_feedback\Form\WidgetSettingsElements;
use Drupal\meck_page_feedback\WidgetBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * "Was this page helpful?" block for Layout Builder and the block layout.
 *
 * When this block is on a page, the automatic widget is not added there.
 */
#[Block(
  id: 'meck_page_feedback',
  admin_label: new TranslatableMarkup('Page feedback'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class PageFeedbackBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The widget builder.
   */
  protected WidgetBuilder $widget;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $block = new self($configuration, $plugin_id, $plugin_definition);
    $block->widget = $container->get('meck_page_feedback.widget');
    return $block;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The widget prints its own question heading.
      'label_display' => '0',
      'data' => [
        'heading' => '',
        'heading_level' => '',
        'heading_display' => '',
        'heading_highlight' => '',
        'heading_center' => FALSE,
        'button_color' => '',
        // Empty: use the site-wide text size.
        'text_size' => '',
      ],
      // 1.4.0: a display-only sample (the style guide): everyone sees it,
      // its buttons are disabled and nothing is sent.
      'display_only' => FALSE,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm() and keeps its own copy, so
   * the field is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // meck_page_feedback/howto/meck_page_feedback.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'meck_page_feedback', $this->t('Page feedback'));
    $data = (array) $this->configuration['data'];
    $form['data'] = [
      '#type' => 'container',
      '#tree' => TRUE,
    ];
    $form['display_only'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display only (a sample)'),
      '#description' => $this->t('For the style guide and other examples: everyone sees the widget, signed in or not, its buttons are turned off and nothing is sent. The page still gets the automatic widget if it is on for this content type.'),
      '#default_value' => !empty($this->configuration['display_only']),
      '#weight' => -10,
    ];
    $form['data']['help'] = [
      '#markup' => '<p>' . $this->t('Leave a setting empty to use the site-wide setting from <em>Configuration › Content authoring › Page feedback</em>.') . '</p>',
    ];
    $elements = WidgetSettingsElements::elements($data, TRUE);
    // The question and heading settings, grouped like the other Meck
    // components. blockSubmit() reads them back out of the group, so the
    // saved keys are the same as before.
    $form['data']['title_intro'] = [
      '#type' => 'details',
      '#title' => $this->t('Title and intro'),
      '#open' => TRUE,
    ];
    foreach (['heading', 'heading_level', 'heading_display', 'heading_highlight', 'heading_center'] as $key) {
      $form['data']['title_intro'][$key] = $elements[$key];
      unset($elements[$key]);
    }
    $form['data'] += $elements;
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $values = (array) $form_state->getValue('data');
    // 1.1.5: the heading settings sit in the "Title and intro" group.
    $values = (array) ($values['title_intro'] ?? []) + $values;
    unset($values['title_intro']);
    $this->configuration['data'] = WidgetSettingsElements::normalize($values, TRUE);
    $this->configuration['display_only'] = (bool) $form_state->getValue('display_only');
    $this->configuration['label_display'] = '0';
  }

  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account): AccessResultInterface {
    // 1.4.0: a display-only sample shows to everyone.
    if (!empty($this->configuration['display_only'])) {
      return AccessResult::allowed();
    }
    return AccessResult::allowedIf($account->isAnonymous())
      ->addCacheContexts(['user.roles:anonymous']);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    // Empty values fall back to the site-wide settings.
    $section = array_filter((array) ($this->configuration['data'] ?? []), static fn ($v) => $v !== '' && $v !== NULL);
    if (array_key_exists('heading_center', $section) && !$section['heading_center']) {
      unset($section['heading_center']);
    }
    if (!empty($this->configuration['display_only'])) {
      $section['display_only'] = TRUE;
    }
    return $this->widget->build($section);
  }

}
