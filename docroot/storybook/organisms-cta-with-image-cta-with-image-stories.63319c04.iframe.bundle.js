(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4214],{

/***/ "./components/organisms/cta-with-image/cta-with-image.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
// ESM COMPAT FLAG
__webpack_require__.r(__webpack_exports__);

// EXPORTS
__webpack_require__.d(__webpack_exports__, {
  CtaWithImage: function() { return /* binding */ CtaWithImage; },
  LongText: function() { return /* binding */ LongText; },
  __namedExportsOrder: function() { return /* binding */ __namedExportsOrder; },
  "default": function() { return /* binding */ cta_with_image_stories; }
});

// EXTERNAL MODULE: ./components/organisms/cta-with-image/cta-with-image.twig
var cta_with_image = __webpack_require__("./components/organisms/cta-with-image/cta-with-image.twig");
var cta_with_image_default = /*#__PURE__*/__webpack_require__.n(cta_with_image);
// EXTERNAL MODULE: ./components/organisms/cta-with-image/cta-with-image.component.js
var cta_with_image_component = __webpack_require__("./components/organisms/cta-with-image/cta-with-image.component.js");
// EXTERNAL MODULE: ./utils/schemaToArgs.js
var schemaToArgs = __webpack_require__("./utils/schemaToArgs.js");
;// ./images/storybook/image-styles/1138x436.png
var _1138x436_namespaceObject = __webpack_require__.p + "static/media/1138x436.ebea3bf2.png";
;// ./images/storybook/image-styles/344x306.png
var _344x306_namespaceObject = __webpack_require__.p + "static/media/344x306.865a2ed0.png";
;// ./images/storybook/image-styles/1024x306.png
var _1024x306_namespaceObject = __webpack_require__.p + "static/media/1024x306.d84192c8.png";
;// ./components/organisms/cta-with-image/cta-with-image.stories.js






let controlArgs = (0,schemaToArgs/* default */.A)(cta_with_image_component/* schema */.wQ);
/* harmony default export */ var cta_with_image_stories = ({
  title: "Banners/CTA with Image",
  component: "CTA with Image",
  parameters: {
    docs: {
      description: {
        component: ``
      }
    }
  },
  argTypes: controlArgs
});
const CtaWithImage = a => cta_with_image_default()({
  ...a
});
CtaWithImage.args = {
  heading: "2",
  displayHeading: "3",
  title: "Read COVID-19\nUpdates and Requirements",
  image: {
    image: {
      src: _1138x436_namespaceObject,
      alt: "Hero banner alt text"
    },
    sources: [{
      srcset: _1138x436_namespaceObject + " 1x",
      media: "all and (min-width: 1024px)",
      type: "image/png"
    }, {
      srcset: _1024x306_namespaceObject + " 1x",
      media: "all and (min-width: 377px)",
      type: "image/png"
    }, {
      srcset: _344x306_namespaceObject + " 1x",
      media: "all and (min-width: 480px)",
      type: "image/png"
    }]
  },
  button: {
    link: {
      url: "#",
      title: "Learn More"
    }
  }
};
const LongText = a => cta_with_image_default()({
  ...a
});
LongText.args = {
  heading: "2",
  displayHeading: "3",
  title: "This is a really really really really really really really really really really really really really really really really really long text",
  image: {
    image: {
      src: _1138x436_namespaceObject,
      alt: "Hero banner alt text"
    },
    sources: [{
      srcset: _1138x436_namespaceObject + " 1x",
      media: "all and (min-width: 1024px)",
      type: "image/png"
    }, {
      srcset: _1024x306_namespaceObject + " 1x",
      media: "all and (min-width: 377px)",
      type: "image/png"
    }, {
      srcset: _344x306_namespaceObject + " 1x",
      media: "all and (min-width: 480px)",
      type: "image/png"
    }]
  },
  button: {
    link: {
      url: "#",
      title: "Learn More"
    }
  }
};
CtaWithImage.parameters = {
  ...CtaWithImage.parameters,
  docs: {
    ...CtaWithImage.parameters?.docs,
    source: {
      originalSource: "args => ctaWithImage({\n  ...args\n})",
      ...CtaWithImage.parameters?.docs?.source
    }
  }
};
LongText.parameters = {
  ...LongText.parameters,
  docs: {
    ...LongText.parameters?.docs,
    source: {
      originalSource: "args => ctaWithImage({\n  ...args\n})",
      ...LongText.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["CtaWithImage","LongText"];

/***/ }),

/***/ "./components/atoms/link/button-link/button-link.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=__webpack_require__("./components/atoms/link/link.component.js");module.exports={datum:{id:"button-link",template:"@atoms/link/button-link/button-link.twig"},schema:{title:"Button link",type:"object",required:[],properties:{link:link.schema.properties.link,target:link.schema.properties.target,buttonStyle:{title:"Button style",description:"Create a link with a button style",type:"string",default:"secondary",enum:["secondary","secondary_dark_bg","outline"],enumNames:["Primary","Primary against a dark background","Secondary"]}}},uiSchema:{link:link.uiSchema.link},renderPreprocess:{link:link.renderPreprocess.link}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;const twoButtonStyles=JSON.parse(JSON.stringify(module.exports));twoButtonStyles.schema.properties.buttonStyle.enum=["secondary","outline"],twoButtonStyles.schema.properties.buttonStyle.enumNames=["Primary","Secondary"],module.exports.twoButtonStyles=twoButtonStyles;

/***/ }),

/***/ "./components/atoms/link/link.component.js":
/***/ (function(module) {

module.exports={datum:{title:"Link",id:"link",template:"@atoms/link/link.twig"},schema:{title:"Link",type:"object",required:["link"],properties:{link:{title:"Link",type:"object",properties:{url:{type:"string"},entity:{type:"object"},title:{type:"string"}},$filters:{$func:"link",$vars:{target_type:"node",handler:"default",handler_settings:{target_bundles:null,sort:{field:"_none",direction:"ASC"}}}}},target:{title:"Target",type:"string",enum:["_blank","_self","_top","_parent"],enumNames:["New window","Same window","Top window","Parent window"],default:"_self"}}},uiSchema:{link:{"ui:field":"link"}},renderPreprocess:{link:{$plugins:{$plugin:"link"}}}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

/***/ }),

/***/ "./components/organisms/cta-with-image/cta-with-image.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/responsive-image.component.js").oneRequired),link=(__webpack_require__("./components/atoms/link/button-link/button-link.component.js").requiredTitleAndURL);module.exports={datum:{id:"cta-with-image",template:"@organisms/cta-with-image/cta-with-image.twig"},wQ:{title:"CTA with image",description:"",type:"object",required:["title"],properties:{heading:{title:"Text tag",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Text tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"3",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Text",type:"string"},image:image.schema.properties.image.properties.srcref,button:link.schema}},uiSchema:{title:{"ui:widget":"textarea"},image:image.uiSchema.image.srcref,button:{link:link.uiSchema.link,buttonStyle:{"ui:widget":"hidden"}}},renderPreprocess:{image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"cta_with_image"}}},button:{link:link.renderPreprocess.link}}};

/***/ }),

/***/ "./components/atoms/link/button-link/button-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  ","position":{"start":62,"end":64}},{"type":"output","position":{"start":64,"end":120},"stack":[{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.string","value":"usa-button usa-button--","position":{"start":64,"end":120}},{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":64,"end":120},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":64,"end":120},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":120,"end":121}}]},"position":{"open":{"start":39,"end":61},"close":{"start":121,"end":135}}},{"type":"raw","value":"\n","position":{"start":136,"end":136}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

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

/***/ "./components/organisms/cta-with-image/cta-with-image.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/button-link/button-link.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/atoms/image/responsive-image.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"44c5449aa86677bd34b1cc360abcb10e0100b8f1a3d63b8cab59c0abc4e7c9c530679ed2438017d4570f3298a00a4a1f6847dec160a72025d0734d84d95db8a6","data":[{"type":"raw","value":"<div class=\"cta-with-image\">\n  <div class=\"grid-container\">\n    <div class=\"grid-row\">\n      <div class=\"desktop:grid-col-1\"></div>\n      <div class=\"desktop:grid-col-10 cta-with-image--image\">\n        ","position":{"start":0,"end":202}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.subexpression.end","value":")","match":[")"],"expression":true,"params":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":202,"end":282}},"position":{"start":202,"end":282}},{"type":"raw","value":"        ","position":{"start":283,"end":291}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3b6ed047809e948852db65354774c4f58a696434f9f2b27da693fe6ab9e95748ab822628ac8fed9a184f710786f0379b3bb462998375d115b64b7c0311f5a0cd"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":291,"end":357}},"position":{"start":291,"end":357}},{"type":"raw","value":"        <div class=\"cta-with-image--overlay\"></div>\n      </div>\n      <div class=\"desktop:grid-col-1\"></div>\n    </div>\n\n    <div class=\"grid-row cta-with-image--content\">\n      <div class=\"desktop:grid-col-4 mobile:grid-col-12\">\n          <div class=\"cta-with-image--content_header\">","position":{"start":358,"end":656}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"3"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"textAlignCenter"},{"type":"Twig.expression.type.bool","value":true},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":656,"end":830}},"position":{"start":656,"end":830}},{"type":"raw","value":"<hr class=\"cta-with-image--content_hr\">\n          </div>\n          <div class=\"cta-with-image--content_cta\">\n            ","position":{"start":831,"end":964}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.variable","value":"button","match":["button"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"buttonStyle"},{"type":"Twig.expression.type.string","value":"outline"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.variable","value":"button","match":["button"]},{"type":"Twig.expression.type.key.period","key":"target"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":964,"end":1097}},"position":{"start":964,"end":1097}},{"type":"raw","value":"          </div>\n      </div>\n    </div>\n  </div>\n</div>\n","position":{"start":1098,"end":1098}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-cta-with-image-cta-with-image-stories.63319c04.iframe.bundle.js.map