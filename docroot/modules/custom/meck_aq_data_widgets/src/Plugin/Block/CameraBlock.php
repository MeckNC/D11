<?php
namespace Drupal\meck_aq_data_widgets\Plugin\Block;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;
#[Block(id: 'maq_camera', admin_label: new TranslatableMarkup('Visibility camera'), category: new TranslatableMarkup('AQ Widgets'))]
final class CameraBlock extends AqBlockBase {}
