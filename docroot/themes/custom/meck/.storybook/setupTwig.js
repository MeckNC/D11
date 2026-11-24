const { resolve } = require('path');
const { addDrupalExtensions } = require('drupal-twig-extensions/twig');
const twigAddAttributes = require('add-attributes-twig-extension');

/**
 * Example component namespace structure.
 * base: resolve(__dirname, '../', 'components/00-base'),
 * atoms: resolve(__dirname, '../', 'components/01-atoms'),
 * molecules: resolve(__dirname, '../', 'components/02-molecules'),
 * organisms: resolve(__dirname, '../', 'components/03-organisms'),
 * templates: resolve(__dirname, '../', 'components/04-templates'),
 * pages: resolve(__dirname, '../', 'components/05-pages'),
 */

module.exports.namespaces = {
  base: resolve(__dirname, '../','components/00-base'),
  atoms: resolve(__dirname, '../','components/atoms'),
  molecules: resolve(__dirname, '../','components/molecules'),
  organisms: resolve(__dirname, '../','components/organisms'),
  templates: resolve(__dirname, '../','components/templates'),
};

/**
 * Configures and extends a standard twig object.
 *
 * @param {Twig} twig - twig object that should be configured and extended.
 *
 * @returns {Twig} configured twig object.
 */
module.exports.setupTwig = function setupTwig(twig) {
  addDrupalExtensions(twig, {
    // Optionally, set options to configure how the Drupal
    // extensions should behave. See "Options" below for
    // details.
    active_theme_path: '',
  });
  twigAddAttributes(twig);
  twig.extendFunction('drupal_title', function() {
    return 'The page title for the current route';
  });
  twig.extendFunction('drupal_block', function(plugin, options = {}, wrapper = true) {
    return 'Render a Drupal ' + plugin + ' block with options ' + JSON.stringify(options);
  });
  twig.extendFunction('drupal_entity', function(plugin, id) {
    return 'Render a Drupal ' + plugin + ' entity with id ' + id ;
  });
  return twig;
};
