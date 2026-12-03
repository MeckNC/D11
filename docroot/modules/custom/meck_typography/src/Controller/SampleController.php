<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Render\BareHtmlPageRendererInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_typography\Typography;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Live heading and text sample in the site's front-end theme (1.1.0).
 *
 * Shown in an iframe on the Typography page. The route is not an admin
 * route, so the page uses the default theme (meck_uswds) with its global
 * stylesheets, and the headings look exactly as on the site: text headings
 * as in a WYSIWYG field and section headings as in components.
 */
final class SampleController implements ContainerInjectionInterface {

  use StringTranslationTrait;

  public function __construct(
    protected BareHtmlPageRendererInterface $bare,
    protected ModuleHandlerInterface $modules,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self($container->get('bare_html_page_renderer'), $container->get('module_handler'));
  }

  /**
   * The sample page.
   */
  public function page(): Response {
    $p = 'Mecklenburg County parks, greenways and nature preserves are open every day from sunrise to sunset. Reserve a shelter or court online, or call 311 for help.';
    $html = '<div class="meck-type-live grid-container" style="padding-block:2rem">'
      . '<p class="meck-type-live__label"><strong>' . $this->t('Text headings (as in a WYSIWYG field or Meck Text block)') . '</strong></p>'
      . '<div class="meck-text text-formatted">'
      . '<h2>Heading 2: Parks and Recreation</h2><p>' . $p . '</p>'
      . '<h3>Heading 3: Greenways</h3><p>' . $p . '</p>'
      . '<h4>Heading 4: Nature centers</h4><p>' . $p . '</p>'
      . '<h5>Heading 5: Shelter reservations</h5><p>' . $p . '</p>'
      . '<h6>Heading 6: Hours</h6><p>' . $p . '</p>'
      . '<ul><li>Pools and spraygrounds</li><li>Recreation and senior centers</li></ul>'
      . '<h2 class="meck-bar-county-2020-teal">Heading 2 with class="meck-bar-county-2020-teal"</h2><p>' . $this->t('The bar color classes are listed under “H2 accent bar colors for text editors”.') . '</p>'
      . '</div>'
      . '<hr style="margin-block:2.5rem">'
      . '<p class="meck-type-live__label"><strong>' . $this->t('Component section headings (Meck Heading, Icon cards, Tabs and others)') . '</strong></p>'
      . '<h2 class="meck-heading meck-heading--h2 meck-heading--bar" style="--meck-heading-bar: var(--meck-park-and-rec-light-orange-darker, #bf472d)">Popular Online Services</h2>'
      . '<h2 class="meck-heading meck-heading--h2 meck-heading--bar" style="--meck-heading-bar: var(--meck-county-2020-teal, #00768a)">News and Events <span style="font:400 1rem/1.5 var(--meck-theme-roboto);color:#5d594d">(' . $this->t('bar color picked in the component') . ')</span></h2>'
      . '<h3 class="meck-heading meck-heading--h3">Heading 3 in a component</h3>'
      . '</div>';
    $libraries = [];
    foreach (['meck_text' => 'meck_text/text', 'meck_heading' => 'meck_heading/heading', 'meck_component_base' => 'meck_component_base/heading'] as $module => $library) {
      if ($this->modules->moduleExists($module)) {
        $libraries[] = $library;
      }
    }
    $content = [
      '#markup' => $html,
      '#attached' => ['library' => $libraries],
      '#cache' => ['tags' => Typography::TAGS],
    ];
    $response = $this->bare->renderBarePage($content, (string) $this->t('Typography sample'), 'page');
    $response->headers->set('X-Robots-Tag', 'noindex');
    return $response;
  }

}
