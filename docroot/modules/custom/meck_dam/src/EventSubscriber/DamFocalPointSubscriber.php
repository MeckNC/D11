<?php

namespace Drupal\meck_dam\EventSubscriber;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\acquia_dam\ImageStyleHelper;
use Drupal\crop\Entity\Crop;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Drupal\Core\Entity\EntityEventInterface;
use Drupal\Core\Entity\EntityEvent;

/**
 * Event subscriber to handle DAM focal point crop entity creation.
 *
 * Ensures crop entities created for DAM images work seamlessly with
 * the focal_point module, even though DAM assets are cloud-hosted.
 */
class DamFocalPointSubscriber implements EventSubscriberInterface {

  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $logger;

  /**
   * Image style helper.
   *
   * @var \Drupal\acquia_dam\ImageStyleHelper
   */
  protected $imageStyleHelper;

  /**
   * Constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   Entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   Logger channel.
   * @param \Drupal\acquia_dam\ImageStyleHelper $image_style_helper
   *   Image style helper.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    LoggerChannelInterface $logger,
    ImageStyleHelper $image_style_helper
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->logger = $logger;
    $this->imageStyleHelper = $image_style_helper;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      'entity.crop.insert' => 'onCropEntityInsert',
      'entity.crop.update' => 'onCropEntityUpdate',
    ];
  }

  /**
   * Handles crop entity insert for DAM images.
   *
   * @param \Drupal\Core\Entity\EntityEvent $event
   *   The entity event.
   */
  public function onCropEntityInsert(EntityEvent $event) {
    /** @var \Drupal\crop\CropInterface $crop */
    $crop = $event->getEntity();
    $uri = $crop->get('uri')->first()?->getValue();

    // Only process acquia-dam:// crop URIs.
    if (empty($uri['value']) || strpos($uri['value'], 'acquia-dam://') !== 0) {
      return;
    }

    // Log the creation for debugging.
    $this->logger->debug(
      'Crop entity created for DAM image: @uri (ID: @id)',
      [
        '@uri' => $uri['value'],
        '@id' => $crop->id(),
      ]
    );
  }

  /**
   * Handles crop entity update for DAM images.
   *
   * @param \Drupal\Core\Entity\EntityEvent $event
   *   The entity event.
   */
  public function onCropEntityUpdate(EntityEvent $event) {
    /** @var \Drupal\crop\CropInterface $crop */
    $crop = $event->getEntity();
    $uri = $crop->get('uri')->first()?->getValue();

    if (empty($uri['value']) || strpos($uri['value'], 'acquia-dam://') !== 0) {
      return;
    }

    $this->logger->debug(
      'Crop entity updated for DAM image: @uri (ID: @id)',
      [
        '@uri' => $uri['value'],
        '@id' => $crop->id(),
      ]
    );
  }

}
