(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4038],{

/***/ "./components/molecules/news-with-image/news-with-image.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _news_with_image_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/news-with-image/news-with-image.twig");
/* harmony import */ var _news_with_image_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_news_with_image_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _news_with_image_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/news-with-image/news-with-image.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_277x177_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/277x177.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_news_with_image_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Cards/News with image",
  component: "News with image",
  argTypes: controlArgs
});
const Card = a => _news_with_image_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Card.args = {
  title: "Women\u2019s Advisory Board",
  image: {
    src: _images_storybook_image_styles_277x177_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  date: "2022-01-08",
  link: {
    url: "#"
  },
  itemType: "news",
  location: "<p>5841 Brookshire Blvd</p>"
};
Card.parameters = {
  ...Card.parameters,
  docs: {
    ...Card.parameters?.docs,
    source: {
      originalSource: "args => card({\n  ...args\n})",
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

/***/ "./components/molecules/news-with-image/news-with-image.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/image.component.js").oneRequired),link=(__webpack_require__("./components/atoms/link/link.component.js").requiredUrl);module.exports={datum:{id:"news-with-image",template:"@molecules/news-with-image/news-with-image.twig"},w:{title:"Event card",type:"object",required:[],properties:{title:{title:"Title",type:"string"},image:image.schema.properties.srcref,date:{title:"Date",type:"string",format:"date"},location:{title:"Location",type:"string"},itemType:{title:"Item type",type:"string",enum:["event","news"]},link:link.schema.properties.link}}};

/***/ }),

/***/ "./images/storybook/image-styles/277x177.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";
module.exports = __webpack_require__.p + "static/media/277x177.9e29afcc.png";

/***/ })

}]);
//# sourceMappingURL=molecules-news-with-image-news-with-image-stories.26b87420.iframe.bundle.js.map