(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[8250],{

/***/ "./components/atoms/content-field/date/date.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _date_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/content-field/date/date.twig");
/* harmony import */ var _date_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_date_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _date_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/content-field/date/date.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_date_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Dynamic components/Content field/Date",
  component: "Date",
  argTypes: controlArgs
});
const Default = a => _date_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  date: "2022-09-01"
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => date({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/content-field/date/date.component.js":
/***/ (function(module) {

module.exports={datum:{id:"node-date",template:"@atoms/content-field/date/date.twig"},w:{title:"Date",type:"object",required:[],properties:{date:{title:"Date",type:"string"}}}};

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

/***/ "./components/atoms/content-field/date/date.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"22b853ccc1c576d1b463e8bd20c4a070c8436324aa969903ac5d7f69099d3779a6273dd004e425178808b8df3ed67992447d9d27ad5143561deea4316804f50e","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"date","match":["date"]}],"position":{"start":0,"end":13},"output":[{"type":"raw","value":"  <div class=\"meckco-content-type-field meckco-content-type-field--date\">\n    <time datetime=","position":{"start":14,"end":107}},{"type":"output","position":{"start":107,"end":117},"stack":[{"type":"Twig.expression.type.variable","value":"date","match":["date"],"position":{"start":107,"end":117}}]},{"type":"raw","value":">\n      ","position":{"start":117,"end":125}},{"type":"output","position":{"start":125,"end":153},"stack":[{"type":"Twig.expression.type.variable","value":"date","match":["date"],"position":{"start":125,"end":153}},{"type":"Twig.expression.type.filter","value":"date","match":["|date","date"],"position":{"start":125,"end":153},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":125,"end":153}},{"type":"Twig.expression.type.string","value":"l, F j, Y","position":{"start":125,"end":153}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":125,"end":153},"expression":false}]}]},{"type":"raw","value":"\n    </time>\n  </div>\n","position":{"start":153,"end":175}}]},"position":{"open":{"start":0,"end":13},"close":{"start":175,"end":186}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-content-field-date-date-stories.8e0a3891.iframe.bundle.js.map