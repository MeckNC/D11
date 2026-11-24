<?php

namespace Drupal\lb_plus\EventSubscriber;

use Drupal\layout_builder\Section;
use Drupal\lb_plus\LbPlusSettingsTrait;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\lb_plus\Event\PlaceBlockEvent;
use Drupal\layout_builder\LayoutEntityHelperTrait;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class LayoutBlock implements EventSubscriberInterface {

  use LbPlusSettingsTrait;
  use LayoutEntityHelperTrait;

  public function __construct(
    protected UuidInterface $uuid,
  ) {}

  /**
   * On post place block form build.
   *
   * Sets the configured default layout for blocks whose layout is managed by
   * layout builder.
   *
   * @param \Drupal\lb_plus\Event\PlaceBlockEvent $event
   *
   * @return void
   * @throws \Drupal\Component\Plugin\Exception\ContextException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function onPostPlaceBlockFormBuild(PlaceBlockEvent $event) {
    $block_plugin = $event->getBlockPlugin();
    if ($event->getBlockPluginId() === 'inline_block' && NestedAwareSectionStorage::pluginIsLayoutBlock($block_plugin)) {
      $configuration = $block_plugin->getConfiguration();
      $block_content = NestedAwareSectionStorage::extractBlockContent($block_plugin);
      // getSectionStorageForEntity creates a storage for the block_content
      // entity so we can get settings and manipulate its sections.
      $section_storage = $this->getSectionStorageForEntity($block_content);
      $section_storage->removeAllSections();
      // Set the default layout for the new layout block.
      $layout_settings = $this->getLbPlusSetting($section_storage, 'default_section');
      $section = new Section($layout_settings['layout_plugin'], $layout_settings);
      $section->setThirdPartySetting('lb_plus', 'uuid', $this->uuid->generate());
      $section_storage->insertSection(0, $section);
      $configuration['block_serialized'] = serialize($block_content);
      $block_plugin->setConfiguration($configuration);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      // After PlaceBlockFormBuild is called.
      PlaceBlockEvent::class => ['onPostPlaceBlockFormBuild'],
    ];
  }

}
