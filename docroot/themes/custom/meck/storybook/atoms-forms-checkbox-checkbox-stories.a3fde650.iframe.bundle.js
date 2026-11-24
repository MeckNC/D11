(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7821],{

/***/ "./components/atoms/forms/checkbox/checkbox.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _checkbox_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/forms/checkbox/checkbox.twig");
/* harmony import */ var _checkbox_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_checkbox_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _checkbox_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/forms/checkbox/checkbox.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_checkbox_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Atoms/Forms/Checkbox",
  component: "Checkbox",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Checkbox component

Source: https://designsystem.digital.gov/components/checkbox/
`
      }
    }
  },
  argTypes: controlArgs
});
const Checkbox = a => _checkbox_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Checkbox.args = {
  name: "historical-figures",
  id: "check-historical-truth",
  label: "Sojourner Truth",
  label_description: "",
  value: "sojourner-truth"
};
Checkbox.parameters = {
  ...Checkbox.parameters,
  docs: {
    ...Checkbox.parameters?.docs,
    source: {
      originalSource: "args => checkbox({\n  ...args\n})",
      ...Checkbox.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Checkbox"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Checkbox", 0, /* binding */ Checkbox,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/forms/checkbox/checkbox.component.js":
/***/ (function(module) {

module.exports={datum:{id:"checkbox",template:"@atoms/forms/checkbox/checkbox.twig"},w:{title:"Checkbox",description:"Checkboxes allow users to select one or more options from a list.",type:"object",required:["value","name","id"],properties:{name:{title:"Name",description:"Name",type:"string"},id:{title:"ID",description:"ID",type:"string"},label:{title:"Label Text",description:"Label Text",type:"string"},label_description:{title:"Label Description",type:"string"},value:{title:"Value",description:"Value",type:"string"},checked:{title:"Checked",description:"Checked",type:"boolean",format:"checkbox",default:!1},disabled:{title:"Disabled",description:"Disabled",type:"boolean",format:"checkbox",default:!1},tile:{title:"Tile",description:"Tile",type:"boolean",format:"checkbox",default:!1}}}};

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

/***/ "./components/atoms/forms/checkbox/checkbox.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"1247b2d2cc9946db477f1ac2e732164f283c88db29ceab39adc233006d0d87176ad99c66d301b04f7dd0e7f4d55e1b9019ffe11ec13439d679e1703959e35b71","data":[{"type":"raw","value":"<div class=\"usa-checkbox\">\n  <input\n    class=\"usa-checkbox__input ","position":{"start":0,"end":67}},{"type":"output","position":{"start":67,"end":106},"stack":[{"type":"Twig.expression.type.variable","value":"tile","match":["tile"],"position":{"start":67,"end":106}},{"type":"Twig.expression.type.string","value":"usa-checkbox__input--tile","position":{"start":67,"end":106}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":67,"end":106},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\"\n    id=\"","position":{"start":106,"end":116}},{"type":"output","position":{"start":116,"end":124},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":116,"end":124}}]},{"type":"raw","value":"\"\n    type=\"checkbox\"\n    name=\"","position":{"start":124,"end":156}},{"type":"output","position":{"start":156,"end":166},"stack":[{"type":"Twig.expression.type.variable","value":"name","match":["name"],"position":{"start":156,"end":166}}]},{"type":"raw","value":"\"\n    value=\"","position":{"start":166,"end":179}},{"type":"output","position":{"start":179,"end":190},"stack":[{"type":"Twig.expression.type.variable","value":"value","match":["value"],"position":{"start":179,"end":190}}]},{"type":"raw","value":"\"\n    ","position":{"start":190,"end":196}},{"type":"output","position":{"start":196,"end":220},"stack":[{"type":"Twig.expression.type.variable","value":"checked","match":["checked"],"position":{"start":196,"end":220}},{"type":"Twig.expression.type.string","value":"checked","position":{"start":196,"end":220}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":196,"end":220},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n    ","position":{"start":220,"end":225}},{"type":"output","position":{"start":225,"end":251},"stack":[{"type":"Twig.expression.type.variable","value":"disabled","match":["disabled"],"position":{"start":225,"end":251}},{"type":"Twig.expression.type.string","value":"disabled","position":{"start":225,"end":251}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":225,"end":251},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  />\n  <label class=\"usa-checkbox__label\" for=\"","position":{"start":251,"end":299}},{"type":"output","position":{"start":299,"end":307},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":299,"end":307}}]},{"type":"raw","value":"\">\n    ","position":{"start":307,"end":314}},{"type":"output","position":{"start":314,"end":324},"stack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"],"position":{"start":314,"end":324}}]},{"type":"raw","value":"\n    ","position":{"start":324,"end":329}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"label_description","match":["label_description"]}],"position":{"start":329,"end":355},"output":[{"type":"raw","value":"      <span class=\"usa-checkbox__label-description\">\n          ","position":{"start":356,"end":419}},{"type":"output","position":{"start":419,"end":442},"stack":[{"type":"Twig.expression.type.variable","value":"label_description","match":["label_description"],"position":{"start":419,"end":442}}]},{"type":"raw","value":"\n    </span>\n    ","position":{"start":442,"end":459}}]},"position":{"open":{"start":329,"end":355},"close":{"start":459,"end":470}}},{"type":"raw","value":"  </label>\n</div>\n\n","position":{"start":471,"end":471}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-forms-checkbox-checkbox-stories.a3fde650.iframe.bundle.js.map