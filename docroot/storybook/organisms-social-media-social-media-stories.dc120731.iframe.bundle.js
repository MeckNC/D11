(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[1876],{

/***/ "./components/organisms/social-media/social-media.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _social_media_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/social-media/social-media.twig");
/* harmony import */ var _social_media_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_social_media_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _social_media_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/social-media/social-media.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_social_media_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Banners/Social media",
  component: "Social media",
  argTypes: controlArgs
});
const socialMedia = a => _social_media_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
socialMedia.args = {
  title: "Follow Us",
  align: "right",
  highlight: "secondary-color-blue",
  social: [{
    icon: "facebook-f",
    url: "#"
  }, {
    icon: "twitter",
    url: "#"
  }, {
    icon: "linkedin-in",
    url: "#"
  }]
};
const fiveIcons = a => _social_media_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
fiveIcons.args = {
  title: "Follow Us",
  align: "right",
  highlight: "secondary-color-blue",
  social: [{
    icon: "facebook-f",
    url: "#"
  }, {
    icon: "twitter",
    url: "#"
  }, {
    icon: "instagram",
    url: "#"
  }, {
    icon: "youtube",
    url: "#"
  }, {
    icon: "linkedin-in",
    url: "#"
  }]
};
socialMedia.parameters = {
  ...socialMedia.parameters,
  docs: {
    ...socialMedia.parameters?.docs,
    source: {
      originalSource: "args => socialMediaTwig({\n  ...args\n})",
      ...socialMedia.parameters?.docs?.source
    }
  }
};
fiveIcons.parameters = {
  ...fiveIcons.parameters,
  docs: {
    ...fiveIcons.parameters?.docs,
    source: {
      originalSource: "args => socialMediaTwig({\n  ...args\n})",
      ...fiveIcons.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["socialMedia","fiveIcons"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder,
/* harmony export */   "fiveIcons", 0, /* binding */ fiveIcons,
/* harmony export */   "socialMedia", 0, /* binding */ socialMedia
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/social-icon/social-icon.component.js":
/***/ (function(module) {

module.exports={datum:{id:"social-icon",template:"@molecules/social-icon/social-icon.twig"},schema:{title:"Social icon",description:"A list to display social media icons and link to social pages",type:"object",required:["items"],properties:{items:{type:"array",items:{type:"object",required:["icon","url"],properties:{icon:{title:"Icon",type:"string",default:"facebook-f",enum:["facebook-f","instagram","x-twitter","youtube","linkedin-in"],enumNames:["Facebook","Instagram","Twitter","Youtube","Linkedin"]},url:{title:"Url",type:"string",format:"uri"},title:{title:"Title",type:"string",description:"ADA descriptive title."}}}}}},uiSchema:{},renderPreprocess:{}};

/***/ }),

/***/ "./components/molecules/social-media-icons/social-media-icons.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const heading=__webpack_require__("./components/atoms/subheading/subheading.component.js"),socialIcon=__webpack_require__("./components/molecules/social-icon/social-icon.component.js");module.exports={datum:{id:"social-media-icons",template:"@molecules/social-media-icons/social-media-icons.twig"},schema:{title:"Social media icons",description:"",type:"object",properties:{title:{title:"Title",description:"",type:"string",default:"Follow Us"},highlight:{title:"Highlight",description:"",type:"string",enum:heading.schema.properties.highlight.enum,enumNames:heading.schema.properties.highlight.enumNames,default:heading.schema.properties.highlight.enum[0]},align:{title:"Align",type:"string",default:"left",enum:["left","right","center"],enumNames:["Left","Right","Center"]},social:{title:"Icons",type:"array",items:{type:"object",properties:{icon:socialIcon.schema.properties.items.items.properties.icon,url:socialIcon.schema.properties.items.items.properties.url}}}}},uiSchema:{},renderPreprocess:{}};

/***/ }),

/***/ "./components/organisms/social-media/social-media.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const socialMediaIcons=__webpack_require__("./components/molecules/social-media-icons/social-media-icons.component.js");module.exports={datum:{id:"social-media",template:"@organisms/social-media/social-media.twig"},wQ:socialMediaIcons.schema,uiSchema:{},renderPreprocess:{}};

/***/ }),

/***/ "./components/atoms/icon/icon-fa/icon-fa.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc","data":[{"type":"output","position":{"start":0,"end":36},"stack":[{"type":"Twig.expression.type._function","position":{"start":0,"end":36},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":0,"end":36}},{"type":"Twig.expression.type.string","value":"meck/icon-fa","position":{"start":0,"end":36}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":0,"end":36},"expression":false}]}]},{"type":"raw","value":"\n\n<i\n  class=\"meckco-fa-icon fa-","position":{"start":36,"end":68}},{"type":"output","position":{"start":68,"end":81},"stack":[{"type":"Twig.expression.type.variable","value":"faStyle","match":["faStyle"],"position":{"start":68,"end":81}}]},{"type":"raw","value":" fa-","position":{"start":81,"end":85}},{"type":"output","position":{"start":85,"end":97},"stack":[{"type":"Twig.expression.type.variable","value":"faIcon","match":["faIcon"],"position":{"start":85,"end":97}}]},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"]}],"position":{"start":97,"end":112},"output":[{"type":"raw","value":" fa-","position":{"start":112,"end":116}},{"type":"output","position":{"start":116,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"],"position":{"start":116,"end":128}}]}]},"position":{"open":{"start":97,"end":112},"close":{"start":128,"end":139}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"]}],"position":{"start":139,"end":153},"output":[{"type":"raw","value":" meckco-","position":{"start":153,"end":161}},{"type":"output","position":{"start":161,"end":172},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":161,"end":172}}]}]},"position":{"open":{"start":139,"end":153},"close":{"start":172,"end":183}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":183,"end":202},"output":[{"type":"raw","value":" ","position":{"start":202,"end":203}},{"type":"output","position":{"start":203,"end":219},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":203,"end":219}}]}]},"position":{"open":{"start":183,"end":202},"close":{"start":219,"end":230}}},{"type":"raw","value":"\"\n  aria-hidden=\"true\"\n  ","position":{"start":230,"end":255}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":255,"end":269},"output":[{"type":"raw","value":"title=\"","position":{"start":269,"end":276}},{"type":"output","position":{"start":276,"end":287},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":276,"end":287}}]},{"type":"raw","value":"\"","position":{"start":287,"end":288}}]},"position":{"open":{"start":255,"end":269},"close":{"start":288,"end":299}}},{"type":"raw","value":"></i>\n","position":{"start":300,"end":306}},{"type":"raw","value":"\n<svg class=\"meckco-fa-extlink-guard\" aria-hidden=\"true\" focusable=\"false\" width=\"0\" height=\"0\" style=\"display:none\"></svg>\n","position":{"start":588,"end":588}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/social-icon/social-icon.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8806fa20acbf068077636970c5b50fee8247a47836d4d77f0666187b6aee33eeaaa7e6659a08d325069e9bc2da92e685f3d3818ac83246f1d136b929c578d681","data":[{"type":"raw","value":"<ul class=\"meckco-social-media-links\">\n  ","position":{"start":0,"end":41}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]}],"position":{"start":41,"end":64},"output":[{"type":"raw","value":"    <li class=\"meckco-social-media-links-item\">\n      <a class=\"meckco-social-media-links-item-link\" href=\"","position":{"start":65,"end":172}},{"type":"output","position":{"start":172,"end":186},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":172,"end":186}},{"type":"Twig.expression.type.key.period","position":{"start":172,"end":186},"key":"url"}]},{"type":"raw","value":"\" target=\"_blank\">\n        ","position":{"start":186,"end":213}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faIcon"},{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"icon"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faStyle"},{"type":"Twig.expression.type.string","value":"brands"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faSize"},{"type":"Twig.expression.type.string","value":"lg"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"classNames"},{"type":"Twig.expression.type.string","value":"meckco-circle-icon"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"title"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":213,"end":378}},"position":{"start":213,"end":378}},{"type":"raw","value":"      </a>\n    </li>\n  ","position":{"start":379,"end":402}}]},"position":{"open":{"start":41,"end":64},"close":{"start":402,"end":414}}},{"type":"raw","value":"</ul>\n\n","position":{"start":415,"end":415}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/social-media-icons/social-media-icons.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/molecules/social-icon/social-icon.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"73d43ee89c26b5da0bd2bbc2735dce2516d9cbd67d1215cb36741b4e2d29ace281a474989bf02c194bd79b72fb0b0c35a39389f972bde2b4c15183009bf52a43","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":0,"end":14},"output":[{"type":"raw","value":"  <div class=\"grid-row social-media-icons ","position":{"start":15,"end":57}},{"type":"output","position":{"start":57,"end":68},"stack":[{"type":"Twig.expression.type.variable","value":"align","match":["align"],"position":{"start":57,"end":68}}]},{"type":"raw","value":"\">\n    <div class=\"social-media-icons--content\">\n      <div class=\"social-media-icons--content_followus\">\n        ","position":{"start":68,"end":182}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.number","value":3,"match":["3",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.number","value":6,"match":["6",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":182,"end":308}},"position":{"start":182,"end":308}},{"type":"raw","value":"      </div>\n      <div class=\"social-media--icons\">\n        ","position":{"start":309,"end":370}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"social","position":{"start":370,"end":388},"output":[{"type":"raw","value":"          ","position":{"start":389,"end":399}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8806fa20acbf068077636970c5b50fee8247a47836d4d77f0666187b6aee33eeaaa7e6659a08d325069e9bc2da92e685f3d3818ac83246f1d136b929c578d681"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"items"},{"type":"Twig.expression.type.variable","value":"social","match":["social"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":399,"end":480}},"position":{"start":399,"end":480}},{"type":"raw","value":"        ","position":{"start":481,"end":489}}]},"position":{"open":{"start":370,"end":388},"close":{"start":489,"end":503}}},{"type":"raw","value":"      </div>\n    </div>\n  </div>\n","position":{"start":504,"end":537}}]},"position":{"open":{"start":0,"end":14},"close":{"start":537,"end":548}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/social-media/social-media.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/molecules/social-media-icons/social-media-icons.twig");

__webpack_require__("./components/templates/section/one/_one.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"49edde0c6d552b5742ada933e6825a29e8da0f63b7d5943ffedd5f70dff3e76e97d042d958064d7315da651c89aac0ed12e7deef06ba35f83fb2dd6b9429d467","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":50,"end":80},"output":[{"type":"raw","value":"  ","position":{"start":81,"end":83}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"align","match":["align"]},{"type":"Twig.expression.type.test","filter":"defined","modifier":"not"}],"position":{"start":83,"end":112},"output":[{"type":"raw","value":"    ","position":{"start":113,"end":117}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"align","expression":[{"type":"Twig.expression.type.string","value":"right"}],"position":{"start":117,"end":142}},"position":{"start":117,"end":142}},{"type":"raw","value":"  ","position":{"start":143,"end":145}}]},"position":{"open":{"start":83,"end":112},"close":{"start":145,"end":156}}},{"type":"raw","value":"  ","position":{"start":157,"end":159}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"73d43ee89c26b5da0bd2bbc2735dce2516d9cbd67d1215cb36741b4e2d29ace281a474989bf02c194bd79b72fb0b0c35a39389f972bde2b4c15183009bf52a43"}],"position":{"start":159,"end":228}},"position":{"start":159,"end":228}}]},"position":{"open":{"start":50,"end":80},"close":{"start":229,"end":243}}}],"allowInlineIncludes":true,"rethrow":true});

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
//# sourceMappingURL=organisms-social-media-social-media-stories.dc120731.iframe.bundle.js.map