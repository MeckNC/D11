(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[6837],{

/***/ "./components/atoms/forms/dropdown/dropdown.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _dropdown_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/forms/dropdown/dropdown.twig");
/* harmony import */ var _dropdown_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_dropdown_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _dropdown_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/forms/dropdown/dropdown.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_dropdown_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Atoms/Forms/Dropdown",
  component: "Dropdown",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Dropdown component

Source: https://designsystem.digital.gov/components/dropdown/
`
      }
    }
  },
  argTypes: controlArgs
});
const Dropdown = a => _dropdown_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Dropdown.args = {
  label: {
    id: "options",
    text: "Dropdown label"
  },
  selectList: {
    name: "options",
    id: "options",
    options: [{
      text: "-Select-"
    }, {
      text: "Option A",
      value: "a"
    }, {
      text: "Option B",
      value: "b"
    }, {
      text: "Option C",
      value: "c"
    }]
  }
};
Dropdown.parameters = {
  ...Dropdown.parameters,
  docs: {
    ...Dropdown.parameters?.docs,
    source: {
      originalSource: "args => dropdown({\n  ...args\n})",
      ...Dropdown.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Dropdown"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Dropdown", 0, /* binding */ Dropdown,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/forms/dropdown/dropdown.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const label=__webpack_require__("./components/atoms/forms/form-element/form-label.component.js"),selectlist=__webpack_require__("./components/atoms/forms/form-element/select-list.component.js");module.exports={datum:{id:"dropdown",template:"@atoms/forms/dropdown/dropdown.twig"},w:{title:"Dropdown",description:"A dropdown allow users to select one option from a temporary modal menu.",type:"object",required:["label","selectlist"],properties:{label:label.schema.properties,selectList:selectlist.schema.properties}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/form-label.component.js":
/***/ (function(module) {

module.exports={datum:{id:"form-label",template:"@atoms/forms/form-element/form-label.twig"},schema:{title:"Form label",description:"Label for form element",type:"object",required:["id","text"],properties:{id:{title:"ID",description:"The ID of the form element that this label is for",type:"string"},text:{title:"Text",description:"Label text",type:"string"},description:{title:"Description",description:"Description text",type:"string"},error:{title:"Error",type:"boolean",format:"checkbox",default:!1},classNames:{title:"Class names",description:"Additional class names for the label",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/select-list.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const option=__webpack_require__("./components/atoms/forms/form-element/select-option.component.js");module.exports={datum:{id:"select-option",template:"@atoms/forms/form-element/select-option.twig"},schema:{title:"Text Input",description:"A text input allows users to enter any combination of letters, numbers, or symbols. Text input boxes can span single or multiple lines.",type:"object",required:["name","id","options"],properties:{name:{title:"Name",type:"string"},id:{title:"ID",type:"string"},options:{title:"Select options",description:"Select options",type:"array",minItems:1,items:{title:"option",type:"object",properties:option.schema.properties}}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/select-option.component.js":
/***/ (function(module) {

module.exports={datum:{id:"select-option",template:"@atoms/forms/form-element/select-option.twig"},schema:{title:"Select option",description:"Select option",type:"object",required:["text"],properties:{text:{title:"Text",description:"Option text",type:"string"},value:{title:"Value",description:"Option value",type:"string"}}}};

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

/***/ "./components/atoms/forms/dropdown/dropdown.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/forms/form-element/select-list.twig");

__webpack_require__("./components/atoms/forms/form-element/form-label.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"184dd5e461e4b971c3f5eb4836519a3c2c4213067eb23f612b4a712d6cec016e555a79143d8b65f764634a995b9c84a8fddca9ace379f872698c6d128e92c47c","data":[{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"7d1a4092f48bd197a0a46a4784811c093df52bb3c6d0a720584fe870de786c131613adc04d64fea30bfbad7ca2bf98ad3f7db0571a18adf2c5511b1e74fc6fbb"}],"withStack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"]}],"position":{"start":0,"end":68}},"position":{"start":0,"end":68}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"82e49f627d36ba87945f018bd6639725aaf9f2334d3b447400e44f32cf7e50b95fdd00e71352f25168cc03d5126a8edddf994c5ca4ce47ef3431a56f1cb67476"}],"withStack":[{"type":"Twig.expression.type.variable","value":"selectList","match":["selectList"]}],"position":{"start":69,"end":143}},"position":{"start":69,"end":143}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/forms/form-element/form-label.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"7d1a4092f48bd197a0a46a4784811c093df52bb3c6d0a720584fe870de786c131613adc04d64fea30bfbad7ca2bf98ad3f7db0571a18adf2c5511b1e74fc6fbb","data":[{"type":"raw","value":"<label class=\"usa-label ","position":{"start":0,"end":24}},{"type":"output","position":{"start":24,"end":54},"stack":[{"type":"Twig.expression.type.variable","value":"error","match":["error"],"position":{"start":24,"end":54}},{"type":"Twig.expression.type.string","value":"usa-label--error","position":{"start":24,"end":54}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":24,"end":54},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":54,"end":55}},{"type":"output","position":{"start":55,"end":71},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":55,"end":71}}]},{"type":"raw","value":"\" for=\"","position":{"start":71,"end":78}},{"type":"output","position":{"start":78,"end":86},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":78,"end":86}}]},{"type":"raw","value":"\">\n  ","position":{"start":86,"end":91}},{"type":"output","position":{"start":91,"end":101},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":91,"end":101}}]},{"type":"raw","value":"\n  ","position":{"start":101,"end":104}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"description","match":["description"]}],"position":{"start":104,"end":124},"output":[{"type":"raw","value":"  <span class=\"usa-checkbox__label-description\">","position":{"start":125,"end":173}},{"type":"output","position":{"start":173,"end":190},"stack":[{"type":"Twig.expression.type.variable","value":"description","match":["description"],"position":{"start":173,"end":190}}]},{"type":"raw","value":"</span>\n  ","position":{"start":190,"end":200}}]},"position":{"open":{"start":104,"end":124},"close":{"start":200,"end":211}}},{"type":"raw","value":"</label>\n","position":{"start":212,"end":212}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/forms/form-element/select-list.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/forms/form-element/select-option.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"82e49f627d36ba87945f018bd6639725aaf9f2334d3b447400e44f32cf7e50b95fdd00e71352f25168cc03d5126a8edddf994c5ca4ce47ef3431a56f1cb67476","data":[{"type":"raw","value":"<select class=\"usa-select\" name=\"","position":{"start":0,"end":33}},{"type":"output","position":{"start":33,"end":43},"stack":[{"type":"Twig.expression.type.variable","value":"name","match":["name"],"position":{"start":33,"end":43}}]},{"type":"raw","value":"\" id=\"","position":{"start":43,"end":49}},{"type":"output","position":{"start":49,"end":57},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":49,"end":57}}]},{"type":"raw","value":"\">\n  ","position":{"start":57,"end":62}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"option","expression":[{"type":"Twig.expression.type.variable","value":"options","match":["options"]}],"position":{"start":62,"end":89},"output":[{"type":"raw","value":"    ","position":{"start":90,"end":94}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8d88b2f02762f75e41000966bae1018de08be714e3009e8f34f09e3dd4d31659919c2e10497176482d42304387cff7c26e8f59c9671cd76bccfd1f27b534d8b1"}],"withStack":[{"type":"Twig.expression.type.variable","value":"option","match":["option"]}],"position":{"start":94,"end":166}},"position":{"start":94,"end":166}},{"type":"raw","value":"  ","position":{"start":167,"end":169}}]},"position":{"open":{"start":62,"end":89},"close":{"start":169,"end":181}}},{"type":"raw","value":"</select>\n","position":{"start":182,"end":182}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/forms/form-element/select-option.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8d88b2f02762f75e41000966bae1018de08be714e3009e8f34f09e3dd4d31659919c2e10497176482d42304387cff7c26e8f59c9671cd76bccfd1f27b534d8b1","data":[{"type":"raw","value":"<option value","position":{"start":0,"end":13}},{"type":"output","position":{"start":13,"end":39},"stack":[{"type":"Twig.expression.type.variable","value":"value","match":["value"],"position":{"start":13,"end":39}},{"type":"Twig.expression.type.string","value":"=\"","position":{"start":13,"end":39}},{"type":"Twig.expression.type.variable","value":"value","match":["value"],"position":{"start":13,"end":39}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":13,"end":39},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":13,"end":39}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":13,"end":39},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":13,"end":39},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">","position":{"start":39,"end":40}},{"type":"output","position":{"start":40,"end":50},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":40,"end":50}}]},{"type":"raw","value":"</option>\n","position":{"start":50,"end":50}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-forms-dropdown-dropdown-stories.70d9e605.iframe.bundle.js.map