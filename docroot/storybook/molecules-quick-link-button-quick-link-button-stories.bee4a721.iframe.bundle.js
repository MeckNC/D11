(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7390],{

/***/ "./components/molecules/quick-link-button/quick-link-button.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _quick_link_button_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/quick-link-button/quick-link-button.twig");
/* harmony import */ var _quick_link_button_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_quick_link_button_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _quick_link_button_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/quick-link-button/quick-link.button.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_quick_link_button_component__WEBPACK_IMPORTED_MODULE_1__.schema);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Molecules/Quick link button",
  component: "Quick-link-button",
  argTypes: controlArgs
});
const QuickLinkButton = a => _quick_link_button_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
QuickLinkButton.args = {
  link: {
    link: {
      title: "North carolina data dashboard",
      url: "#"
    }
  },
  text: "Statewide data and trends from NCDHHS",
  outline: !0
};
const QuickLinkButtonTitleOnly = a => _quick_link_button_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
QuickLinkButtonTitleOnly.args = {
  link: {
    link: {
      title: "North carolina data dashboard",
      url: "#"
    }
  },
  outline: !0
};
const QuickLinkButtonNoOutline = a => _quick_link_button_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
QuickLinkButtonNoOutline.args = {
  link: {
    link: {
      title: "North carolina data dashboard",
      url: "#"
    }
  },
  outline: !1
};
const QuickLinkButtonWithIcon = a => _quick_link_button_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
QuickLinkButtonWithIcon.args = {
  link: {
    link: {
      title: "North carolina data dashboard",
      url: "#"
    }
  },
  icon: {
    faIcon: "calendar",
    faStyle: "regular"
  },
  outline: !0
};
QuickLinkButton.parameters = {
  ...QuickLinkButton.parameters,
  docs: {
    ...QuickLinkButton.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...QuickLinkButton.parameters?.docs?.source
    }
  }
};
QuickLinkButtonTitleOnly.parameters = {
  ...QuickLinkButtonTitleOnly.parameters,
  docs: {
    ...QuickLinkButtonTitleOnly.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...QuickLinkButtonTitleOnly.parameters?.docs?.source
    }
  }
};
QuickLinkButtonNoOutline.parameters = {
  ...QuickLinkButtonNoOutline.parameters,
  docs: {
    ...QuickLinkButtonNoOutline.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...QuickLinkButtonNoOutline.parameters?.docs?.source
    }
  }
};
QuickLinkButtonWithIcon.parameters = {
  ...QuickLinkButtonWithIcon.parameters,
  docs: {
    ...QuickLinkButtonWithIcon.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...QuickLinkButtonWithIcon.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["QuickLinkButton","QuickLinkButtonTitleOnly","QuickLinkButtonNoOutline","QuickLinkButtonWithIcon"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "QuickLinkButton", 0, /* binding */ QuickLinkButton,
/* harmony export */   "QuickLinkButtonNoOutline", 0, /* binding */ QuickLinkButtonNoOutline,
/* harmony export */   "QuickLinkButtonTitleOnly", 0, /* binding */ QuickLinkButtonTitleOnly,
/* harmony export */   "QuickLinkButtonWithIcon", 0, /* binding */ QuickLinkButtonWithIcon,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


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

/***/ })

}]);
//# sourceMappingURL=molecules-quick-link-button-quick-link-button-stories.bee4a721.iframe.bundle.js.map