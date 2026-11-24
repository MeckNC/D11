export const configureSection = (sectionUuid) => {

  const section = document.getElementById(sectionUuid);
  const sectionStorageInfo = Drupal.NavigationPlus.ModeManager.getPlugin('edit').getSectionStorageInfo(section);
  const path = `"/layout_builder/configure/section/${sectionStorageInfo.storageType}/${sectionStorageInfo.storageId}/${sectionStorageInfo.sectionDelta}?section_uuid=${sectionUuid}`;
  const url = Drupal.NavigationPlus.ModePluginBase.url(path);

  Drupal.NavigationPlus.ModePluginBase.dialog({
    url: url,
    width: 900,
    message: Drupal.t('Configuring section...'),
  });
}
