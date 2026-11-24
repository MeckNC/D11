(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[140],{

/***/ "./components/atoms/link/app-store-button-link/app-store-button-link.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _app_store_button_link_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/link/app-store-button-link/app-store-button-link.twig");
/* harmony import */ var _app_store_button_link_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_app_store_button_link_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _app_store_button_link_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/link/app-store-button-link/app-store-button-link.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_app_store_button_link_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Atoms/Link/App store button link",
  component: "Link",
  argTypes: controlArgs
});
const AppleStoreButton = a => _app_store_button_link_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
AppleStoreButton.args = {
  link: {
    url: "#"
  },
  appStoreButton: "apple"
};
const GoogleStoreButton = a => _app_store_button_link_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
GoogleStoreButton.args = {
  link: {
    url: "#"
  },
  appStoreButton: "google"
};
AppleStoreButton.parameters = {
  ...AppleStoreButton.parameters,
  docs: {
    ...AppleStoreButton.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...AppleStoreButton.parameters?.docs?.source
    }
  }
};
GoogleStoreButton.parameters = {
  ...GoogleStoreButton.parameters,
  docs: {
    ...GoogleStoreButton.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...GoogleStoreButton.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["AppleStoreButton","GoogleStoreButton"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "AppleStoreButton", 0, /* binding */ AppleStoreButton,
/* harmony export */   "GoogleStoreButton", 0, /* binding */ GoogleStoreButton,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/link/app-store-button-link/app-store-button-link.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=__webpack_require__("./components/atoms/link/link.component.js");module.exports={datum:{id:"app-store-button-link",template:"@atoms/link/app-store-button-link/app-store-button-link.twig"},wQ:{title:"App store button link",type:"object",required:["link","appStoreButton"],properties:{link:link.schema.properties.link,target:link.schema.properties.target,appStoreButton:{title:"App store button",description:"Create a link that goes to app store",type:"string",format:"radio",enum:["apple","google"],enumNames:["Apple app store","Google play"]}}},uiSchema:{link:link.uiSchema.link},renderPreprocess:{link:link.renderPreprocess.link}};

/***/ }),

/***/ "./components/atoms/link/link.component.js":
/***/ (function(module) {

module.exports={datum:{title:"Link",id:"link",template:"@atoms/link/link.twig"},schema:{title:"Link",type:"object",required:["link"],properties:{link:{title:"Link",type:"object",properties:{url:{type:"string"},entity:{type:"object"},title:{type:"string"}},$filters:{$func:"link",$vars:{target_type:"node",handler:"default",handler_settings:{target_bundles:null,sort:{field:"_none",direction:"ASC"}}}}},target:{title:"Target",type:"string",enum:["_blank","_self","_top","_parent"],enumNames:["New window","Same window","Top window","Parent window"],default:"_self"}}},uiSchema:{link:{"ui:field":"link"}},renderPreprocess:{link:{$plugins:{$plugin:"link"}}}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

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

/***/ "./components/atoms/link/app-store-button-link/app-store-button-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"fb6f6fc4c1622a131acafbcbd743043aeac8e10ed5bb800aba1dd6f7881c9bed7f3736af270a3755aae38393db18ba549700d2e41bf2abe7e192ee6348ef8429","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  ","position":{"start":62,"end":64}},{"type":"output","position":{"start":64,"end":127},"stack":[{"type":"Twig.expression.type.variable","value":"appStoreButton","match":["appStoreButton"],"position":{"start":64,"end":127}},{"type":"Twig.expression.type.string","value":"meckco-app-store-button-","position":{"start":64,"end":127}},{"type":"Twig.expression.type.variable","value":"appStoreButton","match":["appStoreButton"],"position":{"start":64,"end":127}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":64,"end":127},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":64,"end":127},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":127,"end":128}}]},"position":{"open":{"start":39,"end":61},"close":{"start":128,"end":142}}},{"type":"raw","value":"\n","position":{"start":143,"end":144}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":144,"end":164},"output":[{"type":"raw","value":"    ","position":{"start":165,"end":169}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"appStoreButton","match":["appStoreButton"]},{"type":"Twig.expression.type.string","value":"apple"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":169,"end":203},"output":[{"type":"raw","value":"      <img src=\"","position":{"start":204,"end":220}},{"type":"output","position":{"start":220,"end":282},"stack":[{"type":"Twig.expression.type._function","position":{"start":220,"end":282},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":220,"end":282}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":220,"end":282},"expression":false}]},{"type":"Twig.expression.type.string","value":"/","position":{"start":220,"end":282}},{"type":"Twig.expression.type._function","position":{"start":220,"end":282},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":220,"end":282}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":220,"end":282},"expression":false}]},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":220,"end":282},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"/","position":{"start":220,"end":282}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":220,"end":282},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"","position":{"start":220,"end":282}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":220,"end":282},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"images/apple-app-store.svg\" alt=\"Apple app store\">\n      ","position":{"start":282,"end":339}},{"type":"output","position":{"start":339,"end":355},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":339,"end":355}},{"type":"Twig.expression.type.key.period","position":{"start":339,"end":355},"key":"title"}]},{"type":"raw","value":"\n      ","position":{"start":355,"end":362}},{"type":"raw","value":"\n    ","position":{"start":494,"end":499}}]},"position":{"open":{"start":169,"end":203},"close":{"start":499,"end":538}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"appStoreButton","match":["appStoreButton"]},{"type":"Twig.expression.type.string","value":"google"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":499,"end":538},"output":[{"type":"raw","value":"      <img src=\"","position":{"start":539,"end":555}},{"type":"output","position":{"start":555,"end":617},"stack":[{"type":"Twig.expression.type._function","position":{"start":555,"end":617},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":555,"end":617}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":555,"end":617},"expression":false}]},{"type":"Twig.expression.type.string","value":"/","position":{"start":555,"end":617}},{"type":"Twig.expression.type._function","position":{"start":555,"end":617},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":555,"end":617}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":555,"end":617},"expression":false}]},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":555,"end":617},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"/","position":{"start":555,"end":617}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":555,"end":617},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"","position":{"start":555,"end":617}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":555,"end":617},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"images/google-play.svg\" alt=\"Google play store\">\n      ","position":{"start":617,"end":672}},{"type":"output","position":{"start":672,"end":688},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":672,"end":688}},{"type":"Twig.expression.type.key.period","position":{"start":672,"end":688},"key":"title"}]},{"type":"raw","value":"\n    ","position":{"start":688,"end":693}}]},"position":{"open":{"start":499,"end":538},"close":{"start":693,"end":704}}}]},"position":{"open":{"start":144,"end":164},"close":{"start":705,"end":719}}},{"type":"raw","value":"\n","position":{"start":720,"end":720}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/link/link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"title"}],"position":{"start":0,"end":19},"output":[{"type":"raw","value":"  ","position":{"start":20,"end":22}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"prefix","position":{"start":22,"end":40},"output":[{"type":"raw","value":"    ","position":{"start":41,"end":45}},{"type":"output","position":{"start":45,"end":126},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":45,"end":126}},{"type":"Twig.expression.type.string","value":"<div class=\"usa-dark-background padding-1 display-inline-block\">","position":{"start":45,"end":126}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":126},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":126,"end":129}}]},"position":{"open":{"start":22,"end":40},"close":{"start":129,"end":143}}},{"type":"raw","value":"  <a class=\"","position":{"start":144,"end":156}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":156,"end":178},"output":[{"type":"raw","value":"usa-link","position":{"start":178,"end":186}}]},"position":{"open":{"start":156,"end":178},"close":{"start":186,"end":200}}},{"type":"raw","value":"\"\n     href=\"","position":{"start":200,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":213,"end":227}},{"type":"Twig.expression.type.key.period","position":{"start":213,"end":227},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":227,"end":229}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":229,"end":251},"output":[{"type":"output","position":{"start":251,"end":280},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":251,"end":280}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":251,"end":280},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":251,"end":280},"precidence":16,"associativity":"rightToLeft","operator":"?"}]}]},"position":{"open":{"start":229,"end":251},"close":{"start":280,"end":294}}},{"type":"raw","value":">\n    ","position":{"start":294,"end":300}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":300,"end":320},"output":[{"type":"output","position":{"start":320,"end":336},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":320,"end":336}},{"type":"Twig.expression.type.key.period","position":{"start":320,"end":336},"key":"title"}]}]},"position":{"open":{"start":300,"end":320},"close":{"start":336,"end":350}}},{"type":"raw","value":"  </a>\n  ","position":{"start":351,"end":360}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"suffix","position":{"start":360,"end":378},"output":[{"type":"raw","value":"    ","position":{"start":379,"end":383}},{"type":"output","position":{"start":383,"end":406},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":383,"end":406}},{"type":"Twig.expression.type.string","value":"</div>","position":{"start":383,"end":406}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":383,"end":406},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":406,"end":409}}]},"position":{"open":{"start":360,"end":378},"close":{"start":409,"end":423}}}]},"position":{"open":{"start":0,"end":19},"close":{"start":424,"end":435}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-link-app-store-button-link-app-store-button-link-stories.5e19712c.iframe.bundle.js.map