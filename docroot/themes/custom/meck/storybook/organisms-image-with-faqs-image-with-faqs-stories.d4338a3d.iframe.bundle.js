(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4018],{

/***/ "./components/organisms/image-with-faqs/image-with-faqs.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/image-with-faqs/image-with-faqs.twig");
/* harmony import */ var _image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _image_with_faqs_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/image-with-faqs/image-with-faqs.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/568x414.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_image_with_faqs_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Side by sides/Image with faqs ",
  component: "Image with faqs ",
  argTypes: controlArgs
});
let detailsValue = "<p>We make it easy for voters</p>";
const LeftImage = a => _image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
LeftImage.args = {
  heading: "2",
  displayHeading: "4",
  title: "Information for Voters",
  highlight: "primary-color-poppy-red",
  subText: "<p>We make it easy for voters</p>",
  faqs: [{
    link: {
      link: {
        title: "How do I receive a voter card?",
        url: "https://www.google.co.in/"
      },
      target: "_blank"
    },
    answer: "<p>Click here to apply for new, replace, update or re-register for a voter card</p>"
  }, {
    link: {
      link: {
        title: "How do I change my party?",
        url: "#"
      }
    },
    answer: "<p>You can update your party online or if you have your voter card, the back is a change form.</p>"
  }, {
    link: {
      link: {
        title: "How do I update my address?",
        url: "#"
      }
    },
    answer: "<p>Click here to update or register for new address.</p>"
  }],
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "left"
};
const RightImage = a => _image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
RightImage.args = {
  heading: "2",
  displayHeading: "4",
  title: "Information for Voters",
  highlight: "primary-color-poppy-red",
  subText: "<p>We make it easy for voters</p>",
  faqs: [{
    link: {
      link: {
        title: "How do I receive a voter card?",
        url: "https://www.google.co.in/"
      }
    },
    answer: "<p>Click here to apply for new, replace, update or re-register for a voter card</p>"
  }, {
    link: {
      link: {
        title: "How do I change my party?",
        url: "#"
      }
    },
    answer: "<p>You can update your party online or if you have your voter card, the back is a change form.</p>"
  }, {
    link: {
      link: {
        title: "How do I update my address?",
        url: "#"
      }
    },
    answer: "<p>Click here to update or register for new address.</p>"
  }],
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "right"
};
const LongText = a => _image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
LongText.args = {
  heading: "2",
  displayHeading: "4",
  title: "Information for Voters",
  highlight: "primary-color-poppy-red",
  subText: "<p>We make it easy for voters</p>",
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "right",
  faqs: [{
    link: {
      link: {
        title: "How do I receive a voter card?",
        url: "https://www.google.co.in/"
      }
    },
    answer: "<p>Click here to apply for new, replace, update or re-register for a voter card</p>"
  }, {
    answer: "<p>You can update your party online or if you have your voter card, the back is a change form.</p>",
    link: {
      link: {
        title: "How do I change my party?",
        url: "#"
      }
    }
  }, {
    answer: "<p>Click here to update or register for new address.</p>",
    link: {
      link: {
        title: "How do I update my address?",
        url: "#"
      }
    }
  }, {
    answer: "<p>Click here to update or register for new address.</p>",
    link: {
      link: {
        title: "How do I update my address?",
        url: "#"
      }
    }
  }, {
    answers: "<p>Click here to update or register for new address.</p>",
    link: {
      link: {
        title: "How do I update my address?",
        url: "#"
      }
    }
  }]
};
const ShortText = a => _image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ShortText.args = {
  heading: "2",
  displayHeading: "4",
  title: "Plan for your trip",
  highlight: "primary-color-poppy-red",
  subText: "<p>We make it easy for voters</p>",
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "left",
  faqs: [{
    answer: "<p>Click here to apply for new, replace, update or re-register for a voter card</p>",
    link: {
      link: {
        title: "How do I receive a voter card?",
        url: "#"
      }
    }
  }]
};
const NoLink = a => _image_with_faqs_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoLink.args = {
  heading: "2",
  displayHeading: "4",
  title: "Information for Voters",
  highlight: "primary-color-poppy-red",
  subText: "<p>We make it easy for voters</p>",
  faqs: [{
    link: {
      link: {
        title: "How do I receive a voter card?",
        url: ""
      },
      target: "_blank"
    },
    answer: "<p>Click here to apply for new, replace, update or re-register for a voter card</p>"
  }, {
    link: {
      link: {
        title: "How do I change my party?",
        url: ""
      }
    },
    answer: "<p>You can update your party online or if you have your voter card, the back is a change form.</p>"
  }, {
    link: {
      link: {
        title: "Link: How do I update my address?",
        url: "#"
      }
    },
    answer: "<p>Click here to update or register for new address.</p>"
  }],
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "left"
};
LeftImage.parameters = {
  ...LeftImage.parameters,
  docs: {
    ...LeftImage.parameters?.docs,
    source: {
      originalSource: "args => imageWithFaqsTwig({\n  ...args\n})",
      ...LeftImage.parameters?.docs?.source
    }
  }
};
RightImage.parameters = {
  ...RightImage.parameters,
  docs: {
    ...RightImage.parameters?.docs,
    source: {
      originalSource: "args => imageWithFaqsTwig({\n  ...args\n})",
      ...RightImage.parameters?.docs?.source
    }
  }
};
LongText.parameters = {
  ...LongText.parameters,
  docs: {
    ...LongText.parameters?.docs,
    source: {
      originalSource: "args => imageWithFaqsTwig({\n  ...args\n})",
      ...LongText.parameters?.docs?.source
    }
  }
};
ShortText.parameters = {
  ...ShortText.parameters,
  docs: {
    ...ShortText.parameters?.docs,
    source: {
      originalSource: "args => imageWithFaqsTwig({\n  ...args\n})",
      ...ShortText.parameters?.docs?.source
    }
  }
};
NoLink.parameters = {
  ...NoLink.parameters,
  docs: {
    ...NoLink.parameters?.docs,
    source: {
      originalSource: "args => imageWithFaqsTwig({\n  ...args\n})",
      ...NoLink.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["LeftImage","RightImage","LongText","ShortText","NoLink"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "LeftImage", 0, /* binding */ LeftImage,
/* harmony export */   "LongText", 0, /* binding */ LongText,
/* harmony export */   "NoLink", 0, /* binding */ NoLink,
/* harmony export */   "RightImage", 0, /* binding */ RightImage,
/* harmony export */   "ShortText", 0, /* binding */ ShortText,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/image/image.component.js":
/***/ (function(module) {

module.exports={datum:{id:"image",template:"@atoms/image/image.twig"},schema:{title:"Image",description:"Image atom.",type:"object",required:[],properties:{srcref:{type:"array",format:"entity_reference",items:{type:"object"},title:"Image",description:"Select image to display",$filters:{$func:"entity_type",$vars:{target_type:"media",bundles:["acquia_dam_image"]}}},src:{type:"string",title:"src"},title:{type:"string",title:"Title",description:"Title tag for image."},alt:{type:"string",title:"alt",description:"Alt tag for image."},background:{type:"boolean",title:"Background",description:"Display image as a background image.",format:"checkbox",default:!1},classNames:{type:"string",title:"additional class"},sizes:{type:"string",title:"Sizes"},srcset:{type:"string",title:"Srcset"},loading:{type:"string",title:"Loading"}}},uiSchema:{srcref:{"ui:field":"entity_browser","ui:options":{browser:"rjsf_dam_image_browser",preview:"grid",thumbnail:"media_library"}},src:{"ui:widget":"hidden"},sizes:{"ui:widget":"hidden"},srcset:{"ui:widget":"hidden"},loading:{"ui:widget":"hidden"}},renderPreprocess:{srcref:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"full"}}}}};const required=JSON.parse(JSON.stringify(module.exports));required.schema.properties.srcref.minItems=1,module.exports.required=required;const oneRequired=JSON.parse(JSON.stringify(module.exports));oneRequired.schema.properties.srcref.minItems=1,oneRequired.schema.properties.srcref.maxItems=1,module.exports.oneRequired=oneRequired;const oneOptional=JSON.parse(JSON.stringify(module.exports));oneOptional.schema.properties.srcref.maxItems=1,module.exports.oneOptional=oneOptional;

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/organisms/image-with-faqs/image-with-faqs.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/image.component.js").oneRequired),text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),heading=__webpack_require__("./components/atoms/subheading/subheading.component.js"),link=(__webpack_require__("./components/atoms/link/link.component.js").requiredTitleAndURL),linkProps=JSON.parse(JSON.stringify(link));linkProps.schema.title="Question";const details=JSON.parse(JSON.stringify(text)).schema.properties.text;details.title="Sub text";const answer=JSON.parse(JSON.stringify(text)).schema.properties.text;answer.description="",answer.title="Answer",module.exports={datum:{id:"image-with-faqs",template:"@organisms/image-with-faqs/image-with-faqs.twig"},wQ:{title:"Image with faqs",description:"",type:"object",required:["title"],properties:{heading:{title:"Title tag",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"4",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",description:"",type:"string"},highlight:{title:"Highlight",description:"",type:["string","null"],enum:heading.schema.properties.highlight.enum,enumNames:heading.schema.properties.highlight.enumNames,default:heading.schema.properties.highlight.enum[0]},image:image.schema.properties.srcref,imagePosition:{title:"Image position",description:"",type:"string",default:"left",enum:["left","right"],enumNames:["Left","Right"]},subText:details,faqs:{title:"FAQs",type:"array",minItems:1,items:{type:"object",required:["answer"],properties:{link:linkProps.schema,answer:answer}}}}},uiSchema:{image:image.uiSchema.srcref,subText:text.uiSchema.text,faqs:{items:{link:{link:linkProps.uiSchema.link},answer:text.uiSchema.text}},highlight:heading.uiSchema.highlight},renderPreprocess:{subText:text.renderPreprocess.text,faqs:{items:{link:{link:linkProps.renderPreprocess.link},answer:text.renderPreprocess.text}},image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"568x414"}}}}};

/***/ }),

/***/ "./components/atoms/image/image.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f","data":[{"type":"raw","value":"\n","position":{"start":148,"end":149}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"rendered","match":["rendered"]},{"type":"Twig.expression.type.test","filter":"defined"}],"position":{"start":149,"end":177},"output":[{"type":"raw","value":"  ","position":{"start":178,"end":180}},{"type":"output","position":{"start":180,"end":198},"stack":[{"type":"Twig.expression.type.variable","value":"rendered","match":["rendered"],"position":{"start":180,"end":198}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":180,"end":198}}]},{"type":"raw","value":"\n","position":{"start":198,"end":199}}]},"position":{"open":{"start":149,"end":177},"close":{"start":199,"end":256}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.test","filter":"defined"},{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.test","filter":"iterable","modifier":"not"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}],"position":{"start":199,"end":256},"output":[{"type":"raw","value":"  ","position":{"start":257,"end":259}},{"type":"output","position":{"start":259,"end":275},"stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"],"position":{"start":259,"end":275}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":259,"end":275}}]},{"type":"raw","value":"\n","position":{"start":275,"end":276}}]},"position":{"open":{"start":199,"end":256},"close":{"start":276,"end":337}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.test","filter":"defined"},{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.test","filter":"iterable","modifier":"not"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}],"position":{"start":276,"end":337},"output":[{"type":"raw","value":"  ","position":{"start":338,"end":340}},{"type":"output","position":{"start":340,"end":358},"stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"],"position":{"start":340,"end":358}},{"type":"Twig.expression.type.key.period","position":{"start":340,"end":358},"key":"0"},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":340,"end":358}}]},{"type":"raw","value":"\n","position":{"start":358,"end":359}}]},"position":{"open":{"start":276,"end":337},"close":{"start":359,"end":386}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"background","match":["background"]},{"type":"Twig.expression.type.operator.unary","value":"not","precidence":3,"associativity":"rightToLeft","operator":"not"}],"position":{"start":359,"end":386},"output":[{"type":"raw","value":"  <img\n    ","position":{"start":387,"end":398}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"]}],"position":{"start":398,"end":410},"output":[{"type":"raw","value":"      src=\"","position":{"start":411,"end":422}},{"type":"output","position":{"start":422,"end":435},"stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"],"position":{"start":422,"end":435}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":422,"end":435}}]},{"type":"raw","value":"\"\n    ","position":{"start":435,"end":441}}]},"position":{"open":{"start":398,"end":410},"close":{"start":441,"end":452}}},{"type":"raw","value":"\n    ","position":{"start":453,"end":458}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"]}],"position":{"start":458,"end":473},"output":[{"type":"raw","value":"      srcset=\"","position":{"start":474,"end":488}},{"type":"output","position":{"start":488,"end":504},"stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"],"position":{"start":488,"end":504}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":488,"end":504}}]},{"type":"raw","value":"\"\n    ","position":{"start":504,"end":510}}]},"position":{"open":{"start":458,"end":473},"close":{"start":510,"end":521}}},{"type":"raw","value":"\n    ","position":{"start":522,"end":527}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"]}],"position":{"start":527,"end":541},"output":[{"type":"raw","value":"      sizes=\"","position":{"start":542,"end":555}},{"type":"output","position":{"start":555,"end":566},"stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"],"position":{"start":555,"end":566}}]},{"type":"raw","value":"\"\n    ","position":{"start":566,"end":572}}]},"position":{"open":{"start":527,"end":541},"close":{"start":572,"end":583}}},{"type":"raw","value":"\n    alt=\"","position":{"start":584,"end":594}},{"type":"output","position":{"start":594,"end":603},"stack":[{"type":"Twig.expression.type.variable","value":"alt","match":["alt"],"position":{"start":594,"end":603}}]},{"type":"raw","value":"\"\n\n    ","position":{"start":603,"end":610}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":610,"end":624},"output":[{"type":"raw","value":"      title=\"","position":{"start":625,"end":638}},{"type":"output","position":{"start":638,"end":649},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":638,"end":649}}]},{"type":"raw","value":"\"\n    ","position":{"start":649,"end":655}}]},"position":{"open":{"start":610,"end":624},"close":{"start":655,"end":666}}},{"type":"raw","value":"\n    ","position":{"start":667,"end":672}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":672,"end":691},"output":[{"type":"raw","value":"      class=\"","position":{"start":692,"end":705}},{"type":"output","position":{"start":705,"end":721},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":705,"end":721}}]},{"type":"raw","value":"\"\n    ","position":{"start":721,"end":727}}]},"position":{"open":{"start":672,"end":691},"close":{"start":727,"end":738}}},{"type":"raw","value":"\n    ","position":{"start":739,"end":744}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"]}],"position":{"start":744,"end":760},"output":[{"type":"raw","value":"      loading=\"","position":{"start":761,"end":776}},{"type":"output","position":{"start":776,"end":789},"stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"],"position":{"start":776,"end":789}}]},{"type":"raw","value":"\"\n    ","position":{"start":789,"end":795}}]},"position":{"open":{"start":744,"end":760},"close":{"start":795,"end":806}}},{"type":"raw","value":"  />\n","position":{"start":807,"end":812}}]},"position":{"open":{"start":359,"end":386},"close":{"start":812,"end":822}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":812,"end":822},"output":[{"type":"raw","value":"  <div\n    ","position":{"start":823,"end":834}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"]}],"position":{"start":834,"end":846},"output":[{"type":"raw","value":"      data-src=\"","position":{"start":847,"end":863}},{"type":"output","position":{"start":863,"end":876},"stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"],"position":{"start":863,"end":876}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":863,"end":876}}]},{"type":"raw","value":"\"\n    ","position":{"start":876,"end":882}}]},"position":{"open":{"start":834,"end":846},"close":{"start":882,"end":893}}},{"type":"raw","value":"\n    ","position":{"start":894,"end":899}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"]}],"position":{"start":899,"end":914},"output":[{"type":"raw","value":"      data-srcset=\"","position":{"start":915,"end":934}},{"type":"output","position":{"start":934,"end":950},"stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"],"position":{"start":934,"end":950}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":934,"end":950}}]},{"type":"raw","value":"\"\n    ","position":{"start":950,"end":956}}]},"position":{"open":{"start":899,"end":914},"close":{"start":956,"end":967}}},{"type":"raw","value":"\n    ","position":{"start":968,"end":973}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"]}],"position":{"start":973,"end":987},"output":[{"type":"raw","value":"      data-sizes=\"","position":{"start":988,"end":1006}},{"type":"output","position":{"start":1006,"end":1017},"stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"],"position":{"start":1006,"end":1017}}]},{"type":"raw","value":"\"\n    ","position":{"start":1017,"end":1023}}]},"position":{"open":{"start":973,"end":987},"close":{"start":1023,"end":1034}}},{"type":"raw","value":"\n    ","position":{"start":1035,"end":1040}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"]}],"position":{"start":1040,"end":1056},"output":[{"type":"raw","value":"      data-loading=\"","position":{"start":1057,"end":1077}},{"type":"output","position":{"start":1077,"end":1090},"stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"],"position":{"start":1077,"end":1090}}]},{"type":"raw","value":"\"\n    ","position":{"start":1090,"end":1096}}]},"position":{"open":{"start":1040,"end":1056},"close":{"start":1096,"end":1107}}},{"type":"raw","value":"\n    data-alt=\"","position":{"start":1108,"end":1123}},{"type":"output","position":{"start":1123,"end":1132},"stack":[{"type":"Twig.expression.type.variable","value":"alt","match":["alt"],"position":{"start":1123,"end":1132}}]},{"type":"raw","value":"\"\n\n    ","position":{"start":1132,"end":1139}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":1139,"end":1153},"output":[{"type":"raw","value":"      title=\"","position":{"start":1154,"end":1167}},{"type":"output","position":{"start":1167,"end":1178},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":1167,"end":1178}}]},{"type":"raw","value":"\"\n    ","position":{"start":1178,"end":1184}}]},"position":{"open":{"start":1139,"end":1153},"close":{"start":1184,"end":1195}}},{"type":"raw","value":"\n    ","position":{"start":1196,"end":1201}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":1201,"end":1220},"output":[{"type":"raw","value":"      class=\"","position":{"start":1221,"end":1234}},{"type":"output","position":{"start":1234,"end":1250},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":1234,"end":1250}}]},{"type":"raw","value":"\"\n    ","position":{"start":1250,"end":1256}}]},"position":{"open":{"start":1201,"end":1220},"close":{"start":1256,"end":1267}}},{"type":"raw","value":"  ></div>\n","position":{"start":1268,"end":1278}}]},"position":{"open":{"start":812,"end":822},"close":{"start":1278,"end":1289}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/text/text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017","data":[{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":0,"end":19},"output":[{"type":"raw","value":"  <div>\n    ","position":{"start":20,"end":32}},{"type":"output","position":{"start":32,"end":46},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":32,"end":46}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":32,"end":46}}]},{"type":"raw","value":"\n  </div>\n","position":{"start":46,"end":56}}]},"position":{"open":{"start":0,"end":19},"close":{"start":56,"end":70}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/image-with-faqs/image-with-faqs.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/atoms/image/image.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"ea0ad3f4c81e4f961f3fa49d70165df23189daedf8050bfe7c6d8c56eee0041f18518a4fe8227c4d5a5e48191207a5cc4f1e5595674d1b5e82c8769a72dd1459","data":[{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"imageContent","position":{"start":0,"end":22},"output":[{"type":"raw","value":"  <div class=\"image-with-faqs--image\">\n    ","position":{"start":23,"end":66}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.subexpression.end","value":")","match":[")"],"expression":true,"params":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":66,"end":146}},"position":{"start":66,"end":146}},{"type":"raw","value":"    ","position":{"start":147,"end":151}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":151,"end":206}},"position":{"start":151,"end":206}},{"type":"raw","value":"  </div>\n","position":{"start":207,"end":216}}]},"position":{"open":{"start":0,"end":22},"close":{"start":216,"end":228}}},{"type":"raw","value":"\n","position":{"start":229,"end":230}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"textContent","position":{"start":230,"end":251},"output":[{"type":"raw","value":"  <div class=\"image-with-faqs--content\">\n    <div class=\"image-with-faqs--content_header\">\n      ","position":{"start":252,"end":349}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"id","expression":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.filter","value":"replace","match":["|replace","replace"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":" "},{"type":"Twig.expression.type.string","value":"-"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.filter","value":"lower","match":["|lower","lower"]},{"type":"Twig.expression.type.string","value":"-"},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type._function","fn":"random","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.number","value":100,"match":["100",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.number","value":1000,"match":["1000",null]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":349,"end":417}},"position":{"start":349,"end":417}},{"type":"raw","value":"      ","position":{"start":418,"end":424}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"4"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"id"},{"type":"Twig.expression.type.variable","value":"id","match":["id"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":424,"end":602}},"position":{"start":424,"end":602}},{"type":"raw","value":"      ","position":{"start":603,"end":609}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"subText","match":["subText"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":609,"end":672}},"position":{"start":609,"end":672}},{"type":"raw","value":"    </div>\n    <ul class=\"image-with-faqs--content_text\" aria-labelledby=","position":{"start":673,"end":746}},{"type":"output","position":{"start":746,"end":754},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":746,"end":754}}]},{"type":"raw","value":">\n      ","position":{"start":754,"end":762}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"value","expression":[{"type":"Twig.expression.type.variable","value":"faqs","match":["faqs"]}],"position":{"start":762,"end":785},"output":[{"type":"raw","value":"        ","position":{"start":786,"end":794}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"link","expression":[{"type":"Twig.expression.type.variable","value":"value","match":["value"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.key.period","key":"link"}],"position":{"start":794,"end":826}},"position":{"start":794,"end":826}},{"type":"raw","value":"        ","position":{"start":827,"end":835}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"target","expression":[{"type":"Twig.expression.type.variable","value":"value","match":["value"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.key.period","key":"target"}],"position":{"start":835,"end":871}},"position":{"start":835,"end":871}},{"type":"raw","value":"        <li>\n          <div class=\"image-with-faqs--content_text-question meckco-heading-5\">\n            ","position":{"start":872,"end":977}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"title"}],"position":{"start":977,"end":996},"output":[{"type":"raw","value":"              ","position":{"start":997,"end":1011}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"url"}],"position":{"start":1011,"end":1028},"output":[{"type":"raw","value":"                ","position":{"start":1029,"end":1045}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"withStack":[{"type":"Twig.expression.type.variable","value":"value","match":["value"]},{"type":"Twig.expression.type.key.period","key":"link"}],"position":{"start":1045,"end":1103}},"position":{"start":1045,"end":1103}},{"type":"raw","value":"              ","position":{"start":1104,"end":1118}}]},"position":{"open":{"start":1011,"end":1028},"close":{"start":1118,"end":1128}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":1118,"end":1128},"output":[{"type":"raw","value":"                <span>","position":{"start":1129,"end":1151}},{"type":"output","position":{"start":1151,"end":1167},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":1151,"end":1167}},{"type":"Twig.expression.type.key.period","position":{"start":1151,"end":1167},"key":"title"}]},{"type":"raw","value":"</span>\n              ","position":{"start":1167,"end":1189}}]},"position":{"open":{"start":1118,"end":1128},"close":{"start":1189,"end":1200}}},{"type":"raw","value":"            ","position":{"start":1201,"end":1213}}]},"position":{"open":{"start":977,"end":996},"close":{"start":1213,"end":1224}}},{"type":"raw","value":"          </div>\n          ","position":{"start":1225,"end":1252}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"value","match":["value"]},{"type":"Twig.expression.type.key.period","key":"answer"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1252,"end":1320}},"position":{"start":1252,"end":1320}},{"type":"raw","value":"        </li>\n      ","position":{"start":1321,"end":1341}}]},"position":{"open":{"start":762,"end":785},"close":{"start":1341,"end":1353}}},{"type":"raw","value":"    </ul>\n  </div>\n","position":{"start":1354,"end":1373}}]},"position":{"open":{"start":230,"end":251},"close":{"start":1373,"end":1385}}},{"type":"raw","value":"\n<div class=\"image-with-faqs image-with-faqs--pos-","position":{"start":1386,"end":1436}},{"type":"output","position":{"start":1436,"end":1455},"stack":[{"type":"Twig.expression.type.variable","value":"imagePosition","match":["imagePosition"],"position":{"start":1436,"end":1455}}]},{"type":"raw","value":"\">\n  <div class=\"grid-container\">\n    <div class=\"grid-row grid-gap\">\n      ","position":{"start":1455,"end":1531}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"imagePosition","match":["imagePosition"]},{"type":"Twig.expression.type.string","value":"left"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":1531,"end":1563},"output":[{"type":"raw","value":"        <div class=\"desktop:grid-col-5 image-with-faqs--left\">\n          ","position":{"start":1564,"end":1637}},{"type":"output","position":{"start":1637,"end":1655},"stack":[{"type":"Twig.expression.type.variable","value":"imageContent","match":["imageContent"],"position":{"start":1637,"end":1655}}]},{"type":"raw","value":"\n        </div>\n        <div class=\"desktop:grid-col-5 image-with-faqs--right\">\n          ","position":{"start":1655,"end":1745}},{"type":"output","position":{"start":1745,"end":1762},"stack":[{"type":"Twig.expression.type.variable","value":"textContent","match":["textContent"],"position":{"start":1745,"end":1762}}]},{"type":"raw","value":"\n        </div>\n      ","position":{"start":1762,"end":1784}}]},"position":{"open":{"start":1531,"end":1563},"close":{"start":1784,"end":1794}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":1784,"end":1794},"output":[{"type":"raw","value":"        <div class=\"desktop:grid-col-5 image-with-faqs--left\">\n          ","position":{"start":1795,"end":1868}},{"type":"output","position":{"start":1868,"end":1885},"stack":[{"type":"Twig.expression.type.variable","value":"textContent","match":["textContent"],"position":{"start":1868,"end":1885}}]},{"type":"raw","value":"\n        </div>\n        <div class=\"desktop:grid-col-5 image-with-faqs--right\">\n          ","position":{"start":1885,"end":1975}},{"type":"output","position":{"start":1975,"end":1993},"stack":[{"type":"Twig.expression.type.variable","value":"imageContent","match":["imageContent"],"position":{"start":1975,"end":1993}}]},{"type":"raw","value":"\n        </div>\n      ","position":{"start":1993,"end":2015}}]},"position":{"open":{"start":1784,"end":1794},"close":{"start":2015,"end":2026}}},{"type":"raw","value":"    </div>\n  </div>\n</div>\n","position":{"start":2027,"end":2027}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./images/storybook/image-styles/568x414.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";
module.exports = __webpack_require__.p + "static/media/568x414.6e530677.png";

/***/ })

}]);
//# sourceMappingURL=organisms-image-with-faqs-image-with-faqs-stories.d4338a3d.iframe.bundle.js.map