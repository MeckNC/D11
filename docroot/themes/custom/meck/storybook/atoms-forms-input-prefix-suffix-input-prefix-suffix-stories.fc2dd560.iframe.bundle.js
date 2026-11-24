(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[3953],{

/***/ "./components/atoms/forms/input-prefix-suffix/input-prefix-suffix.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _input_prefix_suffix_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/forms/input-prefix-suffix/input-prefix-suffix.twig");
/* harmony import */ var _input_prefix_suffix_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_input_prefix_suffix_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _input_prefix_suffix_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/forms/input-prefix-suffix/input-prefix-suffix.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



__webpack_require__.e(/* import() */ 9379).then(__webpack_require__.bind(__webpack_require__, "./components/atoms/forms/input-prefix-suffix/input-prefix-suffix.js"));
let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_input_prefix_suffix_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Atoms/Forms/Input prefix or suffix",
  component: "Input-prefix-suffix",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Input prefix or suffix component

Source: https://designsystem.digital.gov/components/input-prefix-suffix/
`
      }
    }
  },
  argTypes: controlArgs
});
const InputPrefix = a => _input_prefix_suffix_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
InputPrefix.args = {
  label: {
    id: "example-input-prefix",
    text: "Credit card number"
  },
  prefix: {
    type: "prefix",
    icon: {
      faIcon: "credit-card",
      faStyle: "regular"
    }
  },
  inputBox: {
    id: "example-input-prefix",
    name: "example-input-prefix",
    type: "text",
    pattern: "[0-9]*",
    inputMode: "numeric"
  }
};
const InputPrefixError = a => _input_prefix_suffix_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
InputPrefixError.args = {
  label: {
    id: "example-input-prefix-error",
    text: "Credit card number (Error)"
  },
  prefix: {
    type: "prefix",
    icon: {
      faIcon: "credit-card",
      faStyle: "regular"
    }
  },
  inputBox: {
    id: "example-input-prefix-error",
    name: "example-input-prefix-error",
    type: "text",
    pattern: "[0-9]*",
    inputMode: "numeric"
  },
  error: !0
};
const InputSuffix = a => _input_prefix_suffix_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
InputSuffix.args = {
  label: {
    id: "example-input-suffix",
    text: "Weight, in pounds"
  },
  suffix: {
    type: "suffix",
    text: "lbs."
  },
  inputBox: {
    id: "example-input-suffix",
    name: "example-input-suffix",
    type: "text",
    pattern: "[0-9]*",
    inputMode: "numeric"
  }
};
InputPrefix.parameters = {
  ...InputPrefix.parameters,
  docs: {
    ...InputPrefix.parameters?.docs,
    source: {
      originalSource: "args => inputPrefixSuffix({\n  ...args\n})",
      ...InputPrefix.parameters?.docs?.source
    }
  }
};
InputPrefixError.parameters = {
  ...InputPrefixError.parameters,
  docs: {
    ...InputPrefixError.parameters?.docs,
    source: {
      originalSource: "args => inputPrefixSuffix({\n  ...args\n})",
      ...InputPrefixError.parameters?.docs?.source
    }
  }
};
InputSuffix.parameters = {
  ...InputSuffix.parameters,
  docs: {
    ...InputSuffix.parameters?.docs,
    source: {
      originalSource: "args => inputPrefixSuffix({\n  ...args\n})",
      ...InputSuffix.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["InputPrefix","InputPrefixError","InputSuffix"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "InputPrefix", 0, /* binding */ InputPrefix,
/* harmony export */   "InputPrefixError", 0, /* binding */ InputPrefixError,
/* harmony export */   "InputSuffix", 0, /* binding */ InputSuffix,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/forms/form-element/form-label.component.js":
/***/ (function(module) {

module.exports={datum:{id:"form-label",template:"@atoms/forms/form-element/form-label.twig"},schema:{title:"Form label",description:"Label for form element",type:"object",required:["id","text"],properties:{id:{title:"ID",description:"The ID of the form element that this label is for",type:"string"},text:{title:"Text",description:"Label text",type:"string"},description:{title:"Description",description:"Description text",type:"string"},error:{title:"Error",type:"boolean",format:"checkbox",default:!1},classNames:{title:"Class names",description:"Additional class names for the label",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/input-box.component.js":
/***/ (function(module) {

module.exports={datum:{id:"input-box",template:"@atoms/forms/form-element/input-box.twig"},schema:{title:"Basic input box",description:"A basic input box that is almost always not supposed to be used alone",type:"object",required:["type"],properties:{id:{title:"ID",type:"string"},name:{title:"Name",type:"string"},value:{title:"Value",description:"Value",type:"string"},type:{title:"Type",type:"string",description:"Type of the input.",default:"text",enum:["text","textarea","file","radio","range","search","email"],enumNames:["Text input","Textarea","File","Radio Button","Range","Search","Email"]},width:{title:"Width",description:"Specific width of input",type:"string",default:"",enum:["","2xs","xs","sm","md","lg","xl","2xl"],enumNames:["Default","2xs","xs","sm","md","lg","xl","2xl"]},focused:{title:"Focused",description:"Focused",type:"boolean",format:"checkbox",default:!1},minLength:{title:"Min Length",description:"Min Length",type:"number"},maxLength:{title:"Max Length",description:"Max Length",type:"number"},pattern:{title:"Regular expression pattern",type:"string"},inputMode:{title:"Data input mode",type:"string",default:"",enum:["","text","search","tel","url","email","numeric","decimal"],enumNames:["none","text","search","tel","url","email","numeric","decimal"]},classNames:{title:"Class names",description:"Additional class names for the input box",type:"string"},validationStatus:{title:"Validation status",type:"string",default:"",enum:["","error","success"],enumNames:["None","Error","Success"]},accepts:{title:"Accepted file types",description:"Accepted file types",type:"string"},multiple:{title:"Multiple",type:"boolean",format:"checkbox",default:!1},disabled:{title:"Disabled",type:"boolean",format:"checkbox",default:!1},checked:{title:"Checked",type:"boolean",format:"checkbox",default:!1},radioButtonTile:{title:"Radio button tile",type:"boolean",format:"checkbox",default:!1},rangeSlider:{title:"rangeSlider",type:"object",required:["min","max","step"],properties:{min:{title:"Min",type:"number"},max:{title:"Min",type:"number"},step:{title:"Min",type:"number"}}},dataValidate:{title:"Data Validate",type:"object",required:["dataValidateElement"],properties:{uppercase:{title:"Data Validate Uppercase",type:"string"},numerical:{title:"Data Validate Numerical",type:"string"},element:{title:"Data Validate Element",type:"string"}}}}}};

/***/ }),

/***/ "./components/atoms/forms/input-prefix-suffix/input-prefix-suffix.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const prefixSuffix=__webpack_require__("./components/atoms/forms/input-prefix-suffix/prefix-suffix.component.js"),inputBox=__webpack_require__("./components/atoms/forms/form-element/input-box.component.js"),label=__webpack_require__("./components/atoms/forms/form-element/form-label.component.js");module.exports={datum:{id:"input-prefix-suffix",template:"@atoms/forms/input-prefix-suffix/input-prefix-suffix.twig"},w:{title:"Input with prefix or suffix",description:"Input with prefix or suffix",type:"object",required:[],properties:{label:{title:"Label",type:"object",properties:label.schema.properties},prefix:{title:"Prefix",type:"object",properties:prefixSuffix.schema.properties},suffix:{title:"Suffix",type:"object",properties:prefixSuffix.schema.properties},error:{title:"Error",type:"boolean",format:"checkbox",default:!1},inputBox:{title:"Input box",type:"object",properties:inputBox.schema.properties}}}};

/***/ }),

/***/ "./components/atoms/forms/input-prefix-suffix/prefix-suffix.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const icon=__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.component.js");module.exports={datum:{id:"prefix-suffix",template:"@atoms/forms/input-prefix-suffix/prefix-suffix.twig"},schema:{title:"Prefix or suffix",description:"Prefix or suffix for an input",type:"object",required:[],properties:{type:{title:"Type",description:"Type",type:"string",default:"prefix",enum:["prefix","suffix"],enumNames:["Prefix","Suffix"]},icon:{title:"Icon",type:"object",properties:icon.schema.properties},text:{title:"Text",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/icon/icon-fa/icon-fa.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const colors=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"icon-fa",template:"@atoms/icon/icon-fa/icon-fa.twig"},schema:{title:"Fontawesome Icon",type:"object",required:["faIcon","faStyle","color"],properties:{faIcon:{title:"Fontawesome icon",description:"Look up the available icons at https://fontawesome.com/search",type:"string"},color:{title:"Color",type:"string",default:colors.highlight.enum[0],enum:colors.highlight.enum,enumNames:colors.highlight.enumNames},faSize:{title:"Size",description:"Icon size",type:"string",default:"",enum:["2xs","xs","sm","lg","2xl"]},faStyle:{title:"Fontawesome icon style",type:"string",default:"solid",enum:["solid","regular","light","thin","duotone","brands"],enumNames:["Solid","Regular","Light","Thin","Duotone","Brands"]},classNames:{title:"Additional class names",type:"string"}}},uiSchema:{color:colors.highlight.uiSchema,faIcon:{"ui:help":"Use Font Awesome icon names without the \"fa-\" or \"fa-solid-\" prefix"}}};

/***/ }),

/***/ "./components/atoms/forms/input-prefix-suffix/input-prefix-suffix.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/forms/form-element/input-box.twig");

__webpack_require__("./components/atoms/forms/input-prefix-suffix/prefix-suffix.twig");

__webpack_require__("./components/atoms/forms/form-element/form-label.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"ba316b27c7effe72ccd6d4f98a105b0d7fe46a3beeeaced4b8db2ce96231f26a8bc50fa8bee26985420e6ce85d3f2725c1a61a812248cd8ddef4f68d25ec4ec7","data":[{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"7d1a4092f48bd197a0a46a4784811c093df52bb3c6d0a720584fe870de786c131613adc04d64fea30bfbad7ca2bf98ad3f7db0571a18adf2c5511b1e74fc6fbb"}],"withStack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"]}],"position":{"start":0,"end":68}},"position":{"start":0,"end":68}},{"type":"raw","value":"<div class=\"usa-input-group ","position":{"start":69,"end":97}},{"type":"output","position":{"start":97,"end":134},"stack":[{"type":"Twig.expression.type.variable","value":"error","match":["error"],"position":{"start":97,"end":134}},{"type":"Twig.expression.type.string","value":"usa-input-group--error","position":{"start":97,"end":134}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":97,"end":134},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" usa-input-group--sm\">\n  ","position":{"start":134,"end":159}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"prefix","match":["prefix"]}],"position":{"start":159,"end":174},"output":[{"type":"raw","value":"    ","position":{"start":175,"end":179}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"ecc45f091743acbaeb29f3852b6badb623fccf94c21397dab56fb74a6bddc4c352aa17ab8b73c22ce5bd7ad1c8c869baf94466c5922b6e47367469958d98cfe7"}],"withStack":[{"type":"Twig.expression.type.variable","value":"prefix","match":["prefix"]}],"position":{"start":179,"end":258}},"position":{"start":179,"end":258}},{"type":"raw","value":"  ","position":{"start":259,"end":261}}]},"position":{"open":{"start":159,"end":174},"close":{"start":261,"end":272}}},{"type":"raw","value":"  ","position":{"start":273,"end":275}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"d847c9fae78e3f5115f09e9d0391484a71ef1cc2a877337142a4b84d6f12357df2342913c2c2fe2b3dbca05f16b762e776ff7df41f87d6b1061cb3e165bd8378"}],"withStack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"]}],"position":{"start":275,"end":345}},"position":{"start":275,"end":345}},{"type":"raw","value":"  ","position":{"start":346,"end":348}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"suffix","match":["suffix"]}],"position":{"start":348,"end":363},"output":[{"type":"raw","value":"    ","position":{"start":364,"end":368}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"ecc45f091743acbaeb29f3852b6badb623fccf94c21397dab56fb74a6bddc4c352aa17ab8b73c22ce5bd7ad1c8c869baf94466c5922b6e47367469958d98cfe7"}],"withStack":[{"type":"Twig.expression.type.variable","value":"suffix","match":["suffix"]}],"position":{"start":368,"end":447}},"position":{"start":368,"end":447}},{"type":"raw","value":"  ","position":{"start":448,"end":450}}]},"position":{"open":{"start":348,"end":363},"close":{"start":450,"end":461}}},{"type":"raw","value":"</div>\n","position":{"start":462,"end":462}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/forms/input-prefix-suffix/prefix-suffix.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"ecc45f091743acbaeb29f3852b6badb623fccf94c21397dab56fb74a6bddc4c352aa17ab8b73c22ce5bd7ad1c8c869baf94466c5922b6e47367469958d98cfe7","data":[{"type":"raw","value":"<div class=\"usa-input-","position":{"start":0,"end":22}},{"type":"output","position":{"start":22,"end":32},"stack":[{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":22,"end":32}}]},{"type":"raw","value":"\" aria-hidden=\"true\">\n  ","position":{"start":32,"end":56}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"icon","match":["icon"]}],"position":{"start":56,"end":69},"output":[{"type":"raw","value":"    ","position":{"start":70,"end":74}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.variable","value":"icon","match":["icon"]}],"position":{"start":74,"end":132}},"position":{"start":74,"end":132}},{"type":"raw","value":"  ","position":{"start":133,"end":135}}]},"position":{"open":{"start":56,"end":69},"close":{"start":135,"end":146}}},{"type":"raw","value":"  ","position":{"start":147,"end":149}},{"type":"output","position":{"start":149,"end":159},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":149,"end":159}}]},{"type":"raw","value":"\n</div>\n","position":{"start":159,"end":159}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/icon/icon-fa/icon-fa.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc","data":[{"type":"output","position":{"start":0,"end":36},"stack":[{"type":"Twig.expression.type._function","position":{"start":0,"end":36},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":0,"end":36}},{"type":"Twig.expression.type.string","value":"meck/icon-fa","position":{"start":0,"end":36}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":0,"end":36},"expression":false}]}]},{"type":"raw","value":"\n\n<i\n  class=\"meckco-fa-icon fa-","position":{"start":36,"end":68}},{"type":"output","position":{"start":68,"end":81},"stack":[{"type":"Twig.expression.type.variable","value":"faStyle","match":["faStyle"],"position":{"start":68,"end":81}}]},{"type":"raw","value":" fa-","position":{"start":81,"end":85}},{"type":"output","position":{"start":85,"end":97},"stack":[{"type":"Twig.expression.type.variable","value":"faIcon","match":["faIcon"],"position":{"start":85,"end":97}}]},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"]}],"position":{"start":97,"end":112},"output":[{"type":"raw","value":" fa-","position":{"start":112,"end":116}},{"type":"output","position":{"start":116,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"],"position":{"start":116,"end":128}}]}]},"position":{"open":{"start":97,"end":112},"close":{"start":128,"end":139}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"]}],"position":{"start":139,"end":153},"output":[{"type":"raw","value":" meckco-","position":{"start":153,"end":161}},{"type":"output","position":{"start":161,"end":172},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":161,"end":172}}]}]},"position":{"open":{"start":139,"end":153},"close":{"start":172,"end":183}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":183,"end":202},"output":[{"type":"raw","value":" ","position":{"start":202,"end":203}},{"type":"output","position":{"start":203,"end":219},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":203,"end":219}}]}]},"position":{"open":{"start":183,"end":202},"close":{"start":219,"end":230}}},{"type":"raw","value":"\"\n  aria-hidden=\"true\"\n  ","position":{"start":230,"end":255}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":255,"end":269},"output":[{"type":"raw","value":"title=\"","position":{"start":269,"end":276}},{"type":"output","position":{"start":276,"end":287},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":276,"end":287}}]},{"type":"raw","value":"\"","position":{"start":287,"end":288}}]},"position":{"open":{"start":255,"end":269},"close":{"start":288,"end":299}}},{"type":"raw","value":"></i>\n","position":{"start":300,"end":306}},{"type":"raw","value":"\n<svg class=\"meckco-fa-extlink-guard\" aria-hidden=\"true\" focusable=\"false\" width=\"0\" height=\"0\" style=\"display:none\"></svg>\n","position":{"start":588,"end":588}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-forms-input-prefix-suffix-input-prefix-suffix-stories.fc2dd560.iframe.bundle.js.map