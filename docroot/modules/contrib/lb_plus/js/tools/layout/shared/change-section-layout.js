export const changeSectionLayout = (sectionUuid) => {
  const section = document.getElementById(sectionUuid);
  const sectionStorageInfo = Drupal.NavigationPlus.ModeManager.getPlugin('edit').getSectionStorageInfo(section);
  const path = `/lb-plus/layout-options/${sectionStorageInfo.storageType}/${sectionStorageInfo.storageId}/${sectionUuid}`
  const url = Drupal.NavigationPlus.ModePluginBase.url(path);

  Drupal.NavigationPlus.ModePluginBase.dialog({
    url: url,
    width: 600,
    message: Drupal.t('Loading section layout options...'),
  });
}
