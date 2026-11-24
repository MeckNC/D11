(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[6322],{

/***/ "./components/molecules/breadcrumb/breadcrumb.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _breadcrumb_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/breadcrumb/breadcrumb.twig");
/* harmony import */ var _breadcrumb_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_breadcrumb_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _breadcrumb_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/breadcrumb/breadcrumb.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _breadcrumb__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./components/molecules/breadcrumb/breadcrumb.js");
/* harmony import */ var _breadcrumb__WEBPACK_IMPORTED_MODULE_3___default = /*#__PURE__*/__webpack_require__.n(_breadcrumb__WEBPACK_IMPORTED_MODULE_3__);




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_breadcrumb_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Page structure/Breadcrumb",
  component: "Breadcrumb",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Breadcrumb component

Source: https://designsystem.digital.gov/components/breadcrumb/
`
      }
    }
  }
});
const Breadcrumb = a => _breadcrumb_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Breadcrumb.args = {
  items: [{
    text: "<span>Home</span>",
    url: "javascript:void(0);"
  }, {
    text: "<span>Federal Contracting</span>",
    url: "javascript:void(0);"
  }, {
    text: "<span>Contracting assistance programs</span>",
    url: "javascript:void(0);"
  }, {
    text: "<span>Women-owned small business federal contracting program</span>"
  }]
};
Breadcrumb.parameters = {
  ...Breadcrumb.parameters,
  docs: {
    ...Breadcrumb.parameters?.docs,
    source: {
      originalSource: "args => breadcrumb({\n  ...args\n})",
      ...Breadcrumb.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Breadcrumb"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Breadcrumb", 0, /* binding */ Breadcrumb,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/breadcrumb/breadcrumb.component.js":
/***/ (function(module) {

module.exports={datum:{id:"breadcrumb",template:"@molecules/breadcrumb/breadcrumb.twig"},w:{title:"Breadcrumb",description:"Breadcrumbs provide secondary navigation to help users understand where they are in a website.",type:"object",required:[],properties:{items:{title:"Menu item",type:"array",minItems:1,items:{type:"object",required:[],properties:{text:{title:"Text",type:"string"},url:{title:"URL",type:"string"}}}}}}};

/***/ }),

/***/ "./components/molecules/breadcrumb/breadcrumb.js":
/***/ (function() {

Drupal.behaviors.meckBreadcrumb={attach:function(){if(window.matchMedia("(max-width: 1024px)").matches){const a=document.querySelectorAll("ol.usa-breadcrumb__list > li");a?.forEach((b,c)=>{c===a.length-2?b.classList.add("meckco-breadcrumb__list-item-mobile-show"):b.style.display="none"})}}};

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

/***/ "./components/atoms/link/link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"title"}],"position":{"start":0,"end":19},"output":[{"type":"raw","value":"  ","position":{"start":20,"end":22}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"prefix","position":{"start":22,"end":40},"output":[{"type":"raw","value":"    ","position":{"start":41,"end":45}},{"type":"output","position":{"start":45,"end":126},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":45,"end":126}},{"type":"Twig.expression.type.string","value":"<div class=\"usa-dark-background padding-1 display-inline-block\">","position":{"start":45,"end":126}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":126},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":126,"end":129}}]},"position":{"open":{"start":22,"end":40},"close":{"start":129,"end":143}}},{"type":"raw","value":"  <a class=\"","position":{"start":144,"end":156}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":156,"end":178},"output":[{"type":"raw","value":"usa-link","position":{"start":178,"end":186}}]},"position":{"open":{"start":156,"end":178},"close":{"start":186,"end":200}}},{"type":"raw","value":"\"\n     href=\"","position":{"start":200,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":213,"end":227}},{"type":"Twig.expression.type.key.period","position":{"start":213,"end":227},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":227,"end":229}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":229,"end":251},"output":[{"type":"output","position":{"start":251,"end":280},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":251,"end":280}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":251,"end":280},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":251,"end":280},"precidence":16,"associativity":"rightToLeft","operator":"?"}]}]},"position":{"open":{"start":229,"end":251},"close":{"start":280,"end":294}}},{"type":"raw","value":">\n    ","position":{"start":294,"end":300}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":300,"end":320},"output":[{"type":"output","position":{"start":320,"end":336},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":320,"end":336}},{"type":"Twig.expression.type.key.period","position":{"start":320,"end":336},"key":"title"}]}]},"position":{"open":{"start":300,"end":320},"close":{"start":336,"end":350}}},{"type":"raw","value":"  </a>\n  ","position":{"start":351,"end":360}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"suffix","position":{"start":360,"end":378},"output":[{"type":"raw","value":"    ","position":{"start":379,"end":383}},{"type":"output","position":{"start":383,"end":406},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":383,"end":406}},{"type":"Twig.expression.type.string","value":"</div>","position":{"start":383,"end":406}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":383,"end":406},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":406,"end":409}}]},"position":{"open":{"start":360,"end":378},"close":{"start":409,"end":423}}}]},"position":{"open":{"start":0,"end":19},"close":{"start":424,"end":435}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/link/text-link/text-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"0703d88de97ca3cc0c58662cd780230c80040f97bb9bf18918a10be33766d7a7a187ed5ef6fd8afd723107ac699f00e48a0a5fbe57cac01b5ecf14fc26f4aa65","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  usa-link\n  ","position":{"start":62,"end":75}},{"type":"output","position":{"start":75,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"identifierLink","match":["identifierLink"],"position":{"start":75,"end":128}},{"type":"Twig.expression.type.string","value":"usa-identifier__required-link","position":{"start":75,"end":128}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":75,"end":128},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":128,"end":131}},{"type":"output","position":{"start":131,"end":177},"stack":[{"type":"Twig.expression.type.variable","value":"isBreadcrumbLink","match":["isBreadcrumbLink"],"position":{"start":131,"end":177}},{"type":"Twig.expression.type.string","value":"usa-breadcrumb__link","position":{"start":131,"end":177}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":131,"end":177},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":177,"end":180}},{"type":"output","position":{"start":180,"end":216},"stack":[{"type":"Twig.expression.type.variable","value":"external","match":["external"],"position":{"start":180,"end":216}},{"type":"Twig.expression.type.string","value":"usa-link--external","position":{"start":180,"end":216}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":180,"end":216},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":216,"end":219}},{"type":"output","position":{"start":219,"end":258},"stack":[{"type":"Twig.expression.type.variable","value":"visited","match":["visited"],"position":{"start":219,"end":258}},{"type":"Twig.expression.type.string","value":"usa-color-text-visited","position":{"start":219,"end":258}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":219,"end":258},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":258,"end":261}},{"type":"output","position":{"start":261,"end":291},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":261,"end":291}},{"type":"Twig.expression.type.string","value":"usa-link--alt","position":{"start":261,"end":291}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":261,"end":291},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":291,"end":294}},{"type":"output","position":{"start":294,"end":345},"stack":[{"type":"Twig.expression.type.variable","value":"footerPrimaryLink","match":["footerPrimaryLink"],"position":{"start":294,"end":345}},{"type":"Twig.expression.type.string","value":"usa-footer__primary-link","position":{"start":294,"end":345}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":294,"end":345},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":345,"end":346}}]},"position":{"open":{"start":39,"end":61},"close":{"start":346,"end":360}}},{"type":"raw","value":"\n","position":{"start":361,"end":362}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":362,"end":384},"output":[{"type":"raw","value":"  ","position":{"start":385,"end":387}},{"type":"output","position":{"start":387,"end":437},"stack":[{"type":"Twig.expression.type.variable","value":"rdfaMeta","match":["rdfaMeta"],"position":{"start":387,"end":437}},{"type":"Twig.expression.type.string","value":"property=\"item\" typeof=\"WebPage\"","position":{"start":387,"end":437}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":387,"end":437},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":437,"end":440}},{"type":"output","position":{"start":440,"end":469},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":440,"end":469}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":440,"end":469}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":440,"end":469}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":440,"end":469},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":440,"end":469},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":469,"end":470}}]},"position":{"open":{"start":362,"end":384},"close":{"start":470,"end":484}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/breadcrumb/breadcrumb.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/text-link/text-link.twig");

__webpack_require__("./components/templates/section/one/_one.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"4c767d6578a737c865d8d663a2d9aa79bb703d10eff220962eb55394d48f61af016c0fa48020d96d50d55238fe11cce7ff560fcd12fb5c2dfb7cff42b149fe5a","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":50,"end":80},"output":[{"type":"raw","value":"  ","position":{"start":81,"end":83}},{"type":"output","position":{"start":83,"end":122},"stack":[{"type":"Twig.expression.type._function","position":{"start":83,"end":122},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":83,"end":122}},{"type":"Twig.expression.type.string","value":"meck/breadcrumb","position":{"start":83,"end":122}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":83,"end":122},"expression":false}]}]},{"type":"raw","value":"\n  <nav class=\"usa-breadcrumb\" aria-label=\"Breadcrumbs\">\n        <ol class=\"usa-breadcrumb__list\">\n          ","position":{"start":122,"end":231}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]}],"position":{"start":231,"end":254},"output":[{"type":"raw","value":"            ","position":{"start":255,"end":267}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"text"},{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"title"},{"type":"Twig.expression.type.operator.binary","value":"or","precidence":14,"associativity":"leftToRight","operator":"or"}],"position":{"start":267,"end":299},"output":[{"type":"raw","value":"              <li class=\"usa-breadcrumb__list-item ","position":{"start":300,"end":351}},{"type":"output","position":{"start":351,"end":380},"stack":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"],"position":{"start":351,"end":380}},{"type":"Twig.expression.type.key.period","position":{"start":351,"end":380},"key":"last"},{"type":"Twig.expression.type.string","value":"usa-current","position":{"start":351,"end":380}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":351,"end":380},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" ","position":{"start":380,"end":382}},{"type":"output","position":{"start":382,"end":418},"stack":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"],"position":{"start":382,"end":418}},{"type":"Twig.expression.type.key.period","position":{"start":382,"end":418},"key":"last"},{"type":"Twig.expression.type.string","value":"aria-current=page","position":{"start":382,"end":418}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":382,"end":418},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n                ","position":{"start":418,"end":436}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"url"}],"position":{"start":436,"end":453},"output":[{"type":"raw","value":"                  ","position":{"start":454,"end":472}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"0703d88de97ca3cc0c58662cd780230c80040f97bb9bf18918a10be33766d7a7a187ed5ef6fd8afd723107ac699f00e48a0a5fbe57cac01b5ecf14fc26f4aa65"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"text"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"url"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"isBreadcrumbLink"},{"type":"Twig.expression.type.bool","value":true},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":472,"end":705}},"position":{"start":472,"end":705}},{"type":"raw","value":"                ","position":{"start":706,"end":722}}]},"position":{"open":{"start":436,"end":453},"close":{"start":722,"end":732}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":722,"end":732},"output":[{"type":"raw","value":"                  ","position":{"start":733,"end":751}},{"type":"output","position":{"start":751,"end":766},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":751,"end":766}},{"type":"Twig.expression.type.key.period","position":{"start":751,"end":766},"key":"text"}]},{"type":"raw","value":"\n                ","position":{"start":766,"end":783}}]},"position":{"open":{"start":722,"end":732},"close":{"start":783,"end":794}}},{"type":"raw","value":"              </li>\n            ","position":{"start":795,"end":827}}]},"position":{"open":{"start":267,"end":299},"close":{"start":827,"end":838}}},{"type":"raw","value":"          ","position":{"start":839,"end":849}}]},"position":{"open":{"start":231,"end":254},"close":{"start":849,"end":861}}},{"type":"raw","value":"        </ol>\n      </nav>\n","position":{"start":862,"end":889}}]},"position":{"open":{"start":50,"end":80},"close":{"start":889,"end":903}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/templates/section/_section.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"2a539516953fd874ec07bf18c51a92abd636d4d8c5bab527497e9069716517ab0c95998d2723241c76d1c14af5653d9116f14b7af99999d13cc21cf821b0bf3a","data":[{"type":"raw","value":"<div class=\"grid-container usa-section meckco-layout--column\n","position":{"start":0,"end":61}},{"type":"output","position":{"start":61,"end":96},"stack":[{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":61,"end":96}},{"type":"Twig.expression.type.string","value":"bg-meckco-","position":{"start":61,"end":96}},{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":61,"end":96}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":61,"end":96},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":61,"end":96},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":96,"end":97}},{"type":"output","position":{"start":97,"end":162},"stack":[{"type":"Twig.expression.type.variable","value":"outerSpacing","match":["outerSpacing"],"position":{"start":97,"end":162}},{"type":"Twig.expression.type.string","value":"meckco-section--spacing-outer-","position":{"start":97,"end":162}},{"type":"Twig.expression.type.variable","value":"outerSpacing","match":["outerSpacing"],"position":{"start":97,"end":162}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":97,"end":162},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":97,"end":162},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":162,"end":163}},{"type":"output","position":{"start":163,"end":228},"stack":[{"type":"Twig.expression.type.variable","value":"innerSpacing","match":["innerSpacing"],"position":{"start":163,"end":228}},{"type":"Twig.expression.type.string","value":"meckco-section--spacing-inner-","position":{"start":163,"end":228}},{"type":"Twig.expression.type.variable","value":"innerSpacing","match":["innerSpacing"],"position":{"start":163,"end":228}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":163,"end":228},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":163,"end":228},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n    ","position":{"start":228,"end":235}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":235,"end":253},"output":[{"type":"raw","value":"    ","position":{"start":254,"end":258}}]},"position":{"open":{"start":235,"end":253},"close":{"start":258,"end":272}}},{"type":"raw","value":"</div>\n","position":{"start":273,"end":273}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/templates/section/one/_one.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/templates/section/_section.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"2a539516953fd874ec07bf18c51a92abd636d4d8c5bab527497e9069716517ab0c95998d2723241c76d1c14af5653d9116f14b7af99999d13cc21cf821b0bf3a"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":50,"end":69},"output":[{"type":"raw","value":"  ","position":{"start":70,"end":72}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_prefix","position":{"start":72,"end":97},"output":[]},"position":{"open":{"start":72,"end":97},"close":{"start":97,"end":125}}},{"type":"raw","value":"    <div class=\"grid-row grid-gap\">\n      <div class=\"grid-col inner-children\">\n      ","position":{"start":126,"end":212}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":212,"end":242},"output":[]},"position":{"open":{"start":212,"end":242},"close":{"start":242,"end":256}}},{"type":"raw","value":"      </div>\n    </div>\n  ","position":{"start":257,"end":283}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_suffix","position":{"start":283,"end":308},"output":[]},"position":{"open":{"start":283,"end":308},"close":{"start":308,"end":336}}}]},"position":{"open":{"start":50,"end":69},"close":{"start":337,"end":351}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-breadcrumb-breadcrumb-stories.cd6d3ac7.iframe.bundle.js.map