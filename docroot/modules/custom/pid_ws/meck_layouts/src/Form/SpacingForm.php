<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Form;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_layouts\Spacing;
use Drupal\meck_layouts\SpacingFeed;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Edits spacing on www and displays the current spacing on other sites.
 */
final class SpacingForm extends FormBase {

  public function __construct(
    private readonly Spacing $spacing,
    private readonly SpacingFeed $feed,
    private readonly DateFormatterInterface $dates,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_layouts.spacing'),
      $container->get('meck_layouts.spacing_feed'),
      $container->get('date.formatter'),
    );
  }

  public function getFormId(): string {
    return 'meck_layouts_spacing';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $editable = $this->feed->isSource();
    if (!$editable) {
      $this->feed->refreshIfStale();
      $last = $this->feed->lastRead();
      $form['status']['#markup'] = $last === NULL
        ? $this->t('This site has not read spacing from www yet.')
        : $this->t('Last read from www on @date.', ['@date' => $this->dates->format($last, 'short')]);
      if (!$this->feed->isEnabled()) {
        $form['pull_status']['#markup'] = $this->t('Automatic updates from www are off.');
      }
    }
    $form['#cache']['max-age'] = 0;
    $form['spacing']['#tree'] = TRUE;
    $values = $this->spacing->values();
    $scales = [
      'section_outer' => $this->t('Section outer spacing'),
      'section_inner' => $this->t('Section inner spacing'),
      'block_outer' => $this->t('Block outer spacing'),
      'block_inner' => $this->t('Block inner spacing'),
      'column_gap' => $this->t('Column gap'),
    ];
    $labels = [
      'xs' => $this->t('Extra small'),
      'sm' => $this->t('Small'),
      'md' => $this->t('Medium'),
      'lg' => $this->t('Large'),
      'xl' => $this->t('Extra large'),
    ];
    foreach (Spacing::SIZES as $scale => $sizes) {
      $form['spacing'][$scale] = ['#type' => 'fieldset', '#title' => $scales[$scale]];
      foreach ($sizes as $size) {
        $form['spacing'][$scale][$size] = ['#type' => 'fieldset', '#title' => $labels[$size]];
        foreach (['desktop' => $this->t('Desktop pixels'), 'mobile' => $this->t('Phone pixels')] as $device => $label) {
          $value = $values[$scale][$size][$device] ?? 0;
          $form['spacing'][$scale][$size][$device] = $editable ? [
            '#type' => 'number',
            '#title' => $label,
            '#default_value' => $value,
            '#required' => TRUE,
            '#min' => 0,
            '#step' => 1,
          ] : ['#type' => 'item', '#title' => $label, '#plain_text' => (string) $value];
        }
      }
    }
    if ($editable) {
      $form['actions'] = ['#type' => 'actions'];
      $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save configuration')];
    }
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (!$this->feed->isSource()) {
      $form_state->setErrorByName('spacing', $this->t('Spacing is managed on www.'));
      return;
    }
    $spacing = $form_state->getValue('spacing', []);
    foreach (Spacing::SIZES as $scale => $sizes) {
      foreach ($sizes as $size) {
        foreach (Spacing::DEVICES as $device) {
          $value = $spacing[$scale][$size][$device] ?? '';
          $spacing[$scale][$size][$device] = filter_var($value, FILTER_VALIDATE_INT);
        }
      }
    }
    $spacing = Spacing::normalize($spacing);
    if ($spacing === NULL) {
      $form_state->setErrorByName('spacing', $this->t('Enter zero or a positive whole number of pixels for each size.'));
      return;
    }
    $form_state->setValue('spacing', $spacing);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->spacing->save($form_state->getValue('spacing'));
    $this->messenger()->addStatus($this->t('The spacing settings have been saved.'));
  }

}
