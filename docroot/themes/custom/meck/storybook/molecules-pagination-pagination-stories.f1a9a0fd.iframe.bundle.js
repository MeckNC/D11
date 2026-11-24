(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[5820],{

/***/ "./components/molecules/pagination/pagination.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _pagination_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/pagination/pagination.twig");
/* harmony import */ var _pagination_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_pagination_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _pagination_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/pagination/pagination.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_pagination_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Page structure/Pagination",
  component: "Pagination",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Pagination component

Source: https://designsystem.digital.gov/components/pagination/
`
      }
    }
  }
});
const FirstPage = a => _pagination_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
FirstPage.args = {
  items: {
    next: {
      href: "#"
    },
    pages: [{
      text: "1",
      href: "#"
    }, {
      text: "2",
      href: "#"
    }, {
      text: "3",
      href: "#"
    }, {
      text: "4",
      href: "#"
    }, {
      text: "5",
      href: "#"
    }]
  },
  ellipses: {
    next: "true"
  },
  current: 1
};
const Middle = a => _pagination_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Middle.args = {
  items: {
    previous: {
      href: "#"
    },
    next: {
      href: "#"
    },
    pages: [{
      text: "2",
      href: "#"
    }, {
      text: "3",
      href: "#"
    }, {
      text: "4",
      href: "#"
    }, {
      text: "5",
      href: "#"
    }, {
      text: "6",
      href: "#"
    }]
  },
  ellipses: {
    previous: "true",
    next: "true"
  },
  current: 4
};
const LastPage = a => _pagination_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
LastPage.args = {
  items: {
    previous: {
      href: "#"
    },
    pages: [{
      text: "5",
      href: "#"
    }, {
      text: "6",
      href: "#"
    }, {
      text: "7",
      href: "#"
    }, {
      text: "8",
      href: "#"
    }, {
      text: "9",
      href: "#"
    }]
  },
  ellipses: {
    previous: "true"
  },
  current: 9
};
FirstPage.parameters = {
  ...FirstPage.parameters,
  docs: {
    ...FirstPage.parameters?.docs,
    source: {
      originalSource: "args => pagination({\n  ...args\n})",
      ...FirstPage.parameters?.docs?.source
    }
  }
};
Middle.parameters = {
  ...Middle.parameters,
  docs: {
    ...Middle.parameters?.docs,
    source: {
      originalSource: "args => pagination({\n  ...args\n})",
      ...Middle.parameters?.docs?.source
    }
  }
};
LastPage.parameters = {
  ...LastPage.parameters,
  docs: {
    ...LastPage.parameters?.docs,
    source: {
      originalSource: "args => pagination({\n  ...args\n})",
      ...LastPage.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["FirstPage","Middle","LastPage"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "FirstPage", 0, /* binding */ FirstPage,
/* harmony export */   "LastPage", 0, /* binding */ LastPage,
/* harmony export */   "Middle", 0, /* binding */ Middle,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/pagination/pagination.component.js":
/***/ (function(module) {

module.exports={datum:{id:"pagination",template:"@molecules/pagination/pagination.twig"},w:{title:"Pagination",description:"Pagination is navigation for paginated content.",type:"object",required:["paginationItems","currentPager"],properties:{items:{title:"Pagination items",type:"object",properties:{previous:{title:"Previous pager",type:"object",properties:{href:{title:"URL",type:"string"}}},next:{title:"Next pager",type:"object",properties:{href:{title:"URL",type:"string"}}},pages:{title:"Pagers",type:"array",minItems:1,items:{type:"object",properties:{text:{title:"Text",type:"string"},href:{title:"URL",type:"string"}}}}}},current:{title:"Current pager",type:"number",min:1},ellipses:{title:"Ellipses before and after pages",type:"object",properties:{previous:{title:"Ellipse previous",type:"boolean"},next:{title:"Ellipse next",type:"boolean"}}}}}};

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

/***/ "./components/atoms/icon/icon-uswds/icon-uswds.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"56fd0e70876d52180420a1e1e5f8e92ac47ab4b0510a31eefa2efa6cb77eba7f65d8373edcf35cf35fc2dd0b114b7f99c278de7c756035629562ab249403d8b7","data":[{"type":"raw","value":"<svg class=\"usa-icon ","position":{"start":0,"end":21}},{"type":"output","position":{"start":21,"end":53},"stack":[{"type":"Twig.expression.type.variable","value":"size","match":["size"],"position":{"start":21,"end":53}},{"type":"Twig.expression.type.string","value":"usa-icon--size-","position":{"start":21,"end":53}},{"type":"Twig.expression.type.variable","value":"size","match":["size"],"position":{"start":21,"end":53}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":21,"end":53},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":21,"end":53},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":53,"end":54}},{"type":"output","position":{"start":54,"end":82},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":54,"end":82}},{"type":"Twig.expression.type.string","value":"meckco-","position":{"start":54,"end":82}},{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":54,"end":82}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":54,"end":82},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":54,"end":82},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" aria-hidden=\"true\" focusable=\"false\" role=\"img\">\n  <use xlink:href='","position":{"start":82,"end":152}},{"type":"output","position":{"start":152,"end":214},"stack":[{"type":"Twig.expression.type._function","position":{"start":152,"end":214},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":152,"end":214}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":152,"end":214},"expression":false}]},{"type":"Twig.expression.type.string","value":"/","position":{"start":152,"end":214}},{"type":"Twig.expression.type._function","position":{"start":152,"end":214},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":152,"end":214}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":152,"end":214},"expression":false}]},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":152,"end":214},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"/","position":{"start":152,"end":214}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":152,"end":214},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"","position":{"start":152,"end":214}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":152,"end":214},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"images/uswds/sprite.svg#","position":{"start":214,"end":238}},{"type":"output","position":{"start":238,"end":253},"stack":[{"type":"Twig.expression.type.variable","value":"uswdsIcon","match":["uswdsIcon"],"position":{"start":238,"end":253}}]},{"type":"raw","value":"'></use>\n</svg>\n","position":{"start":253,"end":253}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/pagination/pagination.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-uswds/icon-uswds.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"6ade053d7de170529d5e443eba7484b0976423caa65b40968add3ea37a21e508c1317206e3222a70ea3f389fdbe3ceb6bc191c83831aadce5cf6aa40531135d2","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]}],"position":{"start":0,"end":14},"output":[{"type":"raw","value":"<nav aria-label=\"Pagination\" class=\"usa-pagination\" aria-labelledby=\"Pagination\">\n  <ul class=\"usa-pagination__list pager__items js-pager__items\">\n    ","position":{"start":15,"end":166}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]},{"type":"Twig.expression.type.key.period","key":"previous"}],"position":{"start":166,"end":189},"output":[{"type":"raw","value":"      <li class=\"usa-pagination__item usa-pagination__arrow\">\n        <a\n          href=\"","position":{"start":190,"end":279}},{"type":"output","position":{"start":279,"end":304},"stack":[{"type":"Twig.expression.type.variable","value":"items","match":["items"],"position":{"start":279,"end":304}},{"type":"Twig.expression.type.key.period","position":{"start":279,"end":304},"key":"previous"},{"type":"Twig.expression.type.key.period","position":{"start":279,"end":304},"key":"href"}]},{"type":"raw","value":"\"\n          class=\"usa-pagination__link usa-pagination__previous-page\"\n          aria-label=\"Previous page\"\n        >\n          ","position":{"start":304,"end":432}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"56fd0e70876d52180420a1e1e5f8e92ac47ab4b0510a31eefa2efa6cb77eba7f65d8373edcf35cf35fc2dd0b114b7f99c278de7c756035629562ab249403d8b7"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"uswdsIcon"},{"type":"Twig.expression.type.string","value":"navigate_before"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":432,"end":522}},"position":{"start":432,"end":522}},{"type":"raw","value":"          <span class=\"usa-pagination__link-text\">Previous</span>\n        </a>\n      </li>\n    ","position":{"start":523,"end":618}}]},"position":{"open":{"start":166,"end":189},"close":{"start":618,"end":629}}},{"type":"raw","value":"\n    ","position":{"start":630,"end":635}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"ellipses","match":["ellipses"]},{"type":"Twig.expression.type.key.period","key":"previous"}],"position":{"start":635,"end":661},"output":[{"type":"raw","value":"      <li\n        class=\"usa-pagination__item usa-pagination__overflow\"\n        role=\"presentation\"\n      >\n        <span> … </span>\n      </li>\n    ","position":{"start":662,"end":811}}]},"position":{"open":{"start":635,"end":661},"close":{"start":811,"end":822}}},{"type":"raw","value":"\n    ","position":{"start":823,"end":828}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":"key","valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]},{"type":"Twig.expression.type.key.period","key":"pages"}],"position":{"start":828,"end":862},"output":[{"type":"raw","value":"      ","position":{"start":863,"end":869}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"label","expression":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"text"},{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"text"},{"type":"Twig.expression.type.variable","value":"key","match":["key"]},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":869,"end":912}},"position":{"start":869,"end":912}},{"type":"raw","value":"      <li class=\"usa-pagination__item usa-pagination__page-no\">\n        <a\n          href=\"","position":{"start":913,"end":1004}},{"type":"output","position":{"start":1004,"end":1019},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":1004,"end":1019}},{"type":"Twig.expression.type.key.period","position":{"start":1004,"end":1019},"key":"href"}]},{"type":"raw","value":"\"\n          class=\"usa-pagination__button ","position":{"start":1019,"end":1061}},{"type":"output","position":{"start":1061,"end":1099},"stack":[{"type":"Twig.expression.type.variable","value":"current","match":["current"],"position":{"start":1061,"end":1099}},{"type":"Twig.expression.type.variable","value":"label","match":["label"],"position":{"start":1061,"end":1099}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":1061,"end":1099},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.string","value":"usa-current","position":{"start":1061,"end":1099}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":1061,"end":1099},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\"\n          aria-label=\"Page","position":{"start":1099,"end":1128}},{"type":"output_whitespace_both","position":{"start":1128,"end":1141},"stack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"],"position":{"start":1128,"end":1141}}]},{"type":"raw","value":"\"\n        >","position":{"start":1141,"end":1163}},{"type":"output_whitespace_both","position":{"start":1163,"end":1176},"stack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"],"position":{"start":1163,"end":1176}}]},{"type":"raw","value":"</a>\n      </li>\n    ","position":{"start":1176,"end":1206}}]},"position":{"open":{"start":828,"end":862},"close":{"start":1206,"end":1218}}},{"type":"raw","value":"\n    ","position":{"start":1219,"end":1224}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"ellipses","match":["ellipses"]},{"type":"Twig.expression.type.key.period","key":"next"}],"position":{"start":1224,"end":1246},"output":[{"type":"raw","value":"      <li\n        class=\"usa-pagination__item usa-pagination__overflow\"\n        role=\"presentation\"\n      >\n        <span> … </span>\n      </li>\n    ","position":{"start":1247,"end":1396}}]},"position":{"open":{"start":1224,"end":1246},"close":{"start":1396,"end":1407}}},{"type":"raw","value":"\n    ","position":{"start":1408,"end":1413}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]},{"type":"Twig.expression.type.key.period","key":"next"}],"position":{"start":1413,"end":1432},"output":[{"type":"raw","value":"      <li class=\"usa-pagination__item usa-pagination__arrow\">\n        <a\n          href=\"","position":{"start":1433,"end":1522}},{"type":"output","position":{"start":1522,"end":1543},"stack":[{"type":"Twig.expression.type.variable","value":"items","match":["items"],"position":{"start":1522,"end":1543}},{"type":"Twig.expression.type.key.period","position":{"start":1522,"end":1543},"key":"next"},{"type":"Twig.expression.type.key.period","position":{"start":1522,"end":1543},"key":"href"}]},{"type":"raw","value":"\"\n          class=\"usa-pagination__link usa-pagination__next-page\"\n          aria-label=\"Next page\"\n        >\n          <span class=\"usa-pagination__link-text\">Next</span>\n          ","position":{"start":1543,"end":1725}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"56fd0e70876d52180420a1e1e5f8e92ac47ab4b0510a31eefa2efa6cb77eba7f65d8373edcf35cf35fc2dd0b114b7f99c278de7c756035629562ab249403d8b7"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"uswdsIcon"},{"type":"Twig.expression.type.string","value":"navigate_next"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1725,"end":1813}},"position":{"start":1725,"end":1813}},{"type":"raw","value":"        </a>\n      </li>\n    ","position":{"start":1814,"end":1843}}]},"position":{"open":{"start":1413,"end":1432},"close":{"start":1843,"end":1854}}},{"type":"raw","value":"  </ul>\n</nav>\n","position":{"start":1855,"end":1870}}]},"position":{"open":{"start":0,"end":14},"close":{"start":1870,"end":1881}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-pagination-pagination-stories.f1a9a0fd.iframe.bundle.js.map