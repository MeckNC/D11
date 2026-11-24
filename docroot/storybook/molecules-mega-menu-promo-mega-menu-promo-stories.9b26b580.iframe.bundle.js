"use strict";
(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7398],{

/***/ "./components/molecules/mega-menu-promo/mega-menu-promo.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _mega_menu_promo_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/mega-menu-promo/mega-menu-promo.twig");
/* harmony import */ var _mega_menu_promo_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_mega_menu_promo_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _mega_menu_promo_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/mega-menu-promo/mega-menu-promo.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/568x414.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_mega_menu_promo_component__WEBPACK_IMPORTED_MODULE_1__.schema);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Molecules/Mega menu promo",
  component: "Mega-menu-promo",
  argTypes: controlArgs
});
const MegaMenuPromo = a => _mega_menu_promo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
MegaMenuPromo.args = {
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  text: "<p><a class=\"usa-link\" href=\"#\">Learn more by clicking here</a></p>"
};
MegaMenuPromo.parameters = {
  ...MegaMenuPromo.parameters,
  docs: {
    ...MegaMenuPromo.parameters?.docs,
    source: {
      originalSource: "args => mega_menu_promo({\n  ...args\n})",
      ...MegaMenuPromo.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["MegaMenuPromo"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "MegaMenuPromo", 0, /* binding */ MegaMenuPromo,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./utils/schemaToArgs.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   A: function() { return /* binding */ schemaToArgs; }
/* harmony export */ });
/* harmony import */ var core_js_modules_es_array_includes_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/core-js/modules/es.array.includes.js");
/* harmony import */ var core_js_modules_es_array_includes_js__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(core_js_modules_es_array_includes_js__WEBPACK_IMPORTED_MODULE_0__);
function schemaToArgs(a){const b={};for(const[c,d]of Object.entries(a.properties)){const e=a.required.includes(c),f=d.type;if(b[c]={name:d.title,type:{name:d.type,required:e},table:{type:{summary:d.type,detail:d.type},defaultValue:{summary:d.default,detail:d.default}},description:d.description},Array.isArray(d.type)&&(d.type=d.type[0]),"string"!==d.type)b[c]={type:d.type};else if(void 0===d.enum)b[c]={type:"text"};else{const a={};d.hasOwnProperty("enumNames")&&0<d.enumNames.length&&d.enumNames.forEach((b,c)=>{a[d.enum[c]]=b}),b[c]={options:d.enum,control:{type:"select",labels:a}}}"array"===d.type&&(b[c]={type:"object"})}return b;}

/***/ })

}]);
//# sourceMappingURL=molecules-mega-menu-promo-mega-menu-promo-stories.9b26b580.iframe.bundle.js.map