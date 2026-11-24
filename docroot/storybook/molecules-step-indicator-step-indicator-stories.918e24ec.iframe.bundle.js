(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[908],{

/***/ "./components/molecules/step-indicator/step-indicator.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _step_indicator_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/step-indicator/step-indicator.twig");
/* harmony import */ var _step_indicator_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_step_indicator_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _step_indicator_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/step-indicator/step-indicator.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_step_indicator_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Molecules/Step indicator",
  component: "Step-indicator",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Step indicator component

Source: https://designsystem.digital.gov/components/step-indicator/
`
      }
    }
  }
});
const StepIndicator = a => _step_indicator_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
StepIndicator.args = {
  processHeading: "Supporting documents",
  stepItems: [{
    label: "Personal information",
    status: "complete"
  }, {
    label: "Household status",
    status: "complete"
  }, {
    label: "Household status",
    status: "current"
  }, {
    label: "Signature",
    status: "not-completed"
  }, {
    label: "Review and submit",
    status: "not-completed"
  }]
};
const NoLabelStepIndicator = a => _step_indicator_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoLabelStepIndicator.args = {
  processHeading: "Supporting documents",
  stepItems: [{
    label: "Personal information",
    status: "complete"
  }, {
    label: "Household status",
    status: "complete"
  }, {
    label: "Household status",
    status: "current"
  }, {
    label: "Signature",
    status: "not-completed"
  }, {
    label: "Review and submit",
    status: "not-completed"
  }],
  noLabel: !0
};
const CenteredStepIndicator = a => _step_indicator_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
CenteredStepIndicator.args = {
  processHeading: "Supporting documents",
  stepItems: [{
    label: "Personal information",
    status: "complete"
  }, {
    label: "Household status",
    status: "complete"
  }, {
    label: "Household status",
    status: "current"
  }, {
    label: "Signature",
    status: "not-completed"
  }, {
    label: "Review and submit",
    status: "not-completed"
  }],
  centered: !0
};
const StepIndicatorWithCounters = a => _step_indicator_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
StepIndicatorWithCounters.args = {
  processHeading: "Supporting documents",
  stepItems: [{
    label: "Personal information",
    status: "complete"
  }, {
    label: "Household status",
    status: "complete"
  }, {
    label: "Household status",
    status: "current"
  }, {
    label: "Signature",
    status: "not-completed"
  }, {
    label: "Review and submit",
    status: "not-completed"
  }],
  counters: {
    withCounters: !0
  }
};
const StepIndicatorWithSmallCounters = a => _step_indicator_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
StepIndicatorWithSmallCounters.args = {
  processHeading: "Supporting documents",
  stepItems: [{
    label: "Personal information",
    status: "complete"
  }, {
    label: "Household status",
    status: "complete"
  }, {
    label: "Household status",
    status: "current"
  }, {
    label: "Signature",
    status: "not-completed"
  }, {
    label: "Review and submit",
    status: "not-completed"
  }],
  counters: {
    withCounters: !0,
    smallCounters: !0
  }
};
StepIndicator.parameters = {
  ...StepIndicator.parameters,
  docs: {
    ...StepIndicator.parameters?.docs,
    source: {
      originalSource: "args => stepIndicator({\n  ...args\n})",
      ...StepIndicator.parameters?.docs?.source
    }
  }
};
NoLabelStepIndicator.parameters = {
  ...NoLabelStepIndicator.parameters,
  docs: {
    ...NoLabelStepIndicator.parameters?.docs,
    source: {
      originalSource: "args => stepIndicator({\n  ...args\n})",
      ...NoLabelStepIndicator.parameters?.docs?.source
    }
  }
};
CenteredStepIndicator.parameters = {
  ...CenteredStepIndicator.parameters,
  docs: {
    ...CenteredStepIndicator.parameters?.docs,
    source: {
      originalSource: "args => stepIndicator({\n  ...args\n})",
      ...CenteredStepIndicator.parameters?.docs?.source
    }
  }
};
StepIndicatorWithCounters.parameters = {
  ...StepIndicatorWithCounters.parameters,
  docs: {
    ...StepIndicatorWithCounters.parameters?.docs,
    source: {
      originalSource: "args => stepIndicator({\n  ...args\n})",
      ...StepIndicatorWithCounters.parameters?.docs?.source
    }
  }
};
StepIndicatorWithSmallCounters.parameters = {
  ...StepIndicatorWithSmallCounters.parameters,
  docs: {
    ...StepIndicatorWithSmallCounters.parameters?.docs,
    source: {
      originalSource: "args => stepIndicator({\n  ...args\n})",
      ...StepIndicatorWithSmallCounters.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["StepIndicator","NoLabelStepIndicator","CenteredStepIndicator","StepIndicatorWithCounters","StepIndicatorWithSmallCounters"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "CenteredStepIndicator", 0, /* binding */ CenteredStepIndicator,
/* harmony export */   "NoLabelStepIndicator", 0, /* binding */ NoLabelStepIndicator,
/* harmony export */   "StepIndicator", 0, /* binding */ StepIndicator,
/* harmony export */   "StepIndicatorWithCounters", 0, /* binding */ StepIndicatorWithCounters,
/* harmony export */   "StepIndicatorWithSmallCounters", 0, /* binding */ StepIndicatorWithSmallCounters,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/step-indicator/step-indicator.component.js":
/***/ (function(module) {

module.exports={datum:{id:"step-indicator",template:"@molecules/step-indicator/step-indicator.twig"},w:{title:"Step indicator",description:"A step indicator updates users on their progress through a multi-step process.",type:"object",required:["stepItems"],properties:{processHeading:{title:"Process heading",type:"string"},stepItems:{title:"Step item",type:"array",minItems:1,items:{type:"object",required:["status","label"],properties:{label:{title:"Label",type:"string"},status:{title:"Status",type:"string",default:"not-completed",enum:["not-completed","current","complete"],enumNames:["Not completed","Current","Completed"]}}}},noLabel:{title:"No label",type:"boolean",format:"checkbox",default:!1},centered:{title:"Centered",type:"boolean",format:"checkbox",default:!1},counters:{title:"Counters",type:"object",properties:{withCounters:{title:"With counters",type:"boolean",format:"checkbox",default:!1},smallCounters:{title:"Small counters",type:"boolean",format:"checkbox",default:!1}}}}}};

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

/***/ "./components/molecules/step-indicator/step-indicator.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"0b955130d006445637c9a175b75de9d9a6c014ccdb891b88724cda261cac352421fc1c199c35c3b719800ee9c6cfc3302ee17bdfe406a41e1c5f88a9efe54058","data":[{"type":"logic","token":{"type":"Twig.logic.type.set","key":"current_step","expression":[{"type":"Twig.expression.type.number","value":0,"match":["0",null]}],"position":{"start":0,"end":26}},"position":{"start":0,"end":26}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"total_step","expression":[{"type":"Twig.expression.type.number","value":0,"match":["0",null]}],"position":{"start":27,"end":51}},"position":{"start":27,"end":51}},{"type":"raw","value":"\n<div class=\"usa-step-indicator ","position":{"start":52,"end":84}},{"type":"output","position":{"start":84,"end":130},"stack":[{"type":"Twig.expression.type.variable","value":"noLabel","match":["noLabel"],"position":{"start":84,"end":130}},{"type":"Twig.expression.type.string","value":"usa-step-indicator--no-labels","position":{"start":84,"end":130}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":84,"end":130},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":130,"end":131}},{"type":"output","position":{"start":131,"end":175},"stack":[{"type":"Twig.expression.type.variable","value":"centered","match":["centered"],"position":{"start":131,"end":175}},{"type":"Twig.expression.type.string","value":"usa-step-indicator--center","position":{"start":131,"end":175}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":131,"end":175},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":175,"end":176}},{"type":"output","position":{"start":176,"end":235},"stack":[{"type":"Twig.expression.type.variable","value":"counters","match":["counters"],"position":{"start":176,"end":235}},{"type":"Twig.expression.type.key.period","position":{"start":176,"end":235},"key":"withCounters"},{"type":"Twig.expression.type.string","value":"usa-step-indicator--counters","position":{"start":176,"end":235}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":176,"end":235},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":235,"end":236}},{"type":"output","position":{"start":236,"end":299},"stack":[{"type":"Twig.expression.type.variable","value":"counters","match":["counters"],"position":{"start":236,"end":299}},{"type":"Twig.expression.type.key.period","position":{"start":236,"end":299},"key":"smallCounters"},{"type":"Twig.expression.type.string","value":"usa-step-indicator--counters-sm","position":{"start":236,"end":299}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":236,"end":299},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" aria-label=\"progress\">\n  <ol class=\"usa-step-indicator__segments\">\n    ","position":{"start":299,"end":372}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"stepItems","match":["stepItems"]}],"position":{"start":372,"end":399},"output":[{"type":"raw","value":"      ","position":{"start":400,"end":406}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"status"},{"type":"Twig.expression.type.string","value":"current"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":406,"end":439},"output":[{"type":"raw","value":"        ","position":{"start":440,"end":448}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"current_step","expression":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"]},{"type":"Twig.expression.type.key.period","key":"index"}],"position":{"start":448,"end":483}},"position":{"start":448,"end":483}},{"type":"raw","value":"      ","position":{"start":484,"end":490}}]},"position":{"open":{"start":406,"end":439},"close":{"start":490,"end":501}}},{"type":"raw","value":"\n      ","position":{"start":502,"end":509}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"]},{"type":"Twig.expression.type.key.period","key":"last"}],"position":{"start":509,"end":527},"output":[{"type":"raw","value":"        ","position":{"start":528,"end":536}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"total_step","expression":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"]},{"type":"Twig.expression.type.key.period","key":"index"}],"position":{"start":536,"end":569}},"position":{"start":536,"end":569}},{"type":"raw","value":"      ","position":{"start":570,"end":576}}]},"position":{"open":{"start":509,"end":527},"close":{"start":576,"end":587}}},{"type":"raw","value":"    <li class=\"usa-step-indicator__segment ","position":{"start":588,"end":631}},{"type":"output","position":{"start":631,"end":736},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":631,"end":736}},{"type":"Twig.expression.type.key.period","position":{"start":631,"end":736},"key":"status"},{"type":"Twig.expression.type.string","value":"complete","position":{"start":631,"end":736}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":631,"end":736},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":631,"end":736}},{"type":"Twig.expression.type.key.period","position":{"start":631,"end":736},"key":"status"},{"type":"Twig.expression.type.string","value":"current","position":{"start":631,"end":736}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":631,"end":736},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.operator.binary","value":"or","position":{"start":631,"end":736},"precidence":14,"associativity":"leftToRight","operator":"or"},{"type":"Twig.expression.type.string","value":"usa-step-indicator__segment--","position":{"start":631,"end":736}},{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":631,"end":736}},{"type":"Twig.expression.type.key.period","position":{"start":631,"end":736},"key":"status"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":631,"end":736},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":631,"end":736},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n      <span class=\"usa-step-indicator__segment-label\">\n        ","position":{"start":736,"end":802}},{"type":"output","position":{"start":802,"end":818},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":802,"end":818}},{"type":"Twig.expression.type.key.period","position":{"start":802,"end":818},"key":"label"}]},{"type":"raw","value":"\n        ","position":{"start":818,"end":827}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"status"},{"type":"Twig.expression.type.string","value":"not-completed"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":827,"end":866},"output":[{"type":"raw","value":"          <span class=\"usa-sr-only\">not completed</span>\n          ","position":{"start":867,"end":934}}]},"position":{"open":{"start":827,"end":866},"close":{"start":934,"end":973}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"status"},{"type":"Twig.expression.type.string","value":"completed"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":934,"end":973},"output":[{"type":"raw","value":"          <span class=\"usa-sr-only\">completed</span>\n        ","position":{"start":974,"end":1035}}]},"position":{"open":{"start":934,"end":973},"close":{"start":1035,"end":1046}}},{"type":"raw","value":"      </span>\n    </li>\n    ","position":{"start":1047,"end":1075}}]},"position":{"open":{"start":372,"end":399},"close":{"start":1075,"end":1087}}},{"type":"raw","value":"  </ol>\n\n  <div class=\"usa-step-indicator__header\">\n    <h4 class=\"usa-step-indicator__heading\">\n      <span class=\"usa-step-indicator__heading-counter\">\n        <span class=\"usa-sr-only\">Step</span>\n        <span class=\"usa-step-indicator__current-step\">","position":{"start":1088,"end":1343}},{"type":"output","position":{"start":1343,"end":1361},"stack":[{"type":"Twig.expression.type.variable","value":"current_step","match":["current_step"],"position":{"start":1343,"end":1361}}]},{"type":"raw","value":"</span>\n        <span class=\"usa-step-indicator__total-steps\">of ","position":{"start":1361,"end":1426}},{"type":"output","position":{"start":1426,"end":1442},"stack":[{"type":"Twig.expression.type.variable","value":"total_step","match":["total_step"],"position":{"start":1426,"end":1442}}]},{"type":"raw","value":"</span>\n      </span>\n      <span class=\"usa-step-indicator__heading-text\">","position":{"start":1442,"end":1517}},{"type":"output","position":{"start":1517,"end":1537},"stack":[{"type":"Twig.expression.type.variable","value":"processHeading","match":["processHeading"],"position":{"start":1517,"end":1537}}]},{"type":"raw","value":"</span>\n    </h4>\n  </div>\n</div>\n","position":{"start":1537,"end":1537}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-step-indicator-step-indicator-stories.918e24ec.iframe.bundle.js.map