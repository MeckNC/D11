(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7508],{

/***/ "./components/molecules/process-list/process-list.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _process_list_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/process-list/process-list.twig");
/* harmony import */ var _process_list_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_process_list_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _process_list_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/process-list/process-list.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_process_list_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Molecules/Process list",
  component: "Process-list",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Process list component

Source: https://designsystem.digital.gov/components/process-list/
`
      }
    }
  }
});
const ProcessList = a => _process_list_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ProcessList.args = {
  processListItems: [{
    heading: {
      headingType: "h4",
      headingText: "Start a process"
    },
    text: "<p class=\"margin-top-05\">\n      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n      ipsum sed pharetra gravida, orci magna rhoncus neque.\n    </p>\n    <ul>\n      <li>\n        Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n        ipsum sed pharetra gravida, orci magna rhoncus neque, id pulvinar odio\n        lorem non turpis.\n      </li>\n      <li>\n        Nullam sit amet enim. Suspendisse id velit vitae ligula volutpat\n        condimentum.\n      </li>\n      <li>Aliquam erat volutpat. Sed quis velit.</li>\n    </ul>"
  }, {
    heading: {
      headingType: "h4",
      headingText: "Proceed to the second step"
    },
    text: "<p>\n      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n      ipsum sed pharetra gravida, orci magna rhoncus neque, id pulvinar odio\n      lorem non turpis. Nullam sit amet enim. Suspendisse id velit vitae ligula\n      volutpat condimentum. Aliquam erat volutpat. Sed quis velit. Nulla\n      facilisi. Nulla libero. Vivamus pharetra posuere sapien.\n    </p>"
  }, {
    heading: {
      headingType: "h4",
      headingText: "Complete the step-by-step process"
    },
    text: "<p>\n      Nullam sit amet enim. Suspendisse id velit vitae ligula volutpat\n      condimentum. Aliquam erat volutpat. Sed quis velit. Nulla facilisi. Nulla\n      libero. Vivamus pharetra posuere sapien.\n    </p>"
  }]
};
const ProcessListNoText = a => _process_list_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ProcessListNoText.args = {
  processListItems: [{
    text: "Start a process."
  }, {
    text: "Proceed to the second step."
  }, {
    text: "Complete the step-by-step process."
  }]
};
const ProcessListCustomSizing = a => _process_list_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ProcessListCustomSizing.args = {
  processListItems: [{
    heading: {
      headingType: "h4",
      headingText: "Start a process",
      classNames: "font-sans-xl line-height-sans-1"
    },
    text: "<p class=\"font-sans-lg margin-top-1 text-light\">\n      Nullam sit amet enim. Suspendisse id velit vitae ligula volutpat\n      condimentum.\n    </p>",
    classNames: "padding-bottom-4"
  }, {
    heading: {
      headingType: "h4",
      headingText: "Proceed to the second step",
      classNames: "font-sans-xl line-height-sans-1"
    },
    text: "<p class=\"font-sans-lg margin-top-1 text-light\">\n      Suspendisse id velit vitae ligula volutpat condimentum. Aliquam erat\n      volutpat.\n    </p>",
    classNames: "padding-bottom-4"
  }, {
    heading: {
      headingType: "h4",
      headingText: "Complete the step-by-step process",
      classNames: "font-sans-xl line-height-sans-1"
    },
    text: "<p class=\"font-sans-lg margin-top-1 text-light\">\n      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n      ipsum sed pharetra gravida, orci magna rhoncus neque.\n    </p>",
    classNames: "padding-bottom-4"
  }]
};
ProcessList.parameters = {
  ...ProcessList.parameters,
  docs: {
    ...ProcessList.parameters?.docs,
    source: {
      originalSource: "args => processlist({\n  ...args\n})",
      ...ProcessList.parameters?.docs?.source
    }
  }
};
ProcessListNoText.parameters = {
  ...ProcessListNoText.parameters,
  docs: {
    ...ProcessListNoText.parameters?.docs,
    source: {
      originalSource: "args => processlist({\n  ...args\n})",
      ...ProcessListNoText.parameters?.docs?.source
    }
  }
};
ProcessListCustomSizing.parameters = {
  ...ProcessListCustomSizing.parameters,
  docs: {
    ...ProcessListCustomSizing.parameters?.docs,
    source: {
      originalSource: "args => processlist({\n  ...args\n})",
      ...ProcessListCustomSizing.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["ProcessList","ProcessListNoText","ProcessListCustomSizing"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "ProcessList", 0, /* binding */ ProcessList,
/* harmony export */   "ProcessListCustomSizing", 0, /* binding */ ProcessListCustomSizing,
/* harmony export */   "ProcessListNoText", 0, /* binding */ ProcessListNoText,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/process-list/process-list.component.js":
/***/ (function(module) {

module.exports={datum:{id:"process-list",template:"@molecules/process-list/process-list.twig"},wQ:{title:"Process list",description:"A process list displays the steps or stages of important instructions or processes.",type:"object",required:["processListItem"],properties:{processListItems:{title:"Porcess list item",type:"array",minItems:1,items:{type:"object",required:["text"],properties:{heading:{title:"Heading",type:"object",required:["headingType","headingText"],properties:{headingType:{title:"Heading type",type:"string",default:"h4",enum:["h3","h4","h5","h6"],enumNames:["H3","H4","H5","H6"]},headingText:{title:"Heading text",type:"string"},classNames:{title:"Classnames",type:"string"}}},text:{title:"Text",format:"rich_text",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"rich_text",allowed_formats:["rich_text","full","simple"]}}},classNames:{title:"Classnames",type:"string"}}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};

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

/***/ "./components/molecules/process-list/process-list.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"5f2c8fe86d73bf56931a69f74ee045326449b6c33c147096b464982d8e813d390b3e0ce12edf2c2bbcae81d839773436e091d9d8a8492e906019eb1f0ed08112","data":[{"type":"raw","value":"<ol class=\"usa-process-list\">\n  ","position":{"start":0,"end":32}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"processListItems","match":["processListItems"]}],"position":{"start":32,"end":66},"output":[{"type":"raw","value":"    <li class=\"usa-process-list__item ","position":{"start":67,"end":105}},{"type":"output","position":{"start":105,"end":126},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":105,"end":126}},{"type":"Twig.expression.type.key.period","position":{"start":105,"end":126},"key":"classNames"}]},{"type":"raw","value":"\">\n       ","position":{"start":126,"end":136}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"heading"}],"position":{"start":136,"end":157},"output":[{"type":"raw","value":"         <","position":{"start":158,"end":168}},{"type":"output","position":{"start":168,"end":198},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":168,"end":198}},{"type":"Twig.expression.type.key.period","position":{"start":168,"end":198},"key":"heading"},{"type":"Twig.expression.type.key.period","position":{"start":168,"end":198},"key":"headingType"}]},{"type":"raw","value":" class=\"usa-process-list__heading ","position":{"start":198,"end":232}},{"type":"output","position":{"start":232,"end":261},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":232,"end":261}},{"type":"Twig.expression.type.key.period","position":{"start":232,"end":261},"key":"heading"},{"type":"Twig.expression.type.key.period","position":{"start":232,"end":261},"key":"classNames"}]},{"type":"raw","value":"\">\n  ","position":{"start":261,"end":266}},{"type":"output","position":{"start":266,"end":296},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":266,"end":296}},{"type":"Twig.expression.type.key.period","position":{"start":266,"end":296},"key":"heading"},{"type":"Twig.expression.type.key.period","position":{"start":266,"end":296},"key":"headingText"}]},{"type":"raw","value":"\n         </","position":{"start":296,"end":308}},{"type":"output","position":{"start":308,"end":338},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":308,"end":338}},{"type":"Twig.expression.type.key.period","position":{"start":308,"end":338},"key":"heading"},{"type":"Twig.expression.type.key.period","position":{"start":308,"end":338},"key":"headingType"}]},{"type":"raw","value":">\n         ","position":{"start":338,"end":349}},{"type":"output","position":{"start":349,"end":364},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":349,"end":364}},{"type":"Twig.expression.type.key.period","position":{"start":349,"end":364},"key":"text"}]},{"type":"raw","value":"\n         ","position":{"start":364,"end":374}}]},"position":{"open":{"start":136,"end":157},"close":{"start":374,"end":384}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":374,"end":384},"output":[{"type":"raw","value":"         <p class=\"usa-process-list__heading\">","position":{"start":385,"end":431}},{"type":"output","position":{"start":431,"end":446},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":431,"end":446}},{"type":"Twig.expression.type.key.period","position":{"start":431,"end":446},"key":"text"}]},{"type":"raw","value":"</p>\n      ","position":{"start":446,"end":457}}]},"position":{"open":{"start":374,"end":384},"close":{"start":457,"end":468}}},{"type":"raw","value":"\n    </li>\n  ","position":{"start":469,"end":482}}]},"position":{"open":{"start":32,"end":66},"close":{"start":482,"end":494}}},{"type":"raw","value":"</ol>\n","position":{"start":495,"end":495}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-process-list-process-list-stories.084bf949.iframe.bundle.js.map