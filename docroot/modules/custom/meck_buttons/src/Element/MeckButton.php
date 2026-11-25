<?php

declare(strict_types=1);

namespace Drupal\meck_buttons\Element;

use Drupal\Core\Render\Attribute\RenderElement;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Render\Element\RenderElementBase;
use Drupal\Core\Url;
use Drupal\meck_buttons\ButtonStyles;

/**
 * A Meck button: '#type' => 'meck_button' (lock Q18).
 *
 * Prints a real <a> when there is a #url, a real <button> otherwise.
 *
 * Properties:
 * - #label: The visible text (required).
 * - #url: (optional) A \Drupal\Core\Url or a URL string. Gives an <a>.
 * - #button_type: (optional) 'button' (default), 'submit' or 'reset', for
 *   the <button> only.
 * - #disabled: (optional) TRUE when the action is unavailable.
 * - #style: 'solid' (default) or 'white'.
 * - #tone: 'blue' (default), 'green', 'teal', 'purple', 'orange', 'gold',
 *   'red', 'navy' or 'grey'.
 * - #attributes: (optional) More HTML attributes.
 *
 * Usage:
 * @code
 * $build['apply'] = [
 *   '#type' => 'meck_button',
 *   '#label' => $this->t('Apply now'),
 *   '#url' => Url::fromRoute('entity.node.canonical', ['node' => 12]),
 *   '#style' => 'white',
 *   '#tone' => 'teal',
 * ];
 * @endcode
 */
#[RenderElement('meck_button')]
class MeckButton extends RenderElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo(): array {
    return [
      '#theme' => 'meck_button',
      '#label' => '',
      '#url' => NULL,
      '#button_type' => 'button',
      '#disabled' => FALSE,
      '#style' => 'solid',
      '#tone' => 'blue',
      '#attributes' => [],
    ];
  }

  /**
   * The Single Directory Component the button template renders.
   */
  public const COMPONENT = 'meck_buttons:meck_button';

  /**
   * Pre-render of '#type' => 'component' for the Meck button SDC.
   *
   * Drupal Canvas places the SDC without the meck_button theme hook, so the
   * same limits as template_preprocess_meck_button() apply here: no
   * dangerous URL protocol, unknown values fall back to the defaults, and
   * the styles' cache tag goes with the button.
   *
   * @see meck_buttons_element_info_alter()
   */
  public static function preRenderComponent(array $element): array {
    if (($element['#component'] ?? NULL) !== self::COMPONENT) {
      return $element;
    }
    $props = $element['#props'] ?? [];
    $url = $props['url'] ?? NULL;
    if ($url instanceof Url) {
      $url = $url->toString();
    }
    $props['url'] = is_string($url) && $url !== '' ? UrlHelper::stripDangerousProtocols($url) : '';
    $props['style'] = in_array($props['style'] ?? NULL, ['solid', 'white'], TRUE) ? $props['style'] : 'solid';
    $props['tone'] = isset(ButtonStyles::TONES[$props['tone'] ?? '']) ? $props['tone'] : 'blue';
    $props['button_type'] = in_array($props['button_type'] ?? NULL, ['submit', 'reset'], TRUE) ? $props['button_type'] : 'button';
    $props['disabled'] = !empty($props['disabled']);
    $element['#props'] = $props;
    $element['#attached']['library'][] = 'meck_buttons/buttons';
    $element['#cache']['tags'][] = ButtonStyles::CACHE_TAG;
    return $element;
  }

}
