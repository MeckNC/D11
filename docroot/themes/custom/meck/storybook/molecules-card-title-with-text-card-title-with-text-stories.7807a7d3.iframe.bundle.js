(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[5872],{

/***/ "./components/molecules/card-title-with-text/card-title-with-text.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _card_title_with_text_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/card-title-with-text/card-title-with-text.twig");
/* harmony import */ var _card_title_with_text_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_card_title_with_text_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/card-title-with-text/_demo-extlink.twig");
/* harmony import */ var _demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _card_title_with_text_component__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./components/molecules/card-title-with-text/card-title-with-text.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./utils/schemaToArgs.js");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_3__/* ["default"] */ .A)(_card_title_with_text_component__WEBPACK_IMPORTED_MODULE_2__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Cards/Title with text",
  component: "Title with text",
  argTypes: controlArgs
});
const Card = a => _card_title_with_text_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Card.args = {
  heading: "3",
  displayHeading: "3",
  highlight: "secondary-color-blue",
  title: "Homeless Services",
  details: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>",
  link: {
    url: "#"
  }
};
const ExternalLinkCard = a => _demo_extlink_twig__WEBPACK_IMPORTED_MODULE_1___default()({
  ...a
});
ExternalLinkCard.args = {
  heading: "3",
  displayHeading: "3",
  highlight: "secondary-color-blue",
  title: "Homeless Services",
  details: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>",
  link: {
    url: "#"
  }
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
};
ExternalLinkCard.parameters = {
  ...ExternalLinkCard.parameters,
  docs: {
    ...ExternalLinkCard.parameters?.docs,
    source: {
      originalSource: "args => extLinkDemo({\n  ...args\n})",
      ...ExternalLinkCard.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Card","ExternalLinkCard"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Card", 0, /* binding */ Card,
/* harmony export */   "ExternalLinkCard", 0, /* binding */ ExternalLinkCard,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/highlight/highlight.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const colors=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"highlight",template:"@atoms/highlight/highlight.twig"},schema:{title:"Highlight",type:"object",required:["color"],properties:{color:{title:"Color",type:["string","null"],enum:colors.highlight.enum,enumNames:colors.highlight.enumNames}}},uiSchema:{color:colors.highlight.uiSchema},renderPreprocess:{}};

/***/ }),

/***/ "./components/atoms/link/link.component.js":
/***/ (function(module) {

module.exports={datum:{title:"Link",id:"link",template:"@atoms/link/link.twig"},schema:{title:"Link",type:"object",required:["link"],properties:{link:{title:"Link",type:"object",properties:{url:{type:"string"},entity:{type:"object"},title:{type:"string"}},$filters:{$func:"link",$vars:{target_type:"node",handler:"default",handler_settings:{target_bundles:null,sort:{field:"_none",direction:"ASC"}}}}},target:{title:"Target",type:"string",enum:["_blank","_self","_top","_parent"],enumNames:["New window","Same window","Top window","Parent window"],default:"_self"}}},uiSchema:{link:{"ui:field":"link"}},renderPreprocess:{link:{$plugins:{$plugin:"link"}}}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/molecules/card-title-with-text/card-title-with-text.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=(__webpack_require__("./components/atoms/link/link.component.js").requiredUrl),highlight=__webpack_require__("./components/atoms/highlight/highlight.component.js"),text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),linkUiSchema=JSON.parse(JSON.stringify(link.uiSchema));linkUiSchema.link.title={"ui:widget":"hidden"};const details=JSON.parse(JSON.stringify(text)).schema.properties.text;details.title="Summary",module.exports={datum:{id:"card-title-with-text",template:"@molecules/card-title-with-text/card-title-with-text.twig"},wQ:{title:"Title with text",type:"object",required:[],properties:{heading:{title:"Title tag",type:"string",default:"3",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"3",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",type:"string"},details:details,highlight:{title:"Highlight",type:["string","null"],enum:highlight.schema.properties.color.enum,enumNames:highlight.schema.properties.color.enumNames,default:highlight.schema.properties.color.enum[0]},link:link.schema.properties.link}},uiSchema:{link:linkUiSchema.link,details:text.uiSchema.text,highlight:highlight.uiSchema.color},renderPreprocess:{link:link.renderPreprocess.link,details:text.renderPreprocess.text}};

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

/***/ "./components/molecules/card-title-with-text/_demo-extlink.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"33cad18daedb89bbff32ab68cd771b44a0abcbbce8912b7b7d0e8a7194bc63316225e05e2ff72a5010dad8d4db4a6e2229a3d13b649e5aab42757c080e27ea5c","data":[{"type":"raw","value":"\n<div class=\"meckco-card__outer-wrapper meckco-card__outer-wrapper--title-with-text\">\n  <a class=\"ext\" href=\"","position":{"start":60,"end":169}},{"type":"output","position":{"start":169,"end":183},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":169,"end":183}},{"type":"Twig.expression.type.key.period","position":{"start":169,"end":183},"key":"url"}]},{"type":"raw","value":"\">\n    <div class=\"meckco-card__container meckco-card__container-title-with-text\">\n      <div class=\"usa-card__header meckco-card__header meckco-card__header-title-with-text\">\n        ","position":{"start":183,"end":367}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"classNames"},{"type":"Twig.expression.type.string","value":"usa-card__heading"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":367,"end":523}},"position":{"start":367,"end":523}},{"type":"raw","value":"      </div>\n      <div class=\"usa-card__body meckco-card__body meckco-card__body-title-with-text meckco-highlight ","position":{"start":524,"end":639}},{"type":"output","position":{"start":639,"end":686},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":639,"end":686}},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"position":{"start":639,"end":686},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":639,"end":686}},{"type":"Twig.expression.type.string","value":"secondary-color-blue","position":{"start":639,"end":686}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":639,"end":686},"expression":false}]}]},{"type":"raw","value":"\">\n        ","position":{"start":686,"end":697}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"details","match":["details"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":697,"end":760}},"position":{"start":697,"end":760}},{"type":"raw","value":"      </div>\n    </div>\n    <span class=\"fa-ext extlink\" style=\"position: absolute;\n        top: .75rem;\n        right: 0.75rem;\"><svg class=\"svg-inline--fa fa-arrow-up-right-from-square\" aria-label=\"(link is external)\" aria-hidden=\"true\" focusable=\"false\" data-prefix=\"fas\" data-icon=\"arrow-up-right-from-square\" role=\"img\" xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 512 512\" data-fa-i2svg=\"\"><path fill=\"currentColor\" d=\"M384 320c-17.67 0-32 14.33-32 32v96H64V160h96c17.67 0 32-14.32 32-32s-14.33-32-32-32L64 96c-35.35 0-64 28.65-64 64V448c0 35.34 28.65 64 64 64h288c35.35 0 64-28.66 64-64v-96C416 334.3 401.7 320 384 320zM502.6 9.367C496.8 3.578 488.8 0 480 0h-160c-17.67 0-31.1 14.32-31.1 31.1c0 17.67 14.32 31.1 31.99 31.1h82.75L178.7 290.7c-12.5 12.5-12.5 32.76 0 45.26C191.2 348.5 211.5 348.5 224 336l224-226.8V192c0 17.67 14.33 31.1 31.1 31.1S512 209.7 512 192V31.1C512 23.16 508.4 15.16 502.6 9.367z\"></path></svg><!-- <span class=\"fa-solid fa-arrow-up-right-from-square\" aria-label=\"(link is external)\"></span> --></span>\n  </a>\n</div>\n","position":{"start":761,"end":761}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-card-title-with-text-card-title-with-text-stories.7807a7d3.iframe.bundle.js.map