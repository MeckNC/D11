(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7632],{

/***/ "./components/atoms/link/text-link/text-link.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _text_link_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/link/text-link/text-link.twig");
/* harmony import */ var _text_link_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_text_link_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _text_link_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/link/text-link/text-link.component.js");
/* harmony import */ var _text_link_component__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_text_link_component__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)((_text_link_component__WEBPACK_IMPORTED_MODULE_1___default().schema));
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Atoms/Link/Text Link",
  component: "Text-link",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Link component

Source: https://designsystem.digital.gov/components/link/
`
      }
    }
  },
  argTypes: controlArgs
});
const TextLink = a => _text_link_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
TextLink.args = {
  link: {
    title: "This is a link",
    url: "#"
  },
  target: "_blank"
};
const VisitedLink = a => _text_link_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
VisitedLink.args = {
  link: {
    title: "This is a link",
    url: "#"
  },
  visited: !0
};
const ExternalLink = a => _text_link_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ExternalLink.args = {
  link: {
    title: "This is an external link",
    url: "#"
  },
  external: !0,
  target: "_blank"
};
const DarkbgLink = a => _text_link_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DarkbgLink.args = {
  link: {
    title: "This is a link on a dark background",
    url: "#"
  },
  dark_bg: !0
};
const ExternalDarkbgLink = a => _text_link_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
ExternalDarkbgLink.args = {
  link: {
    title: "This is an alternate external text link on a dark background",
    url: "#"
  },
  external: !0,
  dark_bg: !0,
  target: "_blank"
};
TextLink.parameters = {
  ...TextLink.parameters,
  docs: {
    ...TextLink.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...TextLink.parameters?.docs?.source
    }
  }
};
VisitedLink.parameters = {
  ...VisitedLink.parameters,
  docs: {
    ...VisitedLink.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...VisitedLink.parameters?.docs?.source
    }
  }
};
ExternalLink.parameters = {
  ...ExternalLink.parameters,
  docs: {
    ...ExternalLink.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...ExternalLink.parameters?.docs?.source
    }
  }
};
DarkbgLink.parameters = {
  ...DarkbgLink.parameters,
  docs: {
    ...DarkbgLink.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...DarkbgLink.parameters?.docs?.source
    }
  }
};
ExternalDarkbgLink.parameters = {
  ...ExternalDarkbgLink.parameters,
  docs: {
    ...ExternalDarkbgLink.parameters?.docs,
    source: {
      originalSource: "args => link({\n  ...args\n})",
      ...ExternalDarkbgLink.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["TextLink","VisitedLink","ExternalLink","DarkbgLink","ExternalDarkbgLink"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "DarkbgLink", 0, /* binding */ DarkbgLink,
/* harmony export */   "ExternalDarkbgLink", 0, /* binding */ ExternalDarkbgLink,
/* harmony export */   "ExternalLink", 0, /* binding */ ExternalLink,
/* harmony export */   "TextLink", 0, /* binding */ TextLink,
/* harmony export */   "VisitedLink", 0, /* binding */ VisitedLink,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/link/link.component.js":
/***/ (function(module) {

module.exports={datum:{title:"Link",id:"link",template:"@atoms/link/link.twig"},schema:{title:"Link",type:"object",required:["link"],properties:{link:{title:"Link",type:"object",properties:{url:{type:"string"},entity:{type:"object"},title:{type:"string"}},$filters:{$func:"link",$vars:{target_type:"node",handler:"default",handler_settings:{target_bundles:null,sort:{field:"_none",direction:"ASC"}}}}},target:{title:"Target",type:"string",enum:["_blank","_self","_top","_parent"],enumNames:["New window","Same window","Top window","Parent window"],default:"_self"}}},uiSchema:{link:{"ui:field":"link"}},renderPreprocess:{link:{$plugins:{$plugin:"link"}}}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

/***/ }),

/***/ "./components/atoms/link/text-link/text-link.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=__webpack_require__("./components/atoms/link/link.component.js");module.exports={datum:{id:"text-link",template:"@atoms/link/text-link/text-link.twig"},schema:{title:"Text link",description:"A link connects users to a different page or further information.",type:"object",required:["link"],properties:{link:link.schema.properties.link,target:link.schema.properties.target,dark_bg:{title:"Dark Background",type:"boolean",format:"checkbox",description:"A link on a dark background",default:!1},external:{title:"External?",type:"boolean",format:"checkbox",description:"External",default:!1},visited:{title:"Visited?",type:"boolean",format:"checkbox",description:"Visited Link",default:!1},isBreadcrumbLink:{title:"Is this a breadcrumb link?",type:"boolean",format:"checkbox",default:!1},rdfaMeta:{title:"Does it use RDFA Meta?",type:"boolean",format:"checkbox",default:!1},identifierLink:{title:"Identifier link?",type:"boolean",format:"checkbox",default:!1},footerPrimaryLink:{title:"Footer primary link?",type:"boolean",format:"checkbox",default:!1},current:{title:"Current",type:"boolean",format:"checkbox",default:!1}}},uiSchema:{link:link.uiSchema.link},renderPreprocess:{link:link.renderPreprocess.link}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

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

/***/ "./components/atoms/link/link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"title"}],"position":{"start":0,"end":19},"output":[{"type":"raw","value":"  ","position":{"start":20,"end":22}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"prefix","position":{"start":22,"end":40},"output":[{"type":"raw","value":"    ","position":{"start":41,"end":45}},{"type":"output","position":{"start":45,"end":126},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":45,"end":126}},{"type":"Twig.expression.type.string","value":"<div class=\"usa-dark-background padding-1 display-inline-block\">","position":{"start":45,"end":126}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":126},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":126,"end":129}}]},"position":{"open":{"start":22,"end":40},"close":{"start":129,"end":143}}},{"type":"raw","value":"  <a class=\"","position":{"start":144,"end":156}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":156,"end":178},"output":[{"type":"raw","value":"usa-link","position":{"start":178,"end":186}}]},"position":{"open":{"start":156,"end":178},"close":{"start":186,"end":200}}},{"type":"raw","value":"\"\n     href=\"","position":{"start":200,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":213,"end":227}},{"type":"Twig.expression.type.key.period","position":{"start":213,"end":227},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":227,"end":229}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":229,"end":251},"output":[{"type":"output","position":{"start":251,"end":280},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":251,"end":280}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":251,"end":280},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":251,"end":280},"precidence":16,"associativity":"rightToLeft","operator":"?"}]}]},"position":{"open":{"start":229,"end":251},"close":{"start":280,"end":294}}},{"type":"raw","value":">\n    ","position":{"start":294,"end":300}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":300,"end":320},"output":[{"type":"output","position":{"start":320,"end":336},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":320,"end":336}},{"type":"Twig.expression.type.key.period","position":{"start":320,"end":336},"key":"title"}]}]},"position":{"open":{"start":300,"end":320},"close":{"start":336,"end":350}}},{"type":"raw","value":"  </a>\n  ","position":{"start":351,"end":360}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"suffix","position":{"start":360,"end":378},"output":[{"type":"raw","value":"    ","position":{"start":379,"end":383}},{"type":"output","position":{"start":383,"end":406},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":383,"end":406}},{"type":"Twig.expression.type.string","value":"</div>","position":{"start":383,"end":406}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":383,"end":406},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":406,"end":409}}]},"position":{"open":{"start":360,"end":378},"close":{"start":409,"end":423}}}]},"position":{"open":{"start":0,"end":19},"close":{"start":424,"end":435}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/link/text-link/text-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"0703d88de97ca3cc0c58662cd780230c80040f97bb9bf18918a10be33766d7a7a187ed5ef6fd8afd723107ac699f00e48a0a5fbe57cac01b5ecf14fc26f4aa65","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  usa-link\n  ","position":{"start":62,"end":75}},{"type":"output","position":{"start":75,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"identifierLink","match":["identifierLink"],"position":{"start":75,"end":128}},{"type":"Twig.expression.type.string","value":"usa-identifier__required-link","position":{"start":75,"end":128}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":75,"end":128},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":128,"end":131}},{"type":"output","position":{"start":131,"end":177},"stack":[{"type":"Twig.expression.type.variable","value":"isBreadcrumbLink","match":["isBreadcrumbLink"],"position":{"start":131,"end":177}},{"type":"Twig.expression.type.string","value":"usa-breadcrumb__link","position":{"start":131,"end":177}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":131,"end":177},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":177,"end":180}},{"type":"output","position":{"start":180,"end":216},"stack":[{"type":"Twig.expression.type.variable","value":"external","match":["external"],"position":{"start":180,"end":216}},{"type":"Twig.expression.type.string","value":"usa-link--external","position":{"start":180,"end":216}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":180,"end":216},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":216,"end":219}},{"type":"output","position":{"start":219,"end":258},"stack":[{"type":"Twig.expression.type.variable","value":"visited","match":["visited"],"position":{"start":219,"end":258}},{"type":"Twig.expression.type.string","value":"usa-color-text-visited","position":{"start":219,"end":258}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":219,"end":258},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":258,"end":261}},{"type":"output","position":{"start":261,"end":291},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":261,"end":291}},{"type":"Twig.expression.type.string","value":"usa-link--alt","position":{"start":261,"end":291}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":261,"end":291},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":291,"end":294}},{"type":"output","position":{"start":294,"end":345},"stack":[{"type":"Twig.expression.type.variable","value":"footerPrimaryLink","match":["footerPrimaryLink"],"position":{"start":294,"end":345}},{"type":"Twig.expression.type.string","value":"usa-footer__primary-link","position":{"start":294,"end":345}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":294,"end":345},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":345,"end":346}}]},"position":{"open":{"start":39,"end":61},"close":{"start":346,"end":360}}},{"type":"raw","value":"\n","position":{"start":361,"end":362}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":362,"end":384},"output":[{"type":"raw","value":"  ","position":{"start":385,"end":387}},{"type":"output","position":{"start":387,"end":437},"stack":[{"type":"Twig.expression.type.variable","value":"rdfaMeta","match":["rdfaMeta"],"position":{"start":387,"end":437}},{"type":"Twig.expression.type.string","value":"property=\"item\" typeof=\"WebPage\"","position":{"start":387,"end":437}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":387,"end":437},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":437,"end":440}},{"type":"output","position":{"start":440,"end":469},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":440,"end":469}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":440,"end":469}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":440,"end":469}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":440,"end":469},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":440,"end":469},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":469,"end":470}}]},"position":{"open":{"start":362,"end":384},"close":{"start":470,"end":484}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-link-text-link-text-link-stories.b0b1d83b.iframe.bundle.js.map