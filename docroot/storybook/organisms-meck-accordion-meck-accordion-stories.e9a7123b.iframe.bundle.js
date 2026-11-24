(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[2026],{

/***/ "./components/organisms/meck-accordion/meck-accordion.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _meck_accordion_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/organisms/meck-accordion/meck-accordion.twig");
/* harmony import */ var _meck_accordion_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_meck_accordion_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _meck_accordion_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/organisms/meck-accordion/meck-accordion.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _molecules_accordion_accordion__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./components/molecules/accordion/accordion.js");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_meck_accordion_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "Banners/Accordion",
  component: "Accordion",
  parameters: {
    docs: {
      description: {
        component: ``
      }
    }
  },
  argTypes: controlArgs
});
const BorderedAccordion = a => _meck_accordion_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
BorderedAccordion.args = {
  heading: "3",
  displayHeading: "3",
  header: "Child Support Services",
  highlight: "primary-color-poppy-red",
  subitems: [{
    title: "Paternity Establishment for Children Born Outside of Marriage",
    text: "<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face barriers in securing and retaining employment and provides the opportunity to secure a livable wage. The EFP supports program participants through employment assistance, coaching, and training opportunities with the ultimate goal to assist fathers in improving and maintaining healthy relationships with the custodial parent and their children.</p>"
  }, {
    title: "Location of Noncustodial Parents",
    text: "<p>1The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n      barriers in securing and retaining employment and provides the \n      opportunity to secure a livable wage. The EFP supports program  \n      participants through employment assistance, coaching, and training  \n       opportunities with the ultimate goal to assist fathers in improving \n      and maintaining healthy relationships with the custodial parent and their children.</p>"
  }, {
    title: "Collection and Distribution of Support",
    text: "<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n      barriers in securing and retaining employment and provides the \n      opportunity to secure a livable wage. The EFP supports program  \n      participants through employment assistance, coaching, and training  \n       opportunities with the ultimate goal to assist fathers in improving \n      and maintaining healthy relationships with the custodial parent and their children.</p>"
  }, {
    title: "Establishment & Enforcement of Support Obligations",
    text: "<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n      barriers in securing and retaining employment and provides the \n      opportunity to secure a livable wage. The EFP supports program  \n      participants through employment assistance, coaching, and training  \n       opportunities with the ultimate goal to assist fathers in improving \n      and maintaining healthy relationships with the custodial parent and their children.</p>"
  }, {
    title: "Empowering Fathers Program (EFP)",
    text: "<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n      barriers in securing and retaining employment and provides the \n      opportunity to secure a livable wage. The EFP supports program  \n      participants through employment assistance, coaching, and training  \n       opportunities with the ultimate goal to assist fathers in improving \n      and maintaining healthy relationships with the custodial parent and their children.</p>"
  }]
};
BorderedAccordion.parameters = {
  ...BorderedAccordion.parameters,
  docs: {
    ...BorderedAccordion.parameters?.docs,
    source: {
      originalSource: "args => meckAccordion({\n  ...args\n})",
      ...BorderedAccordion.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["BorderedAccordion"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "BorderedAccordion", 0, /* binding */ BorderedAccordion,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/highlight/highlight.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const colors=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"highlight",template:"@atoms/highlight/highlight.twig"},schema:{title:"Highlight",type:"object",required:["color"],properties:{color:{title:"Color",type:["string","null"],enum:colors.highlight.enum,enumNames:colors.highlight.enumNames}}},uiSchema:{color:colors.highlight.uiSchema},renderPreprocess:{}};

/***/ }),

/***/ "./components/atoms/text/text.component.js":
/***/ (function(module) {

module.exports={datum:{id:"text",template:"@atoms/text/text.twig"},schema:{title:"Text",type:"object",required:[],properties:{text:{title:"Text",description:"",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"simple",allowed_formats:["plain_text","simple","filtered_html","full_html"]}}}}},uiSchema:{text:{"ui:field":"rich_text"}},renderPreprocess:{text:{$plugins:{$plugin:"rich_text"}}}};const simpleOnly=JSON.parse(JSON.stringify(module.exports));simpleOnly.schema.properties.text.$filters.$vars.default_format="simple",simpleOnly.schema.properties.text.$filters.$vars.allowed_formats=["simple"],module.exports.simpleOnly=simpleOnly;

/***/ }),

/***/ "./components/molecules/accordion/accordion.js":
/***/ (function(__unused_webpack_module, __unused_webpack___webpack_exports__, __webpack_require__) {

"use strict";
/* harmony import */ var uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/uswds/src/js/components/accordion.js");
/* harmony import */ var uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0__);
Drupal.behaviors.meckAccordion={attach(){uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0___default().on()}};

/***/ }),

/***/ "./components/organisms/meck-accordion/meck-accordion.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const text=(__webpack_require__("./components/atoms/text/text.component.js").simpleOnly),highlight=__webpack_require__("./components/atoms/highlight/highlight.component.js"),details=JSON.parse(JSON.stringify(text)).schema.properties.text;details.title="Details",module.exports={datum:{id:"meck-accordion",template:"@organisms/meck-accordion/meck-accordion.twig"},wQ:{title:"Accordion",description:"",type:"object",required:[],properties:{heading:{title:"Title tag",type:"string",default:"3",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},displayHeading:{title:"Title tag style",description:"Select a heading type if you want to display this heading with a different style from the current heading type",type:"string",default:"3",enum:["1","2","3","4","5","6"],enumNames:["H1","H2","H3","H4","H5","H6"]},header:{title:"Title",type:"string"},highlight:{title:"Highlight",type:["string","null"],enum:highlight.schema.properties.color.enum,enumNames:highlight.schema.properties.color.enumNames,default:highlight.schema.properties.color.enum[0]},subitems:{title:"Accordion Items",description:"Items to show in the accordion.",type:"array",minItems:1,items:{type:"object",required:[],properties:{title:{title:"Title",type:"string",description:"The item title."},text:details}}}}},uiSchema:{subitems:{items:{text:text.uiSchema.text}},highlight:highlight.uiSchema.color},renderPreprocess:{subitems:{items:{text:text.renderPreprocess.text}}}};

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

/***/ "./node_modules/element-closest/element-closest.js":
/***/ (function() {

// element-closest | CC0-1.0 | github.com/jonathantneal/closest

(function (ElementProto) {
	if (typeof ElementProto.matches !== 'function') {
		ElementProto.matches = ElementProto.msMatchesSelector || ElementProto.mozMatchesSelector || ElementProto.webkitMatchesSelector || function matches(selector) {
			var element = this;
			var elements = (element.document || element.ownerDocument).querySelectorAll(selector);
			var index = 0;

			while (elements[index] && elements[index] !== element) {
				++index;
			}

			return Boolean(elements[index]);
		};
	}

	if (typeof ElementProto.closest !== 'function') {
		ElementProto.closest = function closest(selector) {
			var element = this;

			while (element && element.nodeType === 1) {
				if (element.matches(selector)) {
					return element;
				}

				element = element.parentNode;
			}

			return null;
		};
	}
})(window.Element.prototype);


/***/ }),

/***/ "./node_modules/object-assign/index.js":
/***/ (function(module) {

"use strict";
/*
object-assign
(c) Sindre Sorhus
@license MIT
*/


/* eslint-disable no-unused-vars */
var getOwnPropertySymbols = Object.getOwnPropertySymbols;
var hasOwnProperty = Object.prototype.hasOwnProperty;
var propIsEnumerable = Object.prototype.propertyIsEnumerable;

function toObject(val) {
	if (val === null || val === undefined) {
		throw new TypeError('Object.assign cannot be called with null or undefined');
	}

	return Object(val);
}

function shouldUseNative() {
	try {
		if (!Object.assign) {
			return false;
		}

		// Detect buggy property enumeration order in older V8 versions.

		// https://bugs.chromium.org/p/v8/issues/detail?id=4118
		var test1 = new String('abc');  // eslint-disable-line no-new-wrappers
		test1[5] = 'de';
		if (Object.getOwnPropertyNames(test1)[0] === '5') {
			return false;
		}

		// https://bugs.chromium.org/p/v8/issues/detail?id=3056
		var test2 = {};
		for (var i = 0; i < 10; i++) {
			test2['_' + String.fromCharCode(i)] = i;
		}
		var order2 = Object.getOwnPropertyNames(test2).map(function (n) {
			return test2[n];
		});
		if (order2.join('') !== '0123456789') {
			return false;
		}

		// https://bugs.chromium.org/p/v8/issues/detail?id=3056
		var test3 = {};
		'abcdefghijklmnopqrst'.split('').forEach(function (letter) {
			test3[letter] = letter;
		});
		if (Object.keys(Object.assign({}, test3)).join('') !==
				'abcdefghijklmnopqrst') {
			return false;
		}

		return true;
	} catch (err) {
		// We don't expect any of the above to throw, but better to be safe.
		return false;
	}
}

module.exports = shouldUseNative() ? Object.assign : function (target, source) {
	var from;
	var to = toObject(target);
	var symbols;

	for (var s = 1; s < arguments.length; s++) {
		from = Object(arguments[s]);

		for (var key in from) {
			if (hasOwnProperty.call(from, key)) {
				to[key] = from[key];
			}
		}

		if (getOwnPropertySymbols) {
			symbols = getOwnPropertySymbols(from);
			for (var i = 0; i < symbols.length; i++) {
				if (propIsEnumerable.call(from, symbols[i])) {
					to[symbols[i]] = from[symbols[i]];
				}
			}
		}
	}

	return to;
};


/***/ }),

/***/ "./node_modules/receptor/behavior/index.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const assign = __webpack_require__("./node_modules/object-assign/index.js");
const delegate = __webpack_require__("./node_modules/receptor/delegate/index.js");
const delegateAll = __webpack_require__("./node_modules/receptor/delegateAll/index.js");

const DELEGATE_PATTERN = /^(.+):delegate\((.+)\)$/;
const SPACE = ' ';

const getListeners = function(type, handler) {
  var match = type.match(DELEGATE_PATTERN);
  var selector;
  if (match) {
    type = match[1];
    selector = match[2];
  }

  var options;
  if (typeof handler === 'object') {
    options = {
      capture: popKey(handler, 'capture'),
      passive: popKey(handler, 'passive')
    };
  }

  var listener = {
    selector: selector,
    delegate: (typeof handler === 'object')
      ? delegateAll(handler)
      : selector
        ? delegate(selector, handler)
        : handler,
    options: options
  };

  if (type.indexOf(SPACE) > -1) {
    return type.split(SPACE).map(function(_type) {
      return assign({type: _type}, listener);
    });
  } else {
    listener.type = type;
    return [listener];
  }
};

var popKey = function(obj, key) {
  var value = obj[key];
  delete obj[key];
  return value;
};

module.exports = function behavior(events, props) {
  const listeners = Object.keys(events)
    .reduce(function(memo, type) {
      var listeners = getListeners(type, events[type]);
      return memo.concat(listeners);
    }, []);

  return assign({
    add: function addBehavior(element) {
      listeners.forEach(function(listener) {
        element.addEventListener(
          listener.type,
          listener.delegate,
          listener.options
        );
      });
    },
    remove: function removeBehavior(element) {
      listeners.forEach(function(listener) {
        element.removeEventListener(
          listener.type,
          listener.delegate,
          listener.options
        );
      });
    }
  }, props);
};


/***/ }),

/***/ "./node_modules/receptor/compose/index.js":
/***/ (function(module) {

module.exports = function compose(functions) {
  return function(e) {
    return functions.some(function(fn) {
      return fn.call(this, e) === false;
    }, this);
  };
};


/***/ }),

/***/ "./node_modules/receptor/delegate/index.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

// polyfill Element.prototype.closest
__webpack_require__("./node_modules/element-closest/element-closest.js");

module.exports = function delegate(selector, fn) {
  return function delegation(event) {
    var target = event.target.closest(selector);
    if (target) {
      return fn.call(target, event);
    }
  }
};


/***/ }),

/***/ "./node_modules/receptor/delegateAll/index.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const delegate = __webpack_require__("./node_modules/receptor/delegate/index.js");
const compose = __webpack_require__("./node_modules/receptor/compose/index.js");

const SPLAT = '*';

module.exports = function delegateAll(selectors) {
  const keys = Object.keys(selectors)

  // XXX optimization: if there is only one handler and it applies to
  // all elements (the "*" CSS selector), then just return that
  // handler
  if (keys.length === 1 && keys[0] === SPLAT) {
    return selectors[SPLAT];
  }

  const delegates = keys.reduce(function(memo, selector) {
    memo.push(delegate(selector, selectors[selector]));
    return memo;
  }, []);
  return compose(delegates);
};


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

/***/ "./components/organisms/meck-accordion/meck-accordion.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/text/text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/templates/section/one/_one.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"b0a56f7fada5982bca46c6bb31f81b9c8b846421dee0bbe0fa4ec0cea991c6f593c36127c4851e6a127be07a6fd44d49d5cf05fd9ab792fd7e2e6331231afa23","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"defbbf73a194b63627d7f9631f03d7897d6a57129138e9d6a7cd9e487fa5f205aafbee6ef91887f7cdfabf61f5c07931c10d433674d696460883f18d957b7bbb"}],"position":{"start":0,"end":48}},"position":{"start":0,"end":48}},{"type":"raw","value":"\n","position":{"start":49,"end":50}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"column_one_content","position":{"start":50,"end":80},"output":[{"type":"raw","value":"  ","position":{"start":81,"end":83}},{"type":"output","position":{"start":83,"end":121},"stack":[{"type":"Twig.expression.type._function","position":{"start":83,"end":121},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":83,"end":121}},{"type":"Twig.expression.type.string","value":"meck/accordion","position":{"start":83,"end":121}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":83,"end":121},"expression":false}]}]},{"type":"raw","value":"\n  ","position":{"start":121,"end":124}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"accordion_id","expression":[{"type":"Twig.expression.type.variable","value":"header","match":["header"]},{"type":"Twig.expression.type.filter","value":"clean_class","match":["|clean_class","clean_class"]},{"type":"Twig.expression.type.string","value":"-"},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type._function","fn":"random","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.number","value":100,"match":["100",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.number","value":1000,"match":["1000",null]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.operator.binary","value":"~","precidence":6,"associativity":"leftToRight","operator":"~"}],"position":{"start":124,"end":188}},"position":{"start":124,"end":188}},{"type":"raw","value":"  <div class=\"meckco-accordion\">\n    <div class=\"desktop:grid-col-10 accordion-content\">\n      <div class=\"accordion__header meckco-highlight ","position":{"start":189,"end":331}},{"type":"output","position":{"start":331,"end":346},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":331,"end":346}}]},{"type":"raw","value":"\">\n        ","position":{"start":346,"end":357}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.variable","value":"heading","match":["heading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"3"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"displayHeading"},{"type":"Twig.expression.type.variable","value":"displayHeading","match":["displayHeading"]},{"type":"Twig.expression.type.filter","value":"default","match":["|default","default"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.string","value":"3"},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"header","match":["header"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":357,"end":507}},"position":{"start":357,"end":507}},{"type":"raw","value":"      </div>\n      <div class=\"usa-accordion\" ","position":{"start":508,"end":554}},{"type":"output","position":{"start":554,"end":607},"stack":[{"type":"Twig.expression.type.variable","value":"multiselectable","match":["multiselectable"],"position":{"start":554,"end":607}},{"type":"Twig.expression.type.string","value":"aria-multiselectable=\"false\"","position":{"start":554,"end":607}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":554,"end":607},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n        ","position":{"start":607,"end":617}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"subitems","match":["subitems"]}],"position":{"start":617,"end":643},"output":[{"type":"raw","value":"          <h4 class=\"usa-accordion__heading\">\n            <button class=\"usa-accordion__button\" aria-controls=","position":{"start":644,"end":754}},{"type":"output","position":{"start":754,"end":772},"stack":[{"type":"Twig.expression.type.variable","value":"accordion_id","match":["accordion_id"],"position":{"start":754,"end":772}}]},{"type":"raw","value":"-","position":{"start":772,"end":773}},{"type":"output","position":{"start":773,"end":789},"stack":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"],"position":{"start":773,"end":789}},{"type":"Twig.expression.type.key.period","position":{"start":773,"end":789},"key":"index"}]},{"type":"raw","value":" >\n              ","position":{"start":789,"end":806}},{"type":"output","position":{"start":806,"end":822},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":806,"end":822}},{"type":"Twig.expression.type.key.period","position":{"start":806,"end":822},"key":"title"}]},{"type":"raw","value":"\n            </button>\n          </h4>\n          <div id=","position":{"start":822,"end":879}},{"type":"output","position":{"start":879,"end":897},"stack":[{"type":"Twig.expression.type.variable","value":"accordion_id","match":["accordion_id"],"position":{"start":879,"end":897}}]},{"type":"raw","value":"-","position":{"start":897,"end":898}},{"type":"output","position":{"start":898,"end":914},"stack":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"],"position":{"start":898,"end":914}},{"type":"Twig.expression.type.key.period","position":{"start":898,"end":914},"key":"index"}]},{"type":"raw","value":" class=\"usa-accordion__content usa-prose\" hidden>\n            ","position":{"start":914,"end":976}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"b3b14f0aad7bd5493476c9581988398419130b28b34576622283ab3d580a2835637079e4c01f53f759967fa548fa7ac9d81b5677c1d26d711b384adefe818017"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.variable","value":"item","match":["item"]},{"type":"Twig.expression.type.key.period","key":"text"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":976,"end":1042}},"position":{"start":976,"end":1042}},{"type":"raw","value":"          </div>\n        ","position":{"start":1043,"end":1068}}]},"position":{"open":{"start":617,"end":643},"close":{"start":1068,"end":1080}}},{"type":"raw","value":"      </div>\n    </div>\n  </div>\n","position":{"start":1081,"end":1114}}]},"position":{"open":{"start":50,"end":80},"close":{"start":1114,"end":1128}}}],"allowInlineIncludes":true,"rethrow":true});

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

/***/ "./node_modules/uswds/src/js/components/accordion.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const select = __webpack_require__("./node_modules/uswds/src/js/utils/select.js");
const behavior = __webpack_require__("./node_modules/uswds/src/js/utils/behavior.js");
const toggle = __webpack_require__("./node_modules/uswds/src/js/utils/toggle.js");
const isElementInViewport = __webpack_require__("./node_modules/uswds/src/js/utils/is-in-viewport.js");
const { CLICK } = __webpack_require__("./node_modules/uswds/src/js/events.js");
const { prefix: PREFIX } = __webpack_require__("./node_modules/uswds/src/js/config.js");

const ACCORDION = `.${PREFIX}-accordion, .${PREFIX}-accordion--bordered`;
const BUTTON = `.${PREFIX}-accordion__button[aria-controls]`;
const EXPANDED = "aria-expanded";
const MULTISELECTABLE = "aria-multiselectable";

/**
 * Get an Array of button elements belonging directly to the given
 * accordion element.
 * @param {HTMLElement} accordion
 * @return {array<HTMLButtonElement>}
 */
const getAccordionButtons = (accordion) => {
  const buttons = select(BUTTON, accordion);

  return buttons.filter((button) => button.closest(ACCORDION) === accordion);
};

/**
 * Toggle a button's "pressed" state, optionally providing a target
 * state.
 *
 * @param {HTMLButtonElement} button
 * @param {boolean?} expanded If no state is provided, the current
 * state will be toggled (from false to true, and vice-versa).
 * @return {boolean} the resulting state
 */
const toggleButton = (button, expanded) => {
  const accordion = button.closest(ACCORDION);
  let safeExpanded = expanded;

  if (!accordion) {
    throw new Error(`${BUTTON} is missing outer ${ACCORDION}`);
  }

  safeExpanded = toggle(button, expanded);

  // XXX multiselectable is opt-in, to preserve legacy behavior
  const multiselectable = accordion.getAttribute(MULTISELECTABLE) === "true";

  if (safeExpanded && !multiselectable) {
    getAccordionButtons(accordion).forEach((other) => {
      if (other !== button) {
        toggle(other, false);
      }
    });
  }
};

/**
 * @param {HTMLButtonElement} button
 * @return {boolean} true
 */
const showButton = (button) => toggleButton(button, true);

/**
 * @param {HTMLButtonElement} button
 * @return {boolean} false
 */
const hideButton = (button) => toggleButton(button, false);

const accordion = behavior(
  {
    [CLICK]: {
      [BUTTON](event) {
        event.preventDefault();

        toggleButton(this);

        if (this.getAttribute(EXPANDED) === "true") {
          // We were just expanded, but if another accordion was also just
          // collapsed, we may no longer be in the viewport. This ensures
          // that we are still visible, so the user isn't confused.
          if (!isElementInViewport(this)) this.scrollIntoView();
        }
      },
    },
  },
  {
    init(root) {
      select(BUTTON, root).forEach((button) => {
        const expanded = button.getAttribute(EXPANDED) === "true";
        toggleButton(button, expanded);
      });
    },
    ACCORDION,
    BUTTON,
    show: showButton,
    hide: hideButton,
    toggle: toggleButton,
    getButtons: getAccordionButtons,
  }
);

module.exports = accordion;


/***/ }),

/***/ "./node_modules/uswds/src/js/config.js":
/***/ (function(module) {

module.exports = {
  prefix: "usa",
};


/***/ }),

/***/ "./node_modules/uswds/src/js/events.js":
/***/ (function(module) {

module.exports = {
  // This used to be conditionally dependent on whether the
  // browser supported touch events; if it did, `CLICK` was set to
  // `touchstart`.  However, this had downsides:
  //
  // * It pre-empted mobile browsers' default behavior of detecting
  //   whether a touch turned into a scroll, thereby preventing
  //   users from using some of our components as scroll surfaces.
  //
  // * Some devices, such as the Microsoft Surface Pro, support *both*
  //   touch and clicks. This meant the conditional effectively dropped
  //   support for the user's mouse, frustrating users who preferred
  //   it on those systems.
  CLICK: "click",
};


/***/ }),

/***/ "./node_modules/uswds/src/js/utils/behavior.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const assign = __webpack_require__("./node_modules/object-assign/index.js");
const Behavior = __webpack_require__("./node_modules/receptor/behavior/index.js");

/**
 * @name sequence
 * @param {...Function} seq an array of functions
 * @return { closure } callHooks
 */
// We use a named function here because we want it to inherit its lexical scope
// from the behavior props object, not from the module
const sequence = (...seq) =>
  function callHooks(target = document.body) {
    seq.forEach((method) => {
      if (typeof this[method] === "function") {
        this[method].call(this, target);
      }
    });
  };

/**
 * @name behavior
 * @param {object} events
 * @param {object?} props
 * @return {receptor.behavior}
 */
module.exports = (events, props) =>
  Behavior(
    events,
    assign(
      {
        on: sequence("init", "add"),
        off: sequence("teardown", "remove"),
      },
      props
    )
  );


/***/ }),

/***/ "./node_modules/uswds/src/js/utils/is-in-viewport.js":
/***/ (function(module) {

// https://stackoverflow.com/a/7557433
function isElementInViewport(
  el,
  win = window,
  docEl = document.documentElement
) {
  const rect = el.getBoundingClientRect();

  return (
    rect.top >= 0 &&
    rect.left >= 0 &&
    rect.bottom <= (win.innerHeight || docEl.clientHeight) &&
    rect.right <= (win.innerWidth || docEl.clientWidth)
  );
}

module.exports = isElementInViewport;


/***/ }),

/***/ "./node_modules/uswds/src/js/utils/select.js":
/***/ (function(module) {

/**
 * @name isElement
 * @desc returns whether or not the given argument is a DOM element.
 * @param {any} value
 * @return {boolean}
 */
const isElement = (value) =>
  value && typeof value === "object" && value.nodeType === 1;

/**
 * @name select
 * @desc selects elements from the DOM by class selector or ID selector.
 * @param {string} selector - The selector to traverse the DOM with.
 * @param {Document|HTMLElement?} context - The context to traverse the DOM
 *   in. If not provided, it defaults to the document.
 * @return {HTMLElement[]} - An array of DOM nodes or an empty array.
 */
module.exports = (selector, context) => {
  if (typeof selector !== "string") {
    return [];
  }

  if (!context || !isElement(context)) {
    context = window.document; // eslint-disable-line no-param-reassign
  }

  const selection = context.querySelectorAll(selector);
  return Array.prototype.slice.call(selection);
};


/***/ }),

/***/ "./node_modules/uswds/src/js/utils/toggle.js":
/***/ (function(module) {

const EXPANDED = "aria-expanded";
const CONTROLS = "aria-controls";
const HIDDEN = "hidden";

module.exports = (button, expanded) => {
  let safeExpanded = expanded;

  if (typeof safeExpanded !== "boolean") {
    safeExpanded = button.getAttribute(EXPANDED) === "false";
  }

  button.setAttribute(EXPANDED, safeExpanded);

  const id = button.getAttribute(CONTROLS);
  const controls = document.getElementById(id);
  if (!controls) {
    throw new Error(`No toggle target found with id: "${id}"`);
  }

  if (safeExpanded) {
    controls.removeAttribute(HIDDEN);
  } else {
    controls.setAttribute(HIDDEN, "");
  }

  return safeExpanded;
};


/***/ })

}]);
//# sourceMappingURL=organisms-meck-accordion-meck-accordion-stories.e9a7123b.iframe.bundle.js.map