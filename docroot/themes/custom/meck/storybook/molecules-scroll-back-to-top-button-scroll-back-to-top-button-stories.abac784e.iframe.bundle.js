(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4802],{

/***/ "./components/molecules/scroll-back-to-top-button/scroll-back-to-top-button.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/scroll-back-to-top-button/demo.twig");
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_demo_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _scroll_back_to_top_button_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/scroll-back-to-top-button/scroll-back-to-top-button.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



__webpack_require__.e(/* import() */ 7652).then(__webpack_require__.t.bind(__webpack_require__, "./components/molecules/scroll-back-to-top-button/scroll-back-to-top-button.js", 23));
let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_scroll_back_to_top_button_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Molecules/Scroll back to top button",
  component: "Scroll back to top button",
  argTypes: controlArgs
});
const Default = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  title: "Back To Top"
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => ScrollBackToTopButton({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/scroll-back-to-top-button/scroll-back-to-top-button.component.js":
/***/ (function(module) {

module.exports={datum:{id:"scroll-back-to-top-button",template:"@molecules/scroll-back-to-top-button/scroll-back-to-top-button.twig"},w:{title:"Scroll back to top button",type:"object",required:[],properties:{Title:{title:"Button title",type:"string"}}}};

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

/***/ "./components/atoms/icon/icon-fa/icon-fa.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc","data":[{"type":"output","position":{"start":0,"end":36},"stack":[{"type":"Twig.expression.type._function","position":{"start":0,"end":36},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":0,"end":36}},{"type":"Twig.expression.type.string","value":"meck/icon-fa","position":{"start":0,"end":36}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":0,"end":36},"expression":false}]}]},{"type":"raw","value":"\n\n<i\n  class=\"meckco-fa-icon fa-","position":{"start":36,"end":68}},{"type":"output","position":{"start":68,"end":81},"stack":[{"type":"Twig.expression.type.variable","value":"faStyle","match":["faStyle"],"position":{"start":68,"end":81}}]},{"type":"raw","value":" fa-","position":{"start":81,"end":85}},{"type":"output","position":{"start":85,"end":97},"stack":[{"type":"Twig.expression.type.variable","value":"faIcon","match":["faIcon"],"position":{"start":85,"end":97}}]},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"]}],"position":{"start":97,"end":112},"output":[{"type":"raw","value":" fa-","position":{"start":112,"end":116}},{"type":"output","position":{"start":116,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"],"position":{"start":116,"end":128}}]}]},"position":{"open":{"start":97,"end":112},"close":{"start":128,"end":139}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"]}],"position":{"start":139,"end":153},"output":[{"type":"raw","value":" meckco-","position":{"start":153,"end":161}},{"type":"output","position":{"start":161,"end":172},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":161,"end":172}}]}]},"position":{"open":{"start":139,"end":153},"close":{"start":172,"end":183}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":183,"end":202},"output":[{"type":"raw","value":" ","position":{"start":202,"end":203}},{"type":"output","position":{"start":203,"end":219},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":203,"end":219}}]}]},"position":{"open":{"start":183,"end":202},"close":{"start":219,"end":230}}},{"type":"raw","value":"\"\n  aria-hidden=\"true\"\n  ","position":{"start":230,"end":255}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":255,"end":269},"output":[{"type":"raw","value":"title=\"","position":{"start":269,"end":276}},{"type":"output","position":{"start":276,"end":287},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":276,"end":287}}]},{"type":"raw","value":"\"","position":{"start":287,"end":288}}]},"position":{"open":{"start":255,"end":269},"close":{"start":288,"end":299}}},{"type":"raw","value":"></i>\n","position":{"start":300,"end":306}},{"type":"raw","value":"\n<svg class=\"meckco-fa-extlink-guard\" aria-hidden=\"true\" focusable=\"false\" width=\"0\" height=\"0\" style=\"display:none\"></svg>\n","position":{"start":588,"end":588}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/scroll-back-to-top-button/demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/molecules/scroll-back-to-top-button/scroll-back-to-top-button.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"fb259781c48f14285a6504daaaadb21b211d307e2e394ac76fdcd63d4c481d249273e12f8c45d72ce6a8896ee1d33fcd1da248c9e176d7a9c1c105c0f8f81b2b","data":[{"type":"raw","value":"<div>\n  Lorem Ipsum has been the industry's standard dummy textever since the 1500s, when an unknown printer took a galley of\n  type and<br><br>scrambled it to make a type specimen book. It has survived not only fivecenturies, but also the leap\n  into electronic typesetting, remaining essentially<br><br>unchanged. It was popularised in the 1960s with the release\n  of Letraset sheetscontaining Lorem Ipsum passages, and more recently with desktop publishing<br><br>software like\n  Aldus PageMaker including versions of Lorem Ipsum. Why do we useit? It is a long established fact that a reader will\n  be distracted by the<br><br>readable content of a page when looking at its layout. The point of using LoremIpsum is\n  that it has a more-or-less normal distribution of letters, as opposed<br><br>to using 'Content here, content here',\n  making it look like readable English.Many desktop publishing packages and web page editors now use Lorem Ipsum\n  as<br><br>their default model text, and a search for 'lorem ipsum' will uncover many websites still in their infancy.\n  Various versions have evolved over the years,<br><br>sometimes by accident, sometimes on purpose (injected humour and\n  the like).Where does it come from? Contrary to popular belief, Lorem Ipsum is not simply<br><br>random text. It has\n  roots in a piece of classical Latin literature from 45 BC,making it over 2000 years old. Richard McClintock, a Latin\n  professor at<br><br>Hampden-Sydney College in Virginia, looked up one of the more obscure Latinwords, consectetur,\n  from a Lorem Ipsum passage, and going through the cites of<br><br>the word in classical literature, discovered the\n  undoubtable source. Lorem Ipsum comes from sections 1.10.32 and 1.10.33 of de Finibus Bonorum et Malorum<br> (The\n  Extremes of Good and Evil) by Cicero, written in 45 BC. This book is a treatise on the theory of ethics, very popular\n  during the Renaissance. The first line of Lorem Ipsum,Lorem ipsum dolor sit amet. comes from a line in section<br><br>1.10.32.\n  The standard chunk of Lorem Ipsum used since the 1500s is reproduced below for those interested. Sections 1.10.32 and\n  1.10.33 from de Finibus<br><br>Bonorum et Malorum by Cicero are also reproduced in their exact original\n  form,accompanied by English versions from the 1914 translation by H. Rackham. Where<br><br>can I get some? There are\n  many variations of passages of Lorem Ipsum available,but the majority have suffered alteration in some form, by\n  injected humour.\n</div>\n","position":{"start":0,"end":2510}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"612a7eeb3f831742966f6a72b7aad09ca3243b2bbcc54106ee01116f77c79d51757637fdda708de6c973c4a45dc5a3118812afa996f4540fc1d2ec44f943bad7"}],"position":{"start":2510,"end":2593}},"position":{"start":2510,"end":2593}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/scroll-back-to-top-button/scroll-back-to-top-button.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"612a7eeb3f831742966f6a72b7aad09ca3243b2bbcc54106ee01116f77c79d51757637fdda708de6c973c4a45dc5a3118812afa996f4540fc1d2ec44f943bad7","data":[{"type":"output","position":{"start":0,"end":54},"stack":[{"type":"Twig.expression.type._function","position":{"start":0,"end":54},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":0,"end":54}},{"type":"Twig.expression.type.string","value":"meck/scroll-back-to-top-button","position":{"start":0,"end":54}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":0,"end":54},"expression":false}]}]},{"type":"raw","value":"\n<div class=\"grid-container meckco-footer__return-to-top\">\n  <button class=\"scrollToTopBtn\">\n    ","position":{"start":54,"end":151}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faIcon"},{"type":"Twig.expression.type.string","value":"angle-up"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faStyle"},{"type":"Twig.expression.type.string","value":"solid"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":151,"end":248}},"position":{"start":151,"end":248}},{"type":"output","position":{"start":248,"end":259},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":248,"end":259}}]},{"type":"raw","value":"\n  </button>\n</div>\n","position":{"start":259,"end":259}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-scroll-back-to-top-button-scroll-back-to-top-button-stories.abac784e.iframe.bundle.js.map