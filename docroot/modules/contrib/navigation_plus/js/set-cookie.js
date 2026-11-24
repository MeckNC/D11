/**
 * @file
 * AJAX command to set a browser cookie.
 */
(function (Drupal) {
  'use strict';

  Drupal.AjaxCommands.prototype.navigationPlusSetCookie = function (ajax, response) {
    if (response.name && response.value) {
      document.cookie = response.name + '=' + response.value + '; path=' + (response.path || '/');
    }
  };

})(Drupal);
