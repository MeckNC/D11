(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[9178],{

/***/ "./components/organisms/two-column-links/two-column-links.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _two_column_links_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/two-column-links/two-column-links.twig");
/* harmony import */ var _two_column_links_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_two_column_links_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _two_column_links_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/two-column-links/two-column-links.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_seal_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/seal.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_two_column_links_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Side by sides/Two column link",
  component: "Two column link",
  parameters: {
    docs: {
      description: {
        component: ``
      }
    }
  },
  argTypes: controlArgs
});
const Default = a => _two_column_links_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  image: {
    src: _images_seal_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  left: {
    heading: "2",
    displayHeading: "4",
    title: "Quick links for Voters",
    links: [{
      link: {
        link: {
          title: "Polling Places",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Vote by Mail",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Facts About Elections",
          url: "#"
        }
      }
    }]
  },
  right: {
    heading: "2",
    displayHeading: "4",
    title: "Quick links for Candidates",
    links: [{
      link: {
        link: {
          title: "Election Information",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Data and Reports",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Candidates",
          url: "#"
        }
      }
    }]
  }
};
const NoImage = a => _two_column_links_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoImage.args = {
  left: {
    heading: "2",
    displayHeading: "4",
    title: "Quick links for Voters",
    links: [{
      link: {
        link: {
          title: "Polling Places",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Vote by Mail",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Facts About Elections",
          url: "#"
        }
      }
    }]
  },
  right: {
    heading: "2",
    displayHeading: "4",
    title: "Quick links for Candidates",
    links: [{
      link: {
        link: {
          title: "Election Information",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Data and Reports",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Candidates",
          url: "#"
        }
      }
    }]
  }
};
const OneLink = a => _two_column_links_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
OneLink.args = {
  image: {
    src: _images_seal_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  left: {
    title: "Quick links for Voters",
    links: [{
      link: {
        link: {
          title: "Polling Places",
          url: "#"
        }
      }
    }]
  },
  right: {
    title: "Quick links for Candidates",
    links: [{
      link: {
        link: {
          title: "Election Information",
          url: "#"
        }
      }
    }]
  }
};
const FiveLinks = a => _two_column_links_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
FiveLinks.args = {
  image: {
    src: _images_seal_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  left: {
    title: "Quick links for Voters",
    links: [{
      link: {
        link: {
          title: "Polling Places",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Vote by Mail",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Facts About Elections",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Facts About Elections",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Facts About Elections",
          url: "#"
        }
      }
    }]
  },
  right: {
    title: "Quick links for Candidates",
    links: [{
      link: {
        link: {
          title: "Election Information",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Data and Reports",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Candidates",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Candidates",
          url: "#"
        }
      }
    }, {
      link: {
        link: {
          title: "Candidates",
          url: "#"
        }
      }
    }]
  }
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => twoColumnLink({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};
NoImage.parameters = {
  ...NoImage.parameters,
  docs: {
    ...NoImage.parameters?.docs,
    source: {
      originalSource: "args => twoColumnLink({\n  ...args\n})",
      ...NoImage.parameters?.docs?.source
    }
  }
};
OneLink.parameters = {
  ...OneLink.parameters,
  docs: {
    ...OneLink.parameters?.docs,
    source: {
      originalSource: "args => twoColumnLink({\n  ...args\n})",
      ...OneLink.parameters?.docs?.source
    }
  }
};
FiveLinks.parameters = {
  ...FiveLinks.parameters,
  docs: {
    ...FiveLinks.parameters?.docs,
    source: {
      originalSource: "args => twoColumnLink({\n  ...args\n})",
      ...FiveLinks.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default","NoImage","OneLink","FiveLinks"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "FiveLinks", 0, /* binding */ FiveLinks,
/* harmony export */   "NoImage", 0, /* binding */ NoImage,
/* harmony export */   "OneLink", 0, /* binding */ OneLink,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/organisms/two-column-links/two-column-links.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/image.component.js").oneOptional),link=__webpack_require__("./components/atoms/link/link.component.js");module.exports={datum:{id:"two-column-links",template:"@organisms/two-column-links/two-column-links.twig"},wQ:{title:"Two column links",description:"",type:"object",required:[],properties:{image:image.schema.properties.srcref,left:{title:"Left column",type:"object",required:["title"],properties:{heading:{title:"Title tag",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"4",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",type:"string"},links:{title:"Links",type:"array",minItems:1,maxItem:5,items:{type:"object",properties:{link:link.schema}}}}},right:{title:"Right column",type:"object",required:["title"],properties:{heading:{title:"Title tag",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"4",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",type:"string"},links:{title:"Links",type:"array",minItems:1,maxItem:5,items:{type:"object",properties:{link:link.schema}}}}}}},uiSchema:{image:image.uiSchema.srcref,left:{links:{items:{link:{link:link.uiSchema.link}}}},right:{links:{items:{link:{link:link.uiSchema.link}}}}},renderPreprocess:{image:image.renderPreprocess.srcref,left:{links:{items:{link:{link:link.renderPreprocess.link}}}},right:{links:{items:{link:{link:link.renderPreprocess.link}}}}}};

/***/ }),

/***/ "./components/organisms/two-column-links/two-column-links.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/image/image.twig");

__webpack_require__("./components/atoms/link/link.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"261b845bb2df7dd17a4a60c943ada5506acb8fe8fdcb1343b048c8a07a239ce72e58bd99af779d8692a2ffc5bd650296b29a3ccacc4fc8fc1b3831b291fe9852","data":[{"type":"raw","value":"<div class=\"two-column-links\">\n  <div class=\"grid-container\">\n    <div class=\"grid-row\">\n      <div class=\"desktop:grid-col-5 mobile:grid-col-12 two-column-links--left\">\n        <div class=\"two-column-links--left_header\">\n          ","position":{"start":0,"end":232}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"heading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"displayHeading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"4"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"title"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":232,"end":396}},"position":{"start":232,"end":396}},{"type":"raw","value":"          <hr>\n        </div>\n        <ul class=\"two-column-links--left_links usa-list usa-list--unstyled\">\n          ","position":{"start":397,"end":515}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"value","expression":[{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"links"}],"position":{"start":515,"end":544},"output":[{"type":"raw","value":"            <li class=\"two-column-links--left_link\">\n              ","position":{"start":545,"end":612}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"withStack":[{"type":"Twig.expression.type.variable","value":"value","match":["value"]},{"type":"Twig.expression.type.key.period","key":"link"}],"position":{"start":612,"end":670}},"position":{"start":612,"end":670}},{"type":"raw","value":"            </li>\n          ","position":{"start":671,"end":699}}]},"position":{"open":{"start":515,"end":544},"close":{"start":699,"end":711}}},{"type":"raw","value":"        </ul>\n      </div>\n      <div class=\"desktop:grid-col-2 mobile:grid-col-12 two-column-links--image\">\n        ","position":{"start":712,"end":829}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":829,"end":843},"output":[{"type":"raw","value":"          ","position":{"start":844,"end":854}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":854,"end":922}},"position":{"start":854,"end":922}},{"type":"raw","value":"          ","position":{"start":923,"end":933}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":933,"end":988}},"position":{"start":933,"end":988}},{"type":"raw","value":"        ","position":{"start":989,"end":997}}]},"position":{"open":{"start":829,"end":843},"close":{"start":997,"end":1008}}},{"type":"raw","value":"      </div>\n      <div class=\"desktop:grid-col-5 mobile:grid-col-12 two-column-links--right\">\n        <div class=\"two-column-links--right_header\">\n          ","position":{"start":1009,"end":1167}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"heading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"displayHeading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"4"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"title"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1167,"end":1334}},"position":{"start":1167,"end":1334}},{"type":"raw","value":"          <hr>\n        </div>\n        <ul class=\"two-column-links--right_links usa-list usa-list--unstyled\">\n          ","position":{"start":1335,"end":1454}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":"key","valueVar":"value","expression":[{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"links"}],"position":{"start":1454,"end":1488},"output":[{"type":"raw","value":"            <li class=\"two-column-links--right_link\">\n              ","position":{"start":1489,"end":1557}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"withStack":[{"type":"Twig.expression.type.variable","value":"value","match":["value"]},{"type":"Twig.expression.type.key.period","key":"link"}],"position":{"start":1557,"end":1615}},"position":{"start":1557,"end":1615}},{"type":"raw","value":"            </li>\n          ","position":{"start":1616,"end":1644}}]},"position":{"open":{"start":1454,"end":1488},"close":{"start":1644,"end":1656}}},{"type":"raw","value":"        </ul>\n      </div>\n    </div>\n  </div>\n</div>\n","position":{"start":1657,"end":1657}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-two-column-links-two-column-links-stories.70402d44.iframe.bundle.js.map