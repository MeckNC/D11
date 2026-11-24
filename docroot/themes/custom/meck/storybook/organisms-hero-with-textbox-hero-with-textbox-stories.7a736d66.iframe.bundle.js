(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[5770],{

/***/ "./components/organisms/hero-with-textbox/hero-with-textbox.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
// ESM COMPAT FLAG
__webpack_require__.r(__webpack_exports__);

// EXPORTS
__webpack_require__.d(__webpack_exports__, {
  HeroWithTextbox: function() { return /* binding */ HeroWithTextbox; },
  HeroWithoutTextbox: function() { return /* binding */ HeroWithoutTextbox; },
  __namedExportsOrder: function() { return /* binding */ __namedExportsOrder; },
  "default": function() { return /* binding */ hero_with_textbox_stories; }
});

// EXTERNAL MODULE: ./components/organisms/hero-with-textbox/hero-with-textbox.twig
var hero_with_textbox = __webpack_require__("./components/organisms/hero-with-textbox/hero-with-textbox.twig");
var hero_with_textbox_default = /*#__PURE__*/__webpack_require__.n(hero_with_textbox);
// EXTERNAL MODULE: ./components/organisms/hero-with-textbox/hero-with-textbox.component.js
var hero_with_textbox_component = __webpack_require__("./components/organisms/hero-with-textbox/hero-with-textbox.component.js");
// EXTERNAL MODULE: ./utils/schemaToArgs.js
var schemaToArgs = __webpack_require__("./utils/schemaToArgs.js");
;// ./images/storybook/image-styles/1408x500.png
var _1408x500_namespaceObject = __webpack_require__.p + "static/media/1408x500.08b01d3e.png";
;// ./images/storybook/image-styles/376x500.png
var _376x500_namespaceObject = __webpack_require__.p + "static/media/376x500.d8775951.png";
;// ./images/storybook/image-styles/1024x500.png
var _1024x500_namespaceObject = __webpack_require__.p + "static/media/1024x500.d77f35f0.png";
;// ./components/organisms/hero-with-textbox/hero-with-textbox.stories.js






let controlArgs = (0,schemaToArgs/* default */.A)(hero_with_textbox_component/* schema */.wQ);
/* harmony default export */ var hero_with_textbox_stories = ({
  title: "Heroes/Hero with textbox",
  component: "Hero with textbox",
  argTypes: controlArgs
});
const HeroWithTextbox = a => hero_with_textbox_default()({
  ...a
});
HeroWithTextbox.args = {
  heading: "1",
  displayHeading: "2",
  title: "Park and Recreation",
  text: "<p>Enhancing community wellness through recreation, open space, and natural resources.</p>",
  textBg: "gradient-color-purple",
  image: {
    image: {
      src: _1408x500_namespaceObject,
      alt: "hero with textbox banner alt text"
    },
    sources: [{
      srcset: _1408x500_namespaceObject + " 1x",
      media: "all and (min-width: 1024px)",
      type: "image/png"
    }, {
      srcset: _1024x500_namespaceObject + " 1x",
      media: "all and (min-width: 377px)",
      type: "image/png"
    }, {
      srcset: _376x500_namespaceObject + " 1x",
      media: "",
      type: "image/png"
    }]
  }
};
const HeroWithoutTextbox = a => hero_with_textbox_default()({
  ...a
});
HeroWithoutTextbox.args = {
  image: {
    image: {
      src: _1408x500_namespaceObject,
      alt: "hero with textbox banner alt text"
    },
    sources: [{
      srcset: _1408x500_namespaceObject + " 1x",
      media: "all and (min-width: 1024px)",
      type: "image/png"
    }, {
      srcset: _1024x500_namespaceObject + " 1x",
      media: "all and (min-width: 377px)",
      type: "image/png"
    }, {
      srcset: _376x500_namespaceObject + " 1x",
      media: "",
      type: "image/png"
    }]
  }
};
HeroWithTextbox.parameters = {
  ...HeroWithTextbox.parameters,
  docs: {
    ...HeroWithTextbox.parameters?.docs,
    source: {
      originalSource: "args => heroWithTextbox({\n  ...args\n})",
      ...HeroWithTextbox.parameters?.docs?.source
    }
  }
};
HeroWithoutTextbox.parameters = {
  ...HeroWithoutTextbox.parameters,
  docs: {
    ...HeroWithoutTextbox.parameters?.docs,
    source: {
      originalSource: "args => heroWithTextbox({\n  ...args\n})",
      ...HeroWithoutTextbox.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["HeroWithTextbox","HeroWithoutTextbox"];

/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/organisms/hero-with-textbox/hero-with-textbox.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/responsive-image.component.js").oneRequired),text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),colors=__webpack_require__("./components/00-base/colors/colors.component.js"),textProps=JSON.parse(JSON.stringify(text)).schema.properties.text;textProps.title="Text",module.exports={datum:{id:"hero-with-textbox",template:"@organisms/hero-with-textbox/hero-with-textbox.twig"},wQ:{title:"Hero with textbox",type:"object",required:["image","textBg"],properties:{heading:{title:"Title tag",type:"string",default:"1",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",type:"string"},textBg:{title:"Background",type:"string",description:"",enum:colors.allBgColor.enum,enumNames:colors.allBgColor.enumNames,default:"gradient-color-purple"},text:textProps,image:image.schema.properties.image.properties.srcref}},uiSchema:{text:text.uiSchema.text,image:image.uiSchema.image.srcref,textBg:colors.allBgColor.uiSchema},renderPreprocess:{text:text.renderPreprocess.text,image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"hero_with_textbox"}}}}};

/***/ }),

/***/ "./components/atoms/link/link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"title"}],"position":{"start":0,"end":19},"output":[{"type":"raw","value":"  ","position":{"start":20,"end":22}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"prefix","position":{"start":22,"end":40},"output":[{"type":"raw","value":"    ","position":{"start":41,"end":45}},{"type":"output","position":{"start":45,"end":126},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":45,"end":126}},{"type":"Twig.expression.type.string","value":"<div class=\"usa-dark-background padding-1 display-inline-block\">","position":{"start":45,"end":126}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":126},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":126,"end":129}}]},"position":{"open":{"start":22,"end":40},"close":{"start":129,"end":143}}},{"type":"raw","value":"  <a class=\"","position":{"start":144,"end":156}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":156,"end":178},"output":[{"type":"raw","value":"usa-link","position":{"start":178,"end":186}}]},"position":{"open":{"start":156,"end":178},"close":{"start":186,"end":200}}},{"type":"raw","value":"\"\n     href=\"","position":{"start":200,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":213,"end":227}},{"type":"Twig.expression.type.key.period","position":{"start":213,"end":227},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":227,"end":229}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":229,"end":251},"output":[{"type":"output","position":{"start":251,"end":280},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":251,"end":280}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":251,"end":280},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":251,"end":280},"precidence":16,"associativity":"rightToLeft","operator":"?"}]}]},"position":{"open":{"start":229,"end":251},"close":{"start":280,"end":294}}},{"type":"raw","value":">\n    ","position":{"start":294,"end":300}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":300,"end":320},"output":[{"type":"output","position":{"start":320,"end":336},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":320,"end":336}},{"type":"Twig.expression.type.key.period","position":{"start":320,"end":336},"key":"title"}]}]},"position":{"open":{"start":300,"end":320},"close":{"start":336,"end":350}}},{"type":"raw","value":"  </a>\n  ","position":{"start":351,"end":360}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"suffix","position":{"start":360,"end":378},"output":[{"type":"raw","value":"    ","position":{"start":379,"end":383}},{"type":"output","position":{"start":383,"end":406},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":383,"end":406}},{"type":"Twig.expression.type.string","value":"</div>","position":{"start":383,"end":406}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":383,"end":406},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":406,"end":409}}]},"position":{"open":{"start":360,"end":378},"close":{"start":409,"end":423}}}]},"position":{"open":{"start":0,"end":19},"close":{"start":424,"end":435}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/subheading/subheading.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33","data":[{"type":"raw","value":"<h","position":{"start":0,"end":2}},{"type":"output","position":{"start":2,"end":15},"stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"],"position":{"start":2,"end":15}}]},{"type":"raw","value":" class=\"","position":{"start":15,"end":23}},{"type":"output","position":{"start":23,"end":39},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":23,"end":39}}]},{"type":"raw","value":" ","position":{"start":39,"end":40}},{"type":"output","position":{"start":40,"end":94},"stack":[{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"],"position":{"start":40,"end":94}},{"type":"Twig.expression.type.string","value":"meckco-heading-","position":{"start":40,"end":94}},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"],"position":{"start":40,"end":94}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":40,"end":94},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":40,"end":94},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":94,"end":95}},{"type":"output","position":{"start":95,"end":143},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":95,"end":143}},{"type":"Twig.expression.type.string","value":" meckco-highlight ","position":{"start":95,"end":143}},{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":95,"end":143}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":95,"end":143},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":95,"end":143},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":143,"end":144}},{"type":"output","position":{"start":144,"end":202},"stack":[{"type":"Twig.expression.type.variable","value":"textAlignCenter","match":["textAlignCenter"],"position":{"start":144,"end":202}},{"type":"Twig.expression.type.string","value":"meckco-heading-text-align--center","position":{"start":144,"end":202}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":144,"end":202},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\"\n  ","position":{"start":202,"end":206}},{"type":"output","position":{"start":206,"end":224},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":206,"end":224}},{"type":"Twig.expression.type.string","value":"id=","position":{"start":206,"end":224}},{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":206,"end":224}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":206,"end":224},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":206,"end":224},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">","position":{"start":224,"end":228}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.key.period","key":"url"}],"position":{"start":228,"end":252},"output":[{"type":"raw","value":"","position":{"start":253,"end":257}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"link","expression":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.variable","value":"text","match":["text"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":257,"end":324}},"position":{"start":257,"end":324}},{"type":"raw","value":"","position":{"start":325,"end":329}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"withStack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]}],"position":{"start":329,"end":378}},"position":{"start":329,"end":378}},{"type":"raw","value":"","position":{"start":379,"end":381}}]},"position":{"open":{"start":228,"end":252},"close":{"start":381,"end":400}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"]}],"position":{"start":381,"end":400},"output":[{"type":"raw","value":"","position":{"start":401,"end":405}},{"type":"output","position":{"start":405,"end":415},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":405,"end":415}}]},{"type":"raw","value":"","position":{"start":415,"end":418}}]},"position":{"open":{"start":381,"end":400},"close":{"start":418,"end":431}}},{"type":"raw","value":"</h","position":{"start":432,"end":435}},{"type":"output","position":{"start":435,"end":448},"stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"],"position":{"start":435,"end":448}}]},{"type":"raw","value":">\n","position":{"start":448,"end":448}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/text/text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017","data":[{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":0,"end":19},"output":[{"type":"raw","value":"  <div>\n    ","position":{"start":20,"end":32}},{"type":"output","position":{"start":32,"end":46},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":32,"end":46}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":32,"end":46}}]},{"type":"raw","value":"\n  </div>\n","position":{"start":46,"end":56}}]},"position":{"open":{"start":0,"end":19},"close":{"start":56,"end":70}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/hero-with-textbox/hero-with-textbox.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/atoms/image/responsive-image.twig");

__webpack_require__("./components/templates/section/one/_one.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"81871b8debea1ec1b2d5ec7bfffa2fe31628ebf30f5c970262710afdc8e2a2296f697492bdb3fb38bfa550d88d7adf5142a50d06b2145f88370819113ee41dd4","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"bgColor","expression":[{"type":"Twig.expression.type.string","value":""}],"position":{"start":49,"end":71}},"position":{"start":49,"end":71}},{"type":"raw","value":"\n","position":{"start":72,"end":73}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":73,"end":103},"output":[{"type":"raw","value":"  <section class=\"hero-with-textbox\">\n    ","position":{"start":104,"end":146}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"image","position":{"start":146,"end":163},"output":[{"type":"raw","value":"      ","position":{"start":164,"end":170}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.subexpression.end","value":")","match":[")"],"expression":true,"params":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":170,"end":250}},"position":{"start":170,"end":250}},{"type":"raw","value":"      ","position":{"start":251,"end":257}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3b6ed047809e948852db65354774c4f58a696434f9f2b27da693fe6ab9e95748ab822628ac8fed9a184f710786f0379b3bb462998375d115b64b7c0311f5a0cd"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":257,"end":323}},"position":{"start":257,"end":323}},{"type":"raw","value":"    ","position":{"start":324,"end":328}}]},"position":{"open":{"start":146,"end":163},"close":{"start":328,"end":342}}},{"type":"raw","value":"    ","position":{"start":343,"end":347}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"]},{"type":"Twig.expression.type.test","filter":"empty","modifier":"not"}],"position":{"start":347,"end":373},"output":[{"type":"raw","value":"      <div class=\"hero-with-textbox__content bg-meckco-","position":{"start":374,"end":429}},{"type":"output","position":{"start":429,"end":441},"stack":[{"type":"Twig.expression.type.variable","value":"textBg","match":["textBg"],"position":{"start":429,"end":441}}]},{"type":"raw","value":"\">\n        ","position":{"start":441,"end":452}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"1"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"classNames"},{"type":"Twig.expression.type.string","value":"hero-with-textbox__heading"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":452,"end":643}},"position":{"start":452,"end":643}},{"type":"raw","value":"        ","position":{"start":644,"end":652}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"text","match":["text"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":652,"end":712}},"position":{"start":652,"end":712}},{"type":"raw","value":"      </div>\n    ","position":{"start":713,"end":730}}]},"position":{"open":{"start":347,"end":373},"close":{"start":730,"end":741}}},{"type":"raw","value":"  </section>\n","position":{"start":742,"end":755}}]},"position":{"open":{"start":73,"end":103},"close":{"start":755,"end":769}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/templates/section/_section.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"2a539516953fd874ec07bf18c51a92abd636d4d8c5bab527497e9069716517ab0c95998d2723241c76d1c14af5653d9116f14b7af99999d13cc21cf821b0bf3a","data":[{"type":"raw","value":"<div class=\"grid-container usa-section meckco-layout--column\n","position":{"start":0,"end":61}},{"type":"output","position":{"start":61,"end":96},"stack":[{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":61,"end":96}},{"type":"Twig.expression.type.string","value":"bg-meckco-","position":{"start":61,"end":96}},{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":61,"end":96}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":61,"end":96},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":61,"end":96},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":96,"end":97}},{"type":"output","position":{"start":97,"end":162},"stack":[{"type":"Twig.expression.type.variable","value":"outerSpacing","match":["outerSpacing"],"position":{"start":97,"end":162}},{"type":"Twig.expression.type.string","value":"meckco-section--spacing-outer-","position":{"start":97,"end":162}},{"type":"Twig.expression.type.variable","value":"outerSpacing","match":["outerSpacing"],"position":{"start":97,"end":162}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":97,"end":162},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":97,"end":162},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":162,"end":163}},{"type":"output","position":{"start":163,"end":228},"stack":[{"type":"Twig.expression.type.variable","value":"innerSpacing","match":["innerSpacing"],"position":{"start":163,"end":228}},{"type":"Twig.expression.type.string","value":"meckco-section--spacing-inner-","position":{"start":163,"end":228}},{"type":"Twig.expression.type.variable","value":"innerSpacing","match":["innerSpacing"],"position":{"start":163,"end":228}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":163,"end":228},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":163,"end":228},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n    ","position":{"start":228,"end":235}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":235,"end":253},"output":[{"type":"raw","value":"    ","position":{"start":254,"end":258}}]},"position":{"open":{"start":235,"end":253},"close":{"start":258,"end":272}}},{"type":"raw","value":"</div>\n","position":{"start":273,"end":273}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/templates/section/one/_one.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/templates/section/_section.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"2a539516953fd874ec07bf18c51a92abd636d4d8c5bab527497e9069716517ab0c95998d2723241c76d1c14af5653d9116f14b7af99999d13cc21cf821b0bf3a"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":50,"end":69},"output":[{"type":"raw","value":"  ","position":{"start":70,"end":72}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_prefix","position":{"start":72,"end":97},"output":[]},"position":{"open":{"start":72,"end":97},"close":{"start":97,"end":125}}},{"type":"raw","value":"    <div class=\"grid-row grid-gap\">\n      <div class=\"grid-col inner-children\">\n      ","position":{"start":126,"end":212}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":212,"end":242},"output":[]},"position":{"open":{"start":212,"end":242},"close":{"start":242,"end":256}}},{"type":"raw","value":"      </div>\n    </div>\n  ","position":{"start":257,"end":283}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_suffix","position":{"start":283,"end":308},"output":[]},"position":{"open":{"start":283,"end":308},"close":{"start":308,"end":336}}}]},"position":{"open":{"start":50,"end":69},"close":{"start":337,"end":351}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-hero-with-textbox-hero-with-textbox-stories.7a736d66.iframe.bundle.js.map