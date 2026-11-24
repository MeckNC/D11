(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[6514],{

/***/ "./components/molecules/office-location/office-location.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _office_location_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/office-location/office-location.twig");
/* harmony import */ var _office_location_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_office_location_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _office_location_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/office-location/office-location.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_office_location_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Molecules/Office location",
  component: "Office location",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const OfficeLocation = a => _office_location_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
OfficeLocation.args = {
  title: "About Us",
  locationLabel: "Business Office",
  officeLocation: {
    address1: "2145 Suttle Avenue",
    city: "Charlotte",
    state: "NC",
    zipcode: "28208",
    url: "https://goo.gl/maps/w3fqKzN5R4tq7Dcf7"
  },
  hoursLabel: "Business Hours",
  officeHours: "Mon-Fri 7 a.m. - 4 p.m.",
  contactLabel: "Contact Info",
  phone: "980-314-2900",
  email: "clerk@mecknc.gov"
};
const OfficeLocationNoTitle = a => _office_location_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
OfficeLocationNoTitle.args = {
  title: "",
  locationLabel: "Business Office",
  officeLocation: {
    address1: "2145 Suttle Avenue",
    city: "Charlotte",
    state: "NC",
    zipcode: "28208",
    url: "https://goo.gl/maps/w3fqKzN5R4tq7Dcf7"
  },
  hoursLabel: "Business Hours",
  officeHours: "Mon-Fri 7 a.m. - 4 p.m.",
  contactLabel: "Contact Info",
  phone: "980-314-2900",
  email: "clerk@mecknc.gov"
};
const OfficeLocationNoHoursLabel = a => _office_location_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
OfficeLocationNoHoursLabel.args = {
  title: "",
  locationLabel: "Business Office",
  officeLocation: {
    address1: "2145 Suttle Avenue",
    city: "Charlotte",
    state: "NC",
    zipcode: "28208",
    url: "https://goo.gl/maps/w3fqKzN5R4tq7Dcf7"
  },
  hoursLabel: "",
  officeHours: "Mon-Fri 7 a.m. - 4 p.m.",
  contactLabel: "Contact Info",
  phone: "980-314-2900",
  email: "clerk@mecknc.gov"
};
OfficeLocation.parameters = {
  ...OfficeLocation.parameters,
  docs: {
    ...OfficeLocation.parameters?.docs,
    source: {
      originalSource: "args => officeLocation({\n  ...args\n})",
      ...OfficeLocation.parameters?.docs?.source
    }
  }
};
OfficeLocationNoTitle.parameters = {
  ...OfficeLocationNoTitle.parameters,
  docs: {
    ...OfficeLocationNoTitle.parameters?.docs,
    source: {
      originalSource: "args => officeLocation({\n  ...args\n})",
      ...OfficeLocationNoTitle.parameters?.docs?.source
    }
  }
};
OfficeLocationNoHoursLabel.parameters = {
  ...OfficeLocationNoHoursLabel.parameters,
  docs: {
    ...OfficeLocationNoHoursLabel.parameters?.docs,
    source: {
      originalSource: "args => officeLocation({\n  ...args\n})",
      ...OfficeLocationNoHoursLabel.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["OfficeLocation","OfficeLocationNoTitle","OfficeLocationNoHoursLabel"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "OfficeLocation", 0, /* binding */ OfficeLocation,
/* harmony export */   "OfficeLocationNoHoursLabel", 0, /* binding */ OfficeLocationNoHoursLabel,
/* harmony export */   "OfficeLocationNoTitle", 0, /* binding */ OfficeLocationNoTitle,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/office-location/office-location.component.js":
/***/ (function(module) {

const states=["AL","AK","AZ","AR","CA","CO","CT","DE","FL","GA","HI","ID","IL","IN","IA","KS","KY","LA","ME","MD","MA","MI","MN","MS","MO","MT","NE","NV","NH","NJ","NM","NY","NC","ND","OH","OK","OR","PA","RI","SC","SD","TN","TX","UT","VT","VA","WA","WV","WI","WY"];module.exports={datum:{id:"office-location",template:"@molecules/office-location/office-location.twig"},wQ:{title:"Office location",description:"A component to generate a block to display address, hours, phone number.",type:"object",required:["locationLabel","hoursLabel","contactLabel"],properties:{title:{title:"Header",type:"string",default:"About Us"},locationLabel:{title:"Location label",type:"string",default:"Business Office"},officeLocation:{title:"Office location",type:"object",required:["address1","city","state","zipcode"],properties:{address1:{title:"Address 1",type:"string"},address2:{title:"Address 2",type:"string"},city:{title:"City",type:"string"},state:{title:"State",type:"string",enum:states},zipcode:{title:"Zipcode",type:"string"},url:{title:"url",type:"string",format:"uri"}}},hoursLabel:{title:"Hours label",type:"string",default:"Business Hours"},officeHours:{title:"Office hours",type:"string"},contactLabel:{title:"Contact label",type:"string",default:"Contact Info"},phone:{title:"Phone number",type:"string"},email:{title:"Email",type:"string"}}},uiSchema:{officeLocation:{email:{"ui:widget":"email"}}}};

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

/***/ "./components/atoms/icon/icon-uswds/icon-uswds.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"56fd0e70876d52180420a1e1e5f8e92ac47ab4b0510a31eefa2efa6cb77eba7f65d8373edcf35cf35fc2dd0b114b7f99c278de7c756035629562ab249403d8b7","data":[{"type":"raw","value":"<svg class=\"usa-icon ","position":{"start":0,"end":21}},{"type":"output","position":{"start":21,"end":53},"stack":[{"type":"Twig.expression.type.variable","value":"size","match":["size"],"position":{"start":21,"end":53}},{"type":"Twig.expression.type.string","value":"usa-icon--size-","position":{"start":21,"end":53}},{"type":"Twig.expression.type.variable","value":"size","match":["size"],"position":{"start":21,"end":53}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":21,"end":53},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":21,"end":53},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":53,"end":54}},{"type":"output","position":{"start":54,"end":82},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":54,"end":82}},{"type":"Twig.expression.type.string","value":"meckco-","position":{"start":54,"end":82}},{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":54,"end":82}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":54,"end":82},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":54,"end":82},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" aria-hidden=\"true\" focusable=\"false\" role=\"img\">\n  <use xlink:href='","position":{"start":82,"end":152}},{"type":"output","position":{"start":152,"end":214},"stack":[{"type":"Twig.expression.type._function","position":{"start":152,"end":214},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":152,"end":214}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":152,"end":214},"expression":false}]},{"type":"Twig.expression.type.string","value":"/","position":{"start":152,"end":214}},{"type":"Twig.expression.type._function","position":{"start":152,"end":214},"fn":"active_theme_path","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":152,"end":214}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":152,"end":214},"expression":false}]},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":152,"end":214},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"/","position":{"start":152,"end":214}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":152,"end":214},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"","position":{"start":152,"end":214}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":152,"end":214},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"images/uswds/sprite.svg#","position":{"start":214,"end":238}},{"type":"output","position":{"start":238,"end":253},"stack":[{"type":"Twig.expression.type.variable","value":"uswdsIcon","match":["uswdsIcon"],"position":{"start":238,"end":253}}]},{"type":"raw","value":"'></use>\n</svg>\n","position":{"start":253,"end":253}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/office-location/office-location.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-uswds/icon-uswds.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"dfdd29efce9a1a0ea167f5e47387eb92c011f7dedccaef3f7c37b6df1f7fe8941d5900791b2adb3ca17e289a12cf88fe3a2c4ec7033ee6f00001147520be7425","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"locationLabel","match":["locationLabel"]},{"type":"Twig.expression.type.test","filter":"defined","modifier":"not"}],"position":{"start":0,"end":37},"output":[{"type":"raw","value":"  ","position":{"start":38,"end":40}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"locationLabel","expression":[{"type":"Twig.expression.type.string","value":"Business Office"}],"position":{"start":40,"end":83}},"position":{"start":40,"end":83}}]},"position":{"open":{"start":0,"end":37},"close":{"start":84,"end":95}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"hoursLabel","match":["hoursLabel"]},{"type":"Twig.expression.type.test","filter":"defined","modifier":"not"}],"position":{"start":96,"end":130},"output":[{"type":"raw","value":"  ","position":{"start":131,"end":133}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"hoursLabel","expression":[{"type":"Twig.expression.type.string","value":"Business Hours"}],"position":{"start":133,"end":172}},"position":{"start":133,"end":172}}]},"position":{"open":{"start":96,"end":130},"close":{"start":173,"end":184}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"contactLabel","match":["contactLabel"]},{"type":"Twig.expression.type.test","filter":"defined","modifier":"not"}],"position":{"start":185,"end":221},"output":[{"type":"raw","value":"  ","position":{"start":222,"end":224}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"contactLabel","expression":[{"type":"Twig.expression.type.string","value":"Contact Info"}],"position":{"start":224,"end":263}},"position":{"start":224,"end":263}}]},"position":{"open":{"start":185,"end":221},"close":{"start":264,"end":275}}},{"type":"raw","value":"\n<section class=\"usa-footer__primary-content usa-footer__primary-content--collapsible\">\n  ","position":{"start":276,"end":366}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":366,"end":380},"output":[{"type":"raw","value":"    <h2 class=\"usa-footer__primary-link\">","position":{"start":381,"end":422}},{"type":"output","position":{"start":422,"end":433},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":422,"end":433}}]},{"type":"raw","value":"</h2>\n  ","position":{"start":433,"end":441}}]},"position":{"open":{"start":366,"end":380},"close":{"start":441,"end":452}}},{"type":"raw","value":"  <div class=\"meckco-office-location-content\">\n    <div class=\"meckco-office-location-address\">\n      ","position":{"start":453,"end":555}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"]},{"type":"Twig.expression.type.key.period","key":"address1"}],"position":{"start":555,"end":587},"output":[{"type":"raw","value":"        ","position":{"start":588,"end":596}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"locationLabel","match":["locationLabel"]}],"position":{"start":596,"end":618},"output":[{"type":"raw","value":"          <label>","position":{"start":619,"end":636}},{"type":"output","position":{"start":636,"end":655},"stack":[{"type":"Twig.expression.type.variable","value":"locationLabel","match":["locationLabel"],"position":{"start":636,"end":655}}]},{"type":"raw","value":"</label>\n        ","position":{"start":655,"end":672}}]},"position":{"open":{"start":596,"end":618},"close":{"start":672,"end":683}}},{"type":"raw","value":"        <p><a href=","position":{"start":684,"end":703}},{"type":"output","position":{"start":703,"end":727},"stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"],"position":{"start":703,"end":727}},{"type":"Twig.expression.type.key.period","position":{"start":703,"end":727},"key":"url"}]},{"type":"raw","value":">","position":{"start":727,"end":728}},{"type":"output","position":{"start":728,"end":757},"stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"],"position":{"start":728,"end":757}},{"type":"Twig.expression.type.key.period","position":{"start":728,"end":757},"key":"address1"}]},{"type":"raw","value":"<br/>\n          ","position":{"start":757,"end":773}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"]},{"type":"Twig.expression.type.key.period","key":"address2"}],"position":{"start":773,"end":805},"output":[{"type":"raw","value":"            ","position":{"start":806,"end":818}},{"type":"output","position":{"start":818,"end":847},"stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"],"position":{"start":818,"end":847}},{"type":"Twig.expression.type.key.period","position":{"start":818,"end":847},"key":"address2"}]},{"type":"raw","value":"<br/>\n          ","position":{"start":847,"end":863}}]},"position":{"open":{"start":773,"end":805},"close":{"start":863,"end":874}}},{"type":"raw","value":"          ","position":{"start":875,"end":885}},{"type":"output","position":{"start":885,"end":910},"stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"],"position":{"start":885,"end":910}},{"type":"Twig.expression.type.key.period","position":{"start":885,"end":910},"key":"city"}]},{"type":"raw","value":", ","position":{"start":910,"end":912}},{"type":"output","position":{"start":912,"end":938},"stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"],"position":{"start":912,"end":938}},{"type":"Twig.expression.type.key.period","position":{"start":912,"end":938},"key":"state"}]},{"type":"raw","value":" ","position":{"start":938,"end":939}},{"type":"output","position":{"start":939,"end":967},"stack":[{"type":"Twig.expression.type.variable","value":"officeLocation","match":["officeLocation"],"position":{"start":939,"end":967}},{"type":"Twig.expression.type.key.period","position":{"start":939,"end":967},"key":"zipcode"}]},{"type":"raw","value":"</a>\n        </p>\n      ","position":{"start":967,"end":991}}]},"position":{"open":{"start":555,"end":587},"close":{"start":991,"end":1002}}},{"type":"raw","value":"      ","position":{"start":1003,"end":1009}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"officeHours","match":["officeHours"]}],"position":{"start":1009,"end":1029},"output":[{"type":"raw","value":"      ","position":{"start":1030,"end":1036}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"hoursLabel","match":["hoursLabel"]}],"position":{"start":1036,"end":1055},"output":[{"type":"raw","value":"        <label>","position":{"start":1056,"end":1071}},{"type":"output","position":{"start":1071,"end":1087},"stack":[{"type":"Twig.expression.type.variable","value":"hoursLabel","match":["hoursLabel"],"position":{"start":1071,"end":1087}}]},{"type":"raw","value":"</label>\n      ","position":{"start":1087,"end":1102}}]},"position":{"open":{"start":1036,"end":1055},"close":{"start":1102,"end":1113}}},{"type":"raw","value":"        <p>","position":{"start":1114,"end":1125}},{"type":"output","position":{"start":1125,"end":1142},"stack":[{"type":"Twig.expression.type.variable","value":"officeHours","match":["officeHours"],"position":{"start":1125,"end":1142}}]},{"type":"raw","value":"</p>\n      ","position":{"start":1142,"end":1153}}]},"position":{"open":{"start":1009,"end":1029},"close":{"start":1153,"end":1164}}},{"type":"raw","value":"    </div>\n\n    ","position":{"start":1165,"end":1181}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"phone","match":["phone"]},{"type":"Twig.expression.type.variable","value":"email","match":["email"]},{"type":"Twig.expression.type.operator.binary","value":"or","precidence":14,"associativity":"leftToRight","operator":"or"}],"position":{"start":1181,"end":1204},"output":[{"type":"raw","value":"      ","position":{"start":1205,"end":1211}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"contactLabel","match":["contactLabel"]}],"position":{"start":1211,"end":1232},"output":[{"type":"raw","value":"        <label>","position":{"start":1233,"end":1248}},{"type":"output","position":{"start":1248,"end":1266},"stack":[{"type":"Twig.expression.type.variable","value":"contactLabel","match":["contactLabel"],"position":{"start":1248,"end":1266}}]},{"type":"raw","value":"</label>\n      ","position":{"start":1266,"end":1281}}]},"position":{"open":{"start":1211,"end":1232},"close":{"start":1281,"end":1292}}},{"type":"raw","value":"      <p>\n        ","position":{"start":1293,"end":1311}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"phone","match":["phone"]}],"position":{"start":1311,"end":1325},"output":[{"type":"raw","value":"          <span class=\"meckco-office-location-phone\">\n          ","position":{"start":1326,"end":1390}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"56fd0e70876d52180420a1e1e5f8e92ac47ab4b0510a31eefa2efa6cb77eba7f65d8373edcf35cf35fc2dd0b114b7f99c278de7c756035629562ab249403d8b7"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"uswdsIcon"},{"type":"Twig.expression.type.string","value":"phone"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1390,"end":1470}},"position":{"start":1390,"end":1470}},{"type":"raw","value":"          <a href=\"tel:","position":{"start":1471,"end":1494}},{"type":"output","position":{"start":1494,"end":1505},"stack":[{"type":"Twig.expression.type.variable","value":"phone","match":["phone"],"position":{"start":1494,"end":1505}}]},{"type":"raw","value":"\" aria-label=\"Give us a call.\">","position":{"start":1505,"end":1536}},{"type":"output","position":{"start":1536,"end":1547},"stack":[{"type":"Twig.expression.type.variable","value":"phone","match":["phone"],"position":{"start":1536,"end":1547}}]},{"type":"raw","value":"</a>\n        </span>\n        ","position":{"start":1547,"end":1576}}]},"position":{"open":{"start":1311,"end":1325},"close":{"start":1576,"end":1587}}},{"type":"raw","value":"        ","position":{"start":1588,"end":1596}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"email","match":["email"]}],"position":{"start":1596,"end":1610},"output":[{"type":"raw","value":"          <span class=\"meckco-office-location-email\">\n          ","position":{"start":1611,"end":1675}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"56fd0e70876d52180420a1e1e5f8e92ac47ab4b0510a31eefa2efa6cb77eba7f65d8373edcf35cf35fc2dd0b114b7f99c278de7c756035629562ab249403d8b7"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"uswdsIcon"},{"type":"Twig.expression.type.string","value":"mail_outline"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1675,"end":1762}},"position":{"start":1675,"end":1762}},{"type":"raw","value":"          <a href=\"mailto:","position":{"start":1763,"end":1789}},{"type":"output","position":{"start":1789,"end":1800},"stack":[{"type":"Twig.expression.type.variable","value":"email","match":["email"],"position":{"start":1789,"end":1800}}]},{"type":"raw","value":"\" aria-label=\"Email us. Note: this will open your email client.\">","position":{"start":1800,"end":1865}},{"type":"output","position":{"start":1865,"end":1876},"stack":[{"type":"Twig.expression.type.variable","value":"email","match":["email"],"position":{"start":1865,"end":1876}}]},{"type":"raw","value":"</a>\n        </span>\n        ","position":{"start":1876,"end":1905}}]},"position":{"open":{"start":1596,"end":1610},"close":{"start":1905,"end":1916}}},{"type":"raw","value":"      </p>\n    ","position":{"start":1917,"end":1932}}]},"position":{"open":{"start":1181,"end":1204},"close":{"start":1932,"end":1943}}},{"type":"raw","value":"  </div>\n</section>\n","position":{"start":1944,"end":1944}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-office-location-office-location-stories.26627a82.iframe.bundle.js.map