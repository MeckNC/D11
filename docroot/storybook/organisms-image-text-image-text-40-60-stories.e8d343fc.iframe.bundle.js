"use strict";
(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7722],{

/***/ "./components/organisms/image-text/image-text-40-60.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _image_text_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/image-text/image-text.twig");
/* harmony import */ var _image_text_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_image_text_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _image_text_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/image-text/image-text.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/568x414.png");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_image_text_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Side by sides/Image text/40-60 variant",
  component: "Image text ",
  argTypes: controlArgs
});
let detailsValue = "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>";
const RightImage = a => _image_text_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
RightImage.args = {
  title: "Where do I pay my bills?",
  tag: "Payable",
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "right",
  details: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>",
  button: {
    link: {
      url: "#",
      title: "Plan your trip"
    },
    buttonStyle: "secondary"
  },
  background: "faded-purple",
  highlight: "secondary-color-blue",
  tagBackground: "primary-color-purple",
  variant: "4_6"
};
const LeftImage = a => _image_text_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
LeftImage.args = {
  title: "Plan for your trip",
  tag: "Park and Rec",
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "left",
  details: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>",
  button: {
    link: {
      url: "#",
      title: "Plan your trip"
    },
    buttonStyle: "secondary"
  },
  background: "faded-purple",
  highlight: "secondary-color-green",
  tagBackground: "primary-color-purple",
  variant: "4_6"
};
const NoTag = a => _image_text_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
NoTag.args = {
  title: "Plan for your trip",
  tag: "",
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "left",
  details: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>",
  button: {
    link: {
      url: "#",
      title: "Plan your trip"
    },
    buttonStyle: "secondary"
  },
  background: "faded-purple",
  highlight: "secondary-color-green",
  tagBackground: "primary-color-purple",
  variant: "4_6"
};
const LongText = a => _image_text_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
LongText.args = {
  title: "Plan for your trip",
  tag: "Park and Rec",
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "right",
  details: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>",
  button: {
    link: {
      url: "#",
      title: "Plan your trip"
    },
    buttonStyle: "secondary"
  },
  background: "faded-purple",
  highlight: "secondary-color-green",
  tagBackground: "primary-color-poppy-red-adjusted",
  variant: "4_6"
};
const ShortText = a => _image_text_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ShortText.args = {
  title: "Plan for your trip",
  tag: "Park and Rec",
  image: {
    src: _images_storybook_image_styles_568x414_png__WEBPACK_IMPORTED_MODULE_3__,
    alt: "Some example alt text"
  },
  imagePosition: "left",
  details: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae</p>",
  button: {
    link: {
      url: "#",
      title: "Plan your trip"
    },
    buttonStyle: "secondary"
  },
  background: "faded-purple",
  highlight: "secondary-color-green",
  tagBackground: "primary-color-purple",
  variant: "4_6"
};
RightImage.parameters = {
  ...RightImage.parameters,
  docs: {
    ...RightImage.parameters?.docs,
    source: {
      originalSource: "args => imageTextTwig({\n  ...args\n})",
      ...RightImage.parameters?.docs?.source
    }
  }
};
LeftImage.parameters = {
  ...LeftImage.parameters,
  docs: {
    ...LeftImage.parameters?.docs,
    source: {
      originalSource: "args => imageTextTwig({\n  ...args\n})",
      ...LeftImage.parameters?.docs?.source
    }
  }
};
NoTag.parameters = {
  ...NoTag.parameters,
  docs: {
    ...NoTag.parameters?.docs,
    source: {
      originalSource: "args => imageTextTwig({\n  ...args\n})",
      ...NoTag.parameters?.docs?.source
    }
  }
};
LongText.parameters = {
  ...LongText.parameters,
  docs: {
    ...LongText.parameters?.docs,
    source: {
      originalSource: "args => imageTextTwig({\n  ...args\n})",
      ...LongText.parameters?.docs?.source
    }
  }
};
ShortText.parameters = {
  ...ShortText.parameters,
  docs: {
    ...ShortText.parameters?.docs,
    source: {
      originalSource: "args => imageTextTwig({\n  ...args\n})",
      ...ShortText.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["RightImage","LeftImage","NoTag","LongText","ShortText"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "LeftImage", 0, /* binding */ LeftImage,
/* harmony export */   "LongText", 0, /* binding */ LongText,
/* harmony export */   "NoTag", 0, /* binding */ NoTag,
/* harmony export */   "RightImage", 0, /* binding */ RightImage,
/* harmony export */   "ShortText", 0, /* binding */ ShortText,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ })

}]);
//# sourceMappingURL=organisms-image-text-image-text-40-60-stories.e8d343fc.iframe.bundle.js.map