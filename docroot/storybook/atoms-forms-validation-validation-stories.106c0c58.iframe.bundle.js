(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[2985],{

/***/ "./components/atoms/forms/validation/validation.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
// ESM COMPAT FLAG
__webpack_require__.r(__webpack_exports__);

// EXPORTS
__webpack_require__.d(__webpack_exports__, {
  Validation: function() { return /* binding */ Validation; },
  __namedExportsOrder: function() { return /* binding */ __namedExportsOrder; },
  "default": function() { return /* binding */ validation_stories; }
});

// EXTERNAL MODULE: ./components/atoms/forms/validation/validation.twig
var validation = __webpack_require__("./components/atoms/forms/validation/validation.twig");
var validation_default = /*#__PURE__*/__webpack_require__.n(validation);
// EXTERNAL MODULE: ./components/atoms/forms/validation/validation.component.js
var validation_component = __webpack_require__("./components/atoms/forms/validation/validation.component.js");
// EXTERNAL MODULE: ./utils/schemaToArgs.js
var schemaToArgs = __webpack_require__("./utils/schemaToArgs.js");
// EXTERNAL MODULE: ./node_modules/uswds/src/js/components/validator.js
var validator = __webpack_require__("./node_modules/uswds/src/js/components/validator.js");
var validator_default = /*#__PURE__*/__webpack_require__.n(validator);
;// ./components/atoms/forms/validation/validation.js
Drupal.behaviors.meckValidation={attach(){validator_default().on()}};
;// ./components/atoms/forms/validation/validation.stories.js




let controlArgs = (0,schemaToArgs/* default */.A)(validation_component/* schema */.w);
/* harmony default export */ var validation_stories = ({
  title: "USWDS/Atoms/Forms/Validation",
  component: "Validation",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Validation component

Source: https://designsystem.digital.gov/components/validation/
`
      }
    }
  },
  argTypes: controlArgs
});
const Validation = a => validation_default()({
  ...a
});
Validation.args = {
  legend: {
    text: "Enter a code",
    size: "large"
  },
  label: {
    text: "Code",
    id: "code"
  },
  inputBox: {
    name: "code",
    id: "code",
    type: "text",
    dataValidate: {
      uppercase: "[A-Z]",
      numerical: "d",
      element: "#validate-code"
    }
  },
  checklist: [{
    dataValidator: "uppercase",
    text: "Use at least one uppercase character"
  }, {
    dataValidator: "numerical",
    text: "Use at least one number"
  }]
};
Validation.parameters = {
  ...Validation.parameters,
  docs: {
    ...Validation.parameters?.docs,
    source: {
      originalSource: "args => validation({\n  ...args\n})",
      ...Validation.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Validation"];

/***/ }),

/***/ "./components/atoms/forms/form-element/form-label.component.js":
/***/ (function(module) {

module.exports={datum:{id:"form-label",template:"@atoms/forms/form-element/form-label.twig"},schema:{title:"Form label",description:"Label for form element",type:"object",required:["id","text"],properties:{id:{title:"ID",description:"The ID of the form element that this label is for",type:"string"},text:{title:"Text",description:"Label text",type:"string"},description:{title:"Description",description:"Description text",type:"string"},error:{title:"Error",type:"boolean",format:"checkbox",default:!1},classNames:{title:"Class names",description:"Additional class names for the label",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/form-legend.component.js":
/***/ (function(module) {

module.exports={datum:{id:"form-legend",template:"@atoms/forms/form-element/form-legend.twig"},schema:{title:"Form legend",description:"Legend for fieldset",type:"object",required:["text"],properties:{text:{title:"Text",description:"Legend text",type:"string"},classNames:{title:"Class names",description:"Additional class names for the label",type:"string"},size:{title:"Size",type:"string",default:"",enum:["","large"],enumNames:["Default","Large"]}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/input-box.component.js":
/***/ (function(module) {

module.exports={datum:{id:"input-box",template:"@atoms/forms/form-element/input-box.twig"},schema:{title:"Basic input box",description:"A basic input box that is almost always not supposed to be used alone",type:"object",required:["type"],properties:{id:{title:"ID",type:"string"},name:{title:"Name",type:"string"},value:{title:"Value",description:"Value",type:"string"},type:{title:"Type",type:"string",description:"Type of the input.",default:"text",enum:["text","textarea","file","radio","range","search","email"],enumNames:["Text input","Textarea","File","Radio Button","Range","Search","Email"]},width:{title:"Width",description:"Specific width of input",type:"string",default:"",enum:["","2xs","xs","sm","md","lg","xl","2xl"],enumNames:["Default","2xs","xs","sm","md","lg","xl","2xl"]},focused:{title:"Focused",description:"Focused",type:"boolean",format:"checkbox",default:!1},minLength:{title:"Min Length",description:"Min Length",type:"number"},maxLength:{title:"Max Length",description:"Max Length",type:"number"},pattern:{title:"Regular expression pattern",type:"string"},inputMode:{title:"Data input mode",type:"string",default:"",enum:["","text","search","tel","url","email","numeric","decimal"],enumNames:["none","text","search","tel","url","email","numeric","decimal"]},classNames:{title:"Class names",description:"Additional class names for the input box",type:"string"},validationStatus:{title:"Validation status",type:"string",default:"",enum:["","error","success"],enumNames:["None","Error","Success"]},accepts:{title:"Accepted file types",description:"Accepted file types",type:"string"},multiple:{title:"Multiple",type:"boolean",format:"checkbox",default:!1},disabled:{title:"Disabled",type:"boolean",format:"checkbox",default:!1},checked:{title:"Checked",type:"boolean",format:"checkbox",default:!1},radioButtonTile:{title:"Radio button tile",type:"boolean",format:"checkbox",default:!1},rangeSlider:{title:"rangeSlider",type:"object",required:["min","max","step"],properties:{min:{title:"Min",type:"number"},max:{title:"Min",type:"number"},step:{title:"Min",type:"number"}}},dataValidate:{title:"Data Validate",type:"object",required:["dataValidateElement"],properties:{uppercase:{title:"Data Validate Uppercase",type:"string"},numerical:{title:"Data Validate Numerical",type:"string"},element:{title:"Data Validate Element",type:"string"}}}}}};

/***/ }),

/***/ "./components/atoms/forms/validation/validation.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const inputbox=__webpack_require__("./components/atoms/forms/form-element/input-box.component.js"),legend=__webpack_require__("./components/atoms/forms/form-element/form-legend.component.js"),label=__webpack_require__("./components/atoms/forms/form-element/form-label.component.js");module.exports={datum:{id:"validation",template:"@atoms/forms/validation/validation.twig"},w:{title:"Validation",description:"Stating validation requirements up front, with live feedback, means users won\u2019t be left guessing.",type:"object",required:["inputBox"],properties:{legend:legend.schema,inputBox:inputbox.schema,label:label.schema,checklist:{title:"Checklist",type:"array",items:{title:"checklistitem",type:"object",required:["dataValidator","text"],properties:{dataValidator:{title:"Data Validator",type:"string"},text:{title:"Text",type:"string"}}}}}}};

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

/***/ "./components/atoms/forms/form-element/form-legend.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"e0531377f7652017dc912b3ea9eafa66a92c4877d705e5f8f8dd99a9738beb6fdd1a9aa009097650e66c9391f1581058e759353276e49d4f2fe24fa9ed3484d2","data":[{"type":"raw","value":"<legend class=\"usa-legend ","position":{"start":0,"end":26}},{"type":"output","position":{"start":26,"end":66},"stack":[{"type":"Twig.expression.type.variable","value":"size","match":["size"],"position":{"start":26,"end":66}},{"type":"Twig.expression.type.string","value":"large","position":{"start":26,"end":66}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":26,"end":66},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.string","value":"usa-legend--large","position":{"start":26,"end":66}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":26,"end":66},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"output","position":{"start":66,"end":82},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":66,"end":82}}]},{"type":"raw","value":"\">","position":{"start":82,"end":84}},{"type":"output","position":{"start":84,"end":94},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":84,"end":94}}]},{"type":"raw","value":"</legend>\n","position":{"start":94,"end":94}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/forms/validation/validation.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/forms/form-element/input-box.twig");

__webpack_require__("./components/atoms/forms/form-element/form-label.twig");

__webpack_require__("./components/atoms/forms/form-element/form-legend.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"bd28cc7f902135f004c6b05e7227c5ebbe03f0cf7238c334af0a76ab35c59779fc1e6f78a64c927f740e320345dc43f97b6989c8934c356ed940acca7285aed0","data":[{"type":"raw","value":"<fieldset class=\"usa-fieldset\">\n  ","position":{"start":0,"end":34}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"e0531377f7652017dc912b3ea9eafa66a92c4877d705e5f8f8dd99a9738beb6fdd1a9aa009097650e66c9391f1581058e759353276e49d4f2fe24fa9ed3484d2"}],"withStack":[{"type":"Twig.expression.type.variable","value":"legend","match":["legend"]}],"position":{"start":34,"end":104}},"position":{"start":34,"end":104}},{"type":"raw","value":"  <div class=\"usa-alert usa-alert--info usa-alert--validation\">\n    <div class=\"usa-alert__body\">\n      <h3 class=\"usa-alert__heading\">Code requirements</h3>\n      <ul class=\"usa-checklist\" id=\"validate-code\">\n        ","position":{"start":105,"end":323}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"item","expression":[{"type":"Twig.expression.type.variable","value":"checklist","match":["checklist"]}],"position":{"start":323,"end":350},"output":[{"type":"raw","value":"          <li class=\"usa-checklist__item\" data-validator=\"","position":{"start":351,"end":409}},{"type":"output","position":{"start":409,"end":433},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":409,"end":433}},{"type":"Twig.expression.type.key.period","position":{"start":409,"end":433},"key":"dataValidator"}]},{"type":"raw","value":"\">","position":{"start":433,"end":435}},{"type":"output","position":{"start":435,"end":450},"stack":[{"type":"Twig.expression.type.variable","value":"item","match":["item"],"position":{"start":435,"end":450}},{"type":"Twig.expression.type.key.period","position":{"start":435,"end":450},"key":"text"}]},{"type":"raw","value":"</li>\n        ","position":{"start":450,"end":464}}]},"position":{"open":{"start":323,"end":350},"close":{"start":464,"end":476}}},{"type":"raw","value":"      </ul>\n    </div>\n  </div>\n  ","position":{"start":477,"end":511}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"7d1a4092f48bd197a0a46a4784811c093df52bb3c6d0a720584fe870de786c131613adc04d64fea30bfbad7ca2bf98ad3f7db0571a18adf2c5511b1e74fc6fbb"}],"withStack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"]}],"position":{"start":511,"end":579}},"position":{"start":511,"end":579}},{"type":"raw","value":"  ","position":{"start":580,"end":582}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"d847c9fae78e3f5115f09e9d0391484a71ef1cc2a877337142a4b84d6f12357df2342913c2c2fe2b3dbca05f16b762e776ff7df41f87d6b1061cb3e165bd8378"}],"withStack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"]}],"position":{"start":582,"end":652}},"position":{"start":582,"end":652}},{"type":"raw","value":"</fieldset>\n","position":{"start":653,"end":653}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./node_modules/uswds/src/js/components/validator.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const behavior = __webpack_require__("./node_modules/uswds/src/js/utils/behavior.js");
const validate = __webpack_require__("./node_modules/uswds/src/js/utils/validate-input.js");

function change() {
  validate(this);
}

const validator = behavior({
  "keyup change": {
    "input[data-validation-element]": change,
  },
});

module.exports = validator;


/***/ }),

/***/ "./node_modules/uswds/src/js/config.js":
/***/ (function(module) {

module.exports = {
  prefix: "usa",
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

/***/ "./node_modules/uswds/src/js/utils/validate-input.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const { prefix: PREFIX } = __webpack_require__("./node_modules/uswds/src/js/config.js");

const CHECKED = "aria-checked";
const CHECKED_CLASS = `${PREFIX}-checklist__item--checked`;

module.exports = function validate(el) {
  const id = el.dataset.validationElement;
  const checkList =
    id.charAt(0) === "#"
      ? document.querySelector(id)
      : document.getElementById(id);

  if (!checkList) {
    throw new Error(`No validation element found with id: "${id}"`);
  }

  Object.entries(el.dataset).forEach(([key, value]) => {
    if (key.startsWith("validate")) {
      const validatorName = key.substr("validate".length).toLowerCase();
      const validatorPattern = new RegExp(value);
      const validatorSelector = `[data-validator="${validatorName}"]`;
      const validatorCheckbox = checkList.querySelector(validatorSelector);

      if (!validatorCheckbox) {
        throw new Error(`No validator checkbox found for: "${validatorName}"`);
      }

      const checked = validatorPattern.test(el.value);
      validatorCheckbox.classList.toggle(CHECKED_CLASS, checked);
      validatorCheckbox.setAttribute(CHECKED, checked);
    }
  });
};


/***/ })

}]);
//# sourceMappingURL=atoms-forms-validation-validation-stories.106c0c58.iframe.bundle.js.map