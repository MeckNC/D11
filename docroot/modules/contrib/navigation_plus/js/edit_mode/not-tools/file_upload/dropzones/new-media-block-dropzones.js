import { uploadFile } from '../upload-file.js';
import { createUploadProgress } from '../upload-progress.js';

export const registerNewMediaBlockDropzones = () => {

  /**
   * Registers the New Media Block drop zone configuration.
   */
  if (typeof window.registerDropzoneConfig === 'function') {

    const newMediaBlockDropzones = {
      dropzones: [
        {
          type: 'section',
          text: 'Place media in a new section',
        },
        {
          type: 'region',
          text: 'Place media',
        },
      ],

      /**
       * A new media block was placed on the page.
       */
      onDrop: (e) => {

        e.preventDefault();
        const dropZone = e.target.closest('.drop-zone');

        const editMode = Drupal.NavigationPlus.ModeManager.getPlugin('edit');
        const entityInfo = editMode.getMainEntityInfo();
        let path = `/navigation-plus/new-media/${entityInfo.entityType}/${entityInfo.id}/${entityInfo.viewMode}`;
        const dropzoneInfo = editMode.getDropzoneInfo(dropZone);
        const sectionStorageInfo = editMode.getSectionStorageInfo(dropZone);
        const parameters = {
          ...sectionStorageInfo,
          ...dropzoneInfo,
        };
        const url = Drupal.NavigationPlus.ModePluginBase.url(path, parameters);

        const files = e.dataTransfer.files;

        for (let i = 0; i < files.length; i++) {
          const progress = createUploadProgress();
          uploadFile(url, files[i], { onProgress: progress.onProgress })
            .then((response) => {
              // Bytes are sent; the AJAX layout rebuild is the remaining server
              // work. Keep the "Processing…" state up until success replaces it.
              progress.processing();
              const inertAjax = new Drupal.ajax({
                url: url,
              });
              Drupal.Ajax.prototype.success.call(inertAjax, response);
              document.querySelector('.ajax-progress')?.remove();
              progress.remove();
            })
            .catch((error) => {
              progress.remove();
              const message = error?.message ?? '';
              console.error('Unable to place media block: ', message);
              Drupal.NavigationPlus.ModeManager.getPlugin('edit').handleError(message, 'Unable to place media block. ' + message);
            });
        }
      },
    };

    // Register the configuration with the Navigation+ dropzones manager.
    window.registerDropzoneConfig('new_media_block', newMediaBlockDropzones);
  }
};
