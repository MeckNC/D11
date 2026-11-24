<?php
namespace Drupal\meck_aq_data_widgets\Plugin\Block;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;
#[Block(id: 'maq_stations', admin_label: new TranslatableMarkup('Monitoring-site AQI'), category: new TranslatableMarkup('AQ Widgets'))]
final class StationTableBlock extends AqBlockBase {}
