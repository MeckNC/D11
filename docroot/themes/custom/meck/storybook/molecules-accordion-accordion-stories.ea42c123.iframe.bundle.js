(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7306],{

/***/ "./components/molecules/accordion/accordion.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _accordion_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/molecules/accordion/accordion.twig");
/* harmony import */ var _accordion_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_accordion_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _accordion_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/molecules/accordion/accordion.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var _accordion__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./components/molecules/accordion/accordion.js");




let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_accordion_component__WEBPACK_IMPORTED_MODULE_1__/* .schema */ .wQ);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Molecules/Accordion",
  component: "Accordion",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Accordion component

Source: https://designsystem.digital.gov/components/accordion/
`
      }
    }
  }
});
const BorderlessAccordion = a => _accordion_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
BorderlessAccordion.args = {
  items: [{
    title: "First Amendment",
    text: {
      value: "Congress shall make no law respecting an establishment of religion, or\n      prohibiting the free exercise thereof; or abridging the freedom of speech,\n      or of the press; or the right of the people peaceably to assemble, and to\n      petition the Government for a redress of grievances."
    },
    id: "a1",
    default_open: !1
  }, {
    title: "Second Amendment",
    text: {
      value: "A well regulated Militia, being necessary to the security of a free State,\n      the right of the people to keep and bear Arms, shall not be infringed."
    },
    id: "a2",
    default_open: !1
  }, {
    title: "Third Amendment",
    text: {
      value: "No Soldier shall, in time of peace be quartered in any house, without the\n      consent of the Owner, nor in time of war, but in a manner to be prescribed\n      by law."
    },
    id: "a3",
    default_open: !1
  }, {
    title: "Fourth Amendment",
    text: {
      value: "The right of the people to be secure in their persons, houses, papers, and effects, against unreasonable searches and seizures, shall not be violated, and no Warrants shall issue, but upon probable cause, supported by Oath or affirmation, and particularly describing the place to be searched, and the persons or things to be seized."
    },
    id: "a4",
    default_open: !1
  }]
};
const BorderedAccordion = a => _accordion_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
BorderedAccordion.args = {
  items: [{
    title: "First Amendment",
    text: {
      value: "Congress shall make no law respecting an establishment of religion, or\n      prohibiting the free exercise thereof; or abridging the freedom of speech,\n      or of the press; or the right of the people peaceably to assemble, and to\n      petition the Government for a redress of grievances."
    },
    id: "b1",
    default_open: !1
  }, {
    title: "Second Amendment",
    text: {
      value: "A well regulated Militia, being necessary to the security of a free State,\n      the right of the people to keep and bear Arms, shall not be infringed."
    },
    id: "b2",
    default_open: !1
  }, {
    title: "Third Amendment",
    text: {
      value: "No Soldier shall, in time of peace be quartered in any house, without the\n      consent of the Owner, nor in time of war, but in a manner to be prescribed\n      by law."
    },
    id: "b3",
    default_open: !1
  }, {
    title: "Fourth Amendment",
    text: {
      value: "The right of the people to be secure in their persons, houses, papers, and effects, against unreasonable searches and seizures, shall not be violated, and no Warrants shall issue, but upon probable cause, supported by Oath or affirmation, and particularly describing the place to be searched, and the persons or things to be seized."
    },
    id: "b4",
    default_open: !1
  }],
  bordered: !0
};
const MultiselectableAccordion = a => _accordion_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
MultiselectableAccordion.args = {
  items: [{
    title: "First Amendment",
    text: {
      value: "Congress shall make no law respecting an establishment of religion, or\n      prohibiting the free exercise thereof; or abridging the freedom of speech,\n      or of the press; or the right of the people peaceably to assemble, and to\n      petition the Government for a redress of grievances."
    },
    id: "c1",
    default_open: !1
  }, {
    title: "Second Amendment",
    text: {
      value: "A well regulated Militia, being necessary to the security of a free State,\n      the right of the people to keep and bear Arms, shall not be infringed."
    },
    id: "c2",
    default_open: !1
  }, {
    title: "Third Amendment",
    text: {
      value: "No Soldier shall, in time of peace be quartered in any house, without the\n      consent of the Owner, nor in time of war, but in a manner to be prescribed\n      by law."
    },
    id: "c3",
    default_open: !1
  }, {
    title: "Fourth Amendment",
    text: {
      value: "The right of the people to be secure in their persons, houses, papers, and effects, against unreasonable searches and seizures, shall not be violated, and no Warrants shall issue, but upon probable cause, supported by Oath or affirmation, and particularly describing the place to be searched, and the persons or things to be seized."
    },
    id: "c4",
    default_open: !1
  }],
  multiselectable: !0
};
BorderlessAccordion.parameters = {
  ...BorderlessAccordion.parameters,
  docs: {
    ...BorderlessAccordion.parameters?.docs,
    source: {
      originalSource: "args => accordion({\n  ...args\n})",
      ...BorderlessAccordion.parameters?.docs?.source
    }
  }
};
BorderedAccordion.parameters = {
  ...BorderedAccordion.parameters,
  docs: {
    ...BorderedAccordion.parameters?.docs,
    source: {
      originalSource: "args => accordion({\n  ...args\n})",
      ...BorderedAccordion.parameters?.docs?.source
    }
  }
};
MultiselectableAccordion.parameters = {
  ...MultiselectableAccordion.parameters,
  docs: {
    ...MultiselectableAccordion.parameters?.docs,
    source: {
      originalSource: "args => accordion({\n  ...args\n})",
      ...MultiselectableAccordion.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["BorderlessAccordion","BorderedAccordion","MultiselectableAccordion"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "BorderedAccordion", 0, /* binding */ BorderedAccordion,
/* harmony export */   "BorderlessAccordion", 0, /* binding */ BorderlessAccordion,
/* harmony export */   "MultiselectableAccordion", 0, /* binding */ MultiselectableAccordion,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


/***/ }),

/***/ "./components/molecules/accordion/accordion.component.js":
/***/ (function(module) {

module.exports={datum:{id:"accordion",template:"@molecules/accordion/accordion.twig"},wQ:{title:"Accordion",description:"An accordion is a list of headers that hide or reveal additional content when selected.",type:"object",required:[],properties:{items:{title:"Accordion Items",description:"Items to show in the accordion.",type:"array",minItems:1,items:{type:"object",required:["id"],properties:{title:{title:"Title",type:"string",description:"The item title."},text:{title:"Text",format:"rich_text",description:"The item content.",type:"object",properties:{format:{type:"string"},value:{type:"string"}},$filters:{$func:"rich_text",$vars:{default_format:"rich_text",allowed_formats:["simple"]}}},id:{title:"ID",type:"string",description:"The item id."},default_open:{title:"Default Open",description:"Have the section open by default at page load",type:"boolean",format:"checkbox",default:!1}}}},bordered:{title:"Bordered",description:"Display a border around accordion content.",type:"boolean",default:!1},multiselectable:{title:"Multiselectable",description:"Multiselectable accordion group",type:"boolean",default:!1}}},uiSchema:{items:{items:{text:{"ui:field":"rich_text"}}}},renderPreprocess:{items:{text:{$plugins:{$plugin:"rich_text"}}}}};

/***/ }),

/***/ "./components/molecules/accordion/accordion.js":
/***/ (function(__unused_webpack_module, __unused_webpack___webpack_exports__, __webpack_require__) {

"use strict";
/* harmony import */ var uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/uswds/src/js/components/accordion.js");
/* harmony import */ var uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0__);
Drupal.behaviors.meckAccordion={attach(){uswds_src_js_components_accordion__WEBPACK_IMPORTED_MODULE_0___default().on()}};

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

/***/ "./components/molecules/accordion/accordion.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"4713f411d51e43a276a7fade1c80fa32025f7570f3f1b850c2d6a6078bf8a8890474cd630641ec6c754ca570deceeae20db64c676f05ed70e3cf5e7c351bdf3a","data":[{"type":"raw","value":"<div class=\"usa-accordion ","position":{"start":0,"end":26}},{"type":"output","position":{"start":26,"end":65},"stack":[{"type":"Twig.expression.type.variable","value":"bordered","match":["bordered"],"position":{"start":26,"end":65}},{"type":"Twig.expression.type.string","value":"usa-accordion--bordered","position":{"start":26,"end":65}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":26,"end":65},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" ","position":{"start":65,"end":67}},{"type":"output","position":{"start":67,"end":117},"stack":[{"type":"Twig.expression.type.variable","value":"multiselectable","match":["multiselectable"],"position":{"start":67,"end":117}},{"type":"Twig.expression.type.string","value":"aria-multiselectable=\"true\"","position":{"start":67,"end":117}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":67,"end":117},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n  ","position":{"start":117,"end":121}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"items","match":["items"]}],"position":{"start":121,"end":144},"output":[{"type":"raw","value":"    <!-- Use the accurate heading level to maintain the document outline -->\n    <h4 class=\"usa-accordion__heading\">\n      <button class=\"usa-accordion__button\"\n        aria-expanded=\"","position":{"start":145,"end":329}},{"type":"output","position":{"start":329,"end":350},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":329,"end":350}},{"type":"Twig.expression.type.key.period","position":{"start":329,"end":350},"key":"default_open"}]},{"type":"raw","value":"\" aria-controls=\"","position":{"start":350,"end":367}},{"type":"output","position":{"start":367,"end":380},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":367,"end":380}},{"type":"Twig.expression.type.key.period","position":{"start":367,"end":380},"key":"id"}]},{"type":"raw","value":"\">\n        ","position":{"start":380,"end":391}},{"type":"output","position":{"start":391,"end":407},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":391,"end":407}},{"type":"Twig.expression.type.key.period","position":{"start":391,"end":407},"key":"title"}]},{"type":"raw","value":"\n      </button>\n    </h4>\n    <div id=\"","position":{"start":407,"end":447}},{"type":"output","position":{"start":447,"end":460},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":447,"end":460}},{"type":"Twig.expression.type.key.period","position":{"start":447,"end":460},"key":"id"}]},{"type":"raw","value":"\" class=\"usa-accordion__content usa-prose\" hidden>\n      ","position":{"start":460,"end":517}},{"type":"output","position":{"start":517,"end":538},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":517,"end":538}},{"type":"Twig.expression.type.key.period","position":{"start":517,"end":538},"key":"text"},{"type":"Twig.expression.type.key.period","position":{"start":517,"end":538},"key":"value"}]},{"type":"raw","value":"\n    </div>\n  ","position":{"start":538,"end":552}}]},"position":{"open":{"start":121,"end":144},"close":{"start":552,"end":564}}},{"type":"raw","value":"</div>\n","position":{"start":565,"end":565}}],"allowInlineIncludes":true,"rethrow":true});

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
//# sourceMappingURL=molecules-accordion-accordion-stories.ea42c123.iframe.bundle.js.map