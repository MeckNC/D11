(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[5512],{

/***/ "./components/molecules/card-icon-text/card-icon-text.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _card_icon_text_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/card-icon-text/card-icon-text.twig");
/* harmony import */ var _card_icon_text_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_card_icon_text_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/card-icon-text/_demo-extlink.twig");
/* harmony import */ var _demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _card_icon_text_component__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./components/molecules/card-icon-text/card-icon-text.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./utils/schemaToArgs.js");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_3__/* ["default"] */ .A)(_card_icon_text_component__WEBPACK_IMPORTED_MODULE_2__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Cards/Icon text",
  component: "Icon text",
  parameters: {
    docs: {
      description: {
        component: ``
      }
    }
  },
  argTypes: controlArgs
});
const Card = a => _card_icon_text_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Card.args = {
  highlight: "secondary-color-blue",
  icon: {
    faIcon: "phone",
    faStyle: "light",
    color: "primary-color-poppy-red"
  },
  link: {
    link: {
      title: "Contact Us",
      url: "#"
    },
    target: "_blank"
  }
};
const ExternalLinkCard = a => _demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1___default()({
  ...a
});
ExternalLinkCard.args = {
  highlight: "secondary-color-blue",
  icon: {
    faIcon: "phone",
    faStyle: "light",
    color: "primary-color-poppy-red"
  },
  link: {
    link: {
      title: "Contact Us",
      url: "#"
    },
    target: "_blank"
  }
};
Card.parameters = {
  ...Card.parameters,
  docs: {
    ...Card.parameters?.docs,
    source: {
      originalSource: "args => card({\n  ...args\n})",
      ...Card.parameters?.docs?.source
    }
  }
};
ExternalLinkCard.parameters = {
  ...ExternalLinkCard.parameters,
  docs: {
    ...ExternalLinkCard.parameters?.docs,
    source: {
      originalSource: "args => extLinkDemo({\n  ...args\n})",
      ...ExternalLinkCard.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Card","ExternalLinkCard"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Card", 0, /* binding */ Card,
/* harmony export */   "ExternalLinkCard", 0, /* binding */ ExternalLinkCard,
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

/***/ "./components/atoms/icon/icon-fa/icon-fa.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const colors=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"icon-fa",template:"@atoms/icon/icon-fa/icon-fa.twig"},schema:{title:"Fontawesome Icon",type:"object",required:["faIcon","faStyle","color"],properties:{faIcon:{title:"Fontawesome icon",description:"Look up the available icons at https://fontawesome.com/search",type:"string"},color:{title:"Color",type:"string",default:colors.highlight.enum[0],enum:colors.highlight.enum,enumNames:colors.highlight.enumNames},faSize:{title:"Size",description:"Icon size",type:"string",default:"",enum:["2xs","xs","sm","lg","2xl"]},faStyle:{title:"Fontawesome icon style",type:"string",default:"solid",enum:["solid","regular","light","thin","duotone","brands"],enumNames:["Solid","Regular","Light","Thin","Duotone","Brands"]},classNames:{title:"Additional class names",type:"string"}}},uiSchema:{color:colors.highlight.uiSchema,faIcon:{"ui:help":"Use Font Awesome icon names without the \"fa-\" or \"fa-solid-\" prefix"}}};

/***/ }),

/***/ "./components/atoms/link/link.component.js":
/***/ (function(module) {

module.exports={datum:{title:"Link",id:"link",template:"@atoms/link/link.twig"},schema:{title:"Link",type:"object",required:["link"],properties:{link:{title:"Link",type:"object",properties:{url:{type:"string"},entity:{type:"object"},title:{type:"string"}},$filters:{$func:"link",$vars:{target_type:"node",handler:"default",handler_settings:{target_bundles:null,sort:{field:"_none",direction:"ASC"}}}}},target:{title:"Target",type:"string",enum:["_blank","_self","_top","_parent"],enumNames:["New window","Same window","Top window","Parent window"],default:"_self"}}},uiSchema:{link:{"ui:field":"link"}},renderPreprocess:{link:{$plugins:{$plugin:"link"}}}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

/***/ }),

/***/ "./components/molecules/card-icon-text/card-icon-text.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const icon=__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.component.js"),link=(__webpack_require__("./components/atoms/link/link.component.js").requiredTitleAndURL),highlight=__webpack_require__("./components/atoms/highlight/highlight.component.js");module.exports={datum:{id:"card-icon-text",template:"@molecules/card-icon-text/card-icon-text.twig"},wQ:{title:"Icon text",type:"object",required:[],properties:{highlight:{title:"Highlight",type:["string","null"],enum:highlight.schema.properties.color.enum,enumNames:highlight.schema.properties.color.enumNames,default:highlight.schema.properties.color.enum[0]},icon:{title:"Icon",type:"object",required:["color"],properties:{faIcon:icon.schema.properties.faIcon,faStyle:icon.schema.properties.faStyle,color:icon.schema.properties.color}},link:link.schema}},uiSchema:{link:{link:link.uiSchema.link},highlight:highlight.uiSchema.color,icon:icon.uiSchema},renderPreprocess:{link:{link:link.renderPreprocess.link}}};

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

/***/ "./components/atoms/icon/icon-fa/icon-fa.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc","data":[{"type":"output","position":{"start":0,"end":36},"stack":[{"type":"Twig.expression.type._function","position":{"start":0,"end":36},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":0,"end":36}},{"type":"Twig.expression.type.string","value":"meck/icon-fa","position":{"start":0,"end":36}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":0,"end":36},"expression":false}]}]},{"type":"raw","value":"\n\n<i\n  class=\"meckco-fa-icon fa-","position":{"start":36,"end":68}},{"type":"output","position":{"start":68,"end":81},"stack":[{"type":"Twig.expression.type.variable","value":"faStyle","match":["faStyle"],"position":{"start":68,"end":81}}]},{"type":"raw","value":" fa-","position":{"start":81,"end":85}},{"type":"output","position":{"start":85,"end":97},"stack":[{"type":"Twig.expression.type.variable","value":"faIcon","match":["faIcon"],"position":{"start":85,"end":97}}]},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"]}],"position":{"start":97,"end":112},"output":[{"type":"raw","value":" fa-","position":{"start":112,"end":116}},{"type":"output","position":{"start":116,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"],"position":{"start":116,"end":128}}]}]},"position":{"open":{"start":97,"end":112},"close":{"start":128,"end":139}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"]}],"position":{"start":139,"end":153},"output":[{"type":"raw","value":" meckco-","position":{"start":153,"end":161}},{"type":"output","position":{"start":161,"end":172},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":161,"end":172}}]}]},"position":{"open":{"start":139,"end":153},"close":{"start":172,"end":183}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":183,"end":202},"output":[{"type":"raw","value":" ","position":{"start":202,"end":203}},{"type":"output","position":{"start":203,"end":219},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":203,"end":219}}]}]},"position":{"open":{"start":183,"end":202},"close":{"start":219,"end":230}}},{"type":"raw","value":"\"\n  aria-hidden=\"true\"\n  ","position":{"start":230,"end":255}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":255,"end":269},"output":[{"type":"raw","value":"title=\"","position":{"start":269,"end":276}},{"type":"output","position":{"start":276,"end":287},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":276,"end":287}}]},{"type":"raw","value":"\"","position":{"start":287,"end":288}}]},"position":{"open":{"start":255,"end":269},"close":{"start":288,"end":299}}},{"type":"raw","value":"></i>\n","position":{"start":300,"end":306}},{"type":"raw","value":"\n<svg class=\"meckco-fa-extlink-guard\" aria-hidden=\"true\" focusable=\"false\" width=\"0\" height=\"0\" style=\"display:none\"></svg>\n","position":{"start":588,"end":588}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/card-icon-text/_demo-extlink.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"61f2dbdba202b63a530acfbd137d255156d9f87825e6870d3ec7a34542df0893a64cbb90a678c06af1fac627388778c80e8823e8733120de101938277d2ca1a9","data":[{"type":"raw","value":"\n<div class=\"icon-text\">\n  <div class=\"icon-text--content\">\n    <a class=\"ext\" href=\"","position":{"start":60,"end":145}},{"type":"output","position":{"start":145,"end":162},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":145,"end":162}},{"type":"Twig.expression.type.key.period","position":{"start":145,"end":162},"key":"link"},{"type":"Twig.expression.type.key.period","position":{"start":145,"end":162},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":162,"end":164}},{"type":"output","position":{"start":164,"end":204},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":164,"end":204}},{"type":"Twig.expression.type.key.period","position":{"start":164,"end":204},"key":"target"},{"type":"Twig.expression.type.string","value":"target=","position":{"start":164,"end":204}},{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":164,"end":204}},{"type":"Twig.expression.type.key.period","position":{"start":164,"end":204},"key":"target"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":164,"end":204},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":164,"end":204},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n      <div class=\"icon-text__card\">\n        <div class=\"icon-text__card-icon\">\n          ","position":{"start":204,"end":295}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.variable","value":"icon","match":["icon"]}],"position":{"start":295,"end":358}},"position":{"start":295,"end":358}},{"type":"raw","value":"        </div>\n        <div class=\"icon-text__card-body meckco-highlight ","position":{"start":359,"end":432}},{"type":"output","position":{"start":432,"end":447},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":432,"end":447}}]},{"type":"raw","value":"\">\n          ","position":{"start":447,"end":460}},{"type":"output","position":{"start":460,"end":479},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":460,"end":479}},{"type":"Twig.expression.type.key.period","position":{"start":460,"end":479},"key":"link"},{"type":"Twig.expression.type.key.period","position":{"start":460,"end":479},"key":"title"}]},{"type":"raw","value":"\n        </div>\n      </div>\n      <span class=\"fa-ext extlink\" style=\"position: absolute;\n        top: .75rem;\n        right: 0.75rem;\"><svg class=\"svg-inline--fa fa-arrow-up-right-from-square\" aria-label=\"(link is external)\" aria-hidden=\"true\" focusable=\"false\" data-prefix=\"fas\" data-icon=\"arrow-up-right-from-square\" role=\"img\" xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 512 512\" data-fa-i2svg=\"\"><path fill=\"currentColor\" d=\"M384 320c-17.67 0-32 14.33-32 32v96H64V160h96c17.67 0 32-14.32 32-32s-14.33-32-32-32L64 96c-35.35 0-64 28.65-64 64V448c0 35.34 28.65 64 64 64h288c35.35 0 64-28.66 64-64v-96C416 334.3 401.7 320 384 320zM502.6 9.367C496.8 3.578 488.8 0 480 0h-160c-17.67 0-31.1 14.32-31.1 31.1c0 17.67 14.32 31.1 31.99 31.1h82.75L178.7 290.7c-12.5 12.5-12.5 32.76 0 45.26C191.2 348.5 211.5 348.5 224 336l224-226.8V192c0 17.67 14.33 31.1 31.1 31.1S512 209.7 512 192V31.1C512 23.16 508.4 15.16 502.6 9.367z\"></path></svg><!-- <span class=\"fa-solid fa-arrow-up-right-from-square\" aria-label=\"(link is external)\"></span> --></span>\n    </a>\n  </div>\n</div>\n","position":{"start":479,"end":479}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/card-icon-text/card-icon-text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"651537e40e74e0b45f04d4671fcb2973b971721140ae5560a2edff6a848e1e4edcbcb305f6a2af3c1e46ee9e3b4868b8fbc4b6345593d3c5055020062dba3531","data":[{"type":"raw","value":"<div class=\"icon-text\">\n  <div class=\"icon-text--content\">\n    <a href=\"","position":{"start":0,"end":72}},{"type":"output","position":{"start":72,"end":89},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":72,"end":89}},{"type":"Twig.expression.type.key.period","position":{"start":72,"end":89},"key":"link"},{"type":"Twig.expression.type.key.period","position":{"start":72,"end":89},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":89,"end":91}},{"type":"output","position":{"start":91,"end":131},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":91,"end":131}},{"type":"Twig.expression.type.key.period","position":{"start":91,"end":131},"key":"target"},{"type":"Twig.expression.type.string","value":"target=","position":{"start":91,"end":131}},{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":91,"end":131}},{"type":"Twig.expression.type.key.period","position":{"start":91,"end":131},"key":"target"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":91,"end":131},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":91,"end":131},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n      <div class=\"icon-text__card bg-meckco-color-white\">\n        <div class=\"icon-text__card-icon\">\n          ","position":{"start":131,"end":244}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.variable","value":"icon","match":["icon"]}],"position":{"start":244,"end":307}},"position":{"start":244,"end":307}},{"type":"raw","value":"        </div>\n        <div class=\"icon-text__card-body meckco-highlight ","position":{"start":308,"end":381}},{"type":"output","position":{"start":381,"end":396},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":381,"end":396}}]},{"type":"raw","value":"\">\n          ","position":{"start":396,"end":409}},{"type":"output","position":{"start":409,"end":428},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":409,"end":428}},{"type":"Twig.expression.type.key.period","position":{"start":409,"end":428},"key":"link"},{"type":"Twig.expression.type.key.period","position":{"start":409,"end":428},"key":"title"}]},{"type":"raw","value":"\n        </div>\n      </div>\n    </a>\n  </div>\n</div>\n","position":{"start":428,"end":428}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-card-icon-text-card-icon-text-stories.b7168c1e.iframe.bundle.js.map