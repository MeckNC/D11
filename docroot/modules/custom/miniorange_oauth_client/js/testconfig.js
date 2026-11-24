jQuery(document).ready(function() {
	if(document.getElementById('testConfigButton')){
		document.getElementById('testConfigButton').onclick = function() {
			var baseurl = document.getElementById('base_Url');
			var url = baseurl.getAttribute("data");
			var myWindow = window.open(url, "TEST OAuth Client", "scrollbars=1 width=800, height=600");
		 }
	}
});
