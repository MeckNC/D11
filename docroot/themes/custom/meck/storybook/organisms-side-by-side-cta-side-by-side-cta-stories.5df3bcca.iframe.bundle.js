(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[5824],{

/***/ "./components/organisms/side-by-side-cta/side-by-side-cta.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _side_by_side_cta_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/side-by-side-cta/side-by-side-cta.twig");
/* harmony import */ var _side_by_side_cta_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_side_by_side_cta_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _side_by_side_cta_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/side-by-side-cta/side-by-side-cta.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_seal_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/seal.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_side_by_side_cta_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Side by sides/Side by side cta",
  component: "Side by side cta",
  parameters: {
    docs: {
      description: {
        component: ``
      }
    }
  },
  argTypes: controlArgs
});
let topText = "<p>We are here to answer your questions</p>",
  bottomText = "<p>Code Enforcements Customer Service Center: 980-314-CODE (2633)</p>";
const Default = a => _side_by_side_cta_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  background: "faded-purple",
  tag: "Service",
  tagBackground: "primary-color-purple",
  left: {
    image: {
      src: _images_seal_png__WEBPACK_IMPORTED_MODULE_3__,
      alt: "Some example alt text"
    },
    leftText: "<p>Subscribe below to our Code Enforcement newsletter or to access your subscriber preferences</p>",
    button: {
      link: {
        url: "#",
        title: "Join Us"
      },
      target: "_blank"
    }
  },
  right: {
    heading: "3",
    displayHeading: "4",
    header: "Reach out to us!",
    topText: "<p>We are here to answer your questions</p>",
    bottomText: bottomText,
    highlight: "primary-color-poppy-red",
    button: {
      link: {
        url: "#",
        title: "Contact Us"
      }
    }
  }
};
const LongText = a => _side_by_side_cta_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
LongText.args = {
  background: "color-faded-purple",
  tag: "Service",
  tagBackground: "primary-color-purple",
  left: {
    image: {
      src: _images_seal_png__WEBPACK_IMPORTED_MODULE_3__,
      alt: "Some example alt text"
    },
    leftText: "<p>Subscribe below to our Code Enforcement newsletter or to access your subscriber preferences</p>",
    button: {
      link: {
        url: "#",
        title: "Join Us"
      }
    }
  },
  right: {
    header: "Reach out to us!",
    topText: "<p>We are here to answer your questions</p>",
    bottomText: "<p>Morbi mollis tellus ac sapien. Nulla neque dolor, sagittis eget, iaculis quis, molestie non, velit. Phasellus magna. Nam eget dui. Duis arcu tortor, suscipit eget, imperdiet nec, imperdiet iaculis, ipsum.<br><br>Duis arcu tortor, suscipit eget, imperdiet nec, imperdiet iaculis, ipsum.</p>",
    highlight: "primary-color-poppy-red",
    button: {
      link: {
        url: "#",
        title: "Contact Us"
      }
    }
  }
};
const NoBottomText = a => _side_by_side_cta_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoBottomText.args = {
  background: "color-faded-purple",
  tag: "Service",
  tagBackground: "primary-color-purple",
  left: {
    image: {
      src: _images_seal_png__WEBPACK_IMPORTED_MODULE_3__,
      alt: "Some example alt text"
    },
    leftText: "<p>Subscribe below to our Code Enforcement newsletter or to access your subscriber preferences</p>",
    button: {
      link: {
        url: "#",
        title: "Join Us"
      }
    }
  },
  right: {
    header: "Reach out to us!",
    topText: "<p>We are here to answer your questions</p>",
    bottomText: "",
    highlight: "primary-color-poppy-red",
    button: {
      link: {
        url: "#",
        title: "Contact Us"
      }
    }
  }
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => sideBySideCta({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};
LongText.parameters = {
  ...LongText.parameters,
  docs: {
    ...LongText.parameters?.docs,
    source: {
      originalSource: "args => sideBySideCta({\n  ...args\n})",
      ...LongText.parameters?.docs?.source
    }
  }
};
NoBottomText.parameters = {
  ...NoBottomText.parameters,
  docs: {
    ...NoBottomText.parameters?.docs,
    source: {
      originalSource: "args => sideBySideCta({\n  ...args\n})",
      ...NoBottomText.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default","LongText","NoBottomText"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "LongText", 0, /* binding */ LongText,
/* harmony export */   "NoBottomText", 0, /* binding */ NoBottomText,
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

/***/ "./components/atoms/link/button-link/button-link.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=__webpack_require__("./components/atoms/link/link.component.js");module.exports={datum:{id:"button-link",template:"@atoms/link/button-link/button-link.twig"},schema:{title:"Button link",type:"object",required:[],properties:{link:link.schema.properties.link,target:link.schema.properties.target,buttonStyle:{title:"Button style",description:"Create a link with a button style",type:"string",default:"secondary",enum:["secondary","secondary_dark_bg","outline"],enumNames:["Primary","Primary against a dark background","Secondary"]}}},uiSchema:{link:link.uiSchema.link},renderPreprocess:{link:link.renderPreprocess.link}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;const twoButtonStyles=JSON.parse(JSON.stringify(module.exports));twoButtonStyles.schema.properties.buttonStyle.enum=["secondary","outline"],twoButtonStyles.schema.properties.buttonStyle.enumNames=["Primary","Secondary"],module.exports.twoButtonStyles=twoButtonStyles;

/***/ }),

/***/ "./components/atoms/tag/tag.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const color=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"tag",template:"@atoms/tag/tag.twig"},schema:{title:"Tag",description:"A tag draws attention to new or categorized content elements.",type:"object",required:["color"],properties:{text:{title:"Tag Text",description:"Text inside the tag.",type:"string"},color:{title:"Tag color",type:"string",default:"primary-color-teal",enum:color.allBgColor.enum,enumNames:color.allBgColor.enumNames},big:{title:"Big Tag",type:"boolean",format:"checkbox",description:"Big Tag",default:!1},ariaHidden:{title:"Hidden from screen reader",type:"boolean"}}},uiSchema:{text:{"ui:autofocus":!0},ariaHidden:{"ui:widget":"hidden"},color:color.allBgColor.uiSchema}};

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/organisms/side-by-side-cta/side-by-side-cta.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),tag=__webpack_require__("./components/atoms/tag/tag.component.js"),colors=__webpack_require__("./components/00-base/colors/colors.component.js"),highlight=__webpack_require__("./components/atoms/highlight/highlight.component.js"),image=(__webpack_require__("./components/atoms/image/image.component.js").oneOptional),link=(__webpack_require__("./components/atoms/link/button-link/button-link.component.js").requiredTitleAndURL),topText=JSON.parse(JSON.stringify(text)).schema.properties.text;topText.description="",topText.title="Top text";const bottomText=JSON.parse(JSON.stringify(text)).schema.properties.text;bottomText.description="",bottomText.title="Bottom text";const leftText=JSON.parse(JSON.stringify(text)).schema.properties.text;leftText.description="",leftText.title="Left text",module.exports={datum:{id:"side-by-side-cta",template:"@organisms/side-by-side-cta/side-by-side-cta.twig"},wQ:{title:"Side by side cta",description:"",type:"object",required:["background","tagBackground"],properties:{background:{title:"Background",description:"",type:"string",enum:colors.bgColor.enum,enumNames:colors.bgColor.enumNames,default:colors.bgColor.enum[0]},tag:{title:"Tag",description:"",type:"string"},tagBackground:{title:"Tag background color",description:"",type:"string",enum:tag.schema.properties.color.enum,enumNames:tag.schema.properties.color.enumNames,default:"primary-color-purple"},left:{title:"Left column",description:"",type:"object",required:[],properties:{image:image.schema.properties.srcref,leftText:leftText,button:link.schema}},right:{title:"Right column",description:"",type:"object",required:[],properties:{heading:{title:"Title tag",type:"string",default:"3",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"4",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},header:{title:"Title",type:"string"},topText:topText,bottomText:bottomText,highlight:{title:"Highlight",type:["string","null"],enum:highlight.schema.properties.color.enum,enumNames:highlight.schema.properties.color.enumNames,default:highlight.schema.properties.color.enum[0]},button:link.schema}}}},uiSchema:{left:{image:image.uiSchema.srcref,leftText:text.uiSchema.text,button:{link:link.uiSchema.link,buttonStyle:{"ui:widget":"hidden"}}},right:{topText:text.uiSchema.text,bottomText:text.uiSchema.text,button:{link:link.uiSchema.link,buttonStyle:{"ui:widget":"hidden"}},highlight:highlight.uiSchema.color},background:colors.bgColor.uiSchema,tagBackground:tag.uiSchema.color},renderPreprocess:{left:{image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"150x150"}}},leftText:text.renderPreprocess.text,button:{link:link.renderPreprocess.link}},right:{topText:text.renderPreprocess.text,bottomText:text.renderPreprocess.text,button:{link:link.renderPreprocess.link}}}};

/***/ }),

/***/ "./components/atoms/link/button-link/button-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  ","position":{"start":62,"end":64}},{"type":"output","position":{"start":64,"end":120},"stack":[{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.string","value":"usa-button usa-button--","position":{"start":64,"end":120}},{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":64,"end":120},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":64,"end":120},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":120,"end":121}}]},"position":{"open":{"start":39,"end":61},"close":{"start":121,"end":135}}},{"type":"raw","value":"\n","position":{"start":136,"end":136}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/tag/tag.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"17ffc03d0242e3cbd4bef5623973c6f4e85c708ecb83cc58d1ec5305b363c9ca4e69eb0f2e28bf30b9b731f6ebb6174663d92deb2a2d5ad9a86dd527ce872f6a","data":[{"type":"raw","value":"<span class=\"usa-tag ","position":{"start":0,"end":21}},{"type":"output","position":{"start":21,"end":44},"stack":[{"type":"Twig.expression.type.variable","value":"big","match":["big"],"position":{"start":21,"end":44}},{"type":"Twig.expression.type.string","value":"usa-tag--big","position":{"start":21,"end":44}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":21,"end":44},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":44,"end":45}},{"type":"output","position":{"start":45,"end":76},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":45,"end":76}},{"type":"Twig.expression.type.string","value":"bg-meckco-","position":{"start":45,"end":76}},{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":45,"end":76}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":45,"end":76},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":76},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" ","position":{"start":76,"end":78}},{"type":"output","position":{"start":78,"end":116},"stack":[{"type":"Twig.expression.type.variable","value":"ariaHidden","match":["ariaHidden"],"position":{"start":78,"end":116}},{"type":"Twig.expression.type.string","value":"aria-hidden=\"true\"","position":{"start":78,"end":116}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":78,"end":116},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">","position":{"start":116,"end":117}},{"type":"output","position":{"start":117,"end":127},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":117,"end":127}}]},{"type":"raw","value":"</span>\n","position":{"start":127,"end":127}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/text/text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017","data":[{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":0,"end":19},"output":[{"type":"raw","value":"  <div>\n    ","position":{"start":20,"end":32}},{"type":"output","position":{"start":32,"end":46},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":32,"end":46}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":32,"end":46}}]},{"type":"raw","value":"\n  </div>\n","position":{"start":46,"end":56}}]},"position":{"open":{"start":0,"end":19},"close":{"start":56,"end":70}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/side-by-side-cta/side-by-side-cta.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/atoms/link/button-link/button-link.twig");

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/image/image.twig");

__webpack_require__("./components/atoms/tag/tag.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"d18c3acbdacc445911c1cf1ca52e9638b2f686a2b3669130e8b4bfd626a0c08b47e00c18bb0ed8822acc00a400e42020fd0b8b91e676c1b43029c14089260bb9","data":[{"type":"raw","value":"\n","position":{"start":123,"end":124}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.subexpression.end","value":")","match":[")"],"expression":true,"params":[{"type":"Twig.expression.type.variable","value":"background","match":["background"]},{"type":"Twig.expression.type.string","value":"color-"},{"type":"Twig.expression.type.operator.binary","value":"starts with","precidence":8,"associativity":"leftToRight","operator":"starts with"}]},{"type":"Twig.expression.type.operator.unary","value":"not","precidence":3,"associativity":"rightToLeft","operator":"not"}],"position":{"start":124,"end":170},"output":[{"type":"raw","value":"  ","position":{"start":171,"end":173}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"background","expression":[{"type":"Twig.expression.type.string","value":"color-"},{"type":"Twig.expression.type.variable","value":"background","match":["background"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":173,"end":217}},"position":{"start":173,"end":217}}]},"position":{"open":{"start":124,"end":170},"close":{"start":218,"end":229}}},{"type":"raw","value":"\n<div class=\"side-by-side-cta\">\n  <div class=\"grid-container\">\n    <div class=\"grid-row side-by-side-cta--main\">\n      <div class=\"desktop:grid-col-12 side-by-side-cta bg-meckco-","position":{"start":230,"end":408}},{"type":"output","position":{"start":408,"end":424},"stack":[{"type":"Twig.expression.type.variable","value":"background","match":["background"],"position":{"start":408,"end":424}}]},{"type":"raw","value":"\">\n        ","position":{"start":424,"end":435}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"tag","match":["tag"]},{"type":"Twig.expression.type.string","value":""},{"type":"Twig.expression.type.operator.binary","value":"!=","precidence":9,"associativity":"leftToRight","operator":"!="}],"position":{"start":435,"end":453},"output":[{"type":"raw","value":"          <div class=\"side-by-side-cta--card_tag\">\n            ","position":{"start":454,"end":517}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"17ffc03d0242e3cbd4bef5623973c6f4e85c708ecb83cc58d1ec5305b363c9ca4e69eb0f2e28bf30b9b731f6ebb6174663d92deb2a2d5ad9a86dd527ce872f6a"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"color"},{"type":"Twig.expression.type.variable","value":"tagBackground","match":["tagBackground"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"tag","match":["tag"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":517,"end":596}},"position":{"start":517,"end":596}},{"type":"raw","value":"          </div>\n        ","position":{"start":597,"end":622}}]},"position":{"open":{"start":435,"end":453},"close":{"start":622,"end":633}}},{"type":"raw","value":"        <div class=\"side-by-side-cta__container\">\n          <div class=\"grid-row\">\n            <div class=\"desktop:grid-col-6\">\n              <div class=\"left-container\">\n                ","position":{"start":634,"end":821}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"}],"position":{"start":821,"end":840},"output":[{"type":"raw","value":"                <div class=\"side-by-side-cta__header-image\">\n                  ","position":{"start":841,"end":920}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":920,"end":1008}},"position":{"start":920,"end":1008}},{"type":"raw","value":"                  ","position":{"start":1009,"end":1027}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":1027,"end":1082}},"position":{"start":1027,"end":1082}},{"type":"raw","value":"                </div>\n                ","position":{"start":1083,"end":1122}}]},"position":{"open":{"start":821,"end":840},"close":{"start":1122,"end":1133}}},{"type":"raw","value":"                <div class=\"side-by-side-cta__text\">\n                  ","position":{"start":1134,"end":1205}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"leftText"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1205,"end":1274}},"position":{"start":1205,"end":1274}},{"type":"raw","value":"                </div>\n                <div class=\"side-by-side-cta__button\">\n                  ","position":{"start":1275,"end":1371}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"button"},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"button"},{"type":"Twig.expression.type.key.period","key":"target"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"buttonStyle"},{"type":"Twig.expression.type.string","value":"secondary"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1371,"end":1510}},"position":{"start":1371,"end":1510}},{"type":"raw","value":"                </div>\n                <span class=\"side-by-side-cta__separator-mobile\"></span>\n              </div>\n            </div>\n            <span class=\"side-by-side-cta__separator\"></span>\n            <div class=\"desktop:grid-col-6\">\n              <div class=\"right-container\">\n                <div class=\"right-container__content\">\n                  <div class=\"side-by-side-cta__header\">\n                    ","position":{"start":1511,"end":1930}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"heading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"3"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"displayHeading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"4"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"header"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1930,"end":2099}},"position":{"start":1930,"end":2099}},{"type":"raw","value":"                  </div>\n                  <div class=\"side-by-side-cta__text\">\n                    ","position":{"start":2100,"end":2200}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"topText"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":2200,"end":2269}},"position":{"start":2200,"end":2269}},{"type":"raw","value":"                  </div>\n                  ","position":{"start":2270,"end":2313}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"bottomText"}],"position":{"start":2313,"end":2338},"output":[{"type":"raw","value":"                    <div class=\"side-by-side-cta__contact meckco-highlight ","position":{"start":2339,"end":2414}},{"type":"output","position":{"start":2414,"end":2435},"stack":[{"type":"Twig.expression.type.variable","value":"right","match":["right"],"position":{"start":2414,"end":2435}},{"type":"Twig.expression.type.key.period","position":{"start":2414,"end":2435},"key":"highlight"}]},{"type":"raw","value":"\">\n                      ","position":{"start":2435,"end":2460}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"bottomText"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":2460,"end":2532}},"position":{"start":2460,"end":2532}},{"type":"raw","value":"                    </div>\n                  ","position":{"start":2533,"end":2578}}]},"position":{"open":{"start":2313,"end":2338},"close":{"start":2578,"end":2589}}},{"type":"raw","value":"                </div>\n                <div class=\"side-by-side-cta__button\">\n                  ","position":{"start":2590,"end":2686}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"button"},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"button"},{"type":"Twig.expression.type.key.period","key":"target"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"buttonStyle"},{"type":"Twig.expression.type.string","value":"outline"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":2686,"end":2825}},"position":{"start":2686,"end":2825}},{"type":"raw","value":"                </div>\n              </div>\n            </div>\n          </div>\n        </div>\n      </div>\n    </div>\n  </div>\n</div>\n","position":{"start":2826,"end":2826}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-side-by-side-cta-side-by-side-cta-stories.5df3bcca.iframe.bundle.js.map