(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[2885],{

/***/ "./components/atoms/forms/time-picker/time-picker.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
// ESM COMPAT FLAG
__webpack_require__.r(__webpack_exports__);

// EXPORTS
__webpack_require__.d(__webpack_exports__, {
  TimePicker: function() { return /* binding */ TimePicker; },
  __namedExportsOrder: function() { return /* binding */ __namedExportsOrder; },
  "default": function() { return /* binding */ time_picker_stories; }
});

// EXTERNAL MODULE: ./components/atoms/forms/time-picker/time-picker.twig
var time_picker = __webpack_require__("./components/atoms/forms/time-picker/time-picker.twig");
var time_picker_default = /*#__PURE__*/__webpack_require__.n(time_picker);
// EXTERNAL MODULE: ./components/atoms/forms/time-picker/time-picker.component.js
var time_picker_component = __webpack_require__("./components/atoms/forms/time-picker/time-picker.component.js");
// EXTERNAL MODULE: ./utils/schemaToArgs.js
var schemaToArgs = __webpack_require__("./utils/schemaToArgs.js");
// EXTERNAL MODULE: ./node_modules/uswds/src/js/components/time-picker.js
var components_time_picker = __webpack_require__("./node_modules/uswds/src/js/components/time-picker.js");
var components_time_picker_default = /*#__PURE__*/__webpack_require__.n(components_time_picker);
;// ./components/atoms/forms/time-picker/time-picker.js
Drupal.behaviors.meckTimePicker={attach(){components_time_picker_default().on()}};
;// ./components/atoms/forms/time-picker/time-picker.stories.js




let controlArgs = (0,schemaToArgs/* default */.A)(time_picker_component/* schema */.w);
/* harmony default export */ var time_picker_stories = ({
  title: "USWDS/Atoms/Forms/Time picker",
  component: "Time-picker",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Time picker component

Source: https://designsystem.digital.gov/components/time-picker/
`
      }
    }
  },
  argTypes: controlArgs
});
const TimePicker = a => time_picker_default()({
  ...a
});
TimePicker.args = {
  label: {
    text: "Appointment time",
    id: "appointment-time"
  },
  inputBox: {
    name: "appointment-time",
    id: "appointment-time",
    type: "text"
  },
  msg: {
    id: "appointment-time-hint",
    text: "hh:mm",
    hint: !0
  }
};
TimePicker.parameters = {
  ...TimePicker.parameters,
  docs: {
    ...TimePicker.parameters?.docs,
    source: {
      originalSource: "args => timepicker({\n  ...args\n})",
      ...TimePicker.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["TimePicker"];

/***/ }),

/***/ "./components/atoms/forms/form-element/form-label.component.js":
/***/ (function(module) {

module.exports={datum:{id:"form-label",template:"@atoms/forms/form-element/form-label.twig"},schema:{title:"Form label",description:"Label for form element",type:"object",required:["id","text"],properties:{id:{title:"ID",description:"The ID of the form element that this label is for",type:"string"},text:{title:"Text",description:"Label text",type:"string"},description:{title:"Description",description:"Description text",type:"string"},error:{title:"Error",type:"boolean",format:"checkbox",default:!1},classNames:{title:"Class names",description:"Additional class names for the label",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/form-msg.component.js":
/***/ (function(module) {

module.exports={datum:{id:"form-msg",template:"@atoms/forms/form-element/form-msg.twig"},schema:{title:"Form message",description:"Additional message for form control",type:"object",required:["id"],properties:{id:{title:"ID",description:"ID",type:"string"},text:{title:"Text",description:"Message text",type:"string"},error:{title:"Error",type:"boolean",format:"checkbox",default:!1},hint:{title:"Hint",type:"boolean",format:"checkbox",default:!1},maxLength:{title:"Max character count",type:"number"},classNames:{title:"Class names",description:"Additional class names for the message",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/input-box.component.js":
/***/ (function(module) {

module.exports={datum:{id:"input-box",template:"@atoms/forms/form-element/input-box.twig"},schema:{title:"Basic input box",description:"A basic input box that is almost always not supposed to be used alone",type:"object",required:["type"],properties:{id:{title:"ID",type:"string"},name:{title:"Name",type:"string"},value:{title:"Value",description:"Value",type:"string"},type:{title:"Type",type:"string",description:"Type of the input.",default:"text",enum:["text","textarea","file","radio","range","search","email"],enumNames:["Text input","Textarea","File","Radio Button","Range","Search","Email"]},width:{title:"Width",description:"Specific width of input",type:"string",default:"",enum:["","2xs","xs","sm","md","lg","xl","2xl"],enumNames:["Default","2xs","xs","sm","md","lg","xl","2xl"]},focused:{title:"Focused",description:"Focused",type:"boolean",format:"checkbox",default:!1},minLength:{title:"Min Length",description:"Min Length",type:"number"},maxLength:{title:"Max Length",description:"Max Length",type:"number"},pattern:{title:"Regular expression pattern",type:"string"},inputMode:{title:"Data input mode",type:"string",default:"",enum:["","text","search","tel","url","email","numeric","decimal"],enumNames:["none","text","search","tel","url","email","numeric","decimal"]},classNames:{title:"Class names",description:"Additional class names for the input box",type:"string"},validationStatus:{title:"Validation status",type:"string",default:"",enum:["","error","success"],enumNames:["None","Error","Success"]},accepts:{title:"Accepted file types",description:"Accepted file types",type:"string"},multiple:{title:"Multiple",type:"boolean",format:"checkbox",default:!1},disabled:{title:"Disabled",type:"boolean",format:"checkbox",default:!1},checked:{title:"Checked",type:"boolean",format:"checkbox",default:!1},radioButtonTile:{title:"Radio button tile",type:"boolean",format:"checkbox",default:!1},rangeSlider:{title:"rangeSlider",type:"object",required:["min","max","step"],properties:{min:{title:"Min",type:"number"},max:{title:"Min",type:"number"},step:{title:"Min",type:"number"}}},dataValidate:{title:"Data Validate",type:"object",required:["dataValidateElement"],properties:{uppercase:{title:"Data Validate Uppercase",type:"string"},numerical:{title:"Data Validate Numerical",type:"string"},element:{title:"Data Validate Element",type:"string"}}}}}};

/***/ }),

/***/ "./components/atoms/forms/time-picker/time-picker.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const inputbox=__webpack_require__("./components/atoms/forms/form-element/input-box.component.js"),label=__webpack_require__("./components/atoms/forms/form-element/form-label.component.js"),msg=__webpack_require__("./components/atoms/forms/form-element/form-msg.component.js");module.exports={datum:{id:"time-picker",template:"@atoms/forms/time-picker/time-picker.twig"},w:{title:"Time picker",description:"A time picker helps users select a specific time.",type:"object",required:["inputBox"],properties:{inputBox:inputbox.schema,label:label.schema,msg:msg.schema}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/form-msg.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8bd7afb3733ea56ab9a5b9f179ba78628ea676d41c1d2c4c7ec1596d7d00c6cabc1198ae98b0fe0294827bd25f9055cb69c86d6dc7f847a599b6e1f52ca6289b","data":[{"type":"raw","value":"<span class=\"","position":{"start":0,"end":13}},{"type":"output","position":{"start":13,"end":43},"stack":[{"type":"Twig.expression.type.variable","value":"error","match":["error"],"position":{"start":13,"end":43}},{"type":"Twig.expression.type.string","value":"usa-error-message","position":{"start":13,"end":43}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":13,"end":43},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":43,"end":44}},{"type":"output","position":{"start":44,"end":65},"stack":[{"type":"Twig.expression.type.variable","value":"hint","match":["hint"],"position":{"start":44,"end":65}},{"type":"Twig.expression.type.string","value":"usa-hint","position":{"start":44,"end":65}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":44,"end":65},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":65,"end":66}},{"type":"output","position":{"start":66,"end":113},"stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"],"position":{"start":66,"end":113}},{"type":"Twig.expression.type.string","value":"usa-character-count__message","position":{"start":66,"end":113}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":66,"end":113},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" id=\"","position":{"start":113,"end":119}},{"type":"output","position":{"start":119,"end":127},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":119,"end":127}}]},{"type":"raw","value":"\" ","position":{"start":127,"end":129}},{"type":"output","position":{"start":129,"end":166},"stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"],"position":{"start":129,"end":166}},{"type":"Twig.expression.type.string","value":"aria-live=\"polite\"","position":{"start":129,"end":166}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":129,"end":166},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n  ","position":{"start":166,"end":170}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"]}],"position":{"start":170,"end":188},"output":[{"type":"raw","value":"    You can enter up to ","position":{"start":189,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"],"position":{"start":213,"end":227}}]},{"type":"raw","value":" characters\n  ","position":{"start":227,"end":241}}]},"position":{"open":{"start":170,"end":188},"close":{"start":241,"end":251}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":241,"end":251},"output":[{"type":"raw","value":"    ","position":{"start":252,"end":256}},{"type":"output","position":{"start":256,"end":266},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":256,"end":266}}]},{"type":"raw","value":"\n  ","position":{"start":266,"end":269}}]},"position":{"open":{"start":241,"end":251},"close":{"start":269,"end":280}}},{"type":"raw","value":"</span>\n","position":{"start":281,"end":281}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/forms/time-picker/time-picker.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/forms/form-element/input-box.twig");

__webpack_require__("./components/atoms/forms/form-element/form-msg.twig");

__webpack_require__("./components/atoms/forms/form-element/form-label.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"0954ee09a2decdb6c0580773a7638d2a902c7f2bddbbf14abc71721503160dd514bf8eddb871fc2fc6e21ce53efbbee7f66eb43415808c8178aee37498a17f7d","data":[{"type":"raw","value":"<div class=\"usa-form-group\">\n  ","position":{"start":0,"end":31}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"7d1a4092f48bd197a0a46a4784811c093df52bb3c6d0a720584fe870de786c131613adc04d64fea30bfbad7ca2bf98ad3f7db0571a18adf2c5511b1e74fc6fbb"}],"withStack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"]}],"position":{"start":31,"end":99}},"position":{"start":31,"end":99}},{"type":"raw","value":"  ","position":{"start":100,"end":102}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8bd7afb3733ea56ab9a5b9f179ba78628ea676d41c1d2c4c7ec1596d7d00c6cabc1198ae98b0fe0294827bd25f9055cb69c86d6dc7f847a599b6e1f52ca6289b"}],"withStack":[{"type":"Twig.expression.type.variable","value":"msg","match":["msg"]}],"position":{"start":102,"end":166}},"position":{"start":102,"end":166}},{"type":"raw","value":"  <div class=\"usa-time-picker\">\n    ","position":{"start":167,"end":203}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"d847c9fae78e3f5115f09e9d0391484a71ef1cc2a877337142a4b84d6f12357df2342913c2c2fe2b3dbca05f16b762e776ff7df41f87d6b1061cb3e165bd8378"}],"withStack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"]}],"position":{"start":203,"end":273}},"position":{"start":203,"end":273}},{"type":"raw","value":"  </div>\n</div>\n","position":{"start":274,"end":274}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./node_modules/uswds/src/js/components/time-picker.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const behavior = __webpack_require__("./node_modules/uswds/src/js/utils/behavior.js");
const select = __webpack_require__("./node_modules/uswds/src/js/utils/select.js");
const { prefix: PREFIX } = __webpack_require__("./node_modules/uswds/src/js/config.js");
const { COMBO_BOX_CLASS, enhanceComboBox } = __webpack_require__("./node_modules/uswds/src/js/components/combo-box.js");

const TIME_PICKER_CLASS = `${PREFIX}-time-picker`;
const TIME_PICKER = `.${TIME_PICKER_CLASS}`;
const MAX_TIME = 60 * 24 - 1;
const MIN_TIME = 0;
const DEFAULT_STEP = 30;
const MIN_STEP = 1;

const FILTER_DATASET = {
  filter:
    "0?{{ hourQueryFilter }}:{{minuteQueryFilter}}.*{{ apQueryFilter }}m?",
  apQueryFilter: "([ap])",
  hourQueryFilter: "([1-9][0-2]?)",
  minuteQueryFilter: "[\\d]+:([0-9]{0,2})",
};

/**
 * Parse a string of hh:mm into minutes
 *
 * @param {string} timeStr the time string to parse
 * @returns {number} the number of minutes
 */
const parseTimeString = (timeStr) => {
  let minutes;

  if (timeStr) {
    const [hours, mins] = timeStr.split(":").map((str) => {
      let value;
      const parsed = parseInt(str, 10);
      if (!Number.isNaN(parsed)) value = parsed;
      return value;
    });

    if (hours != null && mins != null) {
      minutes = hours * 60 + mins;
    }
  }

  return minutes;
};

/**
 * Enhance an input with the date picker elements
 *
 * @param {HTMLElement} el The initial wrapping element of the date picker component
 */
const transformTimePicker = (el) => {
  const timePickerEl = el.closest(TIME_PICKER);

  const initialInputEl = timePickerEl.querySelector(`input`);

  if (!initialInputEl) {
    throw new Error(`${TIME_PICKER} is missing inner input`);
  }

  const selectEl = document.createElement("select");

  ["id", "name", "required", "aria-label", "aria-labelledby"].forEach(
    (name) => {
      if (initialInputEl.hasAttribute(name)) {
        const value = initialInputEl.getAttribute(name);
        selectEl.setAttribute(name, value);
        initialInputEl.removeAttribute(name);
      }
    }
  );

  const padZeros = (value, length) => `0000${value}`.slice(-length);

  const getTimeContext = (minutes) => {
    const minute = minutes % 60;
    const hour24 = Math.floor(minutes / 60);
    const hour12 = hour24 % 12 || 12;
    const ampm = hour24 < 12 ? "am" : "pm";

    return {
      minute,
      hour24,
      hour12,
      ampm,
    };
  };

  const minTime = Math.max(
    MIN_TIME,
    parseTimeString(timePickerEl.dataset.minTime) || MIN_TIME
  );
  const maxTime = Math.min(
    MAX_TIME,
    parseTimeString(timePickerEl.dataset.maxTime) || MAX_TIME
  );
  const step = Math.floor(
    Math.max(MIN_STEP, timePickerEl.dataset.step || DEFAULT_STEP)
  );

  let defaultValue;
  for (let time = minTime; time <= maxTime; time += step) {
    const { minute, hour24, hour12, ampm } = getTimeContext(time);

    const option = document.createElement("option");
    option.value = `${padZeros(hour24, 2)}:${padZeros(minute, 2)}`;
    option.text = `${hour12}:${padZeros(minute, 2)}${ampm}`;
    if (option.text === initialInputEl.value) {
      defaultValue = option.value;
    }
    selectEl.appendChild(option);
  }

  timePickerEl.classList.add(COMBO_BOX_CLASS);

  // combo box properties
  Object.keys(FILTER_DATASET).forEach((key) => {
    timePickerEl.dataset[key] = FILTER_DATASET[key];
  });
  timePickerEl.dataset.disableFiltering = "true";
  timePickerEl.dataset.defaultValue = defaultValue;

  timePickerEl.appendChild(selectEl);
  initialInputEl.style.display = "none";
};

const timePicker = behavior(
  {},
  {
    init(root) {
      select(TIME_PICKER, root).forEach((timePickerEl) => {
        transformTimePicker(timePickerEl);
        enhanceComboBox(timePickerEl);
      });
    },
    FILTER_DATASET,
  }
);

module.exports = timePicker;


/***/ })

}]);
//# sourceMappingURL=atoms-forms-time-picker-time-picker-stories.6a81388c.iframe.bundle.js.map