(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4766],{

/***/ "./components/molecules/card-person-content/card-person-content.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _card_person_content_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/card-person-content/card-person-content.twig");
/* harmony import */ var _card_person_content_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_card_person_content_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _card_person_content_demo_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/card-person-content/card-person-content-demo.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_142x142_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/142x142.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_card_person_content_demo_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Cards/Person content",
  component: "Person content",
  argTypes: controlArgs
});
const Card = a => _card_person_content_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Card.args = {
  image: {
    src: _images_storybook_image_styles_142x142_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  name: "George Dunlap",
  jobTitle: "Chairman",
  link: {
    url: "#"
  }
};
Card.parameters = {
  ...Card.parameters,
  docs: {
    ...Card.parameters?.docs,
    source: {
      originalSource: "args => person({\n  ...args\n})",
      ...Card.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Card"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Card", 0, /* binding */ Card,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/image/image.component.js":
/***/ (function(module) {

module.exports={datum:{id:"image",template:"@atoms/image/image.twig"},schema:{title:"Image",description:"Image atom.",type:"object",required:[],properties:{srcref:{type:"array",format:"entity_reference",items:{type:"object"},title:"Image",description:"Select image to display",$filters:{$func:"entity_type",$vars:{target_type:"media",bundles:["acquia_dam_image"]}}},src:{type:"string",title:"src"},title:{type:"string",title:"Title",description:"Title tag for image."},alt:{type:"string",title:"alt",description:"Alt tag for image."},background:{type:"boolean",title:"Background",description:"Display image as a background image.",format:"checkbox",default:!1},classNames:{type:"string",title:"additional class"},sizes:{type:"string",title:"Sizes"},srcset:{type:"string",title:"Srcset"},loading:{type:"string",title:"Loading"}}},uiSchema:{srcref:{"ui:field":"entity_browser","ui:options":{browser:"rjsf_dam_image_browser",preview:"grid",thumbnail:"media_library"}},src:{"ui:widget":"hidden"},sizes:{"ui:widget":"hidden"},srcset:{"ui:widget":"hidden"},loading:{"ui:widget":"hidden"}},renderPreprocess:{srcref:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"full"}}}}};const required=JSON.parse(JSON.stringify(module.exports));required.schema.properties.srcref.minItems=1,module.exports.required=required;const oneRequired=JSON.parse(JSON.stringify(module.exports));oneRequired.schema.properties.srcref.minItems=1,oneRequired.schema.properties.srcref.maxItems=1,module.exports.oneRequired=oneRequired;const oneOptional=JSON.parse(JSON.stringify(module.exports));oneOptional.schema.properties.srcref.maxItems=1,module.exports.oneOptional=oneOptional;

/***/ }),

/***/ "./components/atoms/link/link.component.js":
/***/ (function(module) {

module.exports={datum:{title:"Link",id:"link",template:"@atoms/link/link.twig"},schema:{title:"Link",type:"object",required:["link"],properties:{link:{title:"Link",type:"object",properties:{url:{type:"string"},entity:{type:"object"},title:{type:"string"}},$filters:{$func:"link",$vars:{target_type:"node",handler:"default",handler_settings:{target_bundles:null,sort:{field:"_none",direction:"ASC"}}}}},target:{title:"Target",type:"string",enum:["_blank","_self","_top","_parent"],enumNames:["New window","Same window","Top window","Parent window"],default:"_self"}}},uiSchema:{link:{"ui:field":"link"}},renderPreprocess:{link:{$plugins:{$plugin:"link"}}}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

/***/ }),

/***/ "./components/molecules/card-person-content/card-person-content-demo.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=(__webpack_require__("./components/atoms/link/link.component.js").requiredTitleAndURL),image=(__webpack_require__("./components/atoms/image/image.component.js").oneRequired);module.exports={datum:{id:"card-person-content-demo",template:"@molecules/card-person-content/card-person-content.twig"},w:{title:"Person content",type:"object",required:[],properties:{name:{title:"Label",type:"string"},image:image.schema.properties.srcref,jobTitle:{title:"Job title",type:"string"},link:link.schema.properties.link}}};

/***/ }),

/***/ "./images/storybook/image-styles/142x142.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";
module.exports = __webpack_require__.p + "static/media/142x142.b796f5be.png";

/***/ })

}]);
//# sourceMappingURL=molecules-card-person-content-card-person-content-stories.6e42b74f.iframe.bundle.js.map