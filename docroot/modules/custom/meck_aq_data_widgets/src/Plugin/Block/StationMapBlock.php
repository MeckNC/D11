<?php
namespace Drupal\meck_aq_data_widgets\Plugin\Block;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;
#[Block(id: 'maq_map', admin_label: new TranslatableMarkup('Air quality station map'), category: new TranslatableMarkup('AQ Widgets'))]
final class StationMapBlock extends AqBlockBase {}
