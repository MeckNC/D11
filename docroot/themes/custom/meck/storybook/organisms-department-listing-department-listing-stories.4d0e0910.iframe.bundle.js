(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[2530],{

/***/ "./components/organisms/department-listing/department-listing.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
// ESM COMPAT FLAG
__webpack_require__.r(__webpack_exports__);

// EXPORTS
__webpack_require__.d(__webpack_exports__, {
  Demo: function() { return /* binding */ Demo; },
  __namedExportsOrder: function() { return /* binding */ __namedExportsOrder; },
  "default": function() { return /* binding */ department_listing_stories; }
});

// EXTERNAL MODULE: ./components/organisms/department-listing/_demo.twig
var _demo = __webpack_require__("./components/organisms/department-listing/_demo.twig");
var _demo_default = /*#__PURE__*/__webpack_require__.n(_demo);
// EXTERNAL MODULE: ./components/organisms/department-listing/department-listing.component.js
var department_listing_component = __webpack_require__("./components/organisms/department-listing/department-listing.component.js");
// EXTERNAL MODULE: ./utils/schemaToArgs.js
var schemaToArgs = __webpack_require__("./utils/schemaToArgs.js");
// EXTERNAL MODULE: ./images/storybook/image-styles/1048x360.png
var _1048x360 = __webpack_require__("./images/storybook/image-styles/1048x360.png");
;// ./images/storybook/image-styles/1024x180.png
var _1024x180_namespaceObject = __webpack_require__.p + "static/media/1024x180.b3cade8a.png";
;// ./components/organisms/department-listing/department-listing.stories.js





let controlArgs = (0,schemaToArgs/* default */.A)(department_listing_component/* schema */.wQ);
/* harmony default export */ var department_listing_stories = ({
  title: "Dynamic components/Department listing",
  component: "Department listing",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const Demo = a => _demo_default()({
  ...a
});
Demo.args = {
  image: {
    image: {
      src: _1048x360,
      alt: "sample alt text"
    },
    sources: [{
      srcset: _1048x360 + " 1x",
      media: "all and (min-width: 1024px)",
      type: "image/png"
    }, {
      srcset: _1024x180_namespaceObject + " 1x",
      media: "",
      type: "image/png"
    }]
  },
  title: "Placeholder",
  details: "<p>Find helpful links to guide you to information about the Mecklenburg County team and the services we provide.</p>",
  highlight: "secondary-color-green"
};
Demo.parameters = {
  ...Demo.parameters,
  docs: {
    ...Demo.parameters?.docs,
    source: {
      originalSource: "args => departmentListing({\n  ...args\n})",
      ...Demo.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Demo"];

/***/ }),

/***/ "./components/atoms/highlight/highlight.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const colors=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"highlight",template:"@atoms/highlight/highlight.twig"},schema:{title:"Highlight",type:"object",required:["color"],properties:{color:{title:"Color",type:["string","null"],enum:colors.highlight.enum,enumNames:colors.highlight.enumNames}}},uiSchema:{color:colors.highlight.uiSchema},renderPreprocess:{}};

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/organisms/department-listing/department-listing.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const highlight=__webpack_require__("./components/atoms/highlight/highlight.component.js"),text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),image=(__webpack_require__("./components/atoms/image/responsive-image.component.js").oneRequired),details=JSON.parse(JSON.stringify(text)).schema.properties.text;details.title="Summary",module.exports={datum:{id:"department-listing",template:"@organisms/department-listing/department-listing.twig"},wQ:{title:"Department listing",type:"object",required:["title"],properties:{title:{title:"Title",type:"string"},details:details,highlight:{title:"Highlight",type:["string","null"],enum:highlight.schema.properties.color.enum,enumNames:highlight.schema.properties.color.enumNames,default:highlight.schema.properties.color.enum[0]},image:image.schema.properties.image.properties.srcref}},uiSchema:{details:text.uiSchema.text,image:image.uiSchema.image.srcref,highlight:highlight.uiSchema.color},renderPreprocess:{details:text.renderPreprocess.text,image:{$plugins:{$plugin:"entity_render",$vars:{view_mode:"department_listing"}}}}};

/***/ }),

/***/ "./components/molecules/card-title-with-text/_demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/molecules/card-title-with-text/card-title-with-text.twig");

__webpack_require__("./components/templates/section/card-container/card-container.html.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"a01f63351b481ee349ef1707eec02e8df13e53fd96bf31883b4094c8f2bca50458889e8f208c2c239805a2d65964712bcaa1cf35d003e33b5b545ba38d237b0c","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"dbca6cc94a9146c1286ef0ee2a74efc4143c6e053d1b634ffb68fd3817681509fecf1f20d0dc0e60678562c6537ad845e41a6b17552b7ad203ab081ad5d95724"}],"position":{"start":0,"end":74}},"position":{"start":0,"end":74}},{"type":"raw","value":"\n","position":{"start":75,"end":76}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":76,"end":98}},"position":{"start":76,"end":98}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"i","expression":[{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.number","value":4,"match":["4",null]},{"type":"Twig.expression.type.operator.binary","value":"..","precidence":20,"associativity":"leftToRight","operator":".."}],"position":{"start":99,"end":118},"output":[{"type":"raw","value":"  ","position":{"start":119,"end":121}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"c","position":{"start":121,"end":132},"output":[{"type":"raw","value":"    ","position":{"start":133,"end":137}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"724de806db7e20eb11dffed833f88ca78c2c9822f603962824cdb822d4f0b1cea66c4068bee8f2fdc091d68fb0dd01fd4fd8601b98ca03d6ac02648ec9f3eb3f"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.string","value":"secondary-color-blue"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.string","value":"Homeless Services"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"details"},{"type":"Twig.expression.type.string","value":"<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.string","value":"#"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":137,"end":425}},"position":{"start":137,"end":425}},{"type":"raw","value":"  ","position":{"start":426,"end":428}}]},"position":{"open":{"start":121,"end":132},"close":{"start":428,"end":440}}},{"type":"raw","value":"  ","position":{"start":441,"end":443}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.variable","value":"c","match":["c"]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":443,"end":481}},"position":{"start":443,"end":481}}]},"position":{"open":{"start":99,"end":118},"close":{"start":482,"end":494}}},{"type":"raw","value":"\n","position":{"start":495,"end":496}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_three","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":496,"end":520}},"position":{"start":496,"end":520}},{"type":"raw","value":"\n","position":{"start":521,"end":522}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"region_attributes","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":522,"end":656}},"position":{"start":522,"end":656}},{"type":"raw","value":"\n","position":{"start":657,"end":658}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"content","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type.variable","value":"row_one","match":["row_one"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type.variable","value":"row_three","match":["row_three"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":658,"end":751}},"position":{"start":658,"end":751}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/department-listing/_demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/organisms/department-listing/department-listing.twig");

__webpack_require__("./components/molecules/card-title-with-text/_demo.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"c09cb16eb404093a15120fe2c19023ca0815d34b687e6f9d0815f6d95d6a24c9498c6da8cff1c263941fe42db1b252aa3114d94ed404b36df45154e530dec47d","data":[{"type":"logic","token":{"type":"Twig.logic.type.embed","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"385966d387ac121e2aafd661fa6a6b18fbed1d04e1c4d52fb380bfbe0135ea7b9a08bbc22b3873387c94579c23b19dcbfdb3e455171f75bff1ca761825bb4669"}],"position":{"start":0,"end":67},"output":[{"type":"raw","value":"  ","position":{"start":68,"end":70}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"cards","position":{"start":70,"end":87},"output":[{"type":"raw","value":"    ","position":{"start":88,"end":92}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"a01f63351b481ee349ef1707eec02e8df13e53fd96bf31883b4094c8f2bca50458889e8f208c2c239805a2d65964712bcaa1cf35d003e33b5b545ba38d237b0c"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"header"},{"type":"Twig.expression.type.string","value":"center"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"bgColor"},{"type":"Twig.expression.type.string","value":"none"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"mainContainer"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"width"},{"type":"Twig.expression.type.string","value":"12"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"desktopDisplay"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayType"},{"type":"Twig.expression.type.string","value":"grid"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"numberOfColumns"},{"type":"Twig.expression.type.number","value":3,"match":["3",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"cardSpacing"},{"type":"Twig.expression.type.string","value":"16"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"cardAlignment"},{"type":"Twig.expression.type.string","value":"left"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"mobileDisplay"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayType"},{"type":"Twig.expression.type.string","value":"collapsible"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"numberOfColumns"},{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"cardSpacing"},{"type":"Twig.expression.type.string","value":"16"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"collapsibleShowItems"},{"type":"Twig.expression.type.number","value":3,"match":["3",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":92,"end":572}},"position":{"start":92,"end":572}},{"type":"raw","value":"  ","position":{"start":573,"end":575}}]},"position":{"open":{"start":70,"end":87},"close":{"start":575,"end":589}}}]},"position":{"open":{"start":0,"end":67},"close":{"start":590,"end":604}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/organisms/department-listing/department-listing.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/image/responsive-image.twig");

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/templates/section/one/_one.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"385966d387ac121e2aafd661fa6a6b18fbed1d04e1c4d52fb380bfbe0135ea7b9a08bbc22b3873387c94579c23b19dcbfdb3e455171f75bff1ca761825bb4669","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":50,"end":80},"output":[{"type":"raw","value":"  ","position":{"start":81,"end":83}},{"type":"output","position":{"start":83,"end":119},"stack":[{"type":"Twig.expression.type._function","position":{"start":83,"end":119},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":83,"end":119}},{"type":"Twig.expression.type.string","value":"meck/card-js","position":{"start":83,"end":119}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":83,"end":119},"expression":false}]}]},{"type":"raw","value":"\n  <div class=\"grid-row grid-gap\">\n    <div class=\"grid-col-12 meckco-services-listing-department-title\">\n      ","position":{"start":119,"end":231}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.number","value":2,"match":["2",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"title","match":["title"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":231,"end":337}},"position":{"start":231,"end":337}},{"type":"raw","value":"    </div>\n  </div>\n  <div class=\"grid-row grid-gap\">\n    <div class=\"desktop:grid-col-3\">\n      ","position":{"start":338,"end":435}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"details","match":["details"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":435,"end":498}},"position":{"start":435,"end":498}},{"type":"raw","value":"    </div>\n    <div class=\"desktop:grid-col-9\">\n      <div class=\"grid-row grid-gap\">\n        <div class=\"grid-col-12 meckco-services-listing-department-image\">\n          ","position":{"start":499,"end":670}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.subexpression.end","value":")","match":[")"],"expression":true,"params":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.operator.binary","value":"and","precidence":13,"associativity":"leftToRight","operator":"and"}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"rendered"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.key.period","key":"0"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.operator.binary","value":"?","precidence":16,"associativity":"rightToLeft","operator":"?"}],"position":{"start":670,"end":750}},"position":{"start":670,"end":750}},{"type":"raw","value":"          ","position":{"start":751,"end":761}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3b6ed047809e948852db65354774c4f58a696434f9f2b27da693fe6ab9e95748ab822628ac8fed9a184f710786f0379b3bb462998375d115b64b7c0311f5a0cd"}],"withStack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":761,"end":827}},"position":{"start":761,"end":827}},{"type":"raw","value":"        </div>\n        <div class=\"grid-col-12 meckco-services-listing-cards highlight-","position":{"start":828,"end":915}},{"type":"output","position":{"start":915,"end":930},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":915,"end":930}}]},{"type":"raw","value":"\">\n          ","position":{"start":930,"end":943}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"cards","position":{"start":943,"end":960},"output":[{"type":"raw","value":"            ","position":{"start":961,"end":973}},{"type":"output","position":{"start":973,"end":1023},"stack":[{"type":"Twig.expression.type._function","position":{"start":973,"end":1023},"fn":"drupal_view","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":973,"end":1023}},{"type":"Twig.expression.type.string","value":"department_listing","position":{"start":973,"end":1023}},{"type":"Twig.expression.type.comma","position":{"start":973,"end":1023}},{"type":"Twig.expression.type.string","value":"block_1","position":{"start":973,"end":1023}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":973,"end":1023},"expression":false}]}]},{"type":"raw","value":"\n          ","position":{"start":1023,"end":1034}}]},"position":{"open":{"start":943,"end":960},"close":{"start":1034,"end":1048}}},{"type":"raw","value":"        </div>\n      </div>\n    </div>\n  </div>\n","position":{"start":1049,"end":1097}}]},"position":{"open":{"start":50,"end":80},"close":{"start":1097,"end":1111}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/templates/section/_section.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"2a539516953fd874ec07bf18c51a92abd636d4d8c5bab527497e9069716517ab0c95998d2723241c76d1c14af5653d9116f14b7af99999d13cc21cf821b0bf3a","data":[{"type":"raw","value":"<div class=\"grid-container usa-section meckco-layout--column\n","position":{"start":0,"end":61}},{"type":"output","position":{"start":61,"end":96},"stack":[{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":61,"end":96}},{"type":"Twig.expression.type.string","value":"bg-meckco-","position":{"start":61,"end":96}},{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":61,"end":96}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":61,"end":96},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":61,"end":96},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":96,"end":97}},{"type":"output","position":{"start":97,"end":162},"stack":[{"type":"Twig.expression.type.variable","value":"outerSpacing","match":["outerSpacing"],"position":{"start":97,"end":162}},{"type":"Twig.expression.type.string","value":"meckco-section--spacing-outer-","position":{"start":97,"end":162}},{"type":"Twig.expression.type.variable","value":"outerSpacing","match":["outerSpacing"],"position":{"start":97,"end":162}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":97,"end":162},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":97,"end":162},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":162,"end":163}},{"type":"output","position":{"start":163,"end":228},"stack":[{"type":"Twig.expression.type.variable","value":"innerSpacing","match":["innerSpacing"],"position":{"start":163,"end":228}},{"type":"Twig.expression.type.string","value":"meckco-section--spacing-inner-","position":{"start":163,"end":228}},{"type":"Twig.expression.type.variable","value":"innerSpacing","match":["innerSpacing"],"position":{"start":163,"end":228}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":163,"end":228},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":163,"end":228},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n    ","position":{"start":228,"end":235}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":235,"end":253},"output":[{"type":"raw","value":"    ","position":{"start":254,"end":258}}]},"position":{"open":{"start":235,"end":253},"close":{"start":258,"end":272}}},{"type":"raw","value":"</div>\n","position":{"start":273,"end":273}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/templates/section/one/_one.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/templates/section/_section.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"2a539516953fd874ec07bf18c51a92abd636d4d8c5bab527497e9069716517ab0c95998d2723241c76d1c14af5653d9116f14b7af99999d13cc21cf821b0bf3a"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"content","position":{"start":50,"end":69},"output":[{"type":"raw","value":"  ","position":{"start":70,"end":72}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_prefix","position":{"start":72,"end":97},"output":[]},"position":{"open":{"start":72,"end":97},"close":{"start":97,"end":125}}},{"type":"raw","value":"    <div class=\"grid-row grid-gap\">\n      <div class=\"grid-col inner-children\">\n      ","position":{"start":126,"end":212}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":212,"end":242},"output":[]},"position":{"open":{"start":212,"end":242},"close":{"start":242,"end":256}}},{"type":"raw","value":"      </div>\n    </div>\n  ","position":{"start":257,"end":283}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_suffix","position":{"start":283,"end":308},"output":[]},"position":{"open":{"start":283,"end":308},"close":{"start":308,"end":336}}}]},"position":{"open":{"start":50,"end":69},"close":{"start":337,"end":351}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./images/storybook/image-styles/1048x360.png":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";
module.exports = __webpack_require__.p + "static/media/1048x360.2c960a0d.png";

/***/ })

}]);
//# sourceMappingURL=organisms-department-listing-department-listing-stories.4d0e0910.iframe.bundle.js.map