Drupal.behaviors.meckSearch = {
  attach: function (context, settings) {
    //close individual facets on mobile
    let facetsDiv = document.querySelector('div#meckco-search-facets');
    if (window.matchMedia('(max-width: 1024px)').matches) {
      let facets = facetsDiv?.querySelectorAll('div#meckco-search-facets .collapsiblock');
      facets.forEach(el => {
        el.classList.add('collapsiblockCollapsed');
      });
    }

    //main body search box
    let mainSearchBox = document.querySelector('main form#views-exposed-form-search-page-2');
    let searchCount = document.querySelector('header > div.meckco-search-result--count');
    mainSearchBox.parentNode.insertBefore(searchCount, mainSearchBox.nextSibling);
  },
};
