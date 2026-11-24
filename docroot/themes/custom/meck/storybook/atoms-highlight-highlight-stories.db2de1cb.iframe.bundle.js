(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[8015],{

/***/ "./components/atoms/highlight/highlight.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/highlight/demo.twig");
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_demo_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _highlight_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/highlight/highlight.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_highlight_component__WEBPACK_IMPORTED_MODULE_1__.schema);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Atoms/Highlight",
  component: "Highlight",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const Default = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  color: "secondary-color-green"
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => highlight({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/highlight/highlight.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const colors=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"highlight",template:"@atoms/highlight/highlight.twig"},schema:{title:"Highlight",type:"object",required:["color"],properties:{color:{title:"Color",type:["string","null"],enum:colors.highlight.enum,enumNames:colors.highlight.enumNames}}},uiSchema:{color:colors.highlight.uiSchema},renderPreprocess:{}};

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

/***/ "./components/00-base/placeholder/_placeholder.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922","data":[{"type":"raw","value":"<div class=\"datum-placeholder ","position":{"start":0,"end":30}},{"type":"output","position":{"start":30,"end":65},"stack":[{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":30,"end":65}},{"type":"Twig.expression.type.string","value":"bg-meckco-","position":{"start":30,"end":65}},{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":30,"end":65}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":30,"end":65},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":30,"end":65},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":65,"end":66}},{"type":"output","position":{"start":66,"end":102},"stack":[{"type":"Twig.expression.type.variable","value":"textColor","match":["textColor"],"position":{"start":66,"end":102}},{"type":"Twig.expression.type.string","value":"meckco-","position":{"start":66,"end":102}},{"type":"Twig.expression.type.variable","value":"textColor","match":["textColor"],"position":{"start":66,"end":102}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":66,"end":102},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":66,"end":102},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n  ","position":{"start":102,"end":107}},{"type":"output","position":{"start":107,"end":149},"stack":[{"type":"Twig.expression.type.variable","value":"place_holder","match":["place_holder"],"position":{"start":107,"end":149}},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"position":{"start":107,"end":149},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":107,"end":149}},{"type":"Twig.expression.type.string","value":"Place holder","position":{"start":107,"end":149}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":107,"end":149},"expression":false}]}]},{"type":"raw","value":"\n</div>\n","position":{"start":149,"end":149}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/highlight/demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/00-base/placeholder/_placeholder.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"2c432c332fb05dc85dd751df5f058b2574ea34e6209d291f0ed49ded32fdcaeb05cb85601f3f734ec4f0701186bd86c1ad4e4c4690ffdd030d7092eb472e9223","data":[{"type":"raw","value":"<div class=\"meckco-highlight ","position":{"start":0,"end":29}},{"type":"output","position":{"start":29,"end":40},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":29,"end":40}}]},{"type":"raw","value":" storybook-above\">\n  ","position":{"start":40,"end":61}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"place_holder"},{"type":"Twig.expression.type.string","value":"Highlight above"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":61,"end":151}},"position":{"start":61,"end":151}},{"type":"raw","value":"</div>\n\n<div class=\"meckco-highlight ","position":{"start":152,"end":189}},{"type":"output","position":{"start":189,"end":200},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":189,"end":200}}]},{"type":"raw","value":" storybook-below\">\n  ","position":{"start":200,"end":221}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"place_holder"},{"type":"Twig.expression.type.string","value":"Highlight below"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":221,"end":311}},"position":{"start":221,"end":311}},{"type":"raw","value":"</div>\n\n<div class=\"meckco-highlight ","position":{"start":312,"end":349}},{"type":"output","position":{"start":349,"end":360},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":349,"end":360}}]},{"type":"raw","value":" storybook-left\">\n  ","position":{"start":360,"end":380}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"place_holder"},{"type":"Twig.expression.type.string","value":"Highlight left"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":380,"end":469}},"position":{"start":380,"end":469}},{"type":"raw","value":"</div>\n\n<div class=\"meckco-highlight ","position":{"start":470,"end":507}},{"type":"output","position":{"start":507,"end":518},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":507,"end":518}}]},{"type":"raw","value":" storybook-right\">\n  ","position":{"start":518,"end":539}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"place_holder"},{"type":"Twig.expression.type.string","value":"Highlight right"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":539,"end":630}},"position":{"start":539,"end":630}},{"type":"raw","value":"</div>\n\n","position":{"start":631,"end":631}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-highlight-highlight-stories.db2de1cb.iframe.bundle.js.map