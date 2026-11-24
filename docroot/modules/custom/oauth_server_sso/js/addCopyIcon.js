function copyClientId(element){
    const client_app = element.getAttribute('appname');
    var client_id = document.getElementById('copy_client_id_'+ client_app).innerText.trim();
    navigator.clipboard.writeText(client_id);
    var tooltip = document.getElementById('copyTooltip_' + client_app);
    tooltip.innerHTML = "Copied";
    setTimeout(function() {
    tooltip.innerHTML = "Copy to Clipboard";
    }, 1000);
}

function copyClientSecret(element){
    const client_app = element.getAttribute('appname');
    var copyClientSecret = document.getElementById('copy_client_secret_' + client_app); 
    var attrValue = copyClientSecret.getAttribute("attr");
    navigator.clipboard.writeText(attrValue);
    var tooltip = document.getElementById("secretTooltip_" + client_app);
    tooltip.innerHTML = "Copied";
    setTimeout(function() {
    tooltip.innerHTML = "Copy to Clipboard";
    }, 1000);
}

function showsecret(element){
    const client_app = element.getAttribute('appname');
    var tooltipElement = document.getElementById("showsecretTooltip_" + client_app); 
    var copyClientSecret = document.getElementById("copy_client_secret_" + client_app); 
    var attrValue = copyClientSecret.getAttribute("attr");
    var clientsecretElement = document.getElementById("copy_client_secret_" + client_app);
    var secretButton = document.getElementById('secret_button_text_' + client_app);
    var secretButton_name = secretButton.innerHTML;
    if(secretButton_name == 'View'){
        secretButton.innerHTML = 'Hide';
        tooltipElement.innerHTML = "Hide Client Secret";
        clientsecretElement.innerHTML = attrValue;
    }else{
        secretButton.innerHTML = 'View';
        tooltipElement.innerHTML = "Show Client Secret";
        var hidesecret = copyClientSecret.getAttribute("attrHide");
        clientsecretElement.innerHTML = hidesecret;
    }
}

function CopyToClipboard(element){
    jQuery(".selected-text").removeClass("selected-text");
    let textToCopy = element.innerText;
    navigator.clipboard.writeText(textToCopy);
    jQuery(element).addClass("selected-text");
}

jQuery(window).click(function(e) {
    if( e.target.className === undefined || e.target.className.indexOf("copy_button") === -1)
        jQuery(".selected-text").removeClass("selected-text");
});
