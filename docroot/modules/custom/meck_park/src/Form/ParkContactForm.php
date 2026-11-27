<?php

declare(strict_types=1);

namespace Drupal\meck_park\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_park\ParkContact;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Content > Park contact: the Contact Us section on every park page.
 */
class ParkContactForm extends FormBase {

  public function __construct(protected ParkContact $contact) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_park.contact'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_park_contact_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $current = $this->contact->get();
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('This Contact Us section shows on every park page. Change it here once; all park pages update. Leave an entry empty to remove it.') . '</p>',
    ];
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $current['heading'],
      '#maxlength' => 80,
      '#required' => TRUE,
    ];
    $form['entries'] = ['#tree' => TRUE];
    for ($i = 0; $i < ParkContact::MAX_ENTRIES; $i++) {
      $entry = ($current['entries'][$i] ?? []) + [
        'title' => '',
        'text' => '',
        'phone' => '',
        'link_label' => '',
        'link_url' => '',
      ];
      $form['entries'][$i] = [
        '#type' => 'details',
        '#title' => $entry['title'] !== '' ? $entry['title'] : $this->t('Entry @n (empty)', ['@n' => $i + 1]),
        '#open' => $entry['title'] !== '' || $i === count($current['entries']),
      ];
      $form['entries'][$i]['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title'),
        '#default_value' => $entry['title'],
        '#maxlength' => 120,
        '#placeholder' => $this->t('General Inquiries or Concerns'),
      ];
      $form['entries'][$i]['text'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Text'),
        '#default_value' => $entry['text'],
        '#maxlength' => 300,
        '#placeholder' => $this->t('Call us weekdays, 8 a.m. to 5 p.m.'),
      ];
      $form['entries'][$i]['phone'] = [
        '#type' => 'tel',
        '#title' => $this->t('Phone number'),
        '#default_value' => $entry['phone'],
        '#maxlength' => 30,
        '#size' => 20,
        '#description' => $this->t('Shown as a call button.'),
      ];
      $form['entries'][$i]['link_label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Button label'),
        '#default_value' => $entry['link_label'],
        '#maxlength' => 60,
        '#placeholder' => $this->t('Submit a service request'),
      ];
      $form['entries'][$i]['link_url'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Button link'),
        '#default_value' => $entry['link_url'],
        '#maxlength' => 500,
        '#placeholder' => 'https://',
        '#description' => $this->t('Starts with https:// or / (a page on this site).'),
      ];
    }
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save'), '#button_type' => 'primary'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    foreach ((array) $form_state->getValue('entries') as $i => $entry) {
      $url = trim((string) ($entry['link_url'] ?? ''));
      if ($url !== '' && !preg_match('#^(https://|/)[^\s<>"]*$#i', $url)) {
        $form_state->setErrorByName("entries][$i][link_url", $this->t('A button link starts with https:// or /.'));
      }
      if ($url !== '' && trim((string) ($entry['link_label'] ?? '')) === '') {
        $form_state->setErrorByName("entries][$i][link_label", $this->t('Give the button a label.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->contact->save([
      'heading' => $form_state->getValue('heading'),
      'entries' => (array) $form_state->getValue('entries'),
    ]);
    $this->messenger()->addStatus($this->t('Saved. Every park page shows the new contact section.'));
  }

}
