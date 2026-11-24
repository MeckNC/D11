(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[3719],{

/***/ "./components/atoms/image/image.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _image_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/image/image.twig");
/* harmony import */ var _image_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_image_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _image_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/image/image.component.js");
/* harmony import */ var _image_component__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_image_component__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./images/storybook/image-styles/banner.png");
/* harmony import */ var _images_storybook_image_styles_mobile_banner_png__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__("./images/storybook/image-styles/mobile_banner.png");





let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)((_image_component__WEBPACK_IMPORTED_MODULE_1___default().schema));
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Column content/Image",
  component: "Image",
  argTypes: controlArgs
});
const DefaultImage = a => _image_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DefaultImage.args = {
  src: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__,
  title: "Example image title",
  alt: "Example image alt text"
};
const BackgroundImage = a => _image_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
BackgroundImage.args = {
  src: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__,
  title: "Example image title",
  alt: "Example image alt text",
  background: !0,
  classNames: "storybook--background-image"
};
const SrcsetImage = a => _image_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
SrcsetImage.args = {
  src: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__,
  title: "Example image title",
  alt: "Example image alt text",
  srcset: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__ + " 1400w," + _images_storybook_image_styles_mobile_banner_png__WEBPACK_IMPORTED_MODULE_4__ + " 376w",
  sizes: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__ + " 496w," + _images_storybook_image_styles_mobile_banner_png__WEBPACK_IMPORTED_MODULE_4__ + " 1400w"
};
const ImageWithClass = a => _image_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ImageWithClass.args = {
  src: _images_storybook_image_styles_banner_png__WEBPACK_IMPORTED_MODULE_3__,
  title: "Example image title",
  alt: "Example image alt text",
  classNames: "new-class"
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
};
BackgroundImage.parameters = {
  ...BackgroundImage.parameters,
  docs: {
    ...BackgroundImage.parameters?.docs,
    source: {
      originalSource: "args => image({\n  ...args\n})",
      ...BackgroundImage.parameters?.docs?.source
    }
  }
};
SrcsetImage.parameters = {
  ...SrcsetImage.parameters,
  docs: {
    ...SrcsetImage.parameters?.docs,
    source: {
      originalSource: "args => image({\n  ...args\n})",
      ...SrcsetImage.parameters?.docs?.source
    }
  }
};
ImageWithClass.parameters = {
  ...ImageWithClass.parameters,
  docs: {
    ...ImageWithClass.parameters?.docs,
    source: {
      originalSource: "args => image({\n  ...args\n})",
      ...ImageWithClass.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["DefaultImage","BackgroundImage","SrcsetImage","ImageWithClass"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "BackgroundImage", 0, /* binding */ BackgroundImage,
/* harmony export */   "DefaultImage", 0, /* binding */ DefaultImage,
/* harmony export */   "ImageWithClass", 0, /* binding */ ImageWithClass,
/* harmony export */   "SrcsetImage", 0, /* binding */ SrcsetImage,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/image/image.component.js":
/***/ (function(module) {

module.exports={datum:{id:"image",template:"@atoms/image/image.twig"},schema:{title:"Image",description:"Image atom.",type:"object",required:[],properties:{srcref:{type:"array",format:"entity_reference",items:{type:"object"},title:"Image",description:"Select image to display",$filters:{$func:"entity_type",$vars:{target_type:"media",bundles:["acquia_dam_image"]}}},src:{type:"string",title:"src"},title:{type:"string",title:"Title",description:"Title tag for image."},alt:{type:"string",title:"alt",description:"Alt tag for image."},background:{type:"boolean",title:"Background",description:"Display image as a background image.",format:"checkbox",default:!1},classNames:{type:"string",title:"additional class"},sizes:{type:"string",title:"Sizes"},srcset:{type:"string",title:"Srcset"},loading:{type:"string",title:"Loading"}}},uiSchema:{srcref:{"ui:field":"entity_browser","ui:options":{browser:"rjsf_dam_image_browser",preview:"grid",thumbnail:"media_library"}},src:{"ui:widget":"hidden"},sizes:{"ui:widget":"hidden"},srcset:{"ui:widget":"hidden"},loading:{"ui:widget":"hidden"}},renderPreprocess:{srcref:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"full"}}}}};const required=JSON.parse(JSON.stringify(module.exports));required.schema.properties.srcref.minItems=1,module.exports.required=required;const oneRequired=JSON.parse(JSON.stringify(module.exports));oneRequired.schema.properties.srcref.minItems=1,oneRequired.schema.properties.srcref.maxItems=1,module.exports.oneRequired=oneRequired;const oneOptional=JSON.parse(JSON.stringify(module.exports));oneOptional.schema.properties.srcref.maxItems=1,module.exports.oneOptional=oneOptional;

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

/***/ "./components/atoms/image/image.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f","data":[{"type":"raw","value":"\n","position":{"start":148,"end":149}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"rendered","match":["rendered"]},{"type":"Twig.expression.type.test","filter":"defined"}],"position":{"start":149,"end":177},"output":[{"type":"raw","value":"  ","position":{"start":178,"end":180}},{"type":"output","position":{"start":180,"end":198},"stack":[{"type":"Twig.expression.type.variable","value":"rendered","match":["rendered"],"position":{"start":180,"end":198}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":180,"end":198}}]},{"type":"raw","value":"\n","position":{"start":198,"end":199}}]},"position":{"open":{"start":149,"end":177},"close":{"start":199,"end":256}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.test","filter":"defined"},{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.test","filter":"iterable","modifier":"not"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}],"position":{"start":199,"end":256},"output":[{"type":"raw","value":"  ","position":{"start":257,"end":259}},{"type":"output","position":{"start":259,"end":275},"stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"],"position":{"start":259,"end":275}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":259,"end":275}}]},{"type":"raw","value":"\n","position":{"start":275,"end":276}}]},"position":{"open":{"start":199,"end":256},"close":{"start":276,"end":337}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.test","filter":"defined"},{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.test","filter":"iterable","modifier":"not"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}],"position":{"start":276,"end":337},"output":[{"type":"raw","value":"  ","position":{"start":338,"end":340}},{"type":"output","position":{"start":340,"end":358},"stack":[{"type":"Twig.expression.type.variable","value":"srcref","match":["srcref"],"position":{"start":340,"end":358}},{"type":"Twig.expression.type.key.period","position":{"start":340,"end":358},"key":"0"},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":340,"end":358}}]},{"type":"raw","value":"\n","position":{"start":358,"end":359}}]},"position":{"open":{"start":276,"end":337},"close":{"start":359,"end":386}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"background","match":["background"]},{"type":"Twig.expression.type.operator.unary","value":"not","precidence":3,"associativity":"rightToLeft","operator":"not"}],"position":{"start":359,"end":386},"output":[{"type":"raw","value":"  <img\n    ","position":{"start":387,"end":398}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"]}],"position":{"start":398,"end":410},"output":[{"type":"raw","value":"      src=\"","position":{"start":411,"end":422}},{"type":"output","position":{"start":422,"end":435},"stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"],"position":{"start":422,"end":435}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":422,"end":435}}]},{"type":"raw","value":"\"\n    ","position":{"start":435,"end":441}}]},"position":{"open":{"start":398,"end":410},"close":{"start":441,"end":452}}},{"type":"raw","value":"\n    ","position":{"start":453,"end":458}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"]}],"position":{"start":458,"end":473},"output":[{"type":"raw","value":"      srcset=\"","position":{"start":474,"end":488}},{"type":"output","position":{"start":488,"end":504},"stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"],"position":{"start":488,"end":504}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":488,"end":504}}]},{"type":"raw","value":"\"\n    ","position":{"start":504,"end":510}}]},"position":{"open":{"start":458,"end":473},"close":{"start":510,"end":521}}},{"type":"raw","value":"\n    ","position":{"start":522,"end":527}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"]}],"position":{"start":527,"end":541},"output":[{"type":"raw","value":"      sizes=\"","position":{"start":542,"end":555}},{"type":"output","position":{"start":555,"end":566},"stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"],"position":{"start":555,"end":566}}]},{"type":"raw","value":"\"\n    ","position":{"start":566,"end":572}}]},"position":{"open":{"start":527,"end":541},"close":{"start":572,"end":583}}},{"type":"raw","value":"\n    alt=\"","position":{"start":584,"end":594}},{"type":"output","position":{"start":594,"end":603},"stack":[{"type":"Twig.expression.type.variable","value":"alt","match":["alt"],"position":{"start":594,"end":603}}]},{"type":"raw","value":"\"\n\n    ","position":{"start":603,"end":610}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":610,"end":624},"output":[{"type":"raw","value":"      title=\"","position":{"start":625,"end":638}},{"type":"output","position":{"start":638,"end":649},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":638,"end":649}}]},{"type":"raw","value":"\"\n    ","position":{"start":649,"end":655}}]},"position":{"open":{"start":610,"end":624},"close":{"start":655,"end":666}}},{"type":"raw","value":"\n    ","position":{"start":667,"end":672}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":672,"end":691},"output":[{"type":"raw","value":"      class=\"","position":{"start":692,"end":705}},{"type":"output","position":{"start":705,"end":721},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":705,"end":721}}]},{"type":"raw","value":"\"\n    ","position":{"start":721,"end":727}}]},"position":{"open":{"start":672,"end":691},"close":{"start":727,"end":738}}},{"type":"raw","value":"\n    ","position":{"start":739,"end":744}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"]}],"position":{"start":744,"end":760},"output":[{"type":"raw","value":"      loading=\"","position":{"start":761,"end":776}},{"type":"output","position":{"start":776,"end":789},"stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"],"position":{"start":776,"end":789}}]},{"type":"raw","value":"\"\n    ","position":{"start":789,"end":795}}]},"position":{"open":{"start":744,"end":760},"close":{"start":795,"end":806}}},{"type":"raw","value":"  />\n","position":{"start":807,"end":812}}]},"position":{"open":{"start":359,"end":386},"close":{"start":812,"end":822}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":812,"end":822},"output":[{"type":"raw","value":"  <div\n    ","position":{"start":823,"end":834}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"]}],"position":{"start":834,"end":846},"output":[{"type":"raw","value":"      data-src=\"","position":{"start":847,"end":863}},{"type":"output","position":{"start":863,"end":876},"stack":[{"type":"Twig.expression.type.variable","value":"src","match":["src"],"position":{"start":863,"end":876}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":863,"end":876}}]},{"type":"raw","value":"\"\n    ","position":{"start":876,"end":882}}]},"position":{"open":{"start":834,"end":846},"close":{"start":882,"end":893}}},{"type":"raw","value":"\n    ","position":{"start":894,"end":899}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"]}],"position":{"start":899,"end":914},"output":[{"type":"raw","value":"      data-srcset=\"","position":{"start":915,"end":934}},{"type":"output","position":{"start":934,"end":950},"stack":[{"type":"Twig.expression.type.variable","value":"srcset","match":["srcset"],"position":{"start":934,"end":950}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":934,"end":950}}]},{"type":"raw","value":"\"\n    ","position":{"start":950,"end":956}}]},"position":{"open":{"start":899,"end":914},"close":{"start":956,"end":967}}},{"type":"raw","value":"\n    ","position":{"start":968,"end":973}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"]}],"position":{"start":973,"end":987},"output":[{"type":"raw","value":"      data-sizes=\"","position":{"start":988,"end":1006}},{"type":"output","position":{"start":1006,"end":1017},"stack":[{"type":"Twig.expression.type.variable","value":"sizes","match":["sizes"],"position":{"start":1006,"end":1017}}]},{"type":"raw","value":"\"\n    ","position":{"start":1017,"end":1023}}]},"position":{"open":{"start":973,"end":987},"close":{"start":1023,"end":1034}}},{"type":"raw","value":"\n    ","position":{"start":1035,"end":1040}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"]}],"position":{"start":1040,"end":1056},"output":[{"type":"raw","value":"      data-loading=\"","position":{"start":1057,"end":1077}},{"type":"output","position":{"start":1077,"end":1090},"stack":[{"type":"Twig.expression.type.variable","value":"loading","match":["loading"],"position":{"start":1077,"end":1090}}]},{"type":"raw","value":"\"\n    ","position":{"start":1090,"end":1096}}]},"position":{"open":{"start":1040,"end":1056},"close":{"start":1096,"end":1107}}},{"type":"raw","value":"\n    data-alt=\"","position":{"start":1108,"end":1123}},{"type":"output","position":{"start":1123,"end":1132},"stack":[{"type":"Twig.expression.type.variable","value":"alt","match":["alt"],"position":{"start":1123,"end":1132}}]},{"type":"raw","value":"\"\n\n    ","position":{"start":1132,"end":1139}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":1139,"end":1153},"output":[{"type":"raw","value":"      title=\"","position":{"start":1154,"end":1167}},{"type":"output","position":{"start":1167,"end":1178},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":1167,"end":1178}}]},{"type":"raw","value":"\"\n    ","position":{"start":1178,"end":1184}}]},"position":{"open":{"start":1139,"end":1153},"close":{"start":1184,"end":1195}}},{"type":"raw","value":"\n    ","position":{"start":1196,"end":1201}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":1201,"end":1220},"output":[{"type":"raw","value":"      class=\"","position":{"start":1221,"end":1234}},{"type":"output","position":{"start":1234,"end":1250},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":1234,"end":1250}}]},{"type":"raw","value":"\"\n    ","position":{"start":1250,"end":1256}}]},"position":{"open":{"start":1201,"end":1220},"close":{"start":1256,"end":1267}}},{"type":"raw","value":"  ></div>\n","position":{"start":1268,"end":1278}}]},"position":{"open":{"start":812,"end":822},"close":{"start":1278,"end":1289}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./images/storybook/image-styles/banner.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";
module.exports = __webpack_require__.p + "static/media/banner.745d2678.png";

/***/ }),

/***/ "./images/storybook/image-styles/mobile_banner.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";
module.exports = __webpack_require__.p + "static/media/mobile_banner.842dfd72.png";

/***/ })

}]);
//# sourceMappingURL=atoms-image-image-stories.95463a07.iframe.bundle.js.map