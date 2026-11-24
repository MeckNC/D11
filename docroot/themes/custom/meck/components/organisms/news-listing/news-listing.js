/* eslint-disable */
Drupal.behaviors.meckSearch = {
  attach: function (context, settings) {
    //facets
    let facetBtn = document.querySelector('button.facet-btn');
    let facetsDiv = document.querySelector('div#meckco-search-facets');
    if (window.matchMedia('(max-width: 1024px)').matches) {
      facetsDiv.tabIndex = -1;
      facetsDiv.setAttribute('hidden', '');
      let facets = facetsDiv?.querySelectorAll('div#meckco-search-facets .collapsiblock');
      facets.forEach(el => {
        el.classList.add('collapsiblockCollapsed');
      });
    }

    facetBtn.onclick = function toggleFilter() {
      if(facetBtn.getAttribute('aria-expanded') === 'true') {
        facetBtn.setAttribute('aria-expanded', 'false');
        facetsDiv.setAttribute('hidden', '');
        facetsDiv.setAttribute('aria-hidden', '');
      }
      else {
        facetBtn.setAttribute('aria-expanded', 'true');
        facetsDiv.removeAttribute('hidden');
        facetsDiv.removeAttribute('aria-hidden');
      }
    }

    //main body search box
    let mainSearchBox = document.querySelector('main form#views-exposed-form-search-search');
    let searchCount = document.querySelector('header > div.meckco-search-result--count');
    mainSearchBox.parentNode.insertBefore(searchCount, mainSearchBox.nextSibling);
  },
};
