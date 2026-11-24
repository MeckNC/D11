"use strict";
(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[702],{

/***/ "./components/atoms/image/responsive-image.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _responsive_image_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/image/responsive-image.twig");
/* harmony import */ var _responsive_image_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_responsive_image_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _responsive_image_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/image/responsive-image.component.js");
/* harmony import */ var _responsive_image_component__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_responsive_image_component__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/banner.png");
/* harmony import */ var _images_storybook_image_styles_mobile_banner_png__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__("./images/storybook/image-styles/mobile_banner.png");





let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)((_responsive_image_component__WEBPACK_IMPORTED_MODULE_1___default().schema));
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Atoms/Responsive Image",
  component: "Responsive Image",
  argTypes: controlArgs
});
const DefaultImage = a => _responsive_image_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DefaultImage.args = {
  image: {
    src: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__,
    type: "Example image title",
    alt: "Example image alt text"
  },
  sources: [{
    srcset: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__ + " 1x",
    media: "all and (min-width: 1024px)",
    type: "image/png"
  }, {
    srcset: _images_storybook_image_styles_mobile_banner_png__WEBPACK_IMPORTED_MODULE_4__ + " 1x",
    media: "",
    type: "image/png"
  }]
};
DefaultImage.parameters = {
  ...DefaultImage.parameters,
  docs: {
    ...DefaultImage.parameters?.docs,
    source: {
      originalSource: "args => image({\n  ...args\n})",
      ...DefaultImage.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["DefaultImage"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "DefaultImage", 0, /* binding */ DefaultImage,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./images/storybook/image-styles/banner.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

module.exports = __webpack_require__.p + "static/media/banner.745d2678.png";

/***/ }),

/***/ "./images/storybook/image-styles/mobile_banner.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

module.exports = __webpack_require__.p + "static/media/mobile_banner.842dfd72.png";

/***/ })

}]);
//# sourceMappingURL=atoms-image-responsive-image-stories.f958a1df.iframe.bundle.js.map