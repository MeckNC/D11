(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[3177],{

/***/ "./components/atoms/icon/icon-uswds/icon-uswds.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _icon_uswds_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/icon/icon-uswds/icon-uswds.twig");
/* harmony import */ var _icon_uswds_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_icon_uswds_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _icon_uswds_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/icon/icon-uswds/icon-uswds.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_icon_uswds_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .w);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Building blocks/Atoms/Icon/USWDS Icon",
  component: "USWDS-Icon",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Icon component

Source: https://designsystem.digital.gov/components/icon/
`
      }
    }
  },
  argTypes: controlArgs
});
const USWDSIcon = a => _icon_uswds_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
USWDSIcon.args = {
  size: 3,
  uswdsIcon: "accessibility_new"
};
USWDSIcon.parameters = {
  ...USWDSIcon.parameters,
  docs: {
    ...USWDSIcon.parameters?.docs,
    source: {
      originalSource: "args => icon({\n  ...args\n})",
      ...USWDSIcon.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["USWDSIcon"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "USWDSIcon", 0, /* binding */ USWDSIcon,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/icon/icon-uswds/icon-uswds.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const color=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"icon-uswds",template:"@atoms/icon/icon-uswds/icon-uswds.twig"},w:{title:"USWDS Icon",description:"Icons help communicate meaning, actions, status, or feedback.",type:"object",required:["uswdsIcon"],properties:{size:{title:"Size",description:"Icon size",type:"number",min:"3",max:"9",default:"3",enum:["3","4","5","6","7","8","9"]},uswdsIcon:{title:"USWDS icon",description:"USWDS icon item",type:"string",default:"accessibility_new",enum:["accessibility_new","accessible_forward","account_balance","account_circle","add","add_circle","alarm","alternate_email","announcement","arrow_back","arrow_drop_down","arrow_forward","api","attach_file","autorenew","bathtub","bedding","build","calendar_today","campaign","camping","cancel","chat","check","check_box_outline_blank","check_circle","check_circle_outline","checkroom","clean_hands","clothes","close","closed_caption","cloud","code","comment","connect_without_contact","construction","construction_worker","contact_page","content_copy","coronavirus","credit_card","deck","delete","device_thermostat","directions","directions_bike","directions_bus","directions_car","directions_walk","do_not_disturb","do_not_touch","drag_handle","eco","edit","electrical_services","emoji_events","error","error_outline","event","expand_less","expand_more","facebook","fast_forward","fast_rewind","favorite","favorite_border","file_download","file_present","file_upload","filter_alt","filter_list","fingerprint","first_page","flag","flickr","flight","flooding","folder","folder_open","format_quote","format_size","forum","github","grid_view","group_add","groups","hearing","help","help_outline","highlight_off","history","home","hospital","hotel","hourglass_empty","hurricane","identification","image","info","info_outline","insights","instagram","keyboard","label","language","last_page","launch","lightbulb","lightbulb_outline","link","link_off","list","local_cafe","local_fire_department","local_gas_station","local_grocery_store","local_hospital","local_laundry_service","local_library","local_offer","local_parking","local_pharmacy","local_police","local_taxi","location_city","location_on","lock","lock_open","lock_outline","login","logout","loop","mail","mail_outline","map","masks","medical_services","menu","military_tech","more_horiz","more_vert","my_location","navigate_before","navigate_next","navigate_far_before","navigate_far_next","near_me","notifications","notifications_active","notifications_none","notifications_off","park","people","person","pets","phone","photo_camera","print","priority_high","public","push_pin","radio_button_unchecked","rain","reduce_capacity","remove","report","restaurant","rss_feed","safety_divider","sanitizer","save_alt","severe_weather","schedule","school","science","search","send","sentiment_dissatisfied","sentiment_neutral","sentiment_satisfied","sentiment_satisfied_alt","sentiment_very_dissatisfied","settings","share","shield","shopping_basket","snow","soap","social_distance","sort_arrow","spellcheck","star","star_half","star_outline","support","support_agent","text_fields","thumb_down_alt","thumb_up_alt","timer","toggle_off","toggle_on","topic","tornado","translate","trending_down","trending_up","twitter","undo","unfold_less","unfold_more","update","upload_file","verified","verified_user","visibility","visibility_off","volume_off","warning","wash","wifi","work","youtube","zoom_in","zoom_out_map","zoom_out"]},color:{title:"color",type:"string",enum:[...color.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a),...color.schema.properties.textColor.enum.map(a=>"text-color-"+a),...color.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...color.schema.properties.primaryColor.enumNames.map(a=>"Primary color: "+a),...color.schema.properties.textColor.enumNames.map(a=>"Text color: "+a),...color.schema.properties.secondaryColor.enumNames.map(a=>"Secondary color: "+a)]}}}};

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

/***/ })

}]);
//# sourceMappingURL=atoms-icon-icon-uswds-icon-uswds-stories.9d04259a.iframe.bundle.js.map