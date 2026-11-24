<?php

declare(strict_types=1);

namespace Drupal\lb_plus_section_library\Plugin\Tool;

use Drupal\Core\Url;
use Drupal\lb_plus\LbPlusToolTrait;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Component\Serialization\Json;
use Drupal\navigation_plus\Attribute\Tool;
use Drupal\navigation_plus\ToolPluginBase;
use Drupal\lb_plus\LbPlusEntityHelperTrait;
use Drupal\navigation_plus\NavigationPlusUi;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\navigation_plus\ButtonBuilderTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\layout_builder\SectionStorage\SectionStorageManagerInterface;

/**
 * Plugin implementation of the Template tool.
 */
#[Tool(
  id: 'section_library',
  label: new TranslatableMarkup('Section Library'),
  hot_key: 's',
  weight: 160,
)]
final class SectionLibrary extends ToolPluginBase {

  use LbPlusToolTrait;
  use ButtonBuilderTrait;
  use StringTranslationTrait;
  use LbPlusEntityHelperTrait;

  public function __construct(
    ContainerInterface $container,
    $plugin_id,
    array $configuration,
    $plugin_definition,
    protected NavigationPlusUi $navigationPlusUi,
    ModuleExtensionList $extensionList,
    SectionStorageManagerInterface $sectionStorageManager,
  ) {
    $this->sectionStorageManager = $sectionStorageManager;
    parent::__construct($container, $configuration, $plugin_id, $plugin_definition, $extensionList);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static (
      $container,
      $plugin_id,
      $configuration,
      $plugin_definition,
      $container->get('navigation_plus.ui'),
      $container->get('extension.list.module'),
      $container->get('plugin.manager.layout_builder.section_storage'),
    );
  }

  public function buildGlobalTopBarButtons(array &$global_top_bar): array {
    $entity = $this->navigationPlusUi->deriveEntityFromRoute();
    $section_storage = $this->getSectionStorageForEntity($entity);

    $url = Url::fromRoute('section_library.add_template_to_library', [
      'section_storage_type' => $section_storage->getStorageType(),
      'section_storage' => $section_storage->getStorageId(),
      'delta' => 0,
    ], [
      'attributes' => [
        'class' => ['use-ajax'],
        'data-dialog-type' => 'dialog',
        'data-dialog-options' => Json::encode(['width' => 550]),
      ],
    ]);

    $save_template = [
      'save_template' => $this->buildTopBarButton(
        'section-library-save-page',
        $this->t('Save to Section Library'),
        $this->t('Save page to the template library'),
        'navigation_plus',
        'save',
        $url
      ),
    ];

    $position = array_search('save', array_keys($global_top_bar));
    $global_top_bar = array_merge(
      array_slice($global_top_bar, 0, $position + 1, true),
      $save_template,
      array_slice($global_top_bar, $position, null, true)
    );
    return $global_top_bar;
  }

  /**
   * {@inheritdoc}
   */
  public function addAttachments(array &$attachments): void {
    $attachments['library'][] = 'lb_plus_section_library/tool';
  }

  /**
   * {@inheritdoc}
   */
  public function applies(EntityInterface $entity): bool {
    return $this->lbPlusToolApplies($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function getIconsPath(): array {
    $path = $this->extensionList->getPath('lb_plus_section_library');
    return [
      'pack_id' => 'lb_plus_section_library',
      'icon_id' => 'books',
      'mouse_icon' => "url('/$path/assets/books-mouse.svg') 3 3",
      'tool_indicator_icons' => [
        'section' => "/$path/assets/books-white.svg",
      ],
    ];
  }

}
