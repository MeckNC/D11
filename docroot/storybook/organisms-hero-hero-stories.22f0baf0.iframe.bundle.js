(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[8840],{

/***/ "./components/organisms/hero/hero.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _hero_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/hero/hero.twig");
/* harmony import */ var _hero_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_hero_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _hero_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/hero/hero.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/banner.png");
/* harmony import */ var _images_storybook_image_styles_mobile_banner_png__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__("./images/storybook/image-styles/mobile_banner.png");
/* harmony import */ var _images_storybook_image_styles_1024x555_png__WEBPACK_IMPORTED_MODULE_5__ = __webpack_require__("./images/storybook/image-styles/1024x555.png");






let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_hero_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Heroes/Hero",
  component: "Hero",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const Hero = a => _hero_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Hero.args = {
  heading: "1",
  displayHeading: "2",
  title: "Apply for Covid-19 Relief",
  text: "<p>Funding is available to help those impacted by COVID-19.</p>",
  image: {
    image: {
      src: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__,
      alt: "Hero banner alt text"
    },
    sources: [{
      srcset: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__ + " 1x",
      media: "all and (min-width: 1024px)",
      type: "image/png"
    }, {
      srcset: _images_storybook_image_styles_1024x555_png__WEBPACK_IMPORTED_MODULE_5__ + " 1x",
      media: "all and (min-width: 377px)",
      type: "image/png"
    }, {
      srcset: _images_storybook_image_styles_mobile_banner_png__WEBPACK_IMPORTED_MODULE_4__ + " 1x",
      media: "",
      type: "image/png"
    }]
  },
  primaryLink: {
    link: {
      url: "#",
      title: "Apply here"
    }
  },
  secondaryLink: {
    link: {
      url: "#",
      title: "Read more"
    },
    target: "_blank"
  }
};
Hero.parameters = {
  ...Hero.parameters,
  docs: {
    ...Hero.parameters?.docs,
    source: {
      originalSource: "args => hero({\n  ...args\n})",
      ...Hero.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Hero"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Hero", 0, /* binding */ Hero,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/link/button-link/button-link.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=__webpack_require__("./components/atoms/link/link.component.js");module.exports={datum:{id:"button-link",template:"@atoms/link/button-link/button-link.twig"},schema:{title:"Button link",type:"object",required:[],properties:{link:link.schema.properties.link,target:link.schema.properties.target,buttonStyle:{title:"Button style",description:"Create a link with a button style",type:"string",default:"secondary",enum:["secondary","secondary_dark_bg","outline"],enumNames:["Primary","Primary against a dark background","Secondary"]}}},uiSchema:{link:link.uiSchema.link},renderPreprocess:{link:link.renderPreprocess.link}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;const twoButtonStyles=JSON.parse(JSON.stringify(module.exports));twoButtonStyles.schema.properties.buttonStyle.enum=["secondary","outline"],twoButtonStyles.schema.properties.buttonStyle.enumNames=["Primary","Secondary"],module.exports.twoButtonStyles=twoButtonStyles;

/***/ }),

/***/ "./components/organisms/hero/hero.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/responsive-image.component.js").oneRequired),text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),link=__webpack_require__("./components/atoms/link/button-link/button-link.component.js"),textProps=JSON.parse(JSON.stringify(text)).schema.properties.text;textProps.title="Text";const primaryLink={...link.schema,title:"Primary CTA"},secondaryLink={...link.schema};secondaryLink.title="Secondary CTA",module.exports={datum:{id:"hero",template:"@organisms/hero/hero.twig"},wQ:{title:"Hero",type:"object",required:[],properties:{heading:{title:"Title tag",type:"string",default:"1",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",type:"string"},text:textProps,image:image.schema.properties.image.properties.srcref,primaryLink:primaryLink,secondaryLink:secondaryLink}},uiSchema:{primaryLink:{link:link.uiSchema.link,buttonStyle:{"ui:widget":"hidden"}},secondaryLink:{link:link.uiSchema.link,buttonStyle:{"ui:widget":"hidden"}},text:text.uiSchema.text,image:image.uiSchema.image.srcref},renderPreprocess:{primaryLink:{link:link.renderPreprocess.link},secondaryLink:{link:link.renderPreprocess.link},text:text.renderPreprocess.text,image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"hero"}}}}};

/***/ }),

/***/ "./components/atoms/link/button-link/button-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  ","position":{"start":62,"end":64}},{"type":"output","position":{"start":64,"end":120},"stack":[{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.string","value":"usa-button usa-button--","position":{"start":64,"end":120}},{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":64,"end":120},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":64,"end":120},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":120,"end":121}}]},"position":{"open":{"start":39,"end":61},"close":{"start":121,"end":135}}},{"type":"raw","value":"\n","position":{"start":136,"end":136}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/hero/hero.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/button-link/button-link.twig");

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/atoms/image/responsive-image.twig");

__webpack_require__("./components/templates/section/one/_one.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"f40d85314f050e0ba5de7eef6f9e229a26ce627e243ef1e9a6c4ac8c8b41b8b1b8e8debb89a54ab5b6d4c9ea073d5a24fb8b4fa7ad10e199e558e2145d7195a5","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":50,"end":80},"output":[{"type":"raw","value":"  <section class=\"usa-hero\">\n    ","position":{"start":81,"end":114}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"image","position":{"start":114,"end":131},"output":[{"type":"raw","value":"      ","position":{"start":132,"end":138}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.subexpression.end","value":")","match":[")"],"expression":true,"params":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":138,"end":218}},"position":{"start":138,"end":218}},{"type":"raw","value":"      ","position":{"start":219,"end":225}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3b6ed047809e948852db65354774c4f58a696434f9f2b27da693fe6ab9e95748ab822628ac8fed9a184f710786f0379b3bb462998375d115b64b7c0311f5a0cd"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":225,"end":291}},"position":{"start":225,"end":291}},{"type":"raw","value":"    ","position":{"start":292,"end":296}}]},"position":{"open":{"start":114,"end":131},"close":{"start":296,"end":310}}},{"type":"raw","value":"    <div class=\"usa-hero__callout meckco-hero__callout\">\n      ","position":{"start":311,"end":374}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"1"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"classNames"},{"type":"Twig.expression.type.string","value":"usa-hero__heading"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":374,"end":556}},"position":{"start":374,"end":556}},{"type":"raw","value":"      ","position":{"start":557,"end":563}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"text","match":["text"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":563,"end":623}},"position":{"start":563,"end":623}},{"type":"raw","value":"\n      <ul class=\"usa-button-group \">\n        ","position":{"start":624,"end":670}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"primaryLink","match":["primaryLink"]}],"position":{"start":670,"end":690},"output":[{"type":"raw","value":"          <li class=\"usa-button-group__item\">\n            ","position":{"start":691,"end":749}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.variable","value":"primaryLink","match":["primaryLink"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.variable","value":"primaryLink","match":["primaryLink"]},{"type":"Twig.expression.type.key.period","key":"target"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"buttonStyle"},{"type":"Twig.expression.type.string","value":"secondary"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":749,"end":894}},"position":{"start":749,"end":894}},{"type":"raw","value":"          </li>\n        ","position":{"start":895,"end":919}}]},"position":{"open":{"start":670,"end":690},"close":{"start":919,"end":930}}},{"type":"raw","value":"        ","position":{"start":931,"end":939}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"secondaryLink","match":["secondaryLink"]}],"position":{"start":939,"end":961},"output":[{"type":"raw","value":"          <li class=\"usa-button-group__item\">\n            ","position":{"start":962,"end":1020}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.variable","value":"secondaryLink","match":["secondaryLink"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.variable","value":"secondaryLink","match":["secondaryLink"]},{"type":"Twig.expression.type.key.period","key":"target"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"buttonStyle"},{"type":"Twig.expression.type.string","value":"outline"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1020,"end":1167}},"position":{"start":1020,"end":1167}},{"type":"raw","value":"          </li>\n        ","position":{"start":1168,"end":1192}}]},"position":{"open":{"start":939,"end":961},"close":{"start":1192,"end":1203}}},{"type":"raw","value":"      </ul>\n    </div>\n  </section>\n","position":{"start":1204,"end":1240}}]},"position":{"open":{"start":50,"end":80},"close":{"start":1240,"end":1254}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-hero-hero-stories.22f0baf0.iframe.bundle.js.map