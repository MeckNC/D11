(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[1376],{

/***/ "./components/molecules/content-header/person-header/person-header.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _person_header_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/content-header/person-header/person-header.twig");
/* harmony import */ var _person_header_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_person_header_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _person_header_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/content-header/person-header/person-header.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_142x142_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/142x142.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_person_header_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Dynamic components/Content header/Person header",
  component: "Person header",
  argTypes: controlArgs
});
const Default = a => _person_header_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  title: "Elaine Powell",
  jobTitle: "Vice Chair"
};
const NoJobTitle = a => _person_header_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoJobTitle.args = {
  title: "Elaine Powell"
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => personHeader({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};
NoJobTitle.parameters = {
  ...NoJobTitle.parameters,
  docs: {
    ...NoJobTitle.parameters?.docs,
    source: {
      originalSource: "args => personHeader({\n  ...args\n})",
      ...NoJobTitle.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default","NoJobTitle"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "NoJobTitle", 0, /* binding */ NoJobTitle,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/image/image.component.js":
/***/ (function(module) {

module.exports={datum:{id:"image",template:"@atoms/image/image.twig"},schema:{title:"Image",description:"Image atom.",type:"object",required:[],properties:{srcref:{type:"array",format:"entity_reference",items:{type:"object"},title:"Image",description:"Select image to display",$filters:{$func:"entity_type",$vars:{target_type:"media",bundles:["acquia_dam_image"]}}},src:{type:"string",title:"src"},title:{type:"string",title:"Title",description:"Title tag for image."},alt:{type:"string",title:"alt",description:"Alt tag for image."},background:{type:"boolean",title:"Background",description:"Display image as a background image.",format:"checkbox",default:!1},classNames:{type:"string",title:"additional class"},sizes:{type:"string",title:"Sizes"},srcset:{type:"string",title:"Srcset"},loading:{type:"string",title:"Loading"}}},uiSchema:{srcref:{"ui:field":"entity_browser","ui:options":{browser:"rjsf_dam_image_browser",preview:"grid",thumbnail:"media_library"}},src:{"ui:widget":"hidden"},sizes:{"ui:widget":"hidden"},srcset:{"ui:widget":"hidden"},loading:{"ui:widget":"hidden"}},renderPreprocess:{srcref:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"full"}}}}};const required=JSON.parse(JSON.stringify(module.exports));required.schema.properties.srcref.minItems=1,module.exports.required=required;const oneRequired=JSON.parse(JSON.stringify(module.exports));oneRequired.schema.properties.srcref.minItems=1,oneRequired.schema.properties.srcref.maxItems=1,module.exports.oneRequired=oneRequired;const oneOptional=JSON.parse(JSON.stringify(module.exports));oneOptional.schema.properties.srcref.maxItems=1,module.exports.oneOptional=oneOptional;

/***/ }),

/***/ "./components/molecules/content-header/person-header/person-header.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/image.component.js").oneRequired);module.exports={datum:{id:"person-header",template:"@molecules/content-header/person-header/person-header.twig"},w:{title:"Person header",type:"object",required:[],properties:{title:{title:"Title",type:"string"},jobTitle:{title:"Job title",type:"string"}}}};

/***/ }),

/***/ "./components/molecules/content-header/person-header/person-header.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/organisms/page-title/page-title.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"a005176ae5a0fd2b402e8c6f1df7912efac9c8fce95ca67b357ab5d3b7e025a55d861f1116c473f87c3f07b1f6d2e50988f1f7364aa6f67582134909557590ba","data":[{"type":"logic","token":{"type":"Twig.logic.type.set","key":"newTitle","expression":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":0,"end":26}},"position":{"start":0,"end":26}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"subTitle","expression":[{"type":"Twig.expression.type.variable","value":"jobTitle","match":["jobTitle"]}],"position":{"start":27,"end":56}},"position":{"start":27,"end":56}},{"type":"raw","value":"<div class=\"meckco-content-type-header meckco-content-type-header--person\">\n  ","position":{"start":57,"end":135}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"f8a8b7560b8043bdb9c86f6fd696bc4a408abb9d8c165368e1322057f8efb5f3d428e28ac2ab0dad59b6e772c0f46fe82b9026348b74087f48d4357fc4dc954a"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.variable","value":"newTitle","match":["newTitle"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"subTitle"},{"type":"Twig.expression.type.variable","value":"subTitle","match":["subTitle"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heroBgColor"},{"type":"Twig.expression.type.string","value":"gradient-color-purple"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":135,"end":266}},"position":{"start":135,"end":266}},{"type":"raw","value":"</div>\n","position":{"start":267,"end":267}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./images/storybook/image-styles/142x142.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";
module.exports = __webpack_require__.p + "static/media/142x142.b796f5be.png";

/***/ })

}]);
//# sourceMappingURL=molecules-content-header-person-header-person-header-stories.b0f46d5d.iframe.bundle.js.map