(function ($, Drupal) {
  Drupal.behaviors.miniOrnageCopyButton = {
    attach: function (context, settings) {
      jQuery(document).ready( function($){
        $(".mo_copy").click(function () {
          copyToClipboard('#'+$(this).prev().attr("id"));
        });

        $(".mo_copy_certificate").click(function () {
          copyCertificateToClipboard();
        });
      });
      function copyToClipboard(element) {
        jQuery(".mo_saml_selected-text").removeClass("mo_saml_selected-text");
        var temp = jQuery("<input>");
        jQuery("body").append(temp);
        jQuery(element).addClass("mo_saml_selected-text");
        temp.val(jQuery(element).text().trim()).select();
        document.execCommand("copy");
        temp.remove();
      }
      jQuery(window).click(function(e) {
        if( e.target.className == undefined || e.target.className.indexOf("mo_copy") == -1)
          jQuery(".mo_saml_selected-text").removeClass("mo_saml_selected-text");

      });

      function copyCertificateToClipboard() {
        jQuery('#certificate-textarea').select();
        document.execCommand('copy');
      }
    }
  };
})(jQuery, Drupal);
