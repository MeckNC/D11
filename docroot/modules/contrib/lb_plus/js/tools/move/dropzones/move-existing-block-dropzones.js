export const registerMoveExistingBlockDropzones = () => {

  /**
   * Registers the Move Existing Block drop zone configuration.
   */
  if (typeof window.registerDropzoneConfig === 'function') {
    const moveExistingDropzones = {
      dropzones: [
        {
          type: 'section',
          text: 'Move to a new section',
        },
        {
          type: 'region',
          text: 'Move here',
        },
      ],

      /**
       * A new block was placed on the page.
       */
      onDrop: (e) => {
        const data = JSON.parse(e.dataTransfer.getData('text/json'));
        if (data.type !== 'move_block') {
          return;
        }
        // Remove the blank page instructions if the block was placed.
        const blankPage = document.getElementById('lb-plus-blank-page');
        if (blankPage) {
          blankPage.remove();
        }

        const draggedBlock = document.querySelector('[data-block-uuid="' + data.id + '"]');
        const dropZone = e.target.closest('.drop-zone');
        const type = dropZone.dataset.dropZoneType;

        let destination = {
          type: type,
          block_uuid: data.id,
        };

        if (type === 'region') {
          // Moving to an existing section - send section UUID and region.
          const destSection = dropZone.closest('.lb-plus-section');
          destination = {
            ...destination,
            dest_section_uuid: destSection.dataset.sectionId || destSection.id,
            dest_region: dropZone.closest('.js-layout-builder-region').getAttribute('region'),
            preceding_block_uuid: dropZone.parentElement.dataset.precedingBlockUuid,
          };
        }
        if (type === 'section') {
          // Creating a new section - send section placement info.
          const sectionWrapper = dropZone.parentElement;
          destination.preceding_section = sectionWrapper.dataset.precedingSectionId;
          destination.reference_section = sectionWrapper.dataset.sectionId;

          // Handle empty nested layout case (no reference section available).
          const nestedLayout = dropZone.closest('[data-nested-storage-uuid]');
          if (nestedLayout && !destination.reference_section) {
            // Get the layout block UUID from the nested layout container.
            destination.layout_block_uuid = nestedLayout.dataset.nestedStorageUuid;
          }
        }

        // Place the block.
        let ajaxConfig = {
          url: draggedBlock.closest('[data-layout-update-url]').dataset.layoutUpdateUrl,
          type: 'POST',
          dataType: 'text',
          progress: {
            type: 'fullscreen',
            message: Drupal.t('Saving block placement...')
          },
          submit: {
            place_block: {
              plugin_id: draggedBlock.id,
              destination: destination,
            },
          },
          error: error => {
            console.error('Unable to move block: ', error.responseText || error);
            Drupal.NavigationPlus.ModeManager.getPlugin('edit').handleError(error, 'Unable to move block.');
          },
        };
        let ajax = Drupal.NavigationPlus.ModePluginBase.ajax(ajaxConfig);
        ajax.execute();
      },
    };

    // Register the configuration with the Navigation+ dropzones manager.
    window.registerDropzoneConfig('move_block', moveExistingDropzones);
  }
};
