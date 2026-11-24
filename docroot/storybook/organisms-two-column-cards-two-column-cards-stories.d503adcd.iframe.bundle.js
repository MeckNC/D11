(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7610],{

/***/ "./components/organisms/two-column-cards/two-column-cards.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
// ESM COMPAT FLAG
__webpack_require__.r(__webpack_exports__);

// EXPORTS
__webpack_require__.d(__webpack_exports__, {
  NoImage: function() { return /* binding */ NoImage; },
  ShortText: function() { return /* binding */ ShortText; },
  TwoColumnCards: function() { return /* binding */ TwoColumnCards; },
  UnevenText: function() { return /* binding */ UnevenText; },
  __namedExportsOrder: function() { return /* binding */ __namedExportsOrder; },
  "default": function() { return /* binding */ two_column_cards_stories; }
});

// EXTERNAL MODULE: ./components/organisms/two-column-cards/two-column-cards.twig
var two_column_cards = __webpack_require__("./components/organisms/two-column-cards/two-column-cards.twig");
var two_column_cards_default = /*#__PURE__*/__webpack_require__.n(two_column_cards);
// EXTERNAL MODULE: ./components/organisms/two-column-cards/two-column-cards.component.js
var two_column_cards_component = __webpack_require__("./components/organisms/two-column-cards/two-column-cards.component.js");
// EXTERNAL MODULE: ./utils/schemaToArgs.js
var schemaToArgs = __webpack_require__("./utils/schemaToArgs.js");
;// ./images/storybook/image-styles/552x305.png
var _552x305_namespaceObject = __webpack_require__.p + "static/media/552x305.e21fb69a.png";
;// ./components/organisms/two-column-cards/two-column-cards.stories.js




let controlArgs = (0,schemaToArgs/* default */.A)(two_column_cards_component/* schema */.wQ);
/* harmony default export */ var two_column_cards_stories = ({
  title: "Side by sides/Two column cards",
  component: "Two column cards",
  parameters: {
    docs: {
      description: {
        component: ``
      }
    }
  },
  argTypes: controlArgs
});
let shortText = "<p>\n      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n      ipsum sed pharetra gravida, orci magna rhoncus neque.\n    </p>",
  longText1 = "<p>\n      Self Service Centers are limited to accept the same items,\n      that you can recycle with Curbside Cart Recycling:.\n    </p>\n    <ul>\n      <li>Paper (junk mail, magazines and phonebooks)</li>\n      <li>Cardboard</li>\n      <li>Aluminum Cans/Metal Cans</li>\n      <li>Milk and Juice Cartons</li>\n      <li>Plastic Jugs and Plastic Bottles with NECKS Only</li>\n      <li>Glass bottles</li>\n    </ul>\n    <p>\n      Click below to learn more about our locations\n      and Acceptable/Non-Acceptable recyclable items.\n    </p>",
  longText2 = "<p>\n      Drop Off Centers are staffed and accept a wider variety\n       of materials for recycling. Fees may apply.\n    </p>\n    <ul>\n      <li>Mattresses/Box springs</li>\n      <li>Furniture</li>\n      <li>\u200BLawnmowers & \u200BYard Waste</li>\n      <li>Toilets/Cabinets</li>\n      <li>Used Motor Oil</li>\n      <li>Tires (Limit 5)</li>\n    </ul>\n    <p>\n      Click below to learn more about our locations and\n      Acceptable/Non-Acceptable recyclable items.\n    </p>";
const TwoColumnCards = a => two_column_cards_default()({
  ...a
});
TwoColumnCards.args = {
  left: {
    image: {
      src: _552x305_namespaceObject,
      alt: "Two column card image"
    },
    heading: "2",
    displayHeading: "4",
    title: "Self-Service Recycling Centers",
    details: longText1,
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  },
  right: {
    image: {
      src: _552x305_namespaceObject,
      alt: "Two column card image"
    },
    heading: "2",
    displayHeading: "4",
    title: "Full Service Drop Off Centers",
    details: longText2,
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  }
};
const NoImage = a => two_column_cards_default()({
  ...a
});
NoImage.args = {
  left: {
    title: "Self-Service Recycling Centers",
    details: longText1,
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  },
  right: {
    title: "Full Service Drop Off Centers",
    details: longText2,
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  }
};
const ShortText = a => two_column_cards_default()({
  ...a
});
ShortText.args = {
  left: {
    image: {
      src: _552x305_namespaceObject,
      alt: "Two column card image"
    },
    title: "Self-Service Recycling Centers",
    details: "<p>\n      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n      ipsum sed pharetra gravida, orci magna rhoncus neque.\n    </p>",
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  },
  right: {
    image: {
      src: _552x305_namespaceObject,
      alt: "Two column card image"
    },
    title: "Full Service Drop Off Centers",
    details: "<p>\n      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n      ipsum sed pharetra gravida, orci magna rhoncus neque.\n    </p>",
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  }
};
const UnevenText = a => two_column_cards_default()({
  ...a
});
UnevenText.args = {
  left: {
    image: {
      src: _552x305_namespaceObject,
      alt: "Two column card image"
    },
    title: "Self-Service Recycling Centers",
    details: "<p>\n      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n      ipsum sed pharetra gravida, orci magna rhoncus neque.\n    </p>",
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  },
  right: {
    image: {
      src: _552x305_namespaceObject,
      alt: "Two column card image"
    },
    title: "Full Service Drop Off Centers",
    details: longText2,
    button: {
      link: {
        url: "#",
        title: "Learn More"
      },
      buttonStyle: "secondary"
    }
  }
};
TwoColumnCards.parameters = {
  ...TwoColumnCards.parameters,
  docs: {
    ...TwoColumnCards.parameters?.docs,
    source: {
      originalSource: "args => twoColumnCard({\n  ...args\n})",
      ...TwoColumnCards.parameters?.docs?.source
    }
  }
};
NoImage.parameters = {
  ...NoImage.parameters,
  docs: {
    ...NoImage.parameters?.docs,
    source: {
      originalSource: "args => twoColumnCard({\n  ...args\n})",
      ...NoImage.parameters?.docs?.source
    }
  }
};
ShortText.parameters = {
  ...ShortText.parameters,
  docs: {
    ...ShortText.parameters?.docs,
    source: {
      originalSource: "args => twoColumnCard({\n  ...args\n})",
      ...ShortText.parameters?.docs?.source
    }
  }
};
UnevenText.parameters = {
  ...UnevenText.parameters,
  docs: {
    ...UnevenText.parameters?.docs,
    source: {
      originalSource: "args => twoColumnCard({\n  ...args\n})",
      ...UnevenText.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["TwoColumnCards","NoImage","ShortText","UnevenText"];

/***/ }),

/***/ "./components/atoms/image/image.component.js":
/***/ (function(module) {

module.exports={datum:{id:"image",template:"@atoms/image/image.twig"},schema:{title:"Image",description:"Image atom.",type:"object",required:[],properties:{srcref:{type:"array",format:"entity_reference",items:{type:"object"},title:"Image",description:"Select image to display",$filters:{$func:"entity_type",$vars:{target_type:"media",bundles:["acquia_dam_image"]}}},src:{type:"string",title:"src"},title:{type:"string",title:"Title",description:"Title tag for image."},alt:{type:"string",title:"alt",description:"Alt tag for image."},background:{type:"boolean",title:"Background",description:"Display image as a background image.",format:"checkbox",default:!1},classNames:{type:"string",title:"additional class"},sizes:{type:"string",title:"Sizes"},srcset:{type:"string",title:"Srcset"},loading:{type:"string",title:"Loading"}}},uiSchema:{srcref:{"ui:field":"entity_browser","ui:options":{browser:"rjsf_dam_image_browser",preview:"grid",thumbnail:"media_library"}},src:{"ui:widget":"hidden"},sizes:{"ui:widget":"hidden"},srcset:{"ui:widget":"hidden"},loading:{"ui:widget":"hidden"}},renderPreprocess:{srcref:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"full"}}}}};const required=JSON.parse(JSON.stringify(module.exports));required.schema.properties.srcref.minItems=1,module.exports.required=required;const oneRequired=JSON.parse(JSON.stringify(module.exports));oneRequired.schema.properties.srcref.minItems=1,oneRequired.schema.properties.srcref.maxItems=1,module.exports.oneRequired=oneRequired;const oneOptional=JSON.parse(JSON.stringify(module.exports));oneOptional.schema.properties.srcref.maxItems=1,module.exports.oneOptional=oneOptional;

/***/ }),

/***/ "./components/atoms/link/button-link/button-link.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const link=__webpack_require__("./components/atoms/link/link.component.js");module.exports={datum:{id:"button-link",template:"@atoms/link/button-link/button-link.twig"},schema:{title:"Button link",type:"object",required:[],properties:{link:link.schema.properties.link,target:link.schema.properties.target,buttonStyle:{title:"Button style",description:"Create a link with a button style",type:"string",default:"secondary",enum:["secondary","secondary_dark_bg","outline"],enumNames:["Primary","Primary against a dark background","Secondary"]}}},uiSchema:{link:link.uiSchema.link},renderPreprocess:{link:link.renderPreprocess.link}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;const twoButtonStyles=JSON.parse(JSON.stringify(module.exports));twoButtonStyles.schema.properties.buttonStyle.enum=["secondary","outline"],twoButtonStyles.schema.properties.buttonStyle.enumNames=["Primary","Secondary"],module.exports.twoButtonStyles=twoButtonStyles;

/***/ }),

/***/ "./components/atoms/link/link.component.js":
/***/ (function(module) {

module.exports={datum:{title:"Link",id:"link",template:"@atoms/link/link.twig"},schema:{title:"Link",type:"object",required:["link"],properties:{link:{title:"Link",type:"object",properties:{url:{type:"string"},entity:{type:"object"},title:{type:"string"}},$filters:{$func:"link",$vars:{target_type:"node",handler:"default",handler_settings:{target_bundles:null,sort:{field:"_none",direction:"ASC"}}}}},target:{title:"Target",type:"string",enum:["_blank","_self","_top","_parent"],enumNames:["New window","Same window","Top window","Parent window"],default:"_self"}}},uiSchema:{link:{"ui:field":"link"}},renderPreprocess:{link:{$plugins:{$plugin:"link"}}}};const requiredTitleAndURL=JSON.parse(JSON.stringify(module.exports));requiredTitleAndURL.schema.properties.link.required=["title","url"],module.exports.requiredTitleAndURL=requiredTitleAndURL;const requiredTitle=JSON.parse(JSON.stringify(module.exports));requiredTitle.schema.properties.link.required=["title"],module.exports.requiredTitle=requiredTitle;const requiredUrl=JSON.parse(JSON.stringify(module.exports));requiredUrl.schema.properties.link.required=["url"],module.exports.requiredUrl=requiredUrl;

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/organisms/two-column-cards/two-column-cards.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const image=(__webpack_require__("./components/atoms/image/image.component.js").oneOptional),text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),link=(__webpack_require__("./components/atoms/link/button-link/button-link.component.js").requiredTitleAndURL),details=JSON.parse(JSON.stringify(text)).schema.properties.text;details.title="Details",module.exports={datum:{id:"two-column-cards",template:"@organisms/two-column-cards/two-column-cards.twig"},wQ:{title:"Two column cards",type:"object",required:[],properties:{left:{title:"Left column",description:"",type:"object",required:["title"],properties:{heading:{title:"Title tag",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"4",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",type:"string"},image:image.schema.properties.srcref,details:details,button:link.schema}},right:{title:"Right column",description:"",type:"object",required:["title"],properties:{heading:{title:"Title tag",type:"string",default:"2",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"4",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},title:{title:"Title",type:"string"},image:image.schema.properties.srcref,details:details,button:link.schema}}}},uiSchema:{left:{image:image.uiSchema.srcref,details:text.uiSchema.text,button:{link:link.uiSchema.link}},right:{image:image.uiSchema.srcref,details:text.uiSchema.text,button:{link:link.uiSchema.link}}},renderPreprocess:{left:{image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"552x305"}}},details:text.renderPreprocess.text,button:{link:link.renderPreprocess.link}},right:{image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"552x305"}}},details:text.renderPreprocess.text,button:{link:link.renderPreprocess.link}}}};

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

/***/ "./components/atoms/link/button-link/button-link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"position":{"start":0,"end":37}},"position":{"start":0,"end":37}},{"type":"raw","value":"\n","position":{"start":38,"end":39}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":39,"end":61},"output":[{"type":"raw","value":"  ","position":{"start":62,"end":64}},{"type":"output","position":{"start":64,"end":120},"stack":[{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.string","value":"usa-button usa-button--","position":{"start":64,"end":120}},{"type":"Twig.expression.type.variable","value":"buttonStyle","match":["buttonStyle"],"position":{"start":64,"end":120}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":64,"end":120},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":64,"end":120},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":120,"end":121}}]},"position":{"open":{"start":39,"end":61},"close":{"start":121,"end":135}}},{"type":"raw","value":"\n","position":{"start":136,"end":136}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/link/link.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"title"}],"position":{"start":0,"end":19},"output":[{"type":"raw","value":"  ","position":{"start":20,"end":22}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"prefix","position":{"start":22,"end":40},"output":[{"type":"raw","value":"    ","position":{"start":41,"end":45}},{"type":"output","position":{"start":45,"end":126},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":45,"end":126}},{"type":"Twig.expression.type.string","value":"<div class=\"usa-dark-background padding-1 display-inline-block\">","position":{"start":45,"end":126}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":45,"end":126},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":126,"end":129}}]},"position":{"open":{"start":22,"end":40},"close":{"start":129,"end":143}}},{"type":"raw","value":"  <a class=\"","position":{"start":144,"end":156}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"classNames","position":{"start":156,"end":178},"output":[{"type":"raw","value":"usa-link","position":{"start":178,"end":186}}]},"position":{"open":{"start":156,"end":178},"close":{"start":186,"end":200}}},{"type":"raw","value":"\"\n     href=\"","position":{"start":200,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":213,"end":227}},{"type":"Twig.expression.type.key.period","position":{"start":213,"end":227},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":227,"end":229}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"attributes","position":{"start":229,"end":251},"output":[{"type":"output","position":{"start":251,"end":280},"stack":[{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.string","value":"target=","position":{"start":251,"end":280}},{"type":"Twig.expression.type.variable","value":"target","match":["target"],"position":{"start":251,"end":280}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":251,"end":280},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":251,"end":280},"precidence":16,"associativity":"rightToLeft","operator":"?"}]}]},"position":{"open":{"start":229,"end":251},"close":{"start":280,"end":294}}},{"type":"raw","value":">\n    ","position":{"start":294,"end":300}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"linkText","position":{"start":300,"end":320},"output":[{"type":"output","position":{"start":320,"end":336},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":320,"end":336}},{"type":"Twig.expression.type.key.period","position":{"start":320,"end":336},"key":"title"}]}]},"position":{"open":{"start":300,"end":320},"close":{"start":336,"end":350}}},{"type":"raw","value":"  </a>\n  ","position":{"start":351,"end":360}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"suffix","position":{"start":360,"end":378},"output":[{"type":"raw","value":"    ","position":{"start":379,"end":383}},{"type":"output","position":{"start":383,"end":406},"stack":[{"type":"Twig.expression.type.variable","value":"dark_bg","match":["dark_bg"],"position":{"start":383,"end":406}},{"type":"Twig.expression.type.string","value":"</div>","position":{"start":383,"end":406}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":383,"end":406},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n  ","position":{"start":406,"end":409}}]},"position":{"open":{"start":360,"end":378},"close":{"start":409,"end":423}}}]},"position":{"open":{"start":0,"end":19},"close":{"start":424,"end":435}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/subheading/subheading.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/link.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33","data":[{"type":"raw","value":"<h","position":{"start":0,"end":2}},{"type":"output","position":{"start":2,"end":15},"stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"],"position":{"start":2,"end":15}}]},{"type":"raw","value":" class=\"","position":{"start":15,"end":23}},{"type":"output","position":{"start":23,"end":39},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":23,"end":39}}]},{"type":"raw","value":" ","position":{"start":39,"end":40}},{"type":"output","position":{"start":40,"end":94},"stack":[{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"],"position":{"start":40,"end":94}},{"type":"Twig.expression.type.string","value":"meckco-heading-","position":{"start":40,"end":94}},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"],"position":{"start":40,"end":94}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":40,"end":94},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":40,"end":94},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":94,"end":95}},{"type":"output","position":{"start":95,"end":143},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":95,"end":143}},{"type":"Twig.expression.type.string","value":" meckco-highlight ","position":{"start":95,"end":143}},{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":95,"end":143}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":95,"end":143},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":95,"end":143},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":143,"end":144}},{"type":"output","position":{"start":144,"end":202},"stack":[{"type":"Twig.expression.type.variable","value":"textAlignCenter","match":["textAlignCenter"],"position":{"start":144,"end":202}},{"type":"Twig.expression.type.string","value":"meckco-heading-text-align--center","position":{"start":144,"end":202}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":144,"end":202},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\"\n  ","position":{"start":202,"end":206}},{"type":"output","position":{"start":206,"end":224},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":206,"end":224}},{"type":"Twig.expression.type.string","value":"id=","position":{"start":206,"end":224}},{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":206,"end":224}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":206,"end":224},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":206,"end":224},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">","position":{"start":224,"end":228}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.key.period","key":"url"}],"position":{"start":228,"end":252},"output":[{"type":"raw","value":"","position":{"start":253,"end":257}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"link","expression":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.variable","value":"link","match":["link"]},{"type":"Twig.expression.type.key.period","key":"link"},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.variable","value":"text","match":["text"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":257,"end":324}},"position":{"start":257,"end":324}},{"type":"raw","value":"","position":{"start":325,"end":329}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"9d1b262ecd35b358e09bd7c8ac1739a9b27257f59a8074f0cb25f765745cc46b1e6d32baacef8e40d0c8b27cddbe13048b700806ed736d7a3605ae9517455e47"}],"withStack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"]}],"position":{"start":329,"end":378}},"position":{"start":329,"end":378}},{"type":"raw","value":"","position":{"start":379,"end":381}}]},"position":{"open":{"start":228,"end":252},"close":{"start":381,"end":400}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"]}],"position":{"start":381,"end":400},"output":[{"type":"raw","value":"","position":{"start":401,"end":405}},{"type":"output","position":{"start":405,"end":415},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":405,"end":415}}]},{"type":"raw","value":"","position":{"start":415,"end":418}}]},"position":{"open":{"start":381,"end":400},"close":{"start":418,"end":431}}},{"type":"raw","value":"</h","position":{"start":432,"end":435}},{"type":"output","position":{"start":435,"end":448},"stack":[{"type":"Twig.expression.type.variable","value":"heading","match":["heading"],"position":{"start":435,"end":448}}]},{"type":"raw","value":">\n","position":{"start":448,"end":448}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/text/text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017","data":[{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":0,"end":19},"output":[{"type":"raw","value":"  <div>\n    ","position":{"start":20,"end":32}},{"type":"output","position":{"start":32,"end":46},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":32,"end":46}},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"],"position":{"start":32,"end":46}}]},{"type":"raw","value":"\n  </div>\n","position":{"start":46,"end":56}}]},"position":{"open":{"start":0,"end":19},"close":{"start":56,"end":70}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/two-column-cards/two-column-cards.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/link/button-link/button-link.twig");

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/atoms/image/image.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"0d08da17ede068b26758efb023235a278cf538192dd01ab9fd6f3b33193d6bfdfdba4c173336fa96e0b4461bf05533ac9588f06da6ea678aa6ab315fef1e4ba4","data":[{"type":"raw","value":"<div class=\"usa-section two-column-cards ","position":{"start":0,"end":41}},{"type":"output","position":{"start":41,"end":110},"stack":[{"type":"Twig.expression.type.variable","value":"left","match":["left"],"position":{"start":41,"end":110}},{"type":"Twig.expression.type.key.period","position":{"start":41,"end":110},"key":"image"},{"type":"Twig.expression.type.variable","value":"right","match":["right"],"position":{"start":41,"end":110}},{"type":"Twig.expression.type.key.period","position":{"start":41,"end":110},"key":"image"},{"type":"Twig.expression.type.operator.binary","value":"or","position":{"start":41,"end":110},"precidence":14,"associativity":"leftToRight","operator":"or"},{"type":"Twig.expression.type.string","value":"two-column-cards--with-image","position":{"start":41,"end":110}},{"type":"Twig.expression.type.string","value":"","position":{"start":41,"end":110}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":41,"end":110},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n  <div class=\"grid-container\">\n    <div class=\"grid-row grid-gap\">\n      <div class=\"grid-col-12 desktop:grid-col-6 two-column-cards--left\">\n        <div class=\"two-column-cards__content\">\n          ","position":{"start":110,"end":312}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"}],"position":{"start":312,"end":331},"output":[{"type":"raw","value":"            <div class=\"two-column-cards__img\">\n              ","position":{"start":332,"end":394}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":394,"end":482}},"position":{"start":394,"end":482}},{"type":"raw","value":"              ","position":{"start":483,"end":497}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":497,"end":552}},"position":{"start":497,"end":552}},{"type":"raw","value":"            </div>\n          ","position":{"start":553,"end":582}}]},"position":{"open":{"start":312,"end":331},"close":{"start":582,"end":593}}},{"type":"raw","value":"          <div class=\"two-column-cards__header\">\n              ","position":{"start":594,"end":657}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"heading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"displayHeading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"4"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"title"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":657,"end":821}},"position":{"start":657,"end":821}},{"type":"raw","value":"          </div>\n          <div class=\"two-column-cards__text\">\n            ","position":{"start":822,"end":898}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"details"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":898,"end":966}},"position":{"start":898,"end":966}},{"type":"raw","value":"          </div>\n          <hr class=\"two-column-cards__line\">\n          <div class=\"two-column-cards__link\">\n              ","position":{"start":967,"end":1091}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578"}],"withStack":[{"type":"Twig.expression.type.variable","value":"left","match":["left"]},{"type":"Twig.expression.type.key.period","key":"button"}],"position":{"start":1091,"end":1169}},"position":{"start":1091,"end":1169}},{"type":"raw","value":"          </div>\n        </div>\n      </div>\n      <div class=\"grid-col-12 desktop:grid-col-6 two-column-cards--right\">\n        <div class=\"two-column-cards__content\">\n          ","position":{"start":1170,"end":1348}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"image"}],"position":{"start":1348,"end":1368},"output":[{"type":"raw","value":"            <div class=\"two-column-cards__img\">\n              ","position":{"start":1369,"end":1431}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"image"},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":1431,"end":1523}},"position":{"start":1431,"end":1523}},{"type":"raw","value":"              ","position":{"start":1524,"end":1538}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":1538,"end":1593}},"position":{"start":1538,"end":1593}},{"type":"raw","value":"            </div>\n          ","position":{"start":1594,"end":1623}}]},"position":{"open":{"start":1348,"end":1368},"close":{"start":1623,"end":1634}}},{"type":"raw","value":"          <div class=\"two-column-cards__header\">\n            ","position":{"start":1635,"end":1696}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"heading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"2"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"displayHeading"},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"4"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"title"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1696,"end":1863}},"position":{"start":1696,"end":1863}},{"type":"raw","value":"          </div>\n          <div class=\"two-column-cards__text\">\n            ","position":{"start":1864,"end":1940}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"details"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1940,"end":2009}},"position":{"start":1940,"end":2009}},{"type":"raw","value":"          </div>\n          <hr class=\"two-column-cards__line\">\n          <div class=\"two-column-cards__link\">\n            ","position":{"start":2010,"end":2132}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8a0a2389ad35c42f1d7e36f74cabde5607d777ca7e0ed8054e66d50c565c19c9230e8f64d9e5b6e954212d39ba2342da5ba09b4afb2bb118fd68ae63c68ba578"}],"withStack":[{"type":"Twig.expression.type.variable","value":"right","match":["right"]},{"type":"Twig.expression.type.key.period","key":"button"}],"position":{"start":2132,"end":2211}},"position":{"start":2132,"end":2211}},{"type":"raw","value":"          </div>\n        </div>\n      </div>\n    </div>\n  </div>\n</div>\n","position":{"start":2212,"end":2212}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=organisms-two-column-cards-two-column-cards-stories.d503adcd.iframe.bundle.js.map