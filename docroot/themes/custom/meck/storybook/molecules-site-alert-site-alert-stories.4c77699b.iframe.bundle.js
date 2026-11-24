(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[2968],{

/***/ "./components/molecules/site-alert/site-alert.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _site_alert_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/site-alert/site-alert.twig");
/* harmony import */ var _site_alert_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_site_alert_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _site_alert_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/site-alert/site-alert.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_site_alert_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Molecules/Site Alert",
  component: "Site-alert",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Site Alert component

Source: https://designsystem.digital.gov/components/site-alert/
`
      }
    }
  },
  argTypes: controlArgs
});
const InformationSiteAlert = a => _site_alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
InformationSiteAlert.args = {
  heading: "Short alert message",
  text: "Additional context and followup information including\n        <a class=\"usa-link\" href=\"javascript:void(0);\">a link</a>.",
  type: "info"
};
const EmergencySiteAlert = a => _site_alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
EmergencySiteAlert.args = {
  heading: "Short alert message",
  text: "Additional context and followup information including\n        <a class=\"usa-link\" href=\"javascript:void(0);\">a link</a>.",
  type: "emergency"
};
const EmergencySiteAlertNoHeader = a => _site_alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
EmergencySiteAlertNoHeader.args = {
  text: "<strong>Short alert message.</strong> Additional context and followup\n        information including\n        <a class=\"usa-link\" href=\"javascript:void(0);\">a link</a>.",
  type: "emergency"
};
const EmergencySiteAlertWithList = a => _site_alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
EmergencySiteAlertWithList.args = {
  heading: "Short alert message",
  text: "<ul class=\"usa-list\">\n        <li>\n          The primary emergency message and\n          <a class=\"usa-link\" href=\"javascript:void(0);\">a link</a> for\n          supporting context.\n        </li>\n        <li>\n          Another message,\n          <a class=\"usa-link\" href=\"javascript:void(0);\">and another link</a>.\n        </li>\n        <li>A final emergency message.</li>\n      </ul>",
  type: "emergency"
};
const EmergencySiteAlertSlim = a => _site_alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
EmergencySiteAlertSlim.args = {
  text: "<strong>Short alert message.</strong> Additional context and followup\n        information including\n        <a class=\"usa-link\" href=\"javascript:void(0);\">a link</a>.",
  type: "emergency",
  slim: !0
};
const EmergencySiteAlertNoIcon = a => _site_alert_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
EmergencySiteAlertNoIcon.args = {
  text: "<strong>Short alert message.</strong> Additional context and followup\n        information including\n        <a class=\"usa-link\" href=\"javascript:void(0);\">a link</a>.",
  type: "emergency",
  noIcon: !0
};
InformationSiteAlert.parameters = {
  ...InformationSiteAlert.parameters,
  docs: {
    ...InformationSiteAlert.parameters?.docs,
    source: {
      originalSource: "args => siteAlert({\n  ...args\n})",
      ...InformationSiteAlert.parameters?.docs?.source
    }
  }
};
EmergencySiteAlert.parameters = {
  ...EmergencySiteAlert.parameters,
  docs: {
    ...EmergencySiteAlert.parameters?.docs,
    source: {
      originalSource: "args => siteAlert({\n  ...args\n})",
      ...EmergencySiteAlert.parameters?.docs?.source
    }
  }
};
EmergencySiteAlertNoHeader.parameters = {
  ...EmergencySiteAlertNoHeader.parameters,
  docs: {
    ...EmergencySiteAlertNoHeader.parameters?.docs,
    source: {
      originalSource: "args => siteAlert({\n  ...args\n})",
      ...EmergencySiteAlertNoHeader.parameters?.docs?.source
    }
  }
};
EmergencySiteAlertWithList.parameters = {
  ...EmergencySiteAlertWithList.parameters,
  docs: {
    ...EmergencySiteAlertWithList.parameters?.docs,
    source: {
      originalSource: "args => siteAlert({\n  ...args\n})",
      ...EmergencySiteAlertWithList.parameters?.docs?.source
    }
  }
};
EmergencySiteAlertSlim.parameters = {
  ...EmergencySiteAlertSlim.parameters,
  docs: {
    ...EmergencySiteAlertSlim.parameters?.docs,
    source: {
      originalSource: "args => siteAlert({\n  ...args\n})",
      ...EmergencySiteAlertSlim.parameters?.docs?.source
    }
  }
};
EmergencySiteAlertNoIcon.parameters = {
  ...EmergencySiteAlertNoIcon.parameters,
  docs: {
    ...EmergencySiteAlertNoIcon.parameters?.docs,
    source: {
      originalSource: "args => siteAlert({\n  ...args\n})",
      ...EmergencySiteAlertNoIcon.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["InformationSiteAlert","EmergencySiteAlert","EmergencySiteAlertNoHeader","EmergencySiteAlertWithList","EmergencySiteAlertSlim","EmergencySiteAlertNoIcon"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "EmergencySiteAlert", 0, /* binding */ EmergencySiteAlert,
/* harmony export */   "EmergencySiteAlertNoHeader", 0, /* binding */ EmergencySiteAlertNoHeader,
/* harmony export */   "EmergencySiteAlertNoIcon", 0, /* binding */ EmergencySiteAlertNoIcon,
/* harmony export */   "EmergencySiteAlertSlim", 0, /* binding */ EmergencySiteAlertSlim,
/* harmony export */   "EmergencySiteAlertWithList", 0, /* binding */ EmergencySiteAlertWithList,
/* harmony export */   "InformationSiteAlert", 0, /* binding */ InformationSiteAlert,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/site-alert/site-alert.component.js":
/***/ (function(module) {

module.exports={datum:{id:"site-alert",template:"@molecules/site-alert/site-alert.twig"},w:{title:"Site-alert",description:"A site alert communicates urgent sitewide information.",type:"object",required:["text"],properties:{text:{title:"Alert Text",description:"Alert Text",type:"string"},heading:{title:"Alert Heading",description:"Alert Heading",type:"string"},type:{title:"Type",type:"string",description:"Type of the alert.",default:"info",enum:["info","emergency"],enumNames:["Info","Emergency"]},slim:{title:"Slim",description:"Slim",type:"boolean",format:"checkbox",default:!1},noIcon:{title:"No icon",description:"No icon",type:"boolean",format:"checkbox",default:!1}}}};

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

/***/ "./components/molecules/site-alert/site-alert.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"edf589142301966b68ff3a6d480b492f33c413f95050bb7ea64b73a82067a87bd8029c1242b98e3710918e1ece02b77131236c29adb4869e8d44308d03397378","data":[{"type":"raw","value":"<section class=\"usa-site-alert usa-site-alert--","position":{"start":0,"end":47}},{"type":"output","position":{"start":47,"end":57},"stack":[{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":47,"end":57}}]},{"type":"raw","value":" ","position":{"start":57,"end":58}},{"type":"output","position":{"start":58,"end":92},"stack":[{"type":"Twig.expression.type.variable","value":"slim","match":["slim"],"position":{"start":58,"end":92}},{"type":"Twig.expression.type.string","value":"usa-site-alert--slim","position":{"start":58,"end":92}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":58,"end":92},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":92,"end":93}},{"type":"output","position":{"start":93,"end":132},"stack":[{"type":"Twig.expression.type.variable","value":"noIcon","match":["noIcon"],"position":{"start":93,"end":132}},{"type":"Twig.expression.type.string","value":"usa-site-alert--no-icon","position":{"start":93,"end":132}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":93,"end":132},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" aria-label=\"Site alert,\">\n  <div class=\"usa-alert\">\n    <div class=\"usa-alert__body\">\n      ","position":{"start":132,"end":226}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]}],"position":{"start":226,"end":242},"output":[{"type":"raw","value":"      <h3 class=\"usa-alert__heading\">","position":{"start":243,"end":280}},{"type":"output","position":{"start":280,"end":293},"stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"],"position":{"start":280,"end":293}}]},{"type":"raw","value":"</h3>\n      ","position":{"start":293,"end":305}}]},"position":{"open":{"start":226,"end":242},"close":{"start":305,"end":316}}},{"type":"raw","value":"      <p class=\"usa-alert__text\">\n        ","position":{"start":317,"end":359}},{"type":"output","position":{"start":359,"end":369},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":359,"end":369}}]},{"type":"raw","value":"\n      </p>\n    </div>\n  </div>\n</section>\n","position":{"start":369,"end":369}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-site-alert-site-alert-stories.4c77699b.iframe.bundle.js.map