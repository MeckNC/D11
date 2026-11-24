(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[9708],{

/***/ "./components/organisms/news-listing/news-listing.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _news_listing_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/news-listing/news-listing.twig");
/* harmony import */ var _news_listing_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_news_listing_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _news_listing_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/news-listing/news-listing.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_news_listing_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Dynamic components/News listing",
  component: "News listing",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const Default = a => _news_listing_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  items: [{
    title: "Park And Recreation",
    url: "https://google.com",
    summary: "The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County."
  }, {
    title: "Park And Recreation",
    url: "#",
    summary: "The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County."
  }, {
    title: "Park And Recreation",
    url: "#",
    summary: "The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County."
  }, {
    title: "Park And Recreation",
    url: "#",
    summary: "The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County."
  }]
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => searchResults({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/organisms/news-listing/news-listing.component.js":
/***/ (function(module) {

module.exports={datum:{id:"search-results",template:"@organisms/news-listing/news-listing.twig"},w:{title:"News listing",type:"object",required:[],properties:{items:{title:"Search result items",type:"array",minItems:1,items:{type:"object",properties:{title:{title:"Page title",type:"string"},url:{title:"URL",type:"string",format:"uri"},summary:{title:"Summary",type:"string"}}}}}}};

/***/ }),

/***/ "./utils/schemaToArgs.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   A: function() { return /* binding */ schemaToArgs; }
/* harmony export */ });
/* harmony import */ var core_js_modules_es_array_includes_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/core-js/modules/es.array.includes.js");
/* harmony import */ var core_js_modules_es_array_includes_js__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(core_js_modules_es_array_includes_js__WEBPACK_IMPORTED_MODULE_0__);
function schemaToArgs(a){const b={};for(const[c,d]of Object.entries(a.properties)){const e=a.required.includes(c),f=d.type;if(b[c]={name:d.title,type:{name:d.type,required:e},table:{type:{summary:d.type,detail:d.type},defaultValue:{summary:d.default,detail:d.default}},description:d.description},Array.isArray(d.type)&&(d.type=d.type[0]),"string"!==d.type)b[c]={type:d.type};else if(void 0===d.enum)b[c]={type:"text"};else{const a={};d.hasOwnProperty("enumNames")&&0<d.enumNames.length&&d.enumNames.forEach((b,c)=>{a[d.enum[c]]=b}),b[c]={options:d.enum,control:{type:"select",labels:a}}}"array"===d.type&&(b[c]={type:"object"})}return b;}

/***/ }),

/***/ "./components/organisms/news-listing/_news-listing-item.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"41e4a0b7969ac62bdaa57f4d68c331d892609aa6db6b3ca58a2b5056ae660563914f880089f8aa5e8b735fe5ad03d0e18dc4de90f46c06771dcfa7a61be2ec05","data":[{"type":"raw","value":"<li class=\"meckco-search-result__item\">\n  <a href=\"","position":{"start":0,"end":51}},{"type":"output","position":{"start":51,"end":60},"stack":[{"type":"Twig.expression.type.variable","value":"url","match":["url"],"position":{"start":51,"end":60}}]},{"type":"raw","value":"\" class=\"meckco-search-result__item-link\">\n    <div class=\"meckco-search-result__item-body\">\n      <div class=\"meckco-search-result__item-body-title meckco-heading-3\">","position":{"start":60,"end":227}},{"type":"output","position":{"start":227,"end":238},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":227,"end":238}}]},{"type":"raw","value":"</div>\n      <div class=\"meckco-search-result__item-body-summary\">","position":{"start":238,"end":304}},{"type":"output","position":{"start":304,"end":338},"stack":[{"type":"Twig.expression.type.variable","value":"summary","match":["summary"],"position":{"start":304,"end":338}},{"type":"Twig.expression.type.filter","value":"striptags","match":["|striptags","striptags"],"position":{"start":304,"end":338},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":304,"end":338}},{"type":"Twig.expression.type.string","value":"<p>","position":{"start":304,"end":338}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":304,"end":338},"expression":false}]},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":304,"end":338}}]},{"type":"raw","value":"</div>\n    </div>\n  </a>\n</li>\n","position":{"start":338,"end":338}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/news-listing/news-listing.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/organisms/news-listing/_news-listing-item.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"86e98b475a1078d375ddb916b9e44edaea99a8a4450e3b637ec51489ce001ee815c6decf9d2780433b6ca3b21e582a11b6fa4e6677ca520702040a8baf471a84","data":[{"type":"raw","value":"<ol class=\"usa-collection meckco-search-result\">\n  ","position":{"start":0,"end":51}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]}],"position":{"start":51,"end":74},"output":[{"type":"raw","value":"    ","position":{"start":75,"end":79}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"41e4a0b7969ac62bdaa57f4d68c331d892609aa6db6b3ca58a2b5056ae660563914f880089f8aa5e8b735fe5ad03d0e18dc4de90f46c06771dcfa7a61be2ec05"}],"withStack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]}],"position":{"start":79,"end":152}},"position":{"start":79,"end":152}},{"type":"raw","value":"  ","position":{"start":153,"end":155}}]},"position":{"open":{"start":51,"end":74},"close":{"start":155,"end":167}}},{"type":"raw","value":"</ol>\n","position":{"start":168,"end":168}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-news-listing-news-listing-stories.1315c984.iframe.bundle.js.map