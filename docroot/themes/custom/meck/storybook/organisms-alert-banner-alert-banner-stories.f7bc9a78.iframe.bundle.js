(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4602],{

/***/ "./components/organisms/alert-banner/alert-banner.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _alert_banner_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/alert-banner/alert-banner.twig");
/* harmony import */ var _alert_banner_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_alert_banner_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _alert_banner_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/alert-banner/alert-banner.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_alert_banner_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Banners/Alert banner",
  component: "Alert banner",
  parameters: {
    docs: {
      description: {
        component: ``
      }
    }
  },
  argTypes: controlArgs
});
const InformativeStatus = a => _alert_banner_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
InformativeStatus.args = {
  heading: "Informative status",
  text: "This is a succinct, helpful message.",
  type: "info"
};
const Warning = a => _alert_banner_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Warning.args = {
  heading: "Warning status",
  text: "This is a succinct, helpful message.",
  type: "warning"
};
const Error = a => _alert_banner_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Error.args = {
  heading: "Error status",
  text: "This is a succinct, helpful message.",
  type: "error"
};
const Success = a => _alert_banner_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Success.args = {
  heading: "Success status",
  text: "This is a succinct, helpful message.",
  type: "success"
};
InformativeStatus.parameters = {
  ...InformativeStatus.parameters,
  docs: {
    ...InformativeStatus.parameters?.docs,
    source: {
      originalSource: "args => alertBanner({\n  ...args\n})",
      ...InformativeStatus.parameters?.docs?.source
    }
  }
};
Warning.parameters = {
  ...Warning.parameters,
  docs: {
    ...Warning.parameters?.docs,
    source: {
      originalSource: "args => alertBanner({\n  ...args\n})",
      ...Warning.parameters?.docs?.source
    }
  }
};
Error.parameters = {
  ...Error.parameters,
  docs: {
    ...Error.parameters?.docs,
    source: {
      originalSource: "args => alertBanner({\n  ...args\n})",
      ...Error.parameters?.docs?.source
    }
  }
};
Success.parameters = {
  ...Success.parameters,
  docs: {
    ...Success.parameters?.docs,
    source: {
      originalSource: "args => alertBanner({\n  ...args\n})",
      ...Success.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["InformativeStatus","Warning","Error","Success"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Error", 0, /* binding */ Error,
/* harmony export */   "InformativeStatus", 0, /* binding */ InformativeStatus,
/* harmony export */   "Success", 0, /* binding */ Success,
/* harmony export */   "Warning", 0, /* binding */ Warning,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/organisms/alert-banner/alert-banner.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),textProps=JSON.parse(JSON.stringify(text)).schema.properties.text;textProps.title="Text",module.exports={datum:{id:"alert-banner",template:"@organisms/alert-banner/alert-banner.twig"},wQ:{title:"Alert banner",description:"An alert keeps users informed of important and sometimes time-sensitive changes.",type:"object",required:[],properties:{heading:{title:"Alert Heading",description:"Alert Heading",type:"string"},text:textProps,type:{title:"Type",type:"string",description:"Type of the alert.",default:"info",enum:["info","warning","error","success"],enumNames:["Info","Warning","Error","Success"]}}},uiSchema:{text:text.uiSchema.text},renderPreprocess:{text:text.renderPreprocess.text}};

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

/***/ "./components/atoms/text/text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017","data":[{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":0,"end":19},"output":[{"type":"raw","value":"  <div>\n    ","position":{"start":20,"end":32}},{"type":"output","position":{"start":32,"end":46},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":32,"end":46}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":32,"end":46}}]},{"type":"raw","value":"\n  </div>\n","position":{"start":46,"end":56}}]},"position":{"open":{"start":0,"end":19},"close":{"start":56,"end":70}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/alert-banner/alert-banner.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/text/text.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"422640b8b43b827b5b41171db7f94addf6ef272012b9596ee09bf1b98f9d887780555438706194012bc82df1844cd36531f89b762914d706396805c67c0c450b","data":[{"type":"raw","value":"<div class=\"alert-banner usa-alert ","position":{"start":0,"end":35}},{"type":"output","position":{"start":35,"end":63},"stack":[{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":35,"end":63}},{"type":"Twig.expression.type.string","value":"usa-alert--","position":{"start":35,"end":63}},{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":35,"end":63}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":35,"end":63},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":35,"end":63},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" role=\"alert\">\n  <div class=\"usa-alert__body\">","position":{"start":63,"end":115}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]}],"position":{"start":115,"end":132},"output":[{"type":"raw","value":"      <div class=\"usa-alert__heading\"><strong>","position":{"start":133,"end":179}},{"type":"output","position":{"start":179,"end":192},"stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"],"position":{"start":179,"end":192}}]},{"type":"raw","value":"</strong></div>","position":{"start":192,"end":212}}]},"position":{"open":{"start":115,"end":132},"close":{"start":212,"end":224}}},{"type":"raw","value":"","position":{"start":225,"end":229}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"]}],"position":{"start":229,"end":243},"output":[{"type":"raw","value":"      <div class=\"usa-alert__text\">\n        ","position":{"start":244,"end":288}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"text","match":["text"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":288,"end":348}},"position":{"start":288,"end":348}},{"type":"raw","value":"      </div>","position":{"start":349,"end":366}}]},"position":{"open":{"start":229,"end":243},"close":{"start":366,"end":378}}},{"type":"raw","value":"  </div>\n</div>\n","position":{"start":379,"end":379}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-alert-banner-alert-banner-stories.f7bc9a78.iframe.bundle.js.map