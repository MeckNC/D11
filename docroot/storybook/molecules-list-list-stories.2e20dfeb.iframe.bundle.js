(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7516],{

/***/ "./components/molecules/list/list.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _list_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/list/list.twig");
/* harmony import */ var _list_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_list_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _list_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/list/list.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_list_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Molecules/List",
  component: "List",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 List component

Source: https://designsystem.digital.gov/components/list/
`
      }
    }
  }
});
const List = a => _list_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
List.args = {
  listItems: [{
    text: "Unordered list item"
  }, {
    text: "Unordered list item"
  }, {
    text: "Unordered list item"
  }],
  style: "unordered"
};
List.parameters = {
  ...List.parameters,
  docs: {
    ...List.parameters?.docs,
    source: {
      originalSource: "args => list({\n  ...args\n})",
      ...List.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["List"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "List", 0, /* binding */ List,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/list/list.component.js":
/***/ (function(module) {

module.exports={datum:{id:"list",template:"@molecules/list/list.twig"},w:{title:"List",description:"A list organizes information into discrete sequential sections.",type:"object",required:["listItems"],properties:{listItems:{title:"List item",type:"array",minItems:1,items:{type:"object",properties:{text:{title:"text",type:"string"},classNames:{title:"Classnames",type:"string"}}}},style:{title:"Style",type:"string",default:"unordered",enum:["unordered","ordered","unstyled"],enumNames:["Unordered","Ordered","Unstyled"]},classNames:{title:"Classnames",type:"string"}}}};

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

/***/ "./components/molecules/list/list.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"cd74a05543cd9bcf929cacc6c3b16128754de5a0f8ba8bffaeea66a9061cae652e476e1136b4536c663437060c376acf025cb931834953a743cf6a41108da9e7","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"]},{"type":"Twig.expression.type.string","value":"ordered"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":0,"end":25},"output":[{"type":"raw","value":"<ol class=\"usa-list\">\n  ","position":{"start":26,"end":50}}]},"position":{"open":{"start":0,"end":25},"close":{"start":50,"end":60}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":50,"end":60},"output":[{"type":"raw","value":"  <ul class=\"usa-list ","position":{"start":61,"end":83}},{"type":"output","position":{"start":83,"end":99},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":83,"end":99}}]},{"type":"raw","value":" ","position":{"start":99,"end":100}},{"type":"output","position":{"start":100,"end":143},"stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"],"position":{"start":100,"end":143}},{"type":"Twig.expression.type.string","value":"unstyled","position":{"start":100,"end":143}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":100,"end":143},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.string","value":"usa-list--unstyled","position":{"start":100,"end":143}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":100,"end":143},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n    ","position":{"start":143,"end":150}}]},"position":{"open":{"start":50,"end":60},"close":{"start":150,"end":161}}},{"type":"raw","value":"    ","position":{"start":162,"end":166}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"listItems","match":["listItems"]}],"position":{"start":166,"end":193},"output":[{"type":"raw","value":"      <li ","position":{"start":194,"end":204}},{"type":"output","position":{"start":204,"end":254},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":204,"end":254}},{"type":"Twig.expression.type.key.period","position":{"start":204,"end":254},"key":"classNames"},{"type":"Twig.expression.type.string","value":"class=\"","position":{"start":204,"end":254}},{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":204,"end":254}},{"type":"Twig.expression.type.key.period","position":{"start":204,"end":254},"key":"classNames"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":204,"end":254},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":204,"end":254}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":204,"end":254},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":204,"end":254},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">","position":{"start":254,"end":255}},{"type":"output","position":{"start":255,"end":270},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":255,"end":270}},{"type":"Twig.expression.type.key.period","position":{"start":255,"end":270},"key":"text"}]},{"type":"raw","value":"</li>\n    ","position":{"start":270,"end":280}}]},"position":{"open":{"start":166,"end":193},"close":{"start":280,"end":292}}},{"type":"raw","value":"\n    ","position":{"start":293,"end":298}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"]},{"type":"Twig.expression.type.string","value":"ordered"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":298,"end":323},"output":[{"type":"raw","value":"  </ul>\n","position":{"start":324,"end":332}}]},"position":{"open":{"start":298,"end":323},"close":{"start":332,"end":342}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":332,"end":342},"output":[{"type":"raw","value":"  </ul>\n  ","position":{"start":343,"end":353}}]},"position":{"open":{"start":332,"end":342},"close":{"start":353,"end":364}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-list-list-stories.2e20dfeb.iframe.bundle.js.map