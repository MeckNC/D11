(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[2812],{

/***/ "./components/atoms/content-field/details/details.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _details_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/content-field/details/details.twig");
/* harmony import */ var _details_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_details_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _details_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/content-field/details/details.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_details_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Dynamic components/Content field/Details",
  component: "Details",
  argTypes: controlArgs
});
const Default = a => _details_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  label_hidden: !1,
  label: "Details",
  text: "<p>Some random details</p>"
};
const LabelHidden = a => _details_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
LabelHidden.args = {
  label_hidden: !0,
  label: "Details",
  text: "<p>Some random details</p>"
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => details({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};
LabelHidden.parameters = {
  ...LabelHidden.parameters,
  docs: {
    ...LabelHidden.parameters?.docs,
    source: {
      originalSource: "args => details({\n  ...args\n})",
      ...LabelHidden.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default","LabelHidden"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "LabelHidden", 0, /* binding */ LabelHidden,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/content-field/details/details.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),details=JSON.parse(JSON.stringify(text)).schema.properties.text;details.title="Text",module.exports={datum:{id:"node-details",template:"@atoms/content-field/details/details.twig"},w:{title:"Details",type:"object",required:[],properties:{text:details,published_date:{title:"Published date",type:"string"},label_hidden:{title:"Label hidden",type:"boolean",default:!0},label:{title:"Label",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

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

/***/ "./components/atoms/content-field/details/details.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/text/text.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"a744527d97cd0c1efe7cb58160bc0f0438ade536bd7362efb860e5da8bcea76558c061e10b88693a72d3b042bae9d577775aefbec3615082df348fd49fab0a64","data":[{"type":"raw","value":"<div class=\"meckco-content-type-field meckco-content-type-field--details\">\n  ","position":{"start":0,"end":77}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"label_hidden","match":["label_hidden"]}],"position":{"start":77,"end":98},"output":[{"type":"raw","value":"  ","position":{"start":99,"end":101}}]},"position":{"open":{"start":77,"end":98},"close":{"start":101,"end":111}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":101,"end":111},"output":[{"type":"raw","value":"    <div class=\"meckco-content-type-field-label\">","position":{"start":112,"end":161}},{"type":"output","position":{"start":161,"end":172},"stack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"],"position":{"start":161,"end":172}}]},{"type":"raw","value":"</div>\n  ","position":{"start":172,"end":181}}]},"position":{"open":{"start":101,"end":111},"close":{"start":181,"end":192}}},{"type":"raw","value":"\n  ","position":{"start":193,"end":196}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"]}],"position":{"start":196,"end":209},"output":[{"type":"raw","value":"    <div class=\"meckco-content-type-field--details-text\">\n      ","position":{"start":210,"end":274}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"text","match":["text"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":274,"end":334}},"position":{"start":274,"end":334}},{"type":"raw","value":"    </div>\n  ","position":{"start":335,"end":348}}]},"position":{"open":{"start":196,"end":209},"close":{"start":348,"end":359}}},{"type":"raw","value":"</div>\n","position":{"start":360,"end":360}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/text/text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017","data":[{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":0,"end":19},"output":[{"type":"raw","value":"  <div>\n    ","position":{"start":20,"end":32}},{"type":"output","position":{"start":32,"end":46},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":32,"end":46}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":32,"end":46}}]},{"type":"raw","value":"\n  </div>\n","position":{"start":46,"end":56}}]},"position":{"open":{"start":0,"end":19},"close":{"start":56,"end":70}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-content-field-details-details-stories.7fba682d.iframe.bundle.js.map