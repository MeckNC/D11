<?php
namespace Drupal\meck_aq_data_widgets\Plugin\Block;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;
#[Block(id: 'maq_weather', admin_label: new TranslatableMarkup('Meteorological data'), category: new TranslatableMarkup('AQ Widgets'))]
final class WeatherBlock extends AqBlockBase {}
