(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[7175],{

/***/ "./components/atoms/table/table.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
// ESM COMPAT FLAG
__webpack_require__.r(__webpack_exports__);

// EXPORTS
__webpack_require__.d(__webpack_exports__, {
  BorderlessTable: function() { return /* binding */ BorderlessTable; },
  ScrollableTable: function() { return /* binding */ ScrollableTable; },
  SortableTable: function() { return /* binding */ SortableTable; },
  StackedTable: function() { return /* binding */ StackedTable; },
  StackedTableWithHeader: function() { return /* binding */ StackedTableWithHeader; },
  Table: function() { return /* binding */ Table; },
  __namedExportsOrder: function() { return /* binding */ __namedExportsOrder; },
  "default": function() { return /* binding */ table_stories; }
});

// EXTERNAL MODULE: ./components/atoms/table/table.twig
var table = __webpack_require__("./components/atoms/table/table.twig");
var table_default = /*#__PURE__*/__webpack_require__.n(table);
// EXTERNAL MODULE: ./components/atoms/table/table.component.js
var table_component = __webpack_require__("./components/atoms/table/table.component.js");
// EXTERNAL MODULE: ./utils/schemaToArgs.js
var schemaToArgs = __webpack_require__("./utils/schemaToArgs.js");
// EXTERNAL MODULE: ./node_modules/uswds/src/js/components/table.js
var components_table = __webpack_require__("./node_modules/uswds/src/js/components/table.js");
var components_table_default = /*#__PURE__*/__webpack_require__.n(components_table);
;// ./components/atoms/table/table.js
Drupal.behaviors.meckTable={attach(){components_table_default().on()}};
;// ./components/atoms/table/table.stories.js




let controlArgs = (0,schemaToArgs/* default */.A)(table_component/* schema */.wQ);
/* harmony default export */ var table_stories = ({
  title: "USWDS/Atoms/Table",
  component: "Table",
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Table component

Source: https://designsystem.digital.gov/components/table/
`
      }
    }
  }
});
const Table = a => table_default()({
  ...a
});
Table.args = {
  headers: [[{
    text: "Document title"
  }, {
    text: "Description"
  }, {
    text: "Year"
  }]],
  rows: [[{
    text: "Declaration of Independence"
  }, {
    text: "Statement adopted by the Continental Congress declaring independence from the British Empire."
  }, {
    text: "1776"
  }], [{
    text: "Bill of Rights"
  }, {
    text: "The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms."
  }, {
    text: "1791"
  }], [{
    text: "Declaration of Sentiments"
  }, {
    text: "A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens."
  }, {
    text: "1848"
  }], [{
    text: "Emancipation Proclamation"
  }, {
    text: "An executive order granting freedom to slaves in designated southern states."
  }, {
    text: "1863"
  }]],
  caption: "A table shows information in columns and rows."
};
const BorderlessTable = a => table_default()({
  ...a
});
BorderlessTable.args = {
  headers: [[{
    text: "Document title"
  }, {
    text: "Description"
  }, {
    text: "Year"
  }]],
  rows: [[{
    text: "Declaration of Independence"
  }, {
    text: "Statement adopted by the Continental Congress declaring independence from the British Empire."
  }, {
    text: "1776"
  }], [{
    text: "Bill of Rights"
  }, {
    text: "The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms."
  }, {
    text: "1791"
  }], [{
    text: "Declaration of Sentiments"
  }, {
    text: "A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens."
  }, {
    text: "1848"
  }], [{
    text: "Emancipation Proclamation"
  }, {
    text: "An executive order granting freedom to slaves in designated southern states."
  }, {
    text: "1863"
  }]],
  caption: "Borderless table: A borderless table can be useful when you want the information to feel more a part of the text it accompanies and extends.",
  borderless: !0
};
const ScrollableTable = a => table_default()({
  ...a
});
ScrollableTable.args = {
  headers: [[{
    text: "Federal Budget Baseline Projections",
    rowspan: 2
  }, {
    text: "2017",
    colspan: 2
  }, {
    text: "2018",
    colspan: 2
  }, {
    text: "2019",
    colspan: 2
  }, {
    text: "2020",
    colspan: 2
  }, {
    text: "2021",
    colspan: 2
  }, {
    text: "Hist. Avg.",
    colspan: 2
  }], [{
    text: "%GDP"
  }, {
    text: "USD*"
  }, {
    text: "%GDP"
  }, {
    text: "USD*"
  }, {
    text: "%GDP"
  }, {
    text: "USD*"
  }, {
    text: "%GDP"
  }, {
    text: "USD*"
  }, {
    text: "%GDP"
  }, {
    text: "USD*"
  }, {
    text: "%GDP"
  }, {
    text: "USD*"
  }]],
  rows: [[{
    text: "Revenue"
  }, {
    text: "17.2%"
  }, {
    text: "3,316"
  }, {
    text: "16.4%"
  }, {
    text: "3,338"
  }, {
    text: "16.3%"
  }, {
    text: "3,490"
  }, {
    text: "16.7%"
  }, {
    text: "3,678"
  }, {
    text: "17.2%"
  }, {
    text: "3,827%"
  }, {
    text: "17.4%"
  }, {
    text: "3,381"
  }], [{
    text: "Outlays"
  }, {
    text: "20.6%"
  }, {
    text: "3,982"
  }, {
    text: "20.2%"
  }, {
    text: "4,142"
  }, {
    text: "16.3%"
  }, {
    text: "4,470"
  }, {
    text: "16.7%"
  }, {
    text: "3,678"
  }, {
    text: "21.6%"
  }, {
    text: "3,827%"
  }, {
    text: "20.3%"
  }, {
    text: "4,198"
  }], [{
    text: "Budget Deficit"
  }, {
    text: "17.2%"
  }, {
    text: "3,316"
  }, {
    text: "16.4%"
  }, {
    text: "804"
  }, {
    text: "4.6%"
  }, {
    text: "3,490"
  }, {
    text: "16.7%"
  }, {
    text: "3,678"
  }, {
    text: "4.9%"
  }, {
    text: "3,827%"
  }, {
    text: "17.4%"
  }, {
    text: "483"
  }], [{
    text: "Debt Held by Public"
  }, {
    text: "16.4%"
  }, {
    text: "3,338"
  }, {
    text: "16.3%"
  }, {
    text: "3,490"
  }, {
    text: "17.2%"
  }, {
    text: "3,316"
  }, {
    text: "17.2%"
  }, {
    text: "3,827%"
  }, {
    text: "16.7%"
  }, {
    text: "3,678"
  }, {
    text: "17.4%"
  }, {
    text: "3,381"
  }]],
  caption: "Scrollable table: A scrollable table is ideal for dense, tabular data.",
  scrollable: !0
};
const StackedTable = a => table_default()({
  ...a
});
StackedTable.args = {
  headers: [[{
    text: "Document title"
  }, {
    text: "Description"
  }, {
    text: "Year"
  }]],
  rows: [[{
    text: "Declaration of Independence",
    data_label: "Document title"
  }, {
    text: "Statement adopted by the Continental Congress declaring independence from the British Empire.",
    data_label: "Description"
  }, {
    text: "1776",
    data_label: "Year"
  }], [{
    text: "Bill of Rights",
    data_label: "Document title"
  }, {
    text: "The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms.",
    data_label: "Description"
  }, {
    text: "1791",
    data_label: "Year"
  }], [{
    text: "Declaration of Sentiments",
    data_label: "Document title"
  }, {
    text: "A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens.",
    data_label: "Description"
  }, {
    text: "1848",
    data_label: "Year"
  }], [{
    text: "Emancipation Proclamation",
    data_label: "Document title"
  }, {
    text: "An executive order granting freedom to slaves in designated southern states.",
    data_label: "Description"
  }, {
    text: "1863",
    data_label: "Year"
  }]],
  caption: "Responsive stacked table",
  stacked: !0
};
const StackedTableWithHeader = a => table_default()({
  ...a
});
StackedTableWithHeader.args = {
  headers: [[{
    text: "Document title"
  }, {
    text: "Description"
  }, {
    text: "Year"
  }]],
  rows: [[{
    text: "Declaration of Independence",
    data_label: "Document title"
  }, {
    text: "Statement adopted by the Continental Congress declaring independence from the British Empire.",
    data_label: "Description"
  }, {
    text: "1776",
    data_label: "Year"
  }], [{
    text: "Bill of Rights",
    data_label: "Document title"
  }, {
    text: "The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms.",
    data_label: "Description"
  }, {
    text: "1791",
    data_label: "Year"
  }], [{
    text: "Declaration of Sentiments",
    data_label: "Document title"
  }, {
    text: "A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens.",
    data_label: "Description"
  }, {
    text: "1848",
    data_label: "Year"
  }], [{
    text: "Emancipation Proclamation",
    data_label: "Document title"
  }, {
    text: "An executive order granting freedom to slaves in designated southern states.",
    data_label: "Description"
  }, {
    text: "1863",
    data_label: "Year"
  }]],
  caption: "Responsive stacked table with header",
  stacked_header: !0
};
const SortableTable = a => table_default()({
  ...a
});
SortableTable.args = {
  headers: [[{
    text: "Alphabetical",
    sortable: !0
  }, {
    text: "Month",
    sortable: !0
  }, {
    text: "Percent",
    sortable: !0
  }, {
    text: "Count",
    sortable: !0
  }, {
    text: "Rank (Ordinal)",
    sortable: !0
  }, {
    text: "Rank (Cardinal)",
    sortable: !0
  }, {
    text: "Unix Timestamp",
    sortable: !0
  }]],
  rows: [[{
    text: "Tango"
  }, {
    text: "March",
    data_sort_value: 3
  }, {
    text: "20.6%",
    data_sort_value: .206
  }, {
    text: "23,612",
    data_sort_value: 23612
  }, {
    text: "Third",
    data_sort_value: 3
  }, {
    text: "3rd",
    data_sort_value: 3
  }, {
    text: "March 27, 2012",
    data_sort_value: 1332884673452
  }], [{
    text: "Foxtrot"
  }, {
    text: "April",
    data_sort_value: 4
  }, {
    text: "2.6%",
    data_sort_value: .026
  }, {
    text: "-32",
    data_sort_value: -32
  }, {
    text: "First",
    data_sort_value: 1
  }, {
    text: "1st",
    data_sort_value: 1
  }, {
    text: "April 9, 2021",
    data_sort_value: 1617974313232
  }], [{
    text: "Hilo"
  }, {
    text: "January",
    data_sort_value: 1
  }, {
    text: "-3.6%",
    data_sort_value: -.036
  }, {
    text: "0.002",
    data_sort_value: .002
  }, {
    text: "Second",
    data_sort_value: 2
  }, {
    text: "2nd",
    data_sort_value: 2
  }, {
    text: "January 20, 2021",
    data_sort_value: 1611169964684
  }]],
  caption: "Sortable table example",
  scrollable: !0
};
Table.parameters = {
  ...Table.parameters,
  docs: {
    ...Table.parameters?.docs,
    source: {
      originalSource: "args => table({\n  ...args\n})",
      ...Table.parameters?.docs?.source
    }
  }
};
BorderlessTable.parameters = {
  ...BorderlessTable.parameters,
  docs: {
    ...BorderlessTable.parameters?.docs,
    source: {
      originalSource: "args => table({\n  ...args\n})",
      ...BorderlessTable.parameters?.docs?.source
    }
  }
};
ScrollableTable.parameters = {
  ...ScrollableTable.parameters,
  docs: {
    ...ScrollableTable.parameters?.docs,
    source: {
      originalSource: "args => table({\n  ...args\n})",
      ...ScrollableTable.parameters?.docs?.source
    }
  }
};
StackedTable.parameters = {
  ...StackedTable.parameters,
  docs: {
    ...StackedTable.parameters?.docs,
    source: {
      originalSource: "args => table({\n  ...args\n})",
      ...StackedTable.parameters?.docs?.source
    }
  }
};
StackedTableWithHeader.parameters = {
  ...StackedTableWithHeader.parameters,
  docs: {
    ...StackedTableWithHeader.parameters?.docs,
    source: {
      originalSource: "args => table({\n  ...args\n})",
      ...StackedTableWithHeader.parameters?.docs?.source
    }
  }
};
SortableTable.parameters = {
  ...SortableTable.parameters,
  docs: {
    ...SortableTable.parameters?.docs,
    source: {
      originalSource: "args => table({\n  ...args\n})",
      ...SortableTable.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["Table","BorderlessTable","ScrollableTable","StackedTable","StackedTableWithHeader","SortableTable"];

/***/ }),

/***/ "./components/atoms/table/table.component.js":
/***/ (function(module) {

module.exports={datum:{id:"table",template:"@atoms/table/table.twig"},wQ:{title:"Table",description:"A table shows information in columns and rows.",type:"object",required:["headers","rows"],properties:{caption:{title:"Caption",description:"Caption",type:"string"},headers:{title:"Table header rows",description:"Table header rows",type:"array",minItems:1,items:{title:"Table header",description:"Table header",type:"array",minItems:1,items:{type:"object",required:["text"],properties:{text:{title:"Text",description:"The header item text.",type:"string"},colspan:{title:"Colspan",type:"number"},rowspan:{title:"Rowspan",type:"number"},sortable:{title:"Sortable",type:"boolean",format:"checkbox",description:"Sortable",default:!1}}}}},rows:{title:"Table rows",description:"Table rows",type:"array",minItems:1,items:{title:"Table data cell",description:"Table data cell",type:"array",minItems:1,items:{properties:{text:{title:"Text",description:"The data cell text.",type:"string"},data_label:{title:"Data label",description:"Data Label for data cell on mobile device",type:"string"},data_sort_value:{title:"Data sort value",description:"The number this data cell will be sorted by",type:"number"}}}}},borderless:{title:"Borderless",type:"boolean",format:"checkbox",description:"Borderless",default:!1},compact:{title:"Compact",type:"boolean",format:"checkbox",description:"Compact",default:!1},scrollable:{title:"Scrollable",type:"boolean",format:"checkbox",description:"Scrollable",default:!1},stacked:{title:"Stacked",type:"boolean",format:"checkbox",description:"Stacked on a mobile device",default:!1},stacked_header:{title:"Stacked header",type:"boolean",format:"checkbox",description:"Stacked with header on a mobile device",default:!1},striped:{title:"Striped",type:"boolean",format:"checkbox",description:"Striped",default:!1}}},uiSchema:{text:{"ui:autofocus":!0}}};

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

/***/ "./components/atoms/table/table.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"1cd48640672fbb531f914f6b07bc4697ee5227dda8c85d0a95a8d242fee502cdb1c3f2059fc26187b2058d0c8a54dc482abe34198e5538625d7bf18ae4e36b6b","data":[{"type":"raw","value":"\n\n","position":{"start":0,"end":2}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"scrollable","match":["scrollable"]}],"position":{"start":2,"end":21},"output":[{"type":"raw","value":"<div class=\"usa-table-container--scrollable\" tabindex=\"0\">\n  ","position":{"start":22,"end":83}}]},"position":{"open":{"start":2,"end":21},"close":{"start":83,"end":121}}},{"type":"logic","token":{"type":"Twig.logic.type.elseif","stack":[{"type":"Twig.expression.type.variable","value":"stacked","match":["stacked"]},{"type":"Twig.expression.type.variable","value":"stacked_header","match":["stacked_header"]},{"type":"Twig.expression.type.operator.binary","value":"or","precidence":14,"associativity":"leftToRight","operator":"or"}],"position":{"start":83,"end":121},"output":[{"type":"raw","value":"  <div class=\"width-mobile\">\n","position":{"start":122,"end":151}}]},"position":{"open":{"start":83,"end":121},"close":{"start":151,"end":162}}},{"type":"raw","value":"<table class=\"usa-table ","position":{"start":163,"end":187}},{"type":"output","position":{"start":187,"end":226},"stack":[{"type":"Twig.expression.type.variable","value":"borderless","match":["borderless"],"position":{"start":187,"end":226}},{"type":"Twig.expression.type.string","value":"usa-table--borderless","position":{"start":187,"end":226}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":187,"end":226},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":226,"end":227}},{"type":"output","position":{"start":227,"end":260},"stack":[{"type":"Twig.expression.type.variable","value":"striped","match":["striped"],"position":{"start":227,"end":260}},{"type":"Twig.expression.type.string","value":"usa-table--striped","position":{"start":227,"end":260}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":227,"end":260},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":260,"end":261}},{"type":"output","position":{"start":261,"end":294},"stack":[{"type":"Twig.expression.type.variable","value":"compact","match":["compact"],"position":{"start":261,"end":294}},{"type":"Twig.expression.type.string","value":"usa-table--compact","position":{"start":261,"end":294}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":261,"end":294},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":294,"end":295}},{"type":"output","position":{"start":295,"end":328},"stack":[{"type":"Twig.expression.type.variable","value":"stacked","match":["stacked"],"position":{"start":295,"end":328}},{"type":"Twig.expression.type.string","value":"usa-table--stacked","position":{"start":295,"end":328}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":295,"end":328},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":328,"end":329}},{"type":"output","position":{"start":329,"end":378},"stack":[{"type":"Twig.expression.type.variable","value":"stacked_header","match":["stacked_header"],"position":{"start":329,"end":378}},{"type":"Twig.expression.type.string","value":"usa-table--stacked-header","position":{"start":329,"end":378}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":329,"end":378},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\">\n  ","position":{"start":378,"end":383}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"caption","match":["caption"]}],"position":{"start":383,"end":399},"output":[{"type":"raw","value":"    <caption>","position":{"start":400,"end":413}},{"type":"output","position":{"start":413,"end":426},"stack":[{"type":"Twig.expression.type.variable","value":"caption","match":["caption"],"position":{"start":413,"end":426}}]},{"type":"raw","value":"</caption>\n  ","position":{"start":426,"end":439}}]},"position":{"open":{"start":383,"end":399},"close":{"start":439,"end":450}}},{"type":"raw","value":"\n  ","position":{"start":451,"end":454}},{"type":"raw","value":"\n\n    <thead>\n      ","position":{"start":766,"end":786}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"header_row","expression":[{"type":"Twig.expression.type.variable","value":"headers","match":["headers"]}],"position":{"start":786,"end":817},"output":[{"type":"raw","value":"    <tr>\n      ","position":{"start":818,"end":833}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"header","expression":[{"type":"Twig.expression.type.variable","value":"header_row","match":["header_row"]}],"position":{"start":833,"end":863},"output":[{"type":"raw","value":"        <th ","position":{"start":864,"end":876}},{"type":"output","position":{"start":876,"end":932},"stack":[{"type":"Twig.expression.type.variable","value":"header","match":["header"],"position":{"start":876,"end":932}},{"type":"Twig.expression.type.key.period","position":{"start":876,"end":932},"key":"sortable"},{"type":"Twig.expression.type.string","value":"data-sortable role=\"columnheader\"","position":{"start":876,"end":932}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":876,"end":932},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":932,"end":933}},{"type":"output","position":{"start":933,"end":1011},"stack":[{"type":"Twig.expression.type.variable","value":"header","match":["header"],"position":{"start":933,"end":1011}},{"type":"Twig.expression.type.key.period","position":{"start":933,"end":1011},"key":"rowspan"},{"type":"Twig.expression.type.string","value":"rowspan=\"","position":{"start":933,"end":1011}},{"type":"Twig.expression.type.variable","value":"header","match":["header"],"position":{"start":933,"end":1011}},{"type":"Twig.expression.type.key.period","position":{"start":933,"end":1011},"key":"rowspan"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":933,"end":1011},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\" scope=\"row\"","position":{"start":933,"end":1011}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":933,"end":1011},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"scope=\"col\"","position":{"start":933,"end":1011}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":933,"end":1011},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":1011,"end":1012}},{"type":"output","position":{"start":1012,"end":1062},"stack":[{"type":"Twig.expression.type.variable","value":"header","match":["header"],"position":{"start":1012,"end":1062}},{"type":"Twig.expression.type.key.period","position":{"start":1012,"end":1062},"key":"colspan"},{"type":"Twig.expression.type.string","value":"colspan=\"","position":{"start":1012,"end":1062}},{"type":"Twig.expression.type.variable","value":"header","match":["header"],"position":{"start":1012,"end":1062}},{"type":"Twig.expression.type.key.period","position":{"start":1012,"end":1062},"key":"colspan"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1012,"end":1062},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":1012,"end":1062}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1012,"end":1062},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":1012,"end":1062},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">","position":{"start":1062,"end":1063}},{"type":"output","position":{"start":1063,"end":1080},"stack":[{"type":"Twig.expression.type.variable","value":"header","match":["header"],"position":{"start":1063,"end":1080}},{"type":"Twig.expression.type.key.period","position":{"start":1063,"end":1080},"key":"text"}]},{"type":"raw","value":"</th>\n        ","position":{"start":1080,"end":1094}}]},"position":{"open":{"start":833,"end":863},"close":{"start":1094,"end":1106}}},{"type":"raw","value":"    </tr>\n      ","position":{"start":1107,"end":1123}}]},"position":{"open":{"start":786,"end":817},"close":{"start":1123,"end":1135}}},{"type":"raw","value":"    </thead>\n\n    <tbody>\n    ","position":{"start":1136,"end":1166}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"row","expression":[{"type":"Twig.expression.type.variable","value":"rows","match":["rows"]}],"position":{"start":1166,"end":1187},"output":[{"type":"raw","value":"    <tr","position":{"start":1188,"end":1195}},{"type":"output","position":{"start":1195,"end":1215},"stack":[{"type":"Twig.expression.type.variable","value":"row","match":["row"],"position":{"start":1195,"end":1215}},{"type":"Twig.expression.type.key.period","position":{"start":1195,"end":1215},"key":"attributes"}]},{"type":"raw","value":">\n      ","position":{"start":1215,"end":1223}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"cell","expression":[{"type":"Twig.expression.type.variable","value":"row","match":["row"]}],"position":{"start":1223,"end":1244},"output":[{"type":"raw","value":"        ","position":{"start":1245,"end":1253}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"loop","match":["loop"]},{"type":"Twig.expression.type.key.period","key":"index"},{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":1253,"end":1277},"output":[{"type":"raw","value":"          <th ","position":{"start":1278,"end":1292}},{"type":"output","position":{"start":1292,"end":1362},"stack":[{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1292,"end":1362}},{"type":"Twig.expression.type.key.period","position":{"start":1292,"end":1362},"key":"data_sort_value"},{"type":"Twig.expression.type.string","value":"data_sort_value=\"","position":{"start":1292,"end":1362}},{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1292,"end":1362}},{"type":"Twig.expression.type.key.period","position":{"start":1292,"end":1362},"key":"data_sort_value"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1292,"end":1362},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":1292,"end":1362}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1292,"end":1362},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":1292,"end":1362},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":1362,"end":1363}},{"type":"output","position":{"start":1363,"end":1420},"stack":[{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1363,"end":1420}},{"type":"Twig.expression.type.key.period","position":{"start":1363,"end":1420},"key":"data_label"},{"type":"Twig.expression.type.string","value":"data-label=\"","position":{"start":1363,"end":1420}},{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1363,"end":1420}},{"type":"Twig.expression.type.key.period","position":{"start":1363,"end":1420},"key":"data_label"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1363,"end":1420},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":1363,"end":1420}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1363,"end":1420},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":1363,"end":1420},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" scope=\"row\"> ","position":{"start":1420,"end":1434}},{"type":"output","position":{"start":1434,"end":1449},"stack":[{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1434,"end":1449}},{"type":"Twig.expression.type.key.period","position":{"start":1434,"end":1449},"key":"text"}]},{"type":"raw","value":"</th>\n        ","position":{"start":1449,"end":1463}}]},"position":{"open":{"start":1253,"end":1277},"close":{"start":1463,"end":1473}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":1463,"end":1473},"output":[{"type":"raw","value":"          <td ","position":{"start":1474,"end":1488}},{"type":"output","position":{"start":1488,"end":1558},"stack":[{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1488,"end":1558}},{"type":"Twig.expression.type.key.period","position":{"start":1488,"end":1558},"key":"data_sort_value"},{"type":"Twig.expression.type.string","value":"data_sort_value=\"","position":{"start":1488,"end":1558}},{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1488,"end":1558}},{"type":"Twig.expression.type.key.period","position":{"start":1488,"end":1558},"key":"data_sort_value"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1488,"end":1558},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":1488,"end":1558}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1488,"end":1558},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":1488,"end":1558},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":1558,"end":1559}},{"type":"output","position":{"start":1559,"end":1616},"stack":[{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1559,"end":1616}},{"type":"Twig.expression.type.key.period","position":{"start":1559,"end":1616},"key":"data_label"},{"type":"Twig.expression.type.string","value":"data-label=\"","position":{"start":1559,"end":1616}},{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1559,"end":1616}},{"type":"Twig.expression.type.key.period","position":{"start":1559,"end":1616},"key":"data_label"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1559,"end":1616},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":1559,"end":1616}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":1559,"end":1616},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":1559,"end":1616},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"> ","position":{"start":1616,"end":1618}},{"type":"output","position":{"start":1618,"end":1633},"stack":[{"type":"Twig.expression.type.variable","value":"cell","match":["cell"],"position":{"start":1618,"end":1633}},{"type":"Twig.expression.type.key.period","position":{"start":1618,"end":1633},"key":"text"}]},{"type":"raw","value":"</td>\n        ","position":{"start":1633,"end":1647}}]},"position":{"open":{"start":1463,"end":1473},"close":{"start":1647,"end":1658}}},{"type":"raw","value":"      ","position":{"start":1659,"end":1665}}]},"position":{"open":{"start":1223,"end":1244},"close":{"start":1665,"end":1677}}},{"type":"raw","value":"      </tr>\n    ","position":{"start":1678,"end":1694}}]},"position":{"open":{"start":1166,"end":1187},"close":{"start":1694,"end":1706}}},{"type":"raw","value":"    </tbody>\n\n\n</table>\n  ","position":{"start":1707,"end":1733}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"scrollable","match":["scrollable"]},{"type":"Twig.expression.type.variable","value":"stacked","match":["stacked"]},{"type":"Twig.expression.type.operator.binary","value":"or","precidence":14,"associativity":"leftToRight","operator":"or"},{"type":"Twig.expression.type.variable","value":"stacked_header","match":["stacked_header"]},{"type":"Twig.expression.type.operator.binary","value":"or","precidence":14,"associativity":"leftToRight","operator":"or"}],"position":{"start":1733,"end":1781},"output":[{"type":"raw","value":"\n</div>\n","position":{"start":1782,"end":1790}}]},"position":{"open":{"start":1733,"end":1781},"close":{"start":1790,"end":1801}}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./node_modules/uswds/src/js/components/table.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const select = __webpack_require__("./node_modules/uswds/src/js/utils/select.js");
const behavior = __webpack_require__("./node_modules/uswds/src/js/utils/behavior.js");
const { CLICK } = __webpack_require__("./node_modules/uswds/src/js/events.js");
const { prefix: PREFIX } = __webpack_require__("./node_modules/uswds/src/js/config.js");
const Sanitizer = __webpack_require__("./node_modules/uswds/src/js/utils/sanitizer.js");

const TABLE = `.${PREFIX}-table`;
const SORTED = "aria-sort";
const ASCENDING = "ascending";
const DESCENDING = "descending";
const SORT_OVERRIDE = "data-sort-value";
const SORT_BUTTON_CLASS = `${PREFIX}-table__header__button`;
const SORT_BUTTON = `.${SORT_BUTTON_CLASS}`;
const SORTABLE_HEADER = `th[data-sortable]`;
const ANNOUNCEMENT_REGION = `.${PREFIX}-table__announcement-region[aria-live="polite"]`;

/** Gets the data-sort-value attribute value, if provided — otherwise, gets
 * the innerText or textContent — of the child element (HTMLTableCellElement)
 * at the specified index of the given table row
 *
 * @param {number} index
 * @param {array<HTMLTableRowElement>} tr
 * @return {boolean}
 */
const getCellValue = (tr, index) =>
  tr.children[index].getAttribute(SORT_OVERRIDE) ||
  tr.children[index].innerText ||
  tr.children[index].textContent;

/**
 * Compares the values of two row array items at the given index, then sorts by the given direction
 * @param {number} index
 * @param {string} direction
 * @return {boolean}
 */
const compareFunction = (index, isAscending) => (thisRow, nextRow) => {
  // get values to compare from data attribute or cell content
  const value1 = getCellValue(isAscending ? thisRow : nextRow, index);
  const value2 = getCellValue(isAscending ? nextRow : thisRow, index);

  // if neither value is empty, and if both values are already numbers, compare numerically
  if (
    value1 &&
    value2 &&
    !Number.isNaN(Number(value1)) &&
    !Number.isNaN(Number(value2))
  ) {
    return value1 - value2;
  }
  // Otherwise, compare alphabetically based on current user locale
  return value1.toString().localeCompare(value2, navigator.language, {
    numeric: true,
    ignorePunctuation: true,
  });
};

/**
 * Get an Array of column headers elements belonging directly to the given
 * table element.
 * @param {HTMLTableElement} table
 * @return {array<HTMLTableHeaderCellElement>}
 */
const getColumnHeaders = (table) => {
  const headers = select(SORTABLE_HEADER, table);
  return headers.filter((header) => header.closest(TABLE) === table);
};

/**
 * Update the button label within the given header element, resetting it
 * to the default state (ready to sort ascending) if it's no longer sorted
 * @param {HTMLTableHeaderCellElement} header
 */
const updateSortLabel = (header) => {
  const headerName = header.innerText;
  const sortedAscending = header.getAttribute(SORTED) === ASCENDING;
  const isSorted =
    header.getAttribute(SORTED) === ASCENDING ||
    header.getAttribute(SORTED) === DESCENDING ||
    false;
  const headerLabel = `${headerName}', sortable column, currently ${
    isSorted
      ? `${sortedAscending ? `sorted ${ASCENDING}` : `sorted ${DESCENDING}`}`
      : "unsorted"
  }`;
  const headerButtonLabel = `Click to sort by ${headerName} in ${
    sortedAscending ? DESCENDING : ASCENDING
  } order.`;
  header.setAttribute("aria-label", headerLabel);
  header.querySelector(SORT_BUTTON).setAttribute("title", headerButtonLabel);
};

/**
 * Remove the aria-sort attribute on the given header element, and reset the label and button icon
 * @param {HTMLTableHeaderCellElement} header
 */
const unsetSort = (header) => {
  header.removeAttribute(SORTED);
  updateSortLabel(header);
};

/**
 * Sort rows either ascending or descending, based on a given header's aria-sort attribute
 * @param {HTMLTableHeaderCellElement} header
 * @param {boolean} isAscending
 * @return {boolean} true
 */
const sortRows = (header, isAscending) => {
  header.setAttribute(SORTED, isAscending === true ? DESCENDING : ASCENDING);
  updateSortLabel(header);

  const tbody = header.closest(TABLE).querySelector("tbody");

  // We can use Array.from() and Array.sort() instead once we drop IE11 support, likely in the summer of 2021
  //
  // Array.from(tbody.querySelectorAll('tr').sort(
  //   compareFunction(
  //     Array.from(header.parentNode.children).indexOf(header),
  //     !isAscending)
  //   )
  // .forEach(tr => tbody.appendChild(tr) );

  // [].slice.call() turns array-like sets into true arrays so that we can sort them
  const allRows = [].slice.call(tbody.querySelectorAll("tr"));
  const allHeaders = [].slice.call(header.parentNode.children);
  const thisHeaderIndex = allHeaders.indexOf(header);
  allRows.sort(compareFunction(thisHeaderIndex, !isAscending)).forEach((tr) => {
    [].slice
      .call(tr.children)
      .forEach((td) => td.removeAttribute("data-sort-active"));
    tr.children[thisHeaderIndex].setAttribute("data-sort-active", true);
    tbody.appendChild(tr);
  });

  return true;
};

/**
 * Update the live region immediately following the table whenever sort changes.
 * @param {HTMLTableElement} table
 * @param {HTMLTableHeaderCellElement} sortedHeader
 */

const updateLiveRegion = (table, sortedHeader) => {
  const caption = table.querySelector("caption").innerText;
  const sortedAscending = sortedHeader.getAttribute(SORTED) === ASCENDING;
  const headerLabel = sortedHeader.innerText;
  const liveRegion = table.nextElementSibling;
  if (liveRegion && liveRegion.matches(ANNOUNCEMENT_REGION)) {
    const sortAnnouncement = `The table named "${caption}" is now sorted by ${headerLabel} in ${
      sortedAscending ? ASCENDING : DESCENDING
    } order.`;
    liveRegion.innerText = sortAnnouncement;
  } else {
    throw new Error(
      `Table containing a sortable column header is not followed by an aria-live region.`
    );
  }
};

/**
 * Toggle a header's sort state, optionally providing a target
 * state.
 *
 * @param {HTMLTableHeaderCellElement} header
 * @param {boolean?} isAscending If no state is provided, the current
 * state will be toggled (from false to true, and vice-versa).
 */
const toggleSort = (header, isAscending) => {
  const table = header.closest(TABLE);
  let safeAscending = isAscending;
  if (typeof safeAscending !== "boolean") {
    safeAscending = header.getAttribute(SORTED) === ASCENDING;
  }

  if (!table) {
    throw new Error(`${SORTABLE_HEADER} is missing outer ${TABLE}`);
  }

  safeAscending = sortRows(header, isAscending);

  if (safeAscending) {
    getColumnHeaders(table).forEach((otherHeader) => {
      if (otherHeader !== header) {
        unsetSort(otherHeader);
      }
    });
    updateLiveRegion(table, header);
  }
};

/**
 ** Inserts a button with icon inside a sortable header
 * @param {HTMLTableHeaderCellElement} header
 */

const createHeaderButton = (header) => {
  const buttonEl = document.createElement("button");
  buttonEl.setAttribute("tabindex", "0");
  buttonEl.classList.add(SORT_BUTTON_CLASS);
  // ICON_SOURCE
  buttonEl.innerHTML = Sanitizer.escapeHTML`
  <svg class="${PREFIX}-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
    <g class="descending" fill="transparent">
      <path d="M17 17L15.59 15.59L12.9999 18.17V2H10.9999V18.17L8.41 15.58L7 17L11.9999 22L17 17Z" />
    </g>
    <g class="ascending" fill="transparent">
      <path transform="rotate(180, 12, 12)" d="M17 17L15.59 15.59L12.9999 18.17V2H10.9999V18.17L8.41 15.58L7 17L11.9999 22L17 17Z" />
    </g>
    <g class="unsorted" fill="transparent">
      <polygon points="15.17 15 13 17.17 13 6.83 15.17 9 16.58 7.59 12 3 7.41 7.59 8.83 9 11 6.83 11 17.17 8.83 15 7.42 16.41 12 21 16.59 16.41 15.17 15"/>
    </g>
  </svg>
  `;
  header.appendChild(buttonEl);
  updateSortLabel(header);
};

const table = behavior(
  {
    [CLICK]: {
      [SORT_BUTTON](event) {
        event.preventDefault();
        toggleSort(
          event.target.closest(SORTABLE_HEADER),
          event.target.closest(SORTABLE_HEADER).getAttribute(SORTED) ===
            ASCENDING
        );
      },
    },
  },
  {
    init(root) {
      const sortableHeaders = select(SORTABLE_HEADER, root);
      sortableHeaders.forEach((header) => createHeaderButton(header));

      const firstSorted = sortableHeaders.filter(
        (header) =>
          header.getAttribute(SORTED) === ASCENDING ||
          header.getAttribute(SORTED) === DESCENDING
      )[0];
      if (typeof firstSorted === "undefined") {
        // no sortable headers found
        return;
      }
      const sortDir = firstSorted.getAttribute(SORTED);
      if (sortDir === ASCENDING) {
        toggleSort(firstSorted, true);
      } else if (sortDir === DESCENDING) {
        toggleSort(firstSorted, false);
      }
    },
    TABLE,
    SORTABLE_HEADER,
    SORT_BUTTON,
  }
);

module.exports = table;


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

/***/ "./node_modules/uswds/src/js/utils/sanitizer.js":
/***/ (function(module) {

/* eslint-disable */
/* globals define, module */

/**
 * A simple library to help you escape HTML using template strings.
 *
 * It's the counterpart to our eslint "no-unsafe-innerhtml" plugin that helps us
 * avoid unsafe coding practices.
 * A full write-up of the Hows and Whys are documented
 * for developers at
 *  https://developer.mozilla.org/en-US/Firefox_OS/Security/Security_Automation
 * with additional background information and design docs at
 *  https://wiki.mozilla.org/User:Fbraun/Gaia/SafeinnerHTMLRoadmap
 *
 */

!(function (factory) {
  module.exports = factory();
})(function () {
  'use strict';

  var Sanitizer = {
    _entity: /[&<>"'/]/g,

    _entities: {
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      '\'': '&apos;',
      '/': '&#x2F;'
    },

    getEntity: function (s) {
      return Sanitizer._entities[s];
    },

    /**
     * Escapes HTML for all values in a tagged template string.
     */
    escapeHTML: function (strings) {
      var result = '';

      for (var i = 0; i < strings.length; i++) {
        result += strings[i];
        if (i + 1 < arguments.length) {
          var value = arguments[i + 1] || '';
          result += String(value).replace(Sanitizer._entity,
            Sanitizer.getEntity);
        }
      }

      return result;
    },
    /**
     * Escapes HTML and returns a wrapped object to be used during DOM insertion
     */
    createSafeHTML: function (strings) {
      var _len = arguments.length;
      var values = new Array(_len > 1 ? _len - 1 : 0);
      for (var _key = 1; _key < _len; _key++) {
        values[_key - 1] = arguments[_key];
      }

      var escaped = Sanitizer.escapeHTML.apply(Sanitizer,
        [strings].concat(values));
      return {
        __html: escaped,
        toString: function () {
          return '[object WrappedHTMLObject]';
        },
        info: 'This is a wrapped HTML object. See https://developer.mozilla.or'+
          'g/en-US/Firefox_OS/Security/Security_Automation for more.'
      };
    },
    /**
     * Unwrap safe HTML created by createSafeHTML or a custom replacement that
     * underwent security review.
     */
    unwrapSafeHTML: function () {
      var _len = arguments.length;
      var htmlObjects = new Array(_len);
      for (var _key = 0; _key < _len; _key++) {
        htmlObjects[_key] = arguments[_key];
      }

      var markupList = htmlObjects.map(function(obj) {
        return obj.__html;
      });
      return markupList.join('');
    }
  };

  return Sanitizer;

});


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


/***/ })

}]);
//# sourceMappingURL=atoms-table-table-stories.3d12fe27.iframe.bundle.js.map