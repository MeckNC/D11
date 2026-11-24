(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[346],{

/***/ "./components/organisms/search-results/search-results.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _search_results_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/search-results/search-results.twig");
/* harmony import */ var _search_results_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_search_results_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _search_results_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/search-results/search-results.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_search_results_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Dynamic components/Search results",
  component: "Search results",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const Default = a => _search_results_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  searchResultItems: [{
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

/***/ "./components/organisms/search-results/search-results.component.js":
/***/ (function(module) {

module.exports={datum:{id:"search-results",template:"@organisms/search-results/search-results.twig"},w:{title:"Search results",type:"object",required:[],properties:{searchResultItems:{title:"Search result items",type:"array",minItems:1,items:{type:"object",properties:{title:{title:"Page title",type:"string"},url:{title:"URL",type:"string",format:"uri"},summary:{title:"Summary",type:"string"}}}}}}};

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

/***/ "./components/organisms/search-results/_search-item.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"a1cb34acd915f5c99ecb08d9e400f391b2f5f72880f4e76e1b71cfe2bf27d1d4c421fd253a9c5b9cc5a87dfed5a803055f9602f57c9b658e2e129b6cbaf26b28","data":[{"type":"raw","value":"<li class=\"meckco-search-result__item\">\n  <a href=\"","position":{"start":0,"end":51}},{"type":"output","position":{"start":51,"end":60},"stack":[{"type":"Twig.expression.type.variable","value":"url","match":["url"],"position":{"start":51,"end":60}}]},{"type":"raw","value":"\" class=\"meckco-search-result__item-link\">\n    <div class=\"meckco-search-result__item-body\">\n      <div class=\"meckco-search-result__item-body-title meckco-heading-3\">","position":{"start":60,"end":227}},{"type":"output","position":{"start":227,"end":238},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":227,"end":238}}]},{"type":"raw","value":"</div>\n      <div class=\"meckco-search-result__item-body-url\"><p>","position":{"start":238,"end":303}},{"type":"output","position":{"start":303,"end":312},"stack":[{"type":"Twig.expression.type.variable","value":"url","match":["url"],"position":{"start":303,"end":312}}]},{"type":"raw","value":"</p></div>\n      <div class=\"meckco-search-result__item-body-summary\">","position":{"start":312,"end":382}},{"type":"output","position":{"start":382,"end":416},"stack":[{"type":"Twig.expression.type.variable","value":"summary","match":["summary"],"position":{"start":382,"end":416}},{"type":"Twig.expression.type.filter","value":"striptags","match":["|striptags","striptags"],"position":{"start":382,"end":416},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":382,"end":416}},{"type":"Twig.expression.type.string","value":"<p>","position":{"start":382,"end":416}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":382,"end":416},"expression":false}]},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":382,"end":416}}]},{"type":"raw","value":"</div>\n    </div>\n  </a>\n</li>\n","position":{"start":416,"end":416}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/search-results/search-results.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/organisms/search-results/_search-item.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"a30b210d0d8d0cf0ae2260d17577b6a2bffac8599f6e464481abc8cc4f8a16f7667ccc84b54fb622e1cce011ba306dc7052f91cc223278af007b166b7b950df2","data":[{"type":"raw","value":"<ol class=\"usa-collection meckco-search-result\">\n  ","position":{"start":0,"end":51}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"searchResultItems","match":["searchResultItems"]}],"position":{"start":51,"end":86},"output":[{"type":"raw","value":"    ","position":{"start":87,"end":91}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"a1cb34acd915f5c99ecb08d9e400f391b2f5f72880f4e76e1b71cfe2bf27d1d4c421fd253a9c5b9cc5a87dfed5a803055f9602f57c9b658e2e129b6cbaf26b28"}],"withStack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]}],"position":{"start":91,"end":160}},"position":{"start":91,"end":160}},{"type":"raw","value":"  ","position":{"start":161,"end":163}}]},"position":{"open":{"start":51,"end":86},"close":{"start":163,"end":175}}},{"type":"raw","value":"</ol>\n","position":{"start":176,"end":176}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-search-results-search-results-stories.2744e9d9.iframe.bundle.js.map