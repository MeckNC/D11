<?php
namespace Drupal\meck_aq_data_widgets\Plugin\Block;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;
#[Block(id: 'maq_current', admin_label: new TranslatableMarkup('Current AQI indicator'), category: new TranslatableMarkup('AQ Widgets'))]
final class CurrentAqiBlock extends AqBlockBase {}
