(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[6336],{

/***/ "./components/atoms/content-field/address/address.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _address_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/content-field/address/address.twig");
/* harmony import */ var _address_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_address_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _address_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/content-field/address/address.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_address_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Dynamic components/Content field/Address",
  component: "Address",
  argTypes: controlArgs
});
const Default = a => _address_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  streetAddress1: "3205",
  streetAddress2: "Freedom Drive",
  city: "Charlotte",
  state: "NC",
  zip: "28208",
  locationUrl: "",
  addressMultiLine: !1,
  locationLabelHidden: !1
};
const NoStreetAddress1 = a => _address_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoStreetAddress1.args = {
  streetAddress2: "Street address 2",
  city: "City",
  state: "State",
  zip: "441502",
  locationUrl: "",
  addressMultiLine: !0,
  locationLabelHidden: !1
};
const NoStreetAddress2 = a => _address_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoStreetAddress2.args = {
  streetAddress1: "Street address 1",
  city: "City",
  state: "State",
  zip: "441502",
  locationUrl: "",
  addressMultiLine: !0,
  locationLabelHidden: !1
};
const NoCity = a => _address_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoCity.args = {
  streetAddress1: "Street address 1",
  streetAddress2: "Street address 2",
  state: "State",
  zip: "441502",
  locationUrl: "",
  addressMultiLine: !0,
  locationLabelHidden: !1
};
const NoState = a => _address_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoState.args = {
  streetAddress1: "Street address 1",
  streetAddress2: "Street address 2",
  city: "City",
  zip: "441502",
  locationUrl: "",
  addressMultiLine: !0,
  locationLabelHidden: !1
};
const NoZip = a => _address_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoZip.args = {
  streetAddress1: "Street address 1",
  streetAddress2: "Street address 2",
  city: "City",
  state: "State",
  locationUrl: "",
  addressMultiLine: !0,
  locationLabelHidden: !1
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => address({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};
NoStreetAddress1.parameters = {
  ...NoStreetAddress1.parameters,
  docs: {
    ...NoStreetAddress1.parameters?.docs,
    source: {
      originalSource: "args => address({\n  ...args\n})",
      ...NoStreetAddress1.parameters?.docs?.source
    }
  }
};
NoStreetAddress2.parameters = {
  ...NoStreetAddress2.parameters,
  docs: {
    ...NoStreetAddress2.parameters?.docs,
    source: {
      originalSource: "args => address({\n  ...args\n})",
      ...NoStreetAddress2.parameters?.docs?.source
    }
  }
};
NoCity.parameters = {
  ...NoCity.parameters,
  docs: {
    ...NoCity.parameters?.docs,
    source: {
      originalSource: "args => address({\n  ...args\n})",
      ...NoCity.parameters?.docs?.source
    }
  }
};
NoState.parameters = {
  ...NoState.parameters,
  docs: {
    ...NoState.parameters?.docs,
    source: {
      originalSource: "args => address({\n  ...args\n})",
      ...NoState.parameters?.docs?.source
    }
  }
};
NoZip.parameters = {
  ...NoZip.parameters,
  docs: {
    ...NoZip.parameters?.docs,
    source: {
      originalSource: "args => address({\n  ...args\n})",
      ...NoZip.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default","NoStreetAddress1","NoStreetAddress2","NoCity","NoState","NoZip"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "NoCity", 0, /* binding */ NoCity,
/* harmony export */   "NoState", 0, /* binding */ NoState,
/* harmony export */   "NoStreetAddress1", 0, /* binding */ NoStreetAddress1,
/* harmony export */   "NoStreetAddress2", 0, /* binding */ NoStreetAddress2,
/* harmony export */   "NoZip", 0, /* binding */ NoZip,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/content-field/address/address.component.js":
/***/ (function(module) {

module.exports={datum:{id:"node-address",template:"@atoms/content-field/address/address.twig"},w:{title:"Address",type:"object",required:[],properties:{location:{title:"Location",type:"string"},streetAddress1:{title:"Street address 1",type:"string"},streetAddress2:{title:"Street address 2",type:"string"},city:{title:"City",type:"string"},state:{title:"State",type:"string"},zip:{title:"Zip",type:"string"},addressMultiLine:{title:"Address Multi Line",type:"boolean"},locationUrl:{title:"Location URL",type:"string"},locationLabelHidden:{title:"Location label hidden",type:"boolean"}}}};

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

/***/ "./components/atoms/content-field/address/address.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/icon-link/icon-link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"135f9b08db8602d7e9ea208226e3cf7d3c920fe7207b73d7c867973e118a48990b96f961fbe91779be5172de54e70dd357009a849bf31c479af1cdf45181ca89","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"streetAddress1","match":["streetAddress1"]},{"type":"Twig.expression.type.variable","value":"streetAddress2","match":["streetAddress2"]},{"type":"Twig.expression.type.operator.binary","value":"or","precidence":14,"associativity":"leftToRight","operator":"or"}],"position":{"start":0,"end":41},"output":[{"type":"raw","value":"  ","position":{"start":42,"end":44}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"location","expression":[{"type":"Twig.expression.type.variable","value":"location","match":["location"]},{"type":"Twig.expression.type.filter","value":"striptags","match":["|striptags","striptags"]}],"position":{"start":44,"end":83}},"position":{"start":44,"end":83}},{"type":"raw","value":"  ","position":{"start":84,"end":86}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"location","expression":[{"type":"Twig.expression.type.variable","value":"streetAddress1","match":["streetAddress1"]},{"type":"Twig.expression.type.string","value":" "},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.variable","value":"streetAddress2","match":["streetAddress2"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":", "},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.variable","value":"city","match":["city"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":", "},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.variable","value":"state","match":["state"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":" - "},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.variable","value":"zip","match":["zip"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":86,"end":187}},"position":{"start":86,"end":187}},{"type":"raw","value":"  ","position":{"start":188,"end":190}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"multiLinelocation","expression":[{"type":"Twig.expression.type.string","value":""}],"position":{"start":190,"end":222}},"position":{"start":190,"end":222}},{"type":"raw","value":"  ","position":{"start":223,"end":225}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"streetAddress1","match":["streetAddress1"]},{"type":"Twig.expression.type.filter","value":"length","match":["|length","length"]}],"position":{"start":225,"end":255},"output":[{"type":"raw","value":"    ","position":{"start":256,"end":260}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"multiLinelocation","expression":[{"type":"Twig.expression.type.variable","value":"streetAddress1","match":["streetAddress1"]},{"type":"Twig.expression.type.string","value":"<br/>"},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":260,"end":314}},"position":{"start":260,"end":314}},{"type":"raw","value":"  ","position":{"start":315,"end":317}}]},"position":{"open":{"start":225,"end":255},"close":{"start":317,"end":328}}},{"type":"raw","value":"  ","position":{"start":329,"end":331}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"streetAddress2","match":["streetAddress2"]},{"type":"Twig.expression.type.filter","value":"length","match":["|length","length"]}],"position":{"start":331,"end":361},"output":[{"type":"raw","value":"    ","position":{"start":362,"end":366}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"multiLinelocation","expression":[{"type":"Twig.expression.type.variable","value":"multiLinelocation","match":["multiLinelocation"]},{"type":"Twig.expression.type.variable","value":"streetAddress2","match":["streetAddress2"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"<br/>"},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":366,"end":440}},"position":{"start":366,"end":440}},{"type":"raw","value":"  ","position":{"start":441,"end":443}}]},"position":{"open":{"start":331,"end":361},"close":{"start":443,"end":454}}},{"type":"raw","value":"  ","position":{"start":455,"end":457}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"city","match":["city"]},{"type":"Twig.expression.type.filter","value":"length","match":["|length","length"]}],"position":{"start":457,"end":477},"output":[{"type":"raw","value":"    ","position":{"start":478,"end":482}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"multiLinelocation","expression":[{"type":"Twig.expression.type.variable","value":"multiLinelocation","match":["multiLinelocation"]},{"type":"Twig.expression.type.variable","value":"city","match":["city"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"<br/>"},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":482,"end":546}},"position":{"start":482,"end":546}},{"type":"raw","value":"  ","position":{"start":547,"end":549}}]},"position":{"open":{"start":457,"end":477},"close":{"start":549,"end":560}}},{"type":"raw","value":"  ","position":{"start":561,"end":563}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"state","match":["state"]},{"type":"Twig.expression.type.filter","value":"length","match":["|length","length"]}],"position":{"start":563,"end":584},"output":[{"type":"raw","value":"    ","position":{"start":585,"end":589}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"multiLinelocation","expression":[{"type":"Twig.expression.type.variable","value":"multiLinelocation","match":["multiLinelocation"]},{"type":"Twig.expression.type.variable","value":"state","match":["state"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":589,"end":644}},"position":{"start":589,"end":644}},{"type":"raw","value":"  ","position":{"start":645,"end":647}}]},"position":{"open":{"start":563,"end":584},"close":{"start":647,"end":658}}},{"type":"raw","value":"  ","position":{"start":659,"end":661}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"zip","match":["zip"]},{"type":"Twig.expression.type.filter","value":"length","match":["|length","length"]}],"position":{"start":661,"end":680},"output":[{"type":"raw","value":"    ","position":{"start":681,"end":685}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"multiLinelocation","expression":[{"type":"Twig.expression.type.variable","value":"multiLinelocation","match":["multiLinelocation"]},{"type":"Twig.expression.type.string","value":" - "},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.variable","value":"zip","match":["zip"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":685,"end":746}},"position":{"start":685,"end":746}},{"type":"raw","value":"  ","position":{"start":747,"end":749}}]},"position":{"open":{"start":661,"end":680},"close":{"start":749,"end":760}}},{"type":"raw","value":"    \n  ","position":{"start":760,"end":767}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"addressMultiLine","match":["addressMultiLine"]}],"position":{"start":767,"end":792},"output":[{"type":"raw","value":"    ","position":{"start":793,"end":797}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"location","expression":[{"type":"Twig.expression.type.variable","value":"multiLinelocation","match":["multiLinelocation"]}],"position":{"start":797,"end":835}},"position":{"start":797,"end":835}},{"type":"raw","value":"  ","position":{"start":836,"end":838}}]},"position":{"open":{"start":767,"end":792},"close":{"start":838,"end":849}}},{"type":"raw","value":"  <div class=\"meckco-content-type-header-field meckco-content-type-header-field--location\">\n    ","position":{"start":850,"end":946}},{"type":"output","position":{"start":946,"end":988},"stack":[{"type":"Twig.expression.type.variable","value":"locationLabelHidden","match":["locationLabelHidden"],"position":{"start":946,"end":988}},{"type":"Twig.expression.type.string","value":"","position":{"start":946,"end":988}},{"type":"Twig.expression.type.string","value":"Location ","position":{"start":946,"end":988}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":946,"end":988},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n    ","position":{"start":988,"end":993}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"dc1b197499540b8d004806c7dc0d75697b2630f250129a1899fae1e1687057739e7fc5ff56d7454021c590bec71387ae2eb366612868d27b23f3c1059892e821"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"iconPosition"},{"type":"Twig.expression.type.string","value":"left"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"icon"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faIcon"},{"type":"Twig.expression.type.string","value":"location-dot"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faStyle"},{"type":"Twig.expression.type.string","value":"solid"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.variable","value":"location","match":["location"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.variable","value":"locationUrl","match":["locationUrl"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"https://www.google.com/maps/place/"},{"type":"Twig.expression.type.variable","value":"location","match":["location"]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":993,"end":1301}},"position":{"start":993,"end":1301}},{"type":"raw","value":"  </div>\n","position":{"start":1302,"end":1311}}]},"position":{"open":{"start":0,"end":41},"close":{"start":1311,"end":1322}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/icon/icon-fa/icon-fa.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc","data":[{"type":"output","position":{"start":0,"end":36},"stack":[{"type":"Twig.expression.type._function","position":{"start":0,"end":36},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":0,"end":36}},{"type":"Twig.expression.type.string","value":"meck/icon-fa","position":{"start":0,"end":36}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":0,"end":36},"expression":false}]}]},{"type":"raw","value":"\n\n<i\n  class=\"meckco-fa-icon fa-","position":{"start":36,"end":68}},{"type":"output","position":{"start":68,"end":81},"stack":[{"type":"Twig.expression.type.variable","value":"faStyle","match":["faStyle"],"position":{"start":68,"end":81}}]},{"type":"raw","value":" fa-","position":{"start":81,"end":85}},{"type":"output","position":{"start":85,"end":97},"stack":[{"type":"Twig.expression.type.variable","value":"faIcon","match":["faIcon"],"position":{"start":85,"end":97}}]},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"]}],"position":{"start":97,"end":112},"output":[{"type":"raw","value":" fa-","position":{"start":112,"end":116}},{"type":"output","position":{"start":116,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"],"position":{"start":116,"end":128}}]}]},"position":{"open":{"start":97,"end":112},"close":{"start":128,"end":139}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"]}],"position":{"start":139,"end":153},"output":[{"type":"raw","value":" meckco-","position":{"start":153,"end":161}},{"type":"output","position":{"start":161,"end":172},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":161,"end":172}}]}]},"position":{"open":{"start":139,"end":153},"close":{"start":172,"end":183}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":183,"end":202},"output":[{"type":"raw","value":" ","position":{"start":202,"end":203}},{"type":"output","position":{"start":203,"end":219},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":203,"end":219}}]}]},"position":{"open":{"start":183,"end":202},"close":{"start":219,"end":230}}},{"type":"raw","value":"\"\n  aria-hidden=\"true\"\n  ","position":{"start":230,"end":255}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":255,"end":269},"output":[{"type":"raw","value":"title=\"","position":{"start":269,"end":276}},{"type":"output","position":{"start":276,"end":287},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":276,"end":287}}]},{"type":"raw","value":"\"","position":{"start":287,"end":288}}]},"position":{"open":{"start":255,"end":269},"close":{"start":288,"end":299}}},{"type":"raw","value":"></i>\n","position":{"start":300,"end":306}},{"type":"raw","value":"\n<svg class=\"meckco-fa-extlink-guard\" aria-hidden=\"true\" focusable=\"false\" width=\"0\" height=\"0\" style=\"display:none\"></svg>\n","position":{"start":588,"end":588}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/link/icon-link/icon-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.twig");

__webpack_require__("./components/atoms/link/text-link/text-link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"dc1b197499540b8d004806c7dc0d75697b2630f250129a1899fae1e1687057739e7fc5ff56d7454021c590bec71387ae2eb366612868d27b23f3c1059892e821","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"0703d88de97ca3cc0c58662cd780230c80040f97bb9bf18918a10be33766d7a7a187ed5ef6fd8afd723107ac699f00e48a0a5fbe57cac01b5ecf14fc26f4aa65"}],"position":{"start":0,"end":52}},"position":{"start":0,"end":52}},{"type":"raw","value":"\n","position":{"start":53,"end":54}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":54,"end":74},"output":[{"type":"raw","value":"  ","position":{"start":75,"end":77}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"iconPosition","match":["iconPosition"]},{"type":"Twig.expression.type.string","value":"left"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":77,"end":108},"output":[{"type":"raw","value":"    ","position":{"start":109,"end":113}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.variable","value":"icon","match":["icon"]}],"position":{"start":113,"end":171}},"position":{"start":113,"end":171}},{"type":"raw","value":"  ","position":{"start":172,"end":174}}]},"position":{"open":{"start":77,"end":108},"close":{"start":174,"end":185}}},{"type":"raw","value":"  <span>","position":{"start":186,"end":194}},{"type":"output","position":{"start":194,"end":210},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":194,"end":210}},{"type":"Twig.expression.type.key.period","position":{"start":194,"end":210},"key":"title"}]},{"type":"raw","value":"</span>\n  ","position":{"start":210,"end":220}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"iconPosition","match":["iconPosition"]},{"type":"Twig.expression.type.string","value":"right"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":220,"end":252},"output":[{"type":"raw","value":"    ","position":{"start":253,"end":257}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.variable","value":"icon","match":["icon"]}],"position":{"start":257,"end":315}},"position":{"start":257,"end":315}},{"type":"raw","value":"  ","position":{"start":316,"end":318}}]},"position":{"open":{"start":220,"end":252},"close":{"start":318,"end":329}}}]},"position":{"open":{"start":54,"end":74},"close":{"start":330,"end":344}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/link/link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"title"}],"position":{"start":0,"end":19},"output":[{"type":"raw","value":"  ","position":{"start":20,"end":22}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"prefix","position":{"start":22,"end":40},"output":[{"type":"raw","value":"    ","position":{"start":41,"end":45}},{"type":"output","position":{"start":45,"end":126},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":45,"end":126}},{"type":"Twig.expression.type.string","value":"<div class=\"usa-dark-background padding-1 display-inline-block\">","position":{"start":45,"end":126}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":126},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":126,"end":129}}]},"position":{"open":{"start":22,"end":40},"close":{"start":129,"end":143}}},{"type":"raw","value":"  <a class=\"","position":{"start":144,"end":156}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":156,"end":178},"output":[{"type":"raw","value":"usa-link","position":{"start":178,"end":186}}]},"position":{"open":{"start":156,"end":178},"close":{"start":186,"end":200}}},{"type":"raw","value":"\"\n     href=\"","position":{"start":200,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":213,"end":227}},{"type":"Twig.expression.type.key.period","position":{"start":213,"end":227},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":227,"end":229}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":229,"end":251},"output":[{"type":"output","position":{"start":251,"end":280},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":251,"end":280}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":251,"end":280},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":251,"end":280},"precidence":16,"associativity":"rightToLeft","operator":"?"}]}]},"position":{"open":{"start":229,"end":251},"close":{"start":280,"end":294}}},{"type":"raw","value":">\n    ","position":{"start":294,"end":300}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":300,"end":320},"output":[{"type":"output","position":{"start":320,"end":336},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":320,"end":336}},{"type":"Twig.expression.type.key.period","position":{"start":320,"end":336},"key":"title"}]}]},"position":{"open":{"start":300,"end":320},"close":{"start":336,"end":350}}},{"type":"raw","value":"  </a>\n  ","position":{"start":351,"end":360}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"suffix","position":{"start":360,"end":378},"output":[{"type":"raw","value":"    ","position":{"start":379,"end":383}},{"type":"output","position":{"start":383,"end":406},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":383,"end":406}},{"type":"Twig.expression.type.string","value":"</div>","position":{"start":383,"end":406}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":383,"end":406},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":406,"end":409}}]},"position":{"open":{"start":360,"end":378},"close":{"start":409,"end":423}}}]},"position":{"open":{"start":0,"end":19},"close":{"start":424,"end":435}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/link/text-link/text-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"0703d88de97ca3cc0c58662cd780230c80040f97bb9bf18918a10be33766d7a7a187ed5ef6fd8afd723107ac699f00e48a0a5fbe57cac01b5ecf14fc26f4aa65","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  usa-link\n  ","position":{"start":62,"end":75}},{"type":"output","position":{"start":75,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"identifierLink","match":["identifierLink"],"position":{"start":75,"end":128}},{"type":"Twig.expression.type.string","value":"usa-identifier__required-link","position":{"start":75,"end":128}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":75,"end":128},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":128,"end":131}},{"type":"output","position":{"start":131,"end":177},"stack":[{"type":"Twig.expression.type.variable","value":"isBreadcrumbLink","match":["isBreadcrumbLink"],"position":{"start":131,"end":177}},{"type":"Twig.expression.type.string","value":"usa-breadcrumb__link","position":{"start":131,"end":177}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":131,"end":177},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":177,"end":180}},{"type":"output","position":{"start":180,"end":216},"stack":[{"type":"Twig.expression.type.variable","value":"external","match":["external"],"position":{"start":180,"end":216}},{"type":"Twig.expression.type.string","value":"usa-link--external","position":{"start":180,"end":216}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":180,"end":216},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":216,"end":219}},{"type":"output","position":{"start":219,"end":258},"stack":[{"type":"Twig.expression.type.variable","value":"visited","match":["visited"],"position":{"start":219,"end":258}},{"type":"Twig.expression.type.string","value":"usa-color-text-visited","position":{"start":219,"end":258}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":219,"end":258},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":258,"end":261}},{"type":"output","position":{"start":261,"end":291},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":261,"end":291}},{"type":"Twig.expression.type.string","value":"usa-link--alt","position":{"start":261,"end":291}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":261,"end":291},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":291,"end":294}},{"type":"output","position":{"start":294,"end":345},"stack":[{"type":"Twig.expression.type.variable","value":"footerPrimaryLink","match":["footerPrimaryLink"],"position":{"start":294,"end":345}},{"type":"Twig.expression.type.string","value":"usa-footer__primary-link","position":{"start":294,"end":345}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":294,"end":345},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":345,"end":346}}]},"position":{"open":{"start":39,"end":61},"close":{"start":346,"end":360}}},{"type":"raw","value":"\n","position":{"start":361,"end":362}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":362,"end":384},"output":[{"type":"raw","value":"  ","position":{"start":385,"end":387}},{"type":"output","position":{"start":387,"end":437},"stack":[{"type":"Twig.expression.type.variable","value":"rdfaMeta","match":["rdfaMeta"],"position":{"start":387,"end":437}},{"type":"Twig.expression.type.string","value":"property=\"item\" typeof=\"WebPage\"","position":{"start":387,"end":437}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":387,"end":437},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":437,"end":440}},{"type":"output","position":{"start":440,"end":469},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":440,"end":469}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":440,"end":469}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":440,"end":469}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":440,"end":469},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":440,"end":469},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":469,"end":470}}]},"position":{"open":{"start":362,"end":384},"close":{"start":470,"end":484}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-content-field-address-address-stories.fd1ec23b.iframe.bundle.js.map