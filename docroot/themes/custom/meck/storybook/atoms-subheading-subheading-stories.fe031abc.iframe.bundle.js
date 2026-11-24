"use strict";
(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7185],{

/***/ "./components/atoms/subheading/subheading.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _subheading_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/subheading/subheading.twig");
/* harmony import */ var _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_subheading_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _subheading_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/subheading/subheading.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_subheading_component__WEBPACK_IMPORTED_MODULE_1__.schema);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Column content/Subheading",
  component: "Subheading",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const Subheading = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Subheading.args = {
  text: "This is my subheading",
  heading: "3",
  classNames: "testClass",
  textAlignCenter: !1
};
const SubheadingWithHighlight = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SubheadingWithHighlight.args = {
  text: "This is my subheading with highlight",
  heading: "3",
  highlight: "secondary-color-green"
};
const SubheadingWithLink = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SubheadingWithLink.args = {
  heading: "3",
  text: "This is a subheading with link",
  link: {
    link: {
      url: "#"
    }
  }
};
const SubheadingWithHighlightLink = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SubheadingWithHighlightLink.args = {
  heading: "3",
  text: "This is a subheading with link and highlight",
  link: {
    link: {
      url: "#"
    }
  },
  highlight: "secondary-color-green"
};
const SubheadingWithAlignedCenter = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SubheadingWithAlignedCenter.args = {
  heading: "3",
  text: "This is a subheading with text aligned center",
  textAlignCenter: !0
};
const SubheadingWithAlignedCenterWithHighlight = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SubheadingWithAlignedCenterWithHighlight.args = {
  heading: "3",
  text: "This is a subheading with text aligned center",
  textAlignCenter: !0,
  highlight: "secondary-color-green"
};
const SubheadingWithLinkAndAlignedCenterWithHighlight = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SubheadingWithLinkAndAlignedCenterWithHighlight.args = {
  heading: "3",
  text: "This is a subheading with link and aligned center with highlight",
  link: {
    link: {
      url: "#"
    }
  },
  textAlignCenter: !0,
  highlight: "secondary-color-green"
};
const SubheadingWithStylesFromAnotherHeadingType = a => _subheading_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SubheadingWithStylesFromAnotherHeadingType.args = {
  heading: "1",
  displayHeading: "4",
  text: "This is a h1 heading but with a style from h4"
};
Subheading.parameters = {
  ...Subheading.parameters,
  docs: {
    ...Subheading.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...Subheading.parameters?.docs?.source
    }
  }
};
SubheadingWithHighlight.parameters = {
  ...SubheadingWithHighlight.parameters,
  docs: {
    ...SubheadingWithHighlight.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...SubheadingWithHighlight.parameters?.docs?.source
    }
  }
};
SubheadingWithLink.parameters = {
  ...SubheadingWithLink.parameters,
  docs: {
    ...SubheadingWithLink.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...SubheadingWithLink.parameters?.docs?.source
    }
  }
};
SubheadingWithHighlightLink.parameters = {
  ...SubheadingWithHighlightLink.parameters,
  docs: {
    ...SubheadingWithHighlightLink.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...SubheadingWithHighlightLink.parameters?.docs?.source
    }
  }
};
SubheadingWithAlignedCenter.parameters = {
  ...SubheadingWithAlignedCenter.parameters,
  docs: {
    ...SubheadingWithAlignedCenter.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...SubheadingWithAlignedCenter.parameters?.docs?.source
    }
  }
};
SubheadingWithAlignedCenterWithHighlight.parameters = {
  ...SubheadingWithAlignedCenterWithHighlight.parameters,
  docs: {
    ...SubheadingWithAlignedCenterWithHighlight.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...SubheadingWithAlignedCenterWithHighlight.parameters?.docs?.source
    }
  }
};
SubheadingWithLinkAndAlignedCenterWithHighlight.parameters = {
  ...SubheadingWithLinkAndAlignedCenterWithHighlight.parameters,
  docs: {
    ...SubheadingWithLinkAndAlignedCenterWithHighlight.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...SubheadingWithLinkAndAlignedCenterWithHighlight.parameters?.docs?.source
    }
  }
};
SubheadingWithStylesFromAnotherHeadingType.parameters = {
  ...SubheadingWithStylesFromAnotherHeadingType.parameters,
  docs: {
    ...SubheadingWithStylesFromAnotherHeadingType.parameters?.docs,
    source: {
      originalSource: "args => subheading({\n  ...args\n})",
      ...SubheadingWithStylesFromAnotherHeadingType.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Subheading","SubheadingWithHighlight","SubheadingWithLink","SubheadingWithHighlightLink","SubheadingWithAlignedCenter","SubheadingWithAlignedCenterWithHighlight","SubheadingWithLinkAndAlignedCenterWithHighlight","SubheadingWithStylesFromAnotherHeadingType"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Subheading", 0, /* binding */ Subheading,
/* harmony export */   "SubheadingWithAlignedCenter", 0, /* binding */ SubheadingWithAlignedCenter,
/* harmony export */   "SubheadingWithAlignedCenterWithHighlight", 0, /* binding */ SubheadingWithAlignedCenterWithHighlight,
/* harmony export */   "SubheadingWithHighlight", 0, /* binding */ SubheadingWithHighlight,
/* harmony export */   "SubheadingWithHighlightLink", 0, /* binding */ SubheadingWithHighlightLink,
/* harmony export */   "SubheadingWithLink", 0, /* binding */ SubheadingWithLink,
/* harmony export */   "SubheadingWithLinkAndAlignedCenterWithHighlight", 0, /* binding */ SubheadingWithLinkAndAlignedCenterWithHighlight,
/* harmony export */   "SubheadingWithStylesFromAnotherHeadingType", 0, /* binding */ SubheadingWithStylesFromAnotherHeadingType,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ })

}]);
//# sourceMappingURL=atoms-subheading-subheading-stories.fe031abc.iframe.bundle.js.map