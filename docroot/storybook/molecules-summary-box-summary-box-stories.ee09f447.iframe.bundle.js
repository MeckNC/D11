(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[70],{

/***/ "./components/molecules/summary-box/summary-box.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _summary_box_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/summary-box/summary-box.twig");
/* harmony import */ var _summary_box_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_summary_box_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _summary_box_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/summary-box/summary-box.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_summary_box_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Molecules/Summary box",
  component: "Summary-box",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Summary box component

Source: https://designsystem.digital.gov/components/summary-box/
`
      }
    }
  }
});
const SummaryBox = a => _summary_box_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SummaryBox.args = {
  summaryHeading: {
    heading: "h3",
    text: "Key information",
    id: "key-information"
  },
  listItems: [{
    text: "If you are under a winter storm warning, <a class=\"usa-summary-box__link\" href=\"javascript:void(0);\" find shelter</a> right away."
  }, {
    text: "Sign up for <a class=\"usa-summary-box__link\" href=\"javascript:void(0);\">your community\u2019s warning system</a>."
  }, {
    text: "Learn the signs of, and basic treatments for, <a class=\"usa-summary-box__link\" href=\"javascript:void(0);\">frostbite</a> and <a class=\"usa-summary-box__link\" href=\"javascript:void(0);\">hypothermia</a>"
  }]
};
SummaryBox.parameters = {
  ...SummaryBox.parameters,
  docs: {
    ...SummaryBox.parameters?.docs,
    source: {
      originalSource: "args => summaryBox({\n  ...args\n})",
      ...SummaryBox.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["SummaryBox"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "SummaryBox", 0, /* binding */ SummaryBox,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/summary-box/summary-box.component.js":
/***/ (function(module) {

module.exports={datum:{id:"summary-box",template:"@molecules/summary-box/summary-box.twig"},w:{title:"Summary box",description:"A summary box highlights key information from a longer page or displays next steps.",type:"object",required:["listItems"],properties:{summaryHeading:{title:"Summary heading",tye:"object",required:["heading","text","id"],properties:{heading:{title:"heading",type:"string",default:"h3",enum:["h3","h4","h5","h6"],enumNames:["H3","H4","H5","H6"]},text:{title:"Text",type:"string"},id:{title:"ID",type:"string"}}},listItems:{title:"List item",type:"array",minItems:1,items:{type:"object",properties:{text:{title:"text",type:"string"}}}}}}};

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

/***/ "./components/molecules/summary-box/summary-box.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"9b81cac8bc19e3180f056a142353cd80ad13d4d33c74e02e3dca48cca1080c47878716a69e19a39b1d46ae89f795cbc0e781fdec31e59786f3bb885ba4d18842","data":[{"type":"raw","value":"<div class=\"usa-summary-box\" role=\"region\">\n  <div class=\"usa-summary-box__body\">\n    <","position":{"start":0,"end":87}},{"type":"output","position":{"start":87,"end":115},"stack":[{"type":"Twig.expression.type.variable","value":"summaryHeading","match":["summaryHeading"],"position":{"start":87,"end":115}},{"type":"Twig.expression.type.key.period","position":{"start":87,"end":115},"key":"heading"}]},{"type":"raw","value":" class=\"usa-summary-box__heading\" id=\"summary-box-","position":{"start":115,"end":165}},{"type":"output","position":{"start":165,"end":188},"stack":[{"type":"Twig.expression.type.variable","value":"summaryHeading","match":["summaryHeading"],"position":{"start":165,"end":188}},{"type":"Twig.expression.type.key.period","position":{"start":165,"end":188},"key":"id"}]},{"type":"raw","value":"\">\n    ","position":{"start":188,"end":195}},{"type":"output","position":{"start":195,"end":220},"stack":[{"type":"Twig.expression.type.variable","value":"summaryHeading","match":["summaryHeading"],"position":{"start":195,"end":220}},{"type":"Twig.expression.type.key.period","position":{"start":195,"end":220},"key":"text"}]},{"type":"raw","value":"\n    </","position":{"start":220,"end":227}},{"type":"output","position":{"start":227,"end":255},"stack":[{"type":"Twig.expression.type.variable","value":"summaryHeading","match":["summaryHeading"],"position":{"start":227,"end":255}},{"type":"Twig.expression.type.key.period","position":{"start":227,"end":255},"key":"heading"}]},{"type":"raw","value":">\n  <div class=\"usa-summary-box__text\">\n    <ul class=\"usa-list\">\n      ","position":{"start":255,"end":327}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"listItems","match":["listItems"]}],"position":{"start":327,"end":354},"output":[{"type":"raw","value":"        <li>","position":{"start":355,"end":367}},{"type":"output","position":{"start":367,"end":382},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":367,"end":382}},{"type":"Twig.expression.type.key.period","position":{"start":367,"end":382},"key":"text"}]},{"type":"raw","value":"</li>\n      ","position":{"start":382,"end":394}}]},"position":{"open":{"start":327,"end":354},"close":{"start":394,"end":406}}},{"type":"raw","value":"    </ul>\n  </div>\n  </div>\n</div>\n","position":{"start":407,"end":407}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-summary-box-summary-box-stories.ee09f447.iframe.bundle.js.map