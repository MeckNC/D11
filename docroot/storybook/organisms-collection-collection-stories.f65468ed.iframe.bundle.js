(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[3580],{

/***/ "./components/organisms/collection/collection.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _collection_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/collection/collection.twig");
/* harmony import */ var _collection_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_collection_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _collection_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/collection/collection.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_collection_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Organisms/Collection",
  component: "Collection",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Collection component

Source: https://designsystem.digital.gov/components/collection/
`
      }
    }
  }
});
const Collection = a => _collection_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Collection.args = {
  collectionItems: [{
    header: {
      heading: "3",
      text: "Gears of Government President\u2019s Award winners",
      url: "https://trumpadministration.archives.performance.gov/presidents-winners-press-release/",
      classNames: "usa-collection__heading"
    },
    description: "Today, the Administration announces the winners of the Gears of\n      Government President\u2019s Award. This program recognizes the contributions\n      of individuals and teams across the federal workforce who make a\n      profound difference in the lives of the American people.",
    metaMoreInfo: [{
      text: "By Constance Lu"
    }, {
      text: "<time datetime=\"2020-09-30T12:00:00+01:00\"> September 30, 2020 </time>"
    }],
    metaTag: [{
      new: !0,
      text: "New"
    }, {
      text: "PMA"
    }, {
      text: "OMB"
    }]
  }, {
    header: {
      heading: "3",
      text: "Women-owned small business dashboard",
      url: "https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/",
      classNames: "usa-collection__heading"
    },
    description: "In honor of National Women\u2019s Small Business Month, we\u2019ve partnered with\n        SBA\u2019s Office of Government Contracting and Business Development and\n        Office of Program Performance, Analysis, and Evaluation to highlight the\n        Women-Owned Small Businesses (WOSBs) data dashboard!",
    metaMoreInfo: [{
      text: "By Constance Lu"
    }, {
      text: "<time datetime=\"2020-09-30T12:00:00+01:00\"> September 30, 2020 </time>"
    }],
    metaTag: [{
      text: "SBA"
    }]
  }, {
    header: {
      heading: "3",
      text: "September 2020 updates show progress on cross-agency and agency\n          priority goals",
      url: "https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/",
      classNames: "usa-collection__heading"
    },
    description: "Today, we published progress updates for both Cross-Agency Priority\n        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n        FY2020. These updates highlight recent milestones and accomplishments as\n        well as related initiatives that support progress towards a more modern\n        and effective government.",
    metaMoreInfo: [{
      text: "By Eric L. Miller"
    }, {
      text: "<time datetime=\"2020-09-17T12:00:00+01:00\"> September 17, 2020 </time>"
    }],
    metaTag: [{
      text: "Quarterly update"
    }, {
      text: "CAP goal"
    }, {
      text: "APG"
    }]
  }]
};
const CollectionMediaThumbnail = a => _collection_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
CollectionMediaThumbnail.args = {
  collectionItems: [{
    header: {
      heading: "3",
      text: "Gears of Government President\u2019s Award winners",
      url: "https://trumpadministration.archives.performance.gov/presidents-winners-press-release/",
      classNames: "usa-collection__heading"
    },
    image: {
      alt: "Woman Owned Small Business Federal Contracts",
      src: "https://www.performance.gov/img/blog/wosb1.jpg",
      classNames: "usa-collection__img"
    },
    description: "Today, the Administration announces the winners of the Gears of\n      Government President\u2019s Award. This program recognizes the contributions\n      of individuals and teams across the federal workforce who make a\n      profound difference in the lives of the American people.",
    metaMoreInfo: [{
      text: "By Constance Lu"
    }, {
      text: "<time datetime=\"2020-09-30T12:00:00+01:00\"> September 30, 2020 </time>"
    }],
    metaTag: [{
      new: !0,
      text: "New"
    }, {
      text: "PMA"
    }, {
      text: "OMB"
    }]
  }, {
    header: {
      heading: "3",
      text: "Women-owned small business dashboard",
      url: "https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/",
      classNames: "usa-collection__heading"
    },
    image: {
      alt: "Gears of Government Awards - President's Award",
      src: "https://trumpadministration.archives.performance.gov/img/GoG/GoG-logo.png",
      classNames: "usa-collection__img"
    },
    description: "In honor of National Women\u2019s Small Business Month, we\u2019ve partnered with\n        SBA\u2019s Office of Government Contracting and Business Development and\n        Office of Program Performance, Analysis, and Evaluation to highlight the\n        Women-Owned Small Businesses (WOSBs) data dashboard!",
    metaMoreInfo: [{
      text: "By Constance Lu"
    }, {
      text: "<time datetime=\"2020-09-30T12:00:00+01:00\"> September 30, 2020 </time>"
    }],
    metaTag: [{
      text: "SBA"
    }]
  }, {
    header: {
      heading: "3",
      text: "September 2020 updates show progress on cross-agency and agency\n          priority goals",
      url: "https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/",
      classNames: "usa-collection__heading"
    },
    image: {
      alt: "September 2020 Updates",
      src: "https://www.performance.gov/img/blog/sept-2020.png",
      classNames: "usa-collection__img"
    },
    description: "Today, we published progress updates for both Cross-Agency Priority\n        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n        FY2020. These updates highlight recent milestones and accomplishments as\n        well as related initiatives that support progress towards a more modern\n        and effective government.",
    metaMoreInfo: [{
      text: "By Eric L. Miller"
    }, {
      text: "<time datetime=\"2020-09-17T12:00:00+01:00\"> September 17, 2020 </time>"
    }],
    metaTag: [{
      text: "Quarterly update"
    }, {
      text: "CAP goal"
    }, {
      text: "APG"
    }]
  }],
  style: "media-thumbnail"
};
const CollectionCalendarDisplay = a => _collection_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
CollectionCalendarDisplay.args = {
  collectionItems: [{
    header: {
      heading: "3",
      text: "Gears of Government President\u2019s Award winners",
      url: "https://trumpadministration.archives.performance.gov/presidents-winners-press-release/",
      classNames: "usa-collection__heading"
    },
    datetime: "2020-09-30T12:00:00+01:00",
    description: "Today, the Administration announces the winners of the Gears of\n      Government President\u2019s Award. This program recognizes the contributions\n      of individuals and teams across the federal workforce who make a\n      profound difference in the lives of the American people."
  }, {
    header: {
      heading: "h3",
      text: "Women-owned small business dashboard",
      url: "https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/",
      classNames: "usa-collection__heading"
    },
    datetime: "2020-09-30T12:00:00+01:00",
    description: "In honor of National Women\u2019s Small Business Month, we\u2019ve partnered with\n        SBA\u2019s Office of Government Contracting and Business Development and\n        Office of Program Performance, Analysis, and Evaluation to highlight the\n        Women-Owned Small Businesses (WOSBs) data dashboard!"
  }, {
    header: {
      heading: "3",
      text: "September 2020 updates show progress on cross-agency and agency\n          priority goals",
      url: "https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/",
      classNames: "usa-collection__heading"
    },
    datetime: "2020-09-17T12:00:00+01:00",
    description: "Today, we published progress updates for both Cross-Agency Priority\n        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n        FY2020. These updates highlight recent milestones and accomplishments as\n        well as related initiatives that support progress towards a more modern\n        and effective government."
  }],
  style: "calendar-display"
};
const CollectionHeadingsOnly = a => _collection_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
CollectionHeadingsOnly.args = {
  collectionItems: [{
    header: {
      heading: "3",
      text: "Gears of Government President\u2019s Award winners",
      url: "https://trumpadministration.archives.performance.gov/presidents-winners-press-release/",
      classNames: "usa-collection__heading"
    },
    description: "Today, the Administration announces the winners of the Gears of\n      Government President\u2019s Award. This program recognizes the contributions\n      of individuals and teams across the federal workforce who make a\n      profound difference in the lives of the American people.",
    metaMoreInfo: [{
      text: "<svg class=\"usa-icon position-relative bottom-neg-2px\" aria-hidden=\"true\" role=\"img\"> <use xlink:href=\"images/uswds/sprite.svg#public\"></use></svg>Digital.gov"
    }]
  }, {
    header: {
      heading: "3",
      text: "Women-owned small business dashboard",
      url: "https://trumpadministration.archives.performance.gov/sba-wosb-dashboard/",
      classNames: "usa-collection__heading"
    },
    description: "In honor of National Women\u2019s Small Business Month, we\u2019ve partnered with\n        SBA\u2019s Office of Government Contracting and Business Development and\n        Office of Program Performance, Analysis, and Evaluation to highlight the\n        Women-Owned Small Businesses (WOSBs) data dashboard!",
    metaMoreInfo: [{
      text: "<svg\n            class=\"usa-icon position-relative bottom-neg-2px\"\n            aria-hidden=\"true\"\n            role=\"img\"\n          >\n            <use xlink:href=\"images/uswds/sprite.svg#public\"></use>\n          </svg>\n          U.S. Web Design System"
    }]
  }, {
    header: {
      heading: "3",
      text: "September 2020 updates show progress on cross-agency and agency\n          priority goals",
      url: "https://trumpadministration.archives.performance.gov/September-2020-Updates-Show-Progress/",
      classNames: "usa-collection__heading"
    },
    description: "Today, we published progress updates for both Cross-Agency Priority\n        (CAP) Goals and Agency Priority Goals (APGs) for the third quarter of\n        FY2020. These updates highlight recent milestones and accomplishments as\n        well as related initiatives that support progress towards a more modern\n        and effective government.",
    metaMoreInfo: [{
      text: "<svg\n            class=\"usa-icon position-relative bottom-neg-2px\"\n            aria-hidden=\"true\"\n            role=\"img\"\n          >\n            <use xlink:href=\"images/uswds/sprite.svg#public\"></use>\n          </svg>\n          18F"
    }]
  }],
  style: "headings-only"
};
Collection.parameters = {
  ...Collection.parameters,
  docs: {
    ...Collection.parameters?.docs,
    source: {
      originalSource: "args => collection({\n  ...args\n})",
      ...Collection.parameters?.docs?.source
    }
  }
};
CollectionMediaThumbnail.parameters = {
  ...CollectionMediaThumbnail.parameters,
  docs: {
    ...CollectionMediaThumbnail.parameters?.docs,
    source: {
      originalSource: "args => collection({\n  ...args\n})",
      ...CollectionMediaThumbnail.parameters?.docs?.source
    }
  }
};
CollectionCalendarDisplay.parameters = {
  ...CollectionCalendarDisplay.parameters,
  docs: {
    ...CollectionCalendarDisplay.parameters?.docs,
    source: {
      originalSource: "args => collection({\n  ...args\n})",
      ...CollectionCalendarDisplay.parameters?.docs?.source
    }
  }
};
CollectionHeadingsOnly.parameters = {
  ...CollectionHeadingsOnly.parameters,
  docs: {
    ...CollectionHeadingsOnly.parameters?.docs,
    source: {
      originalSource: "args => collection({\n  ...args\n})",
      ...CollectionHeadingsOnly.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Collection","CollectionMediaThumbnail","CollectionCalendarDisplay","CollectionHeadingsOnly"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Collection", 0, /* binding */ Collection,
/* harmony export */   "CollectionCalendarDisplay", 0, /* binding */ CollectionCalendarDisplay,
/* harmony export */   "CollectionHeadingsOnly", 0, /* binding */ CollectionHeadingsOnly,
/* harmony export */   "CollectionMediaThumbnail", 0, /* binding */ CollectionMediaThumbnail,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/image/image.component.js":
/***/ (function(module) {

module.exports={datum:{id:"image",template:"@atoms/image/image.twig"},schema:{title:"Image",description:"Image atom.",type:"object",required:[],properties:{srcref:{type:"array",format:"entity_reference",items:{type:"object"},title:"Image",description:"Select image to display",$filters:{$func:"entity_type",$vars:{target_type:"media",bundles:["acquia_dam_image"]}}},src:{type:"string",title:"src"},title:{type:"string",title:"Title",description:"Title tag for image."},alt:{type:"string",title:"alt",description:"Alt tag for image."},background:{type:"boolean",title:"Background",description:"Display image as a background image.",format:"checkbox",default:!1},classNames:{type:"string",title:"additional class"},sizes:{type:"string",title:"Sizes"},srcset:{type:"string",title:"Srcset"},loading:{type:"string",title:"Loading"}}},uiSchema:{srcref:{"ui:field":"entity_browser","ui:options":{browser:"rjsf_dam_image_browser",preview:"grid",thumbnail:"media_library"}},src:{"ui:widget":"hidden"},sizes:{"ui:widget":"hidden"},srcset:{"ui:widget":"hidden"},loading:{"ui:widget":"hidden"}},renderPreprocess:{srcref:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"full"}}}}};const required=JSON.parse(JSON.stringify(module.exports));required.schema.properties.srcref.minItems=1,module.exports.required=required;const oneRequired=JSON.parse(JSON.stringify(module.exports));oneRequired.schema.properties.srcref.minItems=1,oneRequired.schema.properties.srcref.maxItems=1,module.exports.oneRequired=oneRequired;const oneOptional=JSON.parse(JSON.stringify(module.exports));oneOptional.schema.properties.srcref.maxItems=1,module.exports.oneOptional=oneOptional;

/***/ }),

/***/ "./components/organisms/collection/collection.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const header=__webpack_require__("./components/atoms/subheading/subheading.component.js"),image=__webpack_require__("./components/atoms/image/image.component.js");module.exports={datum:{id:"collection",template:"@organisms/collection/collection.twig"},w:{title:"Collection",type:"object",required:["collectionItems"],properties:{collectionItems:{title:"Collection items",type:"array",minItems:1,items:{type:"object",properties:{header:{type:"object",properties:header.schema.properties},image:{type:"object",properties:image.schema.properties},datetime:{type:"string",format:"date-time"},description:{title:"Description",type:"string"},metaMoreInfo:{type:"array",items:{type:"object",properties:{text:{type:"string"}}}},metaTag:{type:"array",items:{type:"object",properties:{text:{type:"string"},new:{type:"boolean",format:"checkbox",default:!1}}}}}}},style:{type:"string",default:"",enum:["","media-thumbnail","calendar-display","headings-only"],enumNames:["Default","Media thumbnail","Calendar display","Headings only"]}}}};

/***/ }),

/***/ "./components/atoms/image/image.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f","data":[{"type":"raw","value":"\n","position":{"start":148,"end":149}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"rendered","match":["rendered"]},{"type":"Twig.expression.type.test","filter":"defined"}],"position":{"start":149,"end":177},"output":[{"type":"raw","value":"  ","position":{"start":178,"end":180}},{"type":"output","position":{"start":180,"end":198},"stack":[{"type":"Twig.expression.type.variable","value":"rendered","match":["rendered"],"position":{"start":180,"end":198}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":180,"end":198}}]},{"type":"raw","value":"\n","position":{"start":198,"end":199}}]},"position":{"open":{"start":149,"end":177},"close":{"start":199,"end":256}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.test","filter":"defined"},{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.test","filter":"iterable","modifier":"not"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}],"position":{"start":199,"end":256},"output":[{"type":"raw","value":"  ","position":{"start":257,"end":259}},{"type":"output","position":{"start":259,"end":275},"stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"],"position":{"start":259,"end":275}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":259,"end":275}}]},{"type":"raw","value":"\n","position":{"start":275,"end":276}}]},"position":{"open":{"start":199,"end":256},"close":{"start":276,"end":337}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.test","filter":"defined"},{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.test","filter":"iterable","modifier":"not"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}],"position":{"start":276,"end":337},"output":[{"type":"raw","value":"  ","position":{"start":338,"end":340}},{"type":"output","position":{"start":340,"end":358},"stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"],"position":{"start":340,"end":358}},{"type":"Twig.expression.type.key.period","position":{"start":340,"end":358},"key":"0"},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":340,"end":358}}]},{"type":"raw","value":"\n","position":{"start":358,"end":359}}]},"position":{"open":{"start":276,"end":337},"close":{"start":359,"end":386}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"background","match":["background"]},{"type":"Twig.expression.type.operator.unary","value":"not","precidence":3,"associativity":"rightToLeft","operator":"not"}],"position":{"start":359,"end":386},"output":[{"type":"raw","value":"  <img\n    ","position":{"start":387,"end":398}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"]}],"position":{"start":398,"end":410},"output":[{"type":"raw","value":"      src=\"","position":{"start":411,"end":422}},{"type":"output","position":{"start":422,"end":435},"stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"],"position":{"start":422,"end":435}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":422,"end":435}}]},{"type":"raw","value":"\"\n    ","position":{"start":435,"end":441}}]},"position":{"open":{"start":398,"end":410},"close":{"start":441,"end":452}}},{"type":"raw","value":"\n    ","position":{"start":453,"end":458}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"]}],"position":{"start":458,"end":473},"output":[{"type":"raw","value":"      srcset=\"","position":{"start":474,"end":488}},{"type":"output","position":{"start":488,"end":504},"stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"],"position":{"start":488,"end":504}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":488,"end":504}}]},{"type":"raw","value":"\"\n    ","position":{"start":504,"end":510}}]},"position":{"open":{"start":458,"end":473},"close":{"start":510,"end":521}}},{"type":"raw","value":"\n    ","position":{"start":522,"end":527}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"]}],"position":{"start":527,"end":541},"output":[{"type":"raw","value":"      sizes=\"","position":{"start":542,"end":555}},{"type":"output","position":{"start":555,"end":566},"stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"],"position":{"start":555,"end":566}}]},{"type":"raw","value":"\"\n    ","position":{"start":566,"end":572}}]},"position":{"open":{"start":527,"end":541},"close":{"start":572,"end":583}}},{"type":"raw","value":"\n    alt=\"","position":{"start":584,"end":594}},{"type":"output","position":{"start":594,"end":603},"stack":[{"type":"Twig.expression.type.variable","value":"alt","match":["alt"],"position":{"start":594,"end":603}}]},{"type":"raw","value":"\"\n\n    ","position":{"start":603,"end":610}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":610,"end":624},"output":[{"type":"raw","value":"      title=\"","position":{"start":625,"end":638}},{"type":"output","position":{"start":638,"end":649},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":638,"end":649}}]},{"type":"raw","value":"\"\n    ","position":{"start":649,"end":655}}]},"position":{"open":{"start":610,"end":624},"close":{"start":655,"end":666}}},{"type":"raw","value":"\n    ","position":{"start":667,"end":672}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":672,"end":691},"output":[{"type":"raw","value":"      class=\"","position":{"start":692,"end":705}},{"type":"output","position":{"start":705,"end":721},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":705,"end":721}}]},{"type":"raw","value":"\"\n    ","position":{"start":721,"end":727}}]},"position":{"open":{"start":672,"end":691},"close":{"start":727,"end":738}}},{"type":"raw","value":"\n    ","position":{"start":739,"end":744}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"]}],"position":{"start":744,"end":760},"output":[{"type":"raw","value":"      loading=\"","position":{"start":761,"end":776}},{"type":"output","position":{"start":776,"end":789},"stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"],"position":{"start":776,"end":789}}]},{"type":"raw","value":"\"\n    ","position":{"start":789,"end":795}}]},"position":{"open":{"start":744,"end":760},"close":{"start":795,"end":806}}},{"type":"raw","value":"  />\n","position":{"start":807,"end":812}}]},"position":{"open":{"start":359,"end":386},"close":{"start":812,"end":822}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":812,"end":822},"output":[{"type":"raw","value":"  <div\n    ","position":{"start":823,"end":834}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"]}],"position":{"start":834,"end":846},"output":[{"type":"raw","value":"      data-src=\"","position":{"start":847,"end":863}},{"type":"output","position":{"start":863,"end":876},"stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"],"position":{"start":863,"end":876}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":863,"end":876}}]},{"type":"raw","value":"\"\n    ","position":{"start":876,"end":882}}]},"position":{"open":{"start":834,"end":846},"close":{"start":882,"end":893}}},{"type":"raw","value":"\n    ","position":{"start":894,"end":899}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"]}],"position":{"start":899,"end":914},"output":[{"type":"raw","value":"      data-srcset=\"","position":{"start":915,"end":934}},{"type":"output","position":{"start":934,"end":950},"stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"],"position":{"start":934,"end":950}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":934,"end":950}}]},{"type":"raw","value":"\"\n    ","position":{"start":950,"end":956}}]},"position":{"open":{"start":899,"end":914},"close":{"start":956,"end":967}}},{"type":"raw","value":"\n    ","position":{"start":968,"end":973}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"]}],"position":{"start":973,"end":987},"output":[{"type":"raw","value":"      data-sizes=\"","position":{"start":988,"end":1006}},{"type":"output","position":{"start":1006,"end":1017},"stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"],"position":{"start":1006,"end":1017}}]},{"type":"raw","value":"\"\n    ","position":{"start":1017,"end":1023}}]},"position":{"open":{"start":973,"end":987},"close":{"start":1023,"end":1034}}},{"type":"raw","value":"\n    ","position":{"start":1035,"end":1040}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"]}],"position":{"start":1040,"end":1056},"output":[{"type":"raw","value":"      data-loading=\"","position":{"start":1057,"end":1077}},{"type":"output","position":{"start":1077,"end":1090},"stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"],"position":{"start":1077,"end":1090}}]},{"type":"raw","value":"\"\n    ","position":{"start":1090,"end":1096}}]},"position":{"open":{"start":1040,"end":1056},"close":{"start":1096,"end":1107}}},{"type":"raw","value":"\n    data-alt=\"","position":{"start":1108,"end":1123}},{"type":"output","position":{"start":1123,"end":1132},"stack":[{"type":"Twig.expression.type.variable","value":"alt","match":["alt"],"position":{"start":1123,"end":1132}}]},{"type":"raw","value":"\"\n\n    ","position":{"start":1132,"end":1139}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":1139,"end":1153},"output":[{"type":"raw","value":"      title=\"","position":{"start":1154,"end":1167}},{"type":"output","position":{"start":1167,"end":1178},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":1167,"end":1178}}]},{"type":"raw","value":"\"\n    ","position":{"start":1178,"end":1184}}]},"position":{"open":{"start":1139,"end":1153},"close":{"start":1184,"end":1195}}},{"type":"raw","value":"\n    ","position":{"start":1196,"end":1201}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":1201,"end":1220},"output":[{"type":"raw","value":"      class=\"","position":{"start":1221,"end":1234}},{"type":"output","position":{"start":1234,"end":1250},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":1234,"end":1250}}]},{"type":"raw","value":"\"\n    ","position":{"start":1250,"end":1256}}]},"position":{"open":{"start":1201,"end":1220},"close":{"start":1256,"end":1267}}},{"type":"raw","value":"  ></div>\n","position":{"start":1268,"end":1278}}]},"position":{"open":{"start":812,"end":822},"close":{"start":1278,"end":1289}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/collection/_collection-item.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/organisms/collection/calendar-icon.twig");

__webpack_require__("./components/atoms/image/image.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8e7ce6219ebe5110999b7a28ebdac763dc943b602c575ddee4626820453d24ac51360bf27b7d77bd9a92589713caa8fd1d3e33d80bbd92f36434ea7c2d0f286a","data":[{"type":"raw","value":"<li class=\"usa-collection__item\">\n\n    ","position":{"start":0,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"]},{"type":"Twig.expression.type.string","value":"media-thumbnail"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":39,"end":72},"output":[{"type":"raw","value":"      ","position":{"start":73,"end":79}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":79,"end":129}},"position":{"start":79,"end":129}},{"type":"raw","value":"    ","position":{"start":130,"end":134}}]},"position":{"open":{"start":39,"end":72},"close":{"start":134,"end":145}}},{"type":"raw","value":"\n  ","position":{"start":146,"end":149}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"]},{"type":"Twig.expression.type.string","value":"calendar-display"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":149,"end":183},"output":[{"type":"raw","value":"    ","position":{"start":184,"end":188}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"ecb50b14acf9ef9e81bc72c7b607483d86fc937ac292970500900986e7126ae2a4090a84da2c5dea8c46650bf4c402d4db5fcfa05b404c059377c7d09d8f231e"}],"withStack":[{"type":"Twig.expression.type.variable","value":"datetime","match":["datetime"]}],"position":{"start":188,"end":238}},"position":{"start":188,"end":238}},{"type":"raw","value":"  ","position":{"start":239,"end":241}}]},"position":{"open":{"start":149,"end":183},"close":{"start":241,"end":252}}},{"type":"raw","value":"\n  <div class=\"usa-collection__body\">\n    ","position":{"start":253,"end":295}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.variable","value":"header","match":["header"]}],"position":{"start":295,"end":356}},"position":{"start":295,"end":356}},{"type":"raw","value":"    ","position":{"start":357,"end":361}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"]},{"type":"Twig.expression.type.string","value":"headings-only"},{"type":"Twig.expression.type.operator.binary","value":"!=","precidence":9,"associativity":"leftToRight","operator":"!="}],"position":{"start":361,"end":394},"output":[{"type":"raw","value":"    <p class=\"usa-collection__description\">\n      ","position":{"start":395,"end":445}},{"type":"output","position":{"start":445,"end":460},"stack":[{"type":"Twig.expression.type.variable","value":"description","match":["description"],"position":{"start":445,"end":460}}]},{"type":"raw","value":"\n    </p>\n    ","position":{"start":460,"end":474}}]},"position":{"open":{"start":361,"end":394},"close":{"start":474,"end":485}}},{"type":"raw","value":"    ","position":{"start":486,"end":490}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"metaMoreInfo","match":["metaMoreInfo"]}],"position":{"start":490,"end":511},"output":[{"type":"raw","value":"    <ul class=\"usa-collection__meta\" aria-label=\"More information\">\n      ","position":{"start":512,"end":586}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"metaMoreInfo","match":["metaMoreInfo"]}],"position":{"start":586,"end":616},"output":[{"type":"raw","value":"      <li class=\"usa-collection__meta-item\">\n        ","position":{"start":617,"end":670}},{"type":"output","position":{"start":670,"end":685},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":670,"end":685}},{"type":"Twig.expression.type.key.period","position":{"start":670,"end":685},"key":"text"}]},{"type":"raw","value":"\n      </li>\n      ","position":{"start":685,"end":704}}]},"position":{"open":{"start":586,"end":616},"close":{"start":704,"end":716}}},{"type":"raw","value":"    </ul>\n    ","position":{"start":717,"end":731}}]},"position":{"open":{"start":490,"end":511},"close":{"start":731,"end":742}}},{"type":"raw","value":"\n    ","position":{"start":743,"end":748}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"metaTag","match":["metaTag"]}],"position":{"start":748,"end":764},"output":[{"type":"raw","value":"      <ul class=\"usa-collection__meta\" aria-label=\"Topics\">\n        ","position":{"start":765,"end":833}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"metaTag","match":["metaTag"]}],"position":{"start":833,"end":858},"output":[{"type":"raw","value":"          <li class=\"usa-collection__meta-item usa-tag ","position":{"start":859,"end":914}},{"type":"output","position":{"start":914,"end":944},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":914,"end":944}},{"type":"Twig.expression.type.key.period","position":{"start":914,"end":944},"key":"new"},{"type":"Twig.expression.type.string","value":"usa-tag--new","position":{"start":914,"end":944}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":914,"end":944},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n            ","position":{"start":944,"end":959}},{"type":"output","position":{"start":959,"end":974},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":959,"end":974}},{"type":"Twig.expression.type.key.period","position":{"start":959,"end":974},"key":"text"}]},{"type":"raw","value":"\n          </li>\n        ","position":{"start":974,"end":999}}]},"position":{"open":{"start":833,"end":858},"close":{"start":999,"end":1011}}},{"type":"raw","value":"      </ul>\n    ","position":{"start":1012,"end":1028}}]},"position":{"open":{"start":748,"end":764},"close":{"start":1028,"end":1039}}},{"type":"raw","value":"  </div>\n</li>\n","position":{"start":1040,"end":1040}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/collection/calendar-icon.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"ecb50b14acf9ef9e81bc72c7b607483d86fc937ac292970500900986e7126ae2a4090a84da2c5dea8c46650bf4c402d4db5fcfa05b404c059377c7d09d8f231e","data":[{"type":"raw","value":"<div class=\"usa-collection__calendar-date\">\n<time datetime=\"","position":{"start":0,"end":60}},{"type":"output","position":{"start":60,"end":72},"stack":[{"type":"Twig.expression.type.variable","value":"datetime","match":["datetime"],"position":{"start":60,"end":72}}]},{"type":"raw","value":"\">\n  <span class=\"usa-collection__calendar-date-month\">","position":{"start":72,"end":127}},{"type":"output","position":{"start":127,"end":151},"stack":[{"type":"Twig.expression.type.variable","value":"datetime","match":["datetime"],"position":{"start":127,"end":151}},{"type":"Twig.expression.type.filter","value":"date","match":["|date","date"],"position":{"start":127,"end":151},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":127,"end":151}},{"type":"Twig.expression.type.string","value":"M","position":{"start":127,"end":151}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":127,"end":151},"expression":false}]}]},{"type":"raw","value":"</span>\n  <span class=\"usa-collection__calendar-date-day\">","position":{"start":151,"end":209}},{"type":"output","position":{"start":209,"end":233},"stack":[{"type":"Twig.expression.type.variable","value":"datetime","match":["datetime"],"position":{"start":209,"end":233}},{"type":"Twig.expression.type.filter","value":"date","match":["|date","date"],"position":{"start":209,"end":233},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":209,"end":233}},{"type":"Twig.expression.type.string","value":"d","position":{"start":209,"end":233}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":209,"end":233},"expression":false}]}]},{"type":"raw","value":"</span>\n</time>\n</div>\n","position":{"start":233,"end":233}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/collection/collection.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/organisms/collection/_collection-item.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"dec9455292215774d4edeab0087218d7e24041c5521a48cccffdffcb229fda9c49f4c0306a5dceb4477e20748ccaff01ebc9936419806ce5bd83df8e0dce4677","data":[{"type":"raw","value":"<ul class=\"usa-collection\">\n  ","position":{"start":0,"end":30}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"collectionItems","match":["collectionItems"]}],"position":{"start":30,"end":63},"output":[{"type":"raw","value":"    ","position":{"start":64,"end":68}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8e7ce6219ebe5110999b7a28ebdac763dc943b602c575ddee4626820453d24ac51360bf27b7d77bd9a92589713caa8fd1d3e33d80bbd92f36434ea7c2d0f286a"}],"withStack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]}],"position":{"start":68,"end":117}},"position":{"start":68,"end":117}},{"type":"raw","value":"  ","position":{"start":118,"end":120}}]},"position":{"open":{"start":30,"end":63},"close":{"start":120,"end":132}}},{"type":"raw","value":"</ul>\n","position":{"start":133,"end":133}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-collection-collection-stories.f65468ed.iframe.bundle.js.map