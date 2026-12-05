<?php

declare(strict_types=1);

namespace Drupal\meck_commissioner_cards\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_commissioner_cards\CommissionerData;
use Drupal\meck_commissioner_cards\CommissionerRenderer;
use Drupal\meck_commissioner_cards\Party;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\staff_directory\StaffDirectoryData;

/**
 * Commissioner cards: photo, name, seat, party band, short text and a link.
 *
 * Everything is typed into the block (nothing is pulled from other pages).
 * One card can be marked as the chair: it shows first, on its own row, with
 * a larger photo.
 */
#[Block(
  id: 'meck_commissioner_cards',
  admin_label: new TranslatableMarkup('Commissioner cards'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class CommissionerCardsBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'label_display' => '0',
      'data' => CommissionerData::defaults(),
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
    return CommissionerData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();

    $form['layout'] = [
      '#type' => 'details',
      '#title' => $this->t('Layout'),
      '#open' => TRUE,
    ];
    $form['layout']['style'] = [
      '#type' => 'radios',
      '#title' => $this->t('Card style'),
      '#options' => [
        'full' => $this->t('Full: party bar, party and district, View Biography button'),
        'compact' => $this->t('Compact: small photo, name and two lines of text; the whole card links to the bio'),
      ],
      '#default_value' => $d['style'] ?? 'full',
      '#description' => $this->t('Compact suits a list of members on an event or committee page. It does not show the party, district or button.'),
    ];
    $form['layout']['columns'] = [
      '#type' => 'radios',
      '#title' => $this->t('Cards per row'),
      '#options' => [
        '2' => $this->t('2 per row'),
        '3' => $this->t('3 per row'),
        '4' => $this->t('4 per row'),
      ],
      '#default_value' => $d['columns'],
      '#description' => $this->t('The most per row on a wide screen. In a narrow region or on a phone, fewer fit and the cards wrap. The chair card always gets its own row.'),
    ];
    $form['layout']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Name heading level'),
      '#options' => Heading::levelOptions(2),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('Use H3 when the cards sit under an H2 section heading, like "Meet your County Commissioners".'),
    ];
    $form['layout']['chair_featured'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Give the Chair a row of its own with a larger photo'),
      '#default_value' => $d['chair_featured'],
      '#description' => $this->t('Off: the Chair is a normal card in its position (put it first). On: the Chair spans the row above the others.'),
    ];
    $form['layout']['button_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button text'),
      '#default_value' => $d['button_text'],
      '#maxlength' => CommissionerData::MAX_LENGTH['button_text'],
      '#description' => $this->t('Shown on every card, for example "View Biography". Screen readers also hear the name: "View Biography, Mark Jerrell".'),
    ];

    $form['cards_help'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Up to @max cards. Each card needs a name and a bio page; the whole card links to the bio. The party color is used on the top bar, underline, icon and button of each card, and the party name is written out; pick "No party shown" for nonpartisan seats. Clear every field of a card to remove it.', ['@max' => CommissionerData::MAX_CARDS]),
    ];
    $form['cards'] = ['#type' => 'container', '#tree' => TRUE];
    $rows = $d['cards'];
    // Room for two more than are saved, up to the limit.
    $show = min(CommissionerData::MAX_CARDS, max(count($rows) + 2, 9));
    while (count($rows) < $show) {
      $rows[] = CommissionerData::emptyCard();
    }
    $bundles = StaffDirectoryData::imageMediaTypes();
    foreach ($rows as $i => $card) {
      $n = $i + 1;
      $filled = !CommissionerData::isEmpty($card);
      $title = $filled
        ? $this->t('Card @n: @name', [
          '@n' => $n,
          '@name' => $card['name'] . ($card['chair'] ? ' (' . $this->t('Chair') . ')' : ''),
        ])
        : $this->t('Card @n (empty)', ['@n' => $n]);
      $form['cards'][$i] = [
        '#type' => 'details',
        '#title' => $title,
        '#open' => !$filled && $i === count($d['cards']) && $i < 1,
      ];
      $c = &$form['cards'][$i];
      $c['name'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Name'),
        '#default_value' => $card['name'],
        '#maxlength' => CommissionerData::MAX_LENGTH['name'],
      ];
      $c['role'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Role (optional)'),
        '#default_value' => $card['role'],
        '#maxlength' => CommissionerData::MAX_LENGTH['role'],
        '#description' => $this->t('Bold, under the name, for example "Chair", "Vice Chair" or "At-Large Commissioner".'),
      ];
      $c['seat'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title (optional)'),
        '#default_value' => $card['seat'],
        '#maxlength' => CommissionerData::MAX_LENGTH['seat'],
        '#description' => $this->t('Under the role, for example "County Commissioner".'),
      ];
      $c['district'] = [
        '#type' => 'textfield',
        '#title' => $this->t('District (optional)'),
        '#default_value' => $card['district'],
        '#maxlength' => CommissionerData::MAX_LENGTH['district'],
        '#description' => $this->t('Shown beside the party with a map pin, for example "District 4" or "At Large".'),
      ];
      $c['party'] = [
        '#type' => 'select',
        '#title' => $this->t('Party'),
        '#options' => Party::options(),
        '#default_value' => $card['party'],
      ];
      $c['chair'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('This is the Chair'),
        '#description' => $this->t('Gets a row of its own when that layout option is on.'),
        '#default_value' => $card['chair'],
      ];
      $c['photo'] = $this->photoField($bundles, $card['photo']);
      $c['text'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Short text (optional)'),
        '#default_value' => $card['text'],
        '#rows' => 2,
        '#maxlength' => CommissionerData::MAX_LENGTH['text'],
        '#description' => $this->t('For example "First elected in 2018."'),
      ];
      $c['link'] = LinkField::element([
        '#title' => $this->t('Bio page'),
        '#description' => $this->t("The commissioner's bio page. The button goes there, and so does a click anywhere on the card."),
      ], $card['link']);
      $c['weight'] = [
        '#type' => 'select',
        '#title' => $this->t('Position'),
        '#options' => array_combine(range(1, $show), range(1, $show)),
        '#default_value' => $n,
        '#description' => $this->t('Cards show in this order (left to right, then down).'),
      ];
      unset($c);
    }
    return $form;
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
        '#description' => $this->t('A head-and-shoulders photo. The photo is decorative because the name is next to it, so it needs no alt text here. @how', ['@how' => MediaPicker::chooseHelp($bundles, TRUE)]),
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
   * The submitted cards, in position order, each keyed by its form index.
   *
   * @return array<int, array>
   *   Form index => normalized card (empty cards dropped).
   */
  protected function submittedCards(FormStateInterface $form_state): array {
    $rows = [];
    foreach ((array) $form_state->getValue('cards') as $i => $row) {
      if (!is_array($row)) {
        continue;
      }
      $card = CommissionerData::normalizeCard([
        'name' => $row['name'] ?? '',
        'role' => $row['role'] ?? '',
        'seat' => $row['seat'] ?? '',
        'district' => $row['district'] ?? '',
        'party' => $row['party'] ?? 'none',
        'photo' => static::photoUuid($row['photo'] ?? ''),
        'text' => $row['text'] ?? '',
        'link' => $row['link'] ?? '',
        'chair' => !empty($row['chair']),
      ]);
      if (CommissionerData::isEmpty($card)) {
        continue;
      }
      $rows[(int) $i] = ['card' => $card, 'weight' => (int) ($row['weight'] ?? ((int) $i + 1))];
    }
    uksort($rows, static fn(int $a, int $b): int => [$rows[$a]['weight'], $a] <=> [$rows[$b]['weight'], $b]);
    return array_map(static fn(array $r): array => $r['card'], $rows);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $cards = $this->submittedCards($form_state);
    if ($cards === []) {
      $form_state->setError($form['cards'][0]['name'], $this->t('Add at least one card with a name and a bio page.'));
      return;
    }
    $chairs = 0;
    foreach ($cards as $i => $card) {
      foreach (CommissionerData::cardErrors($card, $i + 1) as $field => $message) {
        $form_state->setError($form['cards'][$i][$field], $message);
      }
      if ($card['chair'] && ++$chairs > 1) {
        $form_state->setError($form['cards'][$i]['chair'], $this->t('Only one card can be the Chair.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = CommissionerData::normalize([
      'columns' => $form_state->getValue(['layout', 'columns']),
      'style' => $form_state->getValue(['layout', 'style']),
      'heading_level' => $form_state->getValue(['layout', 'heading_level']),
      'button_text' => $form_state->getValue(['layout', 'button_text']),
      'chair_featured' => (bool) $form_state->getValue(['layout', 'chair_featured']),
      'cards' => array_values($this->submittedCards($form_state)),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = $this->data();
    return CommissionerRenderer::build($data, 'block:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data)));
  }

}
