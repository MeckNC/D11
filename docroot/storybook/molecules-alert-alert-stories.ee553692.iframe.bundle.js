(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[3358],{

/***/ "./components/molecules/alert/alert.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _alert_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/alert/alert.twig");
/* harmony import */ var _alert_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_alert_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _alert_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/alert/alert.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_alert_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Molecules/Alert",
  component: "Alert",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Alert component

Source: https://designsystem.digital.gov/components/alert/
`
      }
    }
  },
  argTypes: controlArgs
});
const InfoAlert = a => _alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
InfoAlert.args = {
  heading: "Informative status",
  text: "Lorem ipsum dolor sit amet,\n      <a class=\"usa-link\" href=\"javascript:void(0);\">consectetur adipiscing</a>\n      elit, sed do eiusmod.",
  type: "info"
};
const WarningAlert = a => _alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
WarningAlert.args = {
  heading: "Warning status",
  text: "Lorem ipsum dolor sit amet,\n      <a class=\"usa-link\" href=\"javascript:void(0);\">consectetur adipiscing</a>\n      elit, sed do eiusmod.",
  type: "warning"
};
const ErrorAlert = a => _alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ErrorAlert.args = {
  heading: "Error status",
  text: "Lorem ipsum dolor sit amet,\n      <a class=\"usa-link\" href=\"javascript:void(0);\">consectetur adipiscing</a>\n      elit, sed do eiusmod.",
  type: "error"
};
const SuccessAlert = a => _alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SuccessAlert.args = {
  heading: "Success status",
  text: "Lorem ipsum dolor sit amet,\n      <a class=\"usa-link\" href=\"javascript:void(0);\">consectetur adipiscing</a>\n      elit, sed do eiusmod.",
  type: "success"
};
const SlimAlert = a => _alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SlimAlert.args = {
  text: "Lorem ipsum dolor sit amet,\n      <a class=\"usa-link\" href=\"javascript:void(0);\">consectetur adipiscing</a>\n      elit, sed do eiusmod.",
  type: "info",
  slim: !0
};
const NoIconAlert = a => _alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoIconAlert.args = {
  text: "Lorem ipsum dolor sit amet,\n      <a class=\"usa-link\" href=\"javascript:void(0);\">consectetur adipiscing</a>\n      elit, sed do eiusmod.",
  type: "info",
  noIcon: !0
};
InfoAlert.parameters = {
  ...InfoAlert.parameters,
  docs: {
    ...InfoAlert.parameters?.docs,
    source: {
      originalSource: "args => alert({\n  ...args\n})",
      ...InfoAlert.parameters?.docs?.source
    }
  }
};
WarningAlert.parameters = {
  ...WarningAlert.parameters,
  docs: {
    ...WarningAlert.parameters?.docs,
    source: {
      originalSource: "args => alert({\n  ...args\n})",
      ...WarningAlert.parameters?.docs?.source
    }
  }
};
ErrorAlert.parameters = {
  ...ErrorAlert.parameters,
  docs: {
    ...ErrorAlert.parameters?.docs,
    source: {
      originalSource: "args => alert({\n  ...args\n})",
      ...ErrorAlert.parameters?.docs?.source
    }
  }
};
SuccessAlert.parameters = {
  ...SuccessAlert.parameters,
  docs: {
    ...SuccessAlert.parameters?.docs,
    source: {
      originalSource: "args => alert({\n  ...args\n})",
      ...SuccessAlert.parameters?.docs?.source
    }
  }
};
SlimAlert.parameters = {
  ...SlimAlert.parameters,
  docs: {
    ...SlimAlert.parameters?.docs,
    source: {
      originalSource: "args => alert({\n  ...args\n})",
      ...SlimAlert.parameters?.docs?.source
    }
  }
};
NoIconAlert.parameters = {
  ...NoIconAlert.parameters,
  docs: {
    ...NoIconAlert.parameters?.docs,
    source: {
      originalSource: "args => alert({\n  ...args\n})",
      ...NoIconAlert.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["InfoAlert","WarningAlert","ErrorAlert","SuccessAlert","SlimAlert","NoIconAlert"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "ErrorAlert", 0, /* binding */ ErrorAlert,
/* harmony export */   "InfoAlert", 0, /* binding */ InfoAlert,
/* harmony export */   "NoIconAlert", 0, /* binding */ NoIconAlert,
/* harmony export */   "SlimAlert", 0, /* binding */ SlimAlert,
/* harmony export */   "SuccessAlert", 0, /* binding */ SuccessAlert,
/* harmony export */   "WarningAlert", 0, /* binding */ WarningAlert,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/alert/alert.component.js":
/***/ (function(module) {

module.exports={datum:{id:"alert",template:"@molecules/alert/alert.twig"},wQ:{title:"Alert",description:"An alert keeps users informed of important and sometimes time-sensitive changes.",type:"object",required:["text"],properties:{text:{title:"Alert Text",description:"Alert Text",type:"string"},heading:{title:"Alert Heading",description:"Alert Heading",type:"string"},type:{title:"Type",type:"string",description:"Type of the alert.",default:"info",enum:["info","warning","error","success"],enumNames:["Info","Warning","Error","Success"]},slim:{title:"Slim",description:"Slim",type:"boolean",format:"checkbox",default:!1},noIcon:{title:"No icon",description:"No icon",type:"boolean",format:"checkbox",default:!1}}},uiSchema:{text:{"ui:autofocus":!0}}};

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

/***/ "./components/molecules/alert/alert.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"f6d837c946897686112a86f72499bce2091d6b5d82a0d6b3e9132456d3d1b452f5c30065d04623429d70ff5239bdbca0dfb6389e9c682332982aba525d78025c","data":[{"type":"raw","value":"<div class=\"usa-alert ","position":{"start":0,"end":22}},{"type":"output","position":{"start":22,"end":50},"stack":[{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":22,"end":50}},{"type":"Twig.expression.type.string","value":"usa-alert--","position":{"start":22,"end":50}},{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":22,"end":50}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":22,"end":50},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":22,"end":50},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":50,"end":51}},{"type":"output","position":{"start":51,"end":78},"stack":[{"type":"Twig.expression.type.variable","value":"slim","match":["slim"],"position":{"start":51,"end":78}},{"type":"Twig.expression.type.string","value":"usa-alert--slim","position":{"start":51,"end":78}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":51,"end":78},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":78,"end":79}},{"type":"output","position":{"start":79,"end":111},"stack":[{"type":"Twig.expression.type.variable","value":"noIcon","match":["noIcon"],"position":{"start":79,"end":111}},{"type":"Twig.expression.type.string","value":"usa-alert--no-icon","position":{"start":79,"end":111}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":79,"end":111},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n  <div class=\"usa-alert__body\">","position":{"start":111,"end":150}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]}],"position":{"start":150,"end":167},"output":[{"type":"raw","value":"      <h4 class=\"usa-alert__heading\">","position":{"start":168,"end":205}},{"type":"output","position":{"start":205,"end":218},"stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"],"position":{"start":205,"end":218}}]},{"type":"raw","value":"</h4>","position":{"start":218,"end":228}}]},"position":{"open":{"start":150,"end":167},"close":{"start":228,"end":240}}},{"type":"raw","value":"    <p class=\"usa-alert__text\">","position":{"start":241,"end":272}},{"type":"output","position":{"start":272,"end":282},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":272,"end":282}}]},{"type":"raw","value":"</p>\n  </div>\n</div>\n","position":{"start":282,"end":282}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-alert-alert-stories.ee553692.iframe.bundle.js.map