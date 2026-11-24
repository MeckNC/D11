
document.getElementById('showSAMLrequestButton').onclick = function()
{
	var baseurl = window.location.href;
	var pos = baseurl.indexOf("admin");
  var idp = getCookie('mo_saml_current_idp_name');
	var url = baseurl.replace(baseurl.slice(pos), "showSAMLRequest");
  var testUrl = url.concat('/?idp=',idp.trim());

	var myWindow = window.open(testUrl, "TEST SAML IDP", "scrollbars=1 width=800, height=600");
}

document.getElementById('showSAMLresponseButton').onclick = function()
{
	var baseurl = window.location.href;
	var pos = baseurl.indexOf("admin");
  var idp = getCookie('mo_saml_current_idp_name');
	var url = baseurl.replace(baseurl.slice(pos), "showSAMLResponse");
  var testUrl = url.concat('/?idp=',idp.trim());
	var myWindow = window.open(testUrl, "TEST SAML IDP", "scrollbars=1 width=800, height=600");
}

function getCookie(name) {
  var cookieArr = document.cookie.split(";");

  for(var i = 0; i < cookieArr.length; i++) {
    var cookiePair = cookieArr[i].split("=");

    if(name == cookiePair[0].trim()) {
      return decodeURIComponent(cookiePair[1]);
    }
  }
  return null;
}
