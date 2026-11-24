(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[590],{

/***/ "./components/molecules/card-news-simple/card-news-simple.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _card_news_simple_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/card-news-simple/card-news-simple.twig");
/* harmony import */ var _card_news_simple_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_card_news_simple_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _card_news_simple_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/card-news-simple/card-news-simple.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_card_news_simple_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Cards/News simple",
  component: "News simple",
  argTypes: controlArgs
});
const Card = a => _card_news_simple_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Card.args = {
  title: "Avoid wait times for covid-19 testing",
  date: "2022-01-08",
  url: "#"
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

/***/ "./components/molecules/card-news-simple/card-news-simple.component.js":
/***/ (function(module) {

module.exports={datum:{id:"card-news-simple",template:"@molecules/card-simple-news/card-simple-news.twig"},w:{title:"Simple news",description:"",type:"object",required:[],properties:{title:{title:"Title",type:"string"},date:{title:"Date",type:"string"},url:{title:"Link to news",type:"string"}}}};

/***/ })

}]);
//# sourceMappingURL=molecules-card-news-simple-card-news-simple-stories.5221a72f.iframe.bundle.js.map