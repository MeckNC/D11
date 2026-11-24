(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[6327],{

/***/ "./components/atoms/tag/tag.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _tag_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/tag/tag.twig");
/* harmony import */ var _tag_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_tag_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _tag_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/tag/tag.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_tag_component__WEBPACK_IMPORTED_MODULE_1__.schema);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Atoms/Tag",
  component: "Tag",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Tag component

Source: https://designsystem.digital.gov/components/tag/
`
      }
    }
  },
  argTypes: controlArgs
});
const Tag = a => _tag_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Tag.args = {
  text: "New",
  color: "primary-color-purple"
};
const BigTag = a => _tag_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
BigTag.args = {
  text: "BIG TAG",
  big: !0,
  color: "primary-color-purple"
};
Tag.parameters = {
  ...Tag.parameters,
  docs: {
    ...Tag.parameters?.docs,
    source: {
      originalSource: "args => tag({\n  ...args\n})",
      ...Tag.parameters?.docs?.source
    }
  }
};
BigTag.parameters = {
  ...BigTag.parameters,
  docs: {
    ...BigTag.parameters?.docs,
    source: {
      originalSource: "args => tag({\n  ...args\n})",
      ...BigTag.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Tag","BigTag"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "BigTag", 0, /* binding */ BigTag,
/* harmony export */   "Tag", 0, /* binding */ Tag,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/tag/tag.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const color=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"tag",template:"@atoms/tag/tag.twig"},schema:{title:"Tag",description:"A tag draws attention to new or categorized content elements.",type:"object",required:["color"],properties:{text:{title:"Tag Text",description:"Text inside the tag.",type:"string"},color:{title:"Tag color",type:"string",default:"primary-color-teal",enum:color.allBgColor.enum,enumNames:color.allBgColor.enumNames},big:{title:"Big Tag",type:"boolean",format:"checkbox",description:"Big Tag",default:!1},ariaHidden:{title:"Hidden from screen reader",type:"boolean"}}},uiSchema:{text:{"ui:autofocus":!0},ariaHidden:{"ui:widget":"hidden"},color:color.allBgColor.uiSchema}};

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

/***/ "./components/atoms/tag/tag.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"17ffc03d0242e3cbd4bef5623973c6f4e85c708ecb83cc58d1ec5305b363c9ca4e69eb0f2e28bf30b9b731f6ebb6174663d92deb2a2d5ad9a86dd527ce872f6a","data":[{"type":"raw","value":"<span class=\"usa-tag ","position":{"start":0,"end":21}},{"type":"output","position":{"start":21,"end":44},"stack":[{"type":"Twig.expression.type.variable","value":"big","match":["big"],"position":{"start":21,"end":44}},{"type":"Twig.expression.type.string","value":"usa-tag--big","position":{"start":21,"end":44}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":21,"end":44},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":44,"end":45}},{"type":"output","position":{"start":45,"end":76},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":45,"end":76}},{"type":"Twig.expression.type.string","value":"bg-meckco-","position":{"start":45,"end":76}},{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":45,"end":76}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":45,"end":76},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":76},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" ","position":{"start":76,"end":78}},{"type":"output","position":{"start":78,"end":116},"stack":[{"type":"Twig.expression.type.variable","value":"ariaHidden","match":["ariaHidden"],"position":{"start":78,"end":116}},{"type":"Twig.expression.type.string","value":"aria-hidden=\"true\"","position":{"start":78,"end":116}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":78,"end":116},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">","position":{"start":116,"end":117}},{"type":"output","position":{"start":117,"end":127},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":117,"end":127}}]},{"type":"raw","value":"</span>\n","position":{"start":127,"end":127}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-tag-tag-stories.00aef686.iframe.bundle.js.map