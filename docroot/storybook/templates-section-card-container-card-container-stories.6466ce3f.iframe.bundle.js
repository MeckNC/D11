(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[3852,6519],{

/***/ "./components/templates/section/card-container/card-container.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/templates/section/card-container/_demo.twig");
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_demo_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _card_container_section__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/templates/section/card-container/card-container.section.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _accessible360_accessible_slick__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./node_modules/@accessible360/accessible-slick/slick/slick.js");
/* harmony import */ var _accessible360_accessible_slick__WEBPACK_IMPORTED_MODULE_3___default = /*#__PURE__*/__webpack_require__.n(_accessible360_accessible_slick__WEBPACK_IMPORTED_MODULE_3__);
/* harmony import */ var _card_container__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__("./components/templates/section/card-container/card-container.js");
/* harmony import */ var _card_container__WEBPACK_IMPORTED_MODULE_4___default = /*#__PURE__*/__webpack_require__.n(_card_container__WEBPACK_IMPORTED_MODULE_4__);
/* harmony import */ var _atoms_expandable_button_expandable_button__WEBPACK_IMPORTED_MODULE_5__ = __webpack_require__("./components/atoms/expandable-button/expandable-button.js");
/* harmony import */ var _atoms_expandable_button_expandable_button__WEBPACK_IMPORTED_MODULE_5___default = /*#__PURE__*/__webpack_require__.n(_atoms_expandable_button_expandable_button__WEBPACK_IMPORTED_MODULE_5__);






let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_card_container_section__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Templates/Section/Card container",
  component: "Card container",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: "Storybook Definition."
      }
    }
  }
});
const Default = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
Default.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "color-faded-purple",
    outerSpacing: "sm",
    innerSpacing: "remove",
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "grid",
    numberOfColumns: 2,
    cardSpacing: "3"
  }
};
const DesktopGridMobileGrid = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DesktopGridMobileGrid.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "color-faded-purple",
    outerSpacing: "sm",
    innerSpacing: "remove",
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "grid",
    numberOfColumns: 2,
    cardSpacing: "3"
  }
};
const DesktopGridMobileSlider = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DesktopGridMobileSlider.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "color-faded-purple",
    outerSpacing: "sm",
    innerSpacing: "remove",
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "slider",
    slideWidth: "277"
  }
};
const DesktopGridMobileCollapsible = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DesktopGridMobileCollapsible.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "color-faded-purple",
    outerSpacing: "sm",
    innerSpacing: "remove",
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "collapsible",
    numberOfColumns: 2,
    cardSpacing: "3",
    collapsibleShowItems: 4
  }
};
const DesktopGridMobileAccordion = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DesktopGridMobileAccordion.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "color-faded-purple",
    outerSpacing: "sm",
    innerSpacing: "remove",
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "accordion",
    cardSpacing: "3"
  }
};
const DesktopSliderMobileSlider = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DesktopSliderMobileSlider.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "color-faded-purple",
    outerSpacing: "sm",
    innerSpacing: "sm",
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "slider",
    slideShowItems: 4
  },
  mobileDisplay: {
    displayType: "slider",
    slideWidth: "full"
  }
};
const WithFullWidthBackground = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
WithFullWidthBackground.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    width: "12",
    outerSpacing: "sm",
    innerSpacing: "remove"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "grid",
    numberOfColumns: 2,
    cardSpacing: "3"
  }
};
const WithMainContentBackground = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
WithMainContentBackground.args = {
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "primary-color-teal",
    outerSpacing: "sm",
    innerSpacing: "remove",
    borderRadius: !0,
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "grid",
    numberOfColumns: 2,
    cardSpacing: "3"
  }
};
const WithTag = a => _demo_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
WithTag.args = {
  bgColor: "primary-color-teal",
  outerSpacing: "xl",
  mainContainer: {
    bgColor: "color-faded-purple",
    outerSpacing: "sm",
    innerSpacing: "remove",
    borderRadius: !0,
    tag: {
      text: "new",
      color: "primary-color-purple",
      position: "left"
    },
    width: "12"
  },
  header: "center",
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 4,
    cardSpacing: "2"
  },
  mobileDisplay: {
    displayType: "grid",
    numberOfColumns: 2,
    cardSpacing: "3"
  }
};
Default.parameters = {
  ...Default.parameters,
  docs: {
    ...Default.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...Default.parameters?.docs?.source
    }
  }
};
DesktopGridMobileGrid.parameters = {
  ...DesktopGridMobileGrid.parameters,
  docs: {
    ...DesktopGridMobileGrid.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...DesktopGridMobileGrid.parameters?.docs?.source
    }
  }
};
DesktopGridMobileSlider.parameters = {
  ...DesktopGridMobileSlider.parameters,
  docs: {
    ...DesktopGridMobileSlider.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...DesktopGridMobileSlider.parameters?.docs?.source
    }
  }
};
DesktopGridMobileCollapsible.parameters = {
  ...DesktopGridMobileCollapsible.parameters,
  docs: {
    ...DesktopGridMobileCollapsible.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...DesktopGridMobileCollapsible.parameters?.docs?.source
    }
  }
};
DesktopGridMobileAccordion.parameters = {
  ...DesktopGridMobileAccordion.parameters,
  docs: {
    ...DesktopGridMobileAccordion.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...DesktopGridMobileAccordion.parameters?.docs?.source
    }
  }
};
DesktopSliderMobileSlider.parameters = {
  ...DesktopSliderMobileSlider.parameters,
  docs: {
    ...DesktopSliderMobileSlider.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...DesktopSliderMobileSlider.parameters?.docs?.source
    }
  }
};
WithFullWidthBackground.parameters = {
  ...WithFullWidthBackground.parameters,
  docs: {
    ...WithFullWidthBackground.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...WithFullWidthBackground.parameters?.docs?.source
    }
  }
};
WithMainContentBackground.parameters = {
  ...WithMainContentBackground.parameters,
  docs: {
    ...WithMainContentBackground.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...WithMainContentBackground.parameters?.docs?.source
    }
  }
};
WithTag.parameters = {
  ...WithTag.parameters,
  docs: {
    ...WithTag.parameters?.docs,
    source: {
      originalSource: "args => demo({\n  ...args\n})",
      ...WithTag.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Default","DesktopGridMobileGrid","DesktopGridMobileSlider","DesktopGridMobileCollapsible","DesktopGridMobileAccordion","DesktopSliderMobileSlider","WithFullWidthBackground","WithMainContentBackground","WithTag"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Default", 0, /* binding */ Default,
/* harmony export */   "DesktopGridMobileAccordion", 0, /* binding */ DesktopGridMobileAccordion,
/* harmony export */   "DesktopGridMobileCollapsible", 0, /* binding */ DesktopGridMobileCollapsible,
/* harmony export */   "DesktopGridMobileGrid", 0, /* binding */ DesktopGridMobileGrid,
/* harmony export */   "DesktopGridMobileSlider", 0, /* binding */ DesktopGridMobileSlider,
/* harmony export */   "DesktopSliderMobileSlider", 0, /* binding */ DesktopSliderMobileSlider,
/* harmony export */   "WithFullWidthBackground", 0, /* binding */ WithFullWidthBackground,
/* harmony export */   "WithMainContentBackground", 0, /* binding */ WithMainContentBackground,
/* harmony export */   "WithTag", 0, /* binding */ WithTag,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/expandable-button/expandable-button.js":
/***/ (function() {

Drupal.behaviors.meckHiddenItems={attach:function(){let a=document.querySelectorAll(".meckco-show-more-wrapper");window.matchMedia("(max-width: 1024px)").matches&&a?.forEach(a=>{let b=a.dataset.drupalCollapseShow,c=a.querySelectorAll(".meckco-show-more-wrapper .meckco-show-more-item, .meckco-show-more-wrapper .meckco-card");if(c?.length>b){c[b].tabIndex=-1,c.forEach((a,c)=>{c>=b&&(a.hidden=!0)});let d=a.querySelector(".meckco-show-more-button");d.parentElement.style.display="flex"}})}},Drupal.behaviors.meckShowMoreButton={attach:function(){let a=document.querySelectorAll(".meckco-show-more-wrapper");a?.forEach(a=>{let b=a.querySelector(".meckco-show-more-button"),c=b.parentElement.previousElementSibling.querySelectorAll(".meckco-show-more-wrapper .meckco-show-more-item[hidden], .meckco-show-more-wrapper .meckco-card[hidden]");b.addEventListener("click",()=>{a.toggleAttribute("data-drupal-collapsed");let d=a.querySelector(".text-with-readmore__header-subtext");if(d){let b=d.id,c=window?.meckco?.readMores[b];c&&!a.hasAttribute("data-drupal-collapsed")?c.reload({clamp:"auto",useOriginalText:!0,disableCssClamp:!0}):c&&c.reload({clamp:a.getAttribute("data-drupal-collapse-show"),useOriginalText:!0,disableCssClamp:!0})}c.forEach(a=>{a.toggleAttribute("hidden")}),b.classList.contains("collapsed")?(b.innerHTML=b.dataset.collapseText,b.classList.remove("collapsed"),b.classList.add("expanded"),c[0]?.focus()):(b.innerHTML=b.dataset.expandText,b.classList.remove("expanded"),b.classList.add("collapsed"))})})}},Drupal.behaviors.meckMobileExpandableButton={attach:function(){let a=document.querySelectorAll("button.meckco-mobile-expandable-btn");a?.forEach(a=>{let b=a.getAttribute("aria-controls"),c=document.getElementById(b);window.matchMedia("(max-width: 1024px)").matches&&(c.tabIndex=-1,c.setAttribute("hidden","")),a.addEventListener("click",()=>{"true"===a.getAttribute("aria-expanded")?(a.setAttribute("aria-expanded","false"),c.setAttribute("hidden",""),c.setAttribute("aria-hidden","")):(a.setAttribute("aria-expanded","true"),c.removeAttribute("hidden"),c.removeAttribute("aria-hidden"))})})}};

/***/ }),

/***/ "./components/atoms/tag/tag.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const color=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"tag",template:"@atoms/tag/tag.twig"},schema:{title:"Tag",description:"A tag draws attention to new or categorized content elements.",type:"object",required:["color"],properties:{text:{title:"Tag Text",description:"Text inside the tag.",type:"string"},color:{title:"Tag color",type:"string",default:"primary-color-teal",enum:color.allBgColor.enum,enumNames:color.allBgColor.enumNames},big:{title:"Big Tag",type:"boolean",format:"checkbox",description:"Big Tag",default:!1},ariaHidden:{title:"Hidden from screen reader",type:"boolean"}}},uiSchema:{text:{"ui:autofocus":!0},ariaHidden:{"ui:widget":"hidden"},color:color.allBgColor.uiSchema}};

/***/ }),

/***/ "./components/templates/section/card-container/card-container.js":
/***/ (function() {

(function(a){Drupal.behaviors.meckSlides={attach:function(){window.matchMedia("(min-width: 1024px)").matches&&a(".meckco-card-container--body-desktop-display-slider > .row-two-region").each(function(){var b=parseInt(a(this).parent().attr("class")?.match(/meckco-card__slider-show-\d+/)[0].match(/\d+/)[0]);a(this).slick({infinite:!1,arrows:!0,dots:!1,slidesToShow:b,slidesToScroll:1,speed:300,prevArrow:"<button type=\"button\" class=\"slick-prev slick-arrow\"></button>",nextArrow:"<button type=\"button\" class=\"slick-next slick-arrow\"></button>"})}),window.matchMedia("(max-width: 1024px)").matches&&(a(".meckco-card-container--body-mobile-display-slider.meckco-card__slider-column-width-mobile-full > .row-two-region")?.each(function(){var b=a(this).parent().siblings(".meckco-slick-slide-controls--mobile").find(".navigation.prev"),c=a(this).parent().siblings(".meckco-slick-slide-controls--mobile").find(".navigation.next");a(this).slick({infinite:!1,dots:!1,arrows:!0,speed:300,slidesToShow:1,centerMode:!1,arrowsPlacement:"afterSlides",mobileFirst:!0,prevArrow:b,nextArrow:c,responsive:[{breakpoint:1024,settings:"unslick"},{breakpoint:300,settings:{slidesToShow:1,slidesToScroll:1}}]})}),a(".meckco-card-container--body-mobile-display-slider:not(.meckco-card__slider-column-width-mobile-full) > .row-two-region")?.each(function(){var b=a(this).parent().siblings(".meckco-slick-slide-controls--mobile").find(".navigation.prev"),c=a(this).parent().siblings(".meckco-slick-slide-controls--mobile").find(".navigation.next");a(this).slick({infinite:!1,dots:!1,arrows:!0,speed:300,slidesToShow:1,slidesToScroll:1,centerMode:!1,variableWidth:!0,arrowsPlacement:"afterSlides",mobileFirst:!0,prevArrow:b,nextArrow:c,responsive:[{breakpoint:1024,settings:"unslick"},{breakpoint:300,settings:{slidesToShow:1,slidesToScroll:1}}]})}))}}})(jQuery),Drupal.behaviors.meckCardAccordion={attach:function(){if(window.matchMedia("(max-width: 1024px)").matches){let a=document.querySelectorAll(".meckco-card-container--body-mobile-display-accordion");a?.forEach((a,b)=>{a.classList.add("meckco-accordion");let c=a.querySelector("ul.meckco-card-group");c?.classList.add("usa-accordion");let d=c?.querySelectorAll("ul > li.meckco-card"),e="icon-with-list-accordion-"+(Math.floor(100*Math.random())+"-"+b);d?.forEach((a,b)=>{let c=a.querySelector(".usa-accordion__heading"),d=a.querySelector(".usa-accordion__content");if(c&&d){let a=c.textContent,f=document.createElement("button");f.setAttribute("class","usa-accordion__button"),f.setAttribute("aria-expanded","false"),f.setAttribute("aria-controls",e+"-"+b),f.textContent=a,c.textContent="",c.appendChild(f),d.setAttribute("id",e+"-"+b),d.setAttribute("hidden","");let g=document.createElement("hr");g.classList.add("meckco-accordion__heading-underline"),console.log(d.querySelector("hr")),null===d.querySelector("hr")&&d.prepend(g)}})})}}};

/***/ }),

/***/ "./components/templates/section/card-container/card-container.section.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const bgColor=__webpack_require__("./components/templates/section/full-width/full-width.section.js"),outerSpacing=(__webpack_require__("./components/templates/section/full-width/full-width.section.js").schema).properties.outerSpacing,innerSpacing=(__webpack_require__("./components/templates/section/full-width/full-width.section.js").schema).properties.innerSpacing,tag=__webpack_require__("./components/atoms/tag/tag.component.js"),restrictions=__webpack_require__("./components/templates/section/restriction-defaults.js");let wrapperOuter={...outerSpacing,description:"The space above and the container. Will make the colored edge to edge background bigger."},mainContainerOuter={...outerSpacing};mainContainerOuter.description="The space above and below content inside the container. Will make the Main content area background bigger.",innerSpacing.default="remove",innerSpacing.description="The space between the header, body, and footer.",module.exports={datum:{id:"card_container",template:"@templates/section/card-container/_card-container.twig",section:{label:"Card container",category:"Datum Layouts",template:"@templates/section/card-container/card-container.html.twig",default_region:"row_two",icon_map:[["1"],["2"],["3"]],regions:{row_one:{label:"Header"},row_two:{label:"Body"},row_three:{label:"Footer"}},restrictions:{restricted_categories:{row_one_left:restrictions.restricted_categories,row_one_right:restrictions.restricted_categories,row_one:restrictions.restricted_categories,row_two:restrictions.restricted_categories.concat(["Lists (Views)","Webform"]),row_three:restrictions.restricted_categories},whitelisted_blocks:{row_one_left:restrictions.whitelisted_blocks,row_one_right:restrictions.whitelisted_blocks,row_one:restrictions.whitelisted_blocks,row_two:restrictions.card_container_whitelisted_blocks,row_three:restrictions.whitelisted_blocks}}}},wQ:{title:"Card container",type:"object",required:[],properties:{bgColor:bgColor.schema.properties.bgColor,outerSpacing:outerSpacing,header:{title:"Header alignment",type:"string",default:"center",enum:["left","center"],enumNames:["Left","Center"]},mainContainer:{title:"Main content area",type:"object",properties:{outerSpacing:outerSpacing,innerSpacing:innerSpacing,width:{title:"Content container width",type:"string",default:"12",enum:["12","10","8"],enumNames:["Full width (12 columns)","10 columns","8 columns"]},bgColor:bgColor.schema.properties.bgColor,borderRadius:{title:"Main container background has round corners",type:"boolean",default:!1,format:"checkbox"},tag:{title:"Tag",type:"object",properties:{text:tag.schema.properties.text},dependencies:{text:{properties:{color:tag.schema.properties.color,position:{title:"Tag position",type:"string",enum:["left","right"],enumNames:["Left","Right"],default:"left"}}}}}}},desktopDisplay:{title:"Desktop display for body region",type:"object",required:[],properties:{displayType:{title:"Display type",type:"string",default:"grid",enum:["grid","slider"],enumNames:["Grid","Slider"]}},dependencies:{displayType:{oneOf:[{properties:{displayType:{enum:["grid"]},numberOfColumns:{title:"Number of columns in each row",type:"integer",default:4,enum:[1,2,3,4,5,6],enumNames:[1,2,3,4,5,6]},cardSpacing:{title:"Card spacing",description:"Choose from the below card types will decide spacings in between cards",enum:["10","5","8","3","7","11","6","2","4","14","13","1","9","12","16"],enumNames:["Icon CTA","Icon information","Icon list","Icon text","Icon with list","Image CTA","Image information","Image text","Larger image text","News simple","News with image","Person content","Text","Text CTA","Title with text"]},cardAlignment:{title:"Cards alignment",type:"string",default:"center",enum:["left","center","right"],enumNames:["Left","Center","Right"]}},required:["numberOfColumns","cardSpacing","cardAlignment"]},{properties:{displayType:{enum:["slider"]},slideShowItems:{title:"Numbers of slides to be shown by default",type:"integer",default:4,enum:[1,2,3,4,5,6],enumNames:[1,2,3,4,5,6]}},required:[]}]}}},mobileDisplay:{title:"Mobile display for body region",type:"object",required:[],properties:{displayType:{title:"Display type",type:"string",default:"grid",enum:["grid","slider","collapsible","accordion"],enumNames:["Grid","Slider","Collapsible","Accordion"]}},dependencies:{displayType:{oneOf:[{properties:{displayType:{enum:["grid"]},numberOfColumns:{title:"Number of columns in each row",type:"integer",default:1,enum:[1,2],enumNames:[1,2]},cardSpacing:{title:"Card spacing",description:"Choose from the below card types will decide spacings in between cards",enum:["10","5","8","3","7","11","6","2","4","14","13","1","9","12","16"],enumNames:["Icon CTA","Icon information","Icon list","Icon text","Icon with list","Image CTA","Image information","Image text","Larger image text","News simple","News with image","Person content","Text","Text CTA","Title with text"]},cardAlignment:{title:"Cards alignment",type:"string",default:"center",enum:["left","center","right"],enumNames:["Left","Center","Right"]}},required:["numberOfColumns","cardSpacing","cardAlignment"]},{properties:{displayType:{enum:["slider"]},slideWidth:{title:"Slide width",type:"string",default:"full",enum:["full","212","277"],enumNames:["Full width","Fixed width - 212px","Fixed width - 277px"]}},required:[]},{properties:{displayType:{enum:["collapsible"]},numberOfColumns:{title:"Number of columns in each row",type:"integer",default:1,enum:[1,2],enumNames:[1,2]},cardSpacing:{title:"Card spacing",description:"Choose from the below card types will decide spacings in between cards",enum:["10","5","8","3","7","11","6","2","14","13","1","9","12","16"],enumNames:["Icon CTA","Icon information","Icon list","Icon text","Icon with list","Image CTA","Image information","Image text","News simple","News with image","Peron content","Text","Text CTA","Title with text"]},collapsibleShowItems:{title:"Numbers of items to be shown by default in collapsible display",type:"integer",default:2}},required:["numberOfColumns","cardSpacing"]},{properties:{displayType:{enum:["accordion"]},cardSpacing:{title:"Card spacing",description:"Choose from the below card types will decide spacings in between cards",enum:["10","5","8","3","7","11","6","2","4","14","13","1","9","12","16"],enumNames:["Icon CTA","Icon information","Icon list","Icon text","Icon with list","Image CTA","Image information","Image text","Larger image text","News simple","News with image","Person content","Text","Text CTA","Title with text"]}},required:["cardSpacing"]}]}}}}},uiSchema:{bgColor:bgColor.uiSchema.bgColor,mainContainer:{bgColor:bgColor.uiSchema.bgColor,tag:{text:{color:tag.uiSchema.color}}}}};

/***/ }),

/***/ "./components/templates/section/full-width/full-width.section.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const color=__webpack_require__("./components/00-base/colors/colors.component.js"),restrictions=__webpack_require__("./components/templates/section/restriction-defaults.js");module.exports={datum:{id:"full-width",template:"@templates/section/full-width/_full-width.twig",section:{label:"Full width one column",category:"Datum Layouts",template:"@templates/section/full-width/full-width.html.twig",default_region:"column_one",icon_map:[["1"]],regions:{column_one:{label:"Column one"}},restrictions:{restricted_categories:{column_one:restrictions.restricted_categories},whitelisted_blocks:{column_one:restrictions.full_width_whitelisted_blocks}}}},schema:{title:"Full width one column",type:"object",required:[],properties:{bgColor:{title:"Background",type:["string","null"],description:"Sets the background color.",enum:[...color.allBgColor.enum,null],enumNames:color.allBgColor.enumNames},outerSpacing:{title:"Outer spacing",type:"string",default:"remove",enum:["remove","xs","sm","md","lg","xl"],enumNames:["None","Extra small","Small","Medium","Large","Extra large"]},innerSpacing:{title:"Inner spacing",type:"string",default:"remove",enum:["remove","xs","sm","md","lg","xl"],enumNames:["None","Extra small","Small","Medium","Large","Extra large"]}}},uiSchema:{bgColor:color.allBgColor.uiSchema}};

/***/ }),

/***/ "./components/templates/section/restriction-defaults.js":
/***/ (function(module) {

module.exports={restricted_categories:["Accessibility","Chaos Tools","Custom block types","Devel","Entity Block","Entity Browser","Facets","Purge UI","Forms","Help","Inline blocks","Menus","Mecklenburg regions","Moderation Dashboard","React JSONSchema Form","System","User","Views","core"],full_width_whitelisted_blocks:{"Datum Components":["datum_block:hero","datum_block:alert-banner","datum_block:cta-with-image","datum_block:image-text","datum_block:two-column-links","datum_block:two-column-cards","datum_block:image-with-textbox","datum_block:text-banner","datum_block:awards-and-accreditation","datum_block:image-with-faqs","datum_block:social-media","datum_block:resources-component","datum_block:unordered-list","datum_block:page-title","datum_block:department-listing","datum_block:meck-accordion","datum_block:side-by-side-cta","datum_block:cards-with-quick-links","datum_block:link-list-banner","datum_block:site-search","datum_block:card-person-content","datum_block:latest-news","datum_block:hero-with-textbox","datum_block:cta-banner","datum_block:text-cta","datum_block:text"],"Meck Remote Person":[],"Meck Services Listing":["events_views_block","event_components_views_block","facilities_views_block","news_views_block","services_views_block","latest_news_views_block","latest_blogs_views_block"],"Lists (Views)":[]},card_container_whitelisted_blocks:{"Datum Components":["datum_block:card-icon-text","datum_block:card-image-text","datum_block:card-title-with-text","datum_block:card-icon-cta","datum_block:card-person-content","datum_block:card-text","datum_block:card-icon-list","datum_block:card-image-information","datum_block:card-larger-image-text","datum_block:card-image-cta","datum_block:card-icon-with-list"],"Meck Remote Person":["persons_views_block"],"Meck Services Listing":[],"Lists (Views)":[],Webform:[]},whitelisted_blocks:{"Datum Components":["datum_block:button","datum_block:link","datum_block:subheading","datum_block:text-banner","datum_block:alert-banner","datum_block:text-with-readmore","datum_block:image","datum_block:text","datum_block:text-with-readmore","datum_block:quick-link-button","datum_block:js-widget","datum_block:meck-tv","datum_block:campaign-studio-form"],"Meck Remote Person":[],"Meck Services Listing":["events_views_block","event_components_views_block","facilities_views_block","news_views_block","services_views_block","latest_news_views_block"],"Lists (Views)":[]}};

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

/***/ "./components/00-base/placeholder/_placeholder.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922","data":[{"type":"raw","value":"<div class=\"datum-placeholder ","position":{"start":0,"end":30}},{"type":"output","position":{"start":30,"end":65},"stack":[{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":30,"end":65}},{"type":"Twig.expression.type.string","value":"bg-meckco-","position":{"start":30,"end":65}},{"type":"Twig.expression.type.variable","value":"bgColor","match":["bgColor"],"position":{"start":30,"end":65}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":30,"end":65},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":30,"end":65},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":65,"end":66}},{"type":"output","position":{"start":66,"end":102},"stack":[{"type":"Twig.expression.type.variable","value":"textColor","match":["textColor"],"position":{"start":66,"end":102}},{"type":"Twig.expression.type.string","value":"meckco-","position":{"start":66,"end":102}},{"type":"Twig.expression.type.variable","value":"textColor","match":["textColor"],"position":{"start":66,"end":102}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":66,"end":102},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":66,"end":102},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n  ","position":{"start":102,"end":107}},{"type":"output","position":{"start":107,"end":149},"stack":[{"type":"Twig.expression.type.variable","value":"place_holder","match":["place_holder"],"position":{"start":107,"end":149}},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"position":{"start":107,"end":149},"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":107,"end":149}},{"type":"Twig.expression.type.string","value":"Place holder","position":{"start":107,"end":149}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":107,"end":149},"expression":false}]}]},{"type":"raw","value":"\n</div>\n","position":{"start":149,"end":149}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/templates/section/card-container/_demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/00-base/placeholder/_placeholder.twig");

__webpack_require__("./components/templates/section/card-container/card-container.html.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"3e9f9a2120341ce530b4acfe1a400b4e9b43996e31e4952db702651bbae44c92eacf62dced5140ebbe6380920c85a616dd840f9eaebf1c62ed5cc358a7bb4e50","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"dbca6cc94a9146c1286ef0ee2a74efc4143c6e053d1b634ffb68fd3817681509fecf1f20d0dc0e60678562c6537ad845e41a6b17552b7ad203ab081ad5d95724"}],"position":{"start":0,"end":74}},"position":{"start":0,"end":74}},{"type":"raw","value":"\n","position":{"start":75,"end":76}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_prefix","position":{"start":76,"end":101},"output":[{"type":"raw","value":"  <div ","position":{"start":102,"end":109}},{"type":"output","position":{"start":109,"end":148},"stack":[{"type":"Twig.expression.type.variable","value":"attributes","match":["attributes"],"position":{"start":109,"end":148}},{"type":"Twig.expression.type.key.period","position":{"start":109,"end":148},"key":"addClass"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":109,"end":148},"expression":true,"params":[{"type":"Twig.expression.type.string","value":"story-grid","position":{"start":109,"end":148}}]}]},{"type":"raw","value":">\n","position":{"start":148,"end":150}}]},"position":{"open":{"start":76,"end":101},"close":{"start":150,"end":178}}},{"type":"raw","value":"\n","position":{"start":179,"end":180}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"layout_suffix","position":{"start":180,"end":205},"output":[{"type":"raw","value":"  </div>\n","position":{"start":206,"end":215}}]},"position":{"open":{"start":180,"end":205},"close":{"start":215,"end":243}}},{"type":"raw","value":"\n","position":{"start":244,"end":245}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"row_one","position":{"start":245,"end":262},"output":[{"type":"raw","value":"  ","position":{"start":263,"end":265}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"bgColor"},{"type":"Twig.expression.type.string","value":"secondary-color-cool-gray"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"place_holder"},{"type":"Twig.expression.type.string","value":"Place holder header"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":265,"end":402}},"position":{"start":265,"end":402}}]},"position":{"open":{"start":245,"end":262},"close":{"start":403,"end":415}}},{"type":"raw","value":"\n","position":{"start":416,"end":417}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":417,"end":439}},"position":{"start":417,"end":439}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"i","expression":[{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.number","value":9,"match":["9",null]},{"type":"Twig.expression.type.operator.binary","value":"..","precidence":20,"associativity":"leftToRight","operator":".."}],"position":{"start":440,"end":459},"output":[{"type":"raw","value":"  ","position":{"start":460,"end":462}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"c","position":{"start":462,"end":473},"output":[{"type":"raw","value":"    ","position":{"start":474,"end":478}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"bgColor"},{"type":"Twig.expression.type.string","value":"primary-color-purple"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"place_holder"},{"type":"Twig.expression.type.string","value":"Place holder card 1"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":478,"end":610}},"position":{"start":478,"end":610}},{"type":"raw","value":"  ","position":{"start":611,"end":613}}]},"position":{"open":{"start":462,"end":473},"close":{"start":613,"end":625}}},{"type":"raw","value":"  ","position":{"start":626,"end":628}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.variable","value":"c","match":["c"]},{"type":"Twig.expression.type.filter","value":"raw","match":["|raw","raw"]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":628,"end":670}},"position":{"start":628,"end":670}}]},"position":{"open":{"start":440,"end":459},"close":{"start":671,"end":683}}},{"type":"raw","value":"\n","position":{"start":684,"end":685}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"row_three","position":{"start":685,"end":704},"output":[{"type":"raw","value":"  ","position":{"start":705,"end":707}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"94bbb9038945a4df52bbabde4c14864ac624db001ac052da189c961e098695a39f16e8fd456a330943ed9c67b45234a260bb192e9fd1b525d1a39c74f559c922"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"bgColor"},{"type":"Twig.expression.type.string","value":"secondary-color-cool-gray"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"place_holder"},{"type":"Twig.expression.type.string","value":"Place holder footer"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":707,"end":844}},"position":{"start":707,"end":844}}]},"position":{"open":{"start":685,"end":704},"close":{"start":845,"end":857}}},{"type":"raw","value":"\n","position":{"start":858,"end":859}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"region_attributes","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":859,"end":993}},"position":{"start":859,"end":993}},{"type":"raw","value":"\n","position":{"start":994,"end":995}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"content","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type.variable","value":"row_one","match":["row_one"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type.variable","value":"row_three","match":["row_three"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":995,"end":1088}},"position":{"start":995,"end":1088}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=templates-section-card-container-card-container-stories.6466ce3f.iframe.bundle.js.map