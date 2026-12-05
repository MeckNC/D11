<?php

declare(strict_types=1);

namespace Drupal\meck_embed_code\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Embed code, output exactly as saved (scripts included).
 *
 * The code is edited in a plain text box, not CKEditor, so nothing is
 * stripped. Only users with "administer meck embed code" can add the block
 * (see meck_embed_code_plugin_filter_block__layout_builder_alter()) or
 * change its code; for anyone else the form shows the code read-only.
 */
#[Block(
  id: 'meck_embed_code',
  admin_label: new TranslatableMarkup('Embed code'),
  category: new TranslatableMarkup('Meck Components'),
)]
class EmbedCodeBlock extends BlockBase {

  public const PERMISSION = 'administer meck embed code';

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return ['code' => '', 'note' => '', 'label_display' => '0'] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $can = \Drupal::currentUser()->hasPermission(self::PERMISSION);
    $form['code'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Embed code'),
      '#default_value' => (string) $this->configuration['code'],
      '#rows' => 14,
      '#required' => $can,
      '#disabled' => !$can,
      '#attributes' => ['spellcheck' => 'false', 'style' => 'font-family: monospace;'],
      '#description' => $can
        ? $this->t('Paste the code exactly as you were given it: HTML, &lt;style&gt; and &lt;script&gt; are kept as they are and run for every visitor. Only add code from a trusted source.')
        : $this->t('Only Administrators, Developers and Webmasters can change embed code.'),
    ];
    if ((string) $this->configuration['note'] !== '') {
      $form['note_info'] = ['#type' => 'item', '#title' => $this->t('Source'), '#plain_text' => (string) $this->configuration['note']];
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    if (\Drupal::currentUser()->hasPermission(self::PERMISSION)) {
      $this->configuration['code'] = (string) $form_state->getValue('code');
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $code = trim((string) $this->configuration['code']);
    if ($code === '') {
      return [];
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-embed-code']],
      'code' => ['#markup' => Markup::create($code)],
    ];
  }

}
