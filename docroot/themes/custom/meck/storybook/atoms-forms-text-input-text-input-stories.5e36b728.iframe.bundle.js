(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[9883],{

/***/ "./components/atoms/forms/text-input/text-input.stories.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _text_input_twig__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./components/atoms/forms/text-input/text-input.twig");
/* harmony import */ var _text_input_twig__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_text_input_twig__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _text_input_component__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./components/atoms/forms/text-input/text-input.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./utils/schemaToArgs.js");



let controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_2__/* ["default"] */ .A)(_text_input_component__WEBPACK_IMPORTED_MODULE_1__.schema);
/* harmony default export */ __webpack_exports__["default"] = ({
  title: "USWDS/Atoms/Forms/Text Input",
  component: "Text-Input",
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Text input component

Source: https://designsystem.digital.gov/components/text-input/
`
      }
    }
  },
  argTypes: controlArgs
});
const DefaultTextInput = a => _text_input_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
DefaultTextInput.args = {
  label: {
    text: "Text input label",
    id: "default-text-input"
  },
  inputBox: {
    name: "default-text-input",
    id: "default-text-input",
    type: "text"
  }
};
const FocusedTextInput = a => _text_input_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
FocusedTextInput.args = {
  label: {
    text: "Text input focused",
    id: "focused-text-input"
  },
  inputBox: {
    name: "focused-text-input",
    id: "focused-text-input",
    type: "text",
    focused: !0
  }
};
const TextInputError = a => _text_input_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
TextInputError.args = {
  label: {
    text: "Text input error",
    id: "error-text-input",
    error: !0
  },
  inputBox: {
    name: "error-text-input",
    id: "error-text-input",
    type: "text",
    validationStatus: "error"
  }
};
const TextInputSuccess = a => _text_input_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
TextInputSuccess.args = {
  label: {
    id: "success-text-input",
    text: "Text input success"
  },
  inputBox: {
    id: "success-text-input",
    name: "success-text-input",
    type: "text",
    validationStatus: "success"
  }
};
const TextInputWithCharacterCount = a => _text_input_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
TextInputWithCharacterCount.args = {
  label: {
    id: "character-count-text-input",
    text: "Text input with character count"
  },
  inputBox: {
    id: "character-count-text-input",
    name: "character-count-text-input",
    type: "text",
    maxLength: 25
  },
  msgPre: {
    id: "character-count-text-input-hint",
    text: "This is an input with a character counter.",
    hint: !0
  },
  msgPost: {
    id: "character-count-text-input-info",
    maxLength: 25,
    hint: !0
  }
};
const TextArea = a => _text_input_twig__WEBPACK_IMPORTED_MODULE_0___default()({
  ...a
});
TextArea.args = {
  label: {
    id: "textarea-input",
    text: "Text area"
  },
  inputBox: {
    id: "textarea-input",
    name: "textarea-input",
    type: "textarea"
  }
};
DefaultTextInput.parameters = {
  ...DefaultTextInput.parameters,
  docs: {
    ...DefaultTextInput.parameters?.docs,
    source: {
      originalSource: "args => textinput({\n  ...args\n})",
      ...DefaultTextInput.parameters?.docs?.source
    }
  }
};
FocusedTextInput.parameters = {
  ...FocusedTextInput.parameters,
  docs: {
    ...FocusedTextInput.parameters?.docs,
    source: {
      originalSource: "args => textinput({\n  ...args\n})",
      ...FocusedTextInput.parameters?.docs?.source
    }
  }
};
TextInputError.parameters = {
  ...TextInputError.parameters,
  docs: {
    ...TextInputError.parameters?.docs,
    source: {
      originalSource: "args => textinput({\n  ...args\n})",
      ...TextInputError.parameters?.docs?.source
    }
  }
};
TextInputSuccess.parameters = {
  ...TextInputSuccess.parameters,
  docs: {
    ...TextInputSuccess.parameters?.docs,
    source: {
      originalSource: "args => textinput({\n  ...args\n})",
      ...TextInputSuccess.parameters?.docs?.source
    }
  }
};
TextInputWithCharacterCount.parameters = {
  ...TextInputWithCharacterCount.parameters,
  docs: {
    ...TextInputWithCharacterCount.parameters?.docs,
    source: {
      originalSource: "args => textinput({\n  ...args\n})",
      ...TextInputWithCharacterCount.parameters?.docs?.source
    }
  }
};
TextArea.parameters = {
  ...TextArea.parameters,
  docs: {
    ...TextArea.parameters?.docs,
    source: {
      originalSource: "args => textinput({\n  ...args\n})",
      ...TextArea.parameters?.docs?.source
    }
  }
};;const __namedExportsOrder = ["DefaultTextInput","FocusedTextInput","TextInputError","TextInputSuccess","TextInputWithCharacterCount","TextArea"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "DefaultTextInput", 0, /* binding */ DefaultTextInput,
/* harmony export */   "FocusedTextInput", 0, /* binding */ FocusedTextInput,
/* harmony export */   "TextArea", 0, /* binding */ TextArea,
/* harmony export */   "TextInputError", 0, /* binding */ TextInputError,
/* harmony export */   "TextInputSuccess", 0, /* binding */ TextInputSuccess,
/* harmony export */   "TextInputWithCharacterCount", 0, /* binding */ TextInputWithCharacterCount,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder
/* harmony export */ ]);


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

/***/ "./components/atoms/forms/text-input/text-input.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const inputbox=__webpack_require__("./components/atoms/forms/form-element/input-box.component.js"),label=__webpack_require__("./components/atoms/forms/form-element/form-label.component.js"),msg=__webpack_require__("./components/atoms/forms/form-element/form-msg.component.js");module.exports={datum:{id:"text-input",template:"@atoms/forms/text-input/text-input.twig"},schema:{title:"Text Input",description:"A text input allows users to enter any combination of letters, numbers, or symbols. Text input boxes can span single or multiple lines.",type:"object",required:["inputBox"],properties:{inputBox:inputbox.schema.properties,label:label.schema.properties,msgPre:msg.schema.properties,msgPost:msg.schema.properties,characterCount:{title:"Character count hint",type:"boolean",format:"checkbox",default:!1},formGroupClass:{title:"Form group class names",description:"Additional classes applied to form group",type:"string"}}}};

/***/ }),

/***/ "./components/atoms/forms/form-element/form-msg.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"8bd7afb3733ea56ab9a5b9f179ba78628ea676d41c1d2c4c7ec1596d7d00c6cabc1198ae98b0fe0294827bd25f9055cb69c86d6dc7f847a599b6e1f52ca6289b","data":[{"type":"raw","value":"<span class=\"","position":{"start":0,"end":13}},{"type":"output","position":{"start":13,"end":43},"stack":[{"type":"Twig.expression.type.variable","value":"error","match":["error"],"position":{"start":13,"end":43}},{"type":"Twig.expression.type.string","value":"usa-error-message","position":{"start":13,"end":43}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":13,"end":43},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":43,"end":44}},{"type":"output","position":{"start":44,"end":65},"stack":[{"type":"Twig.expression.type.variable","value":"hint","match":["hint"],"position":{"start":44,"end":65}},{"type":"Twig.expression.type.string","value":"usa-hint","position":{"start":44,"end":65}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":44,"end":65},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":65,"end":66}},{"type":"output","position":{"start":66,"end":113},"stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"],"position":{"start":66,"end":113}},{"type":"Twig.expression.type.string","value":"usa-character-count__message","position":{"start":66,"end":113}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":66,"end":113},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\" id=\"","position":{"start":113,"end":119}},{"type":"output","position":{"start":119,"end":127},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":119,"end":127}}]},{"type":"raw","value":"\" ","position":{"start":127,"end":129}},{"type":"output","position":{"start":129,"end":166},"stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"],"position":{"start":129,"end":166}},{"type":"Twig.expression.type.string","value":"aria-live=\"polite\"","position":{"start":129,"end":166}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":129,"end":166},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n  ","position":{"start":166,"end":170}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"]}],"position":{"start":170,"end":188},"output":[{"type":"raw","value":"    You can enter up to ","position":{"start":189,"end":213}},{"type":"output","position":{"start":213,"end":227},"stack":[{"type":"Twig.expression.type.variable","value":"maxLength","match":["maxLength"],"position":{"start":213,"end":227}}]},{"type":"raw","value":" characters\n  ","position":{"start":227,"end":241}}]},"position":{"open":{"start":170,"end":188},"close":{"start":241,"end":251}}},{"type":"logic","token":{"type":"Twig.logic.type.else","match":["else"],"position":{"start":241,"end":251},"output":[{"type":"raw","value":"    ","position":{"start":252,"end":256}},{"type":"output","position":{"start":256,"end":266},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":256,"end":266}}]},{"type":"raw","value":"\n  ","position":{"start":266,"end":269}}]},"position":{"open":{"start":241,"end":251},"close":{"start":269,"end":280}}},{"type":"raw","value":"</span>\n","position":{"start":281,"end":281}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/atoms/forms/text-input/text-input.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/forms/form-element/input-box.twig");

__webpack_require__("./components/atoms/forms/form-element/form-msg.twig");

__webpack_require__("./components/atoms/forms/form-element/form-label.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"dd6068eb5df1d98f0a999e6242cb8a8c383505a0a3cbb866665a8fe39e1bccf7cf1b93ee8efa4e4c0e9a230f32df613c266ce9dbf24a4326448344b82434fc4c","data":[{"type":"output","position":{"start":0,"end":61},"stack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"],"position":{"start":0,"end":61}},{"type":"Twig.expression.type.key.period","position":{"start":0,"end":61},"key":"maxLength"},{"type":"Twig.expression.type.string","value":"<div class=\"usa-character-count\">","position":{"start":0,"end":61}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":0,"end":61},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n<div class=\"usa-form-group ","position":{"start":61,"end":89}},{"type":"output","position":{"start":89,"end":154},"stack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"],"position":{"start":89,"end":154}},{"type":"Twig.expression.type.key.period","position":{"start":89,"end":154},"key":"validationStatus"},{"type":"Twig.expression.type.string","value":"error","position":{"start":89,"end":154}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":89,"end":154},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.string","value":"usa-form-group--error","position":{"start":89,"end":154}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":89,"end":154},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" ","position":{"start":154,"end":155}},{"type":"output","position":{"start":155,"end":175},"stack":[{"type":"Twig.expression.type.variable","value":"formGroupClass","match":["formGroupClass"],"position":{"start":155,"end":175}}]},{"type":"raw","value":"\">\n  ","position":{"start":175,"end":180}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"7d1a4092f48bd197a0a46a4784811c093df52bb3c6d0a720584fe870de786c131613adc04d64fea30bfbad7ca2bf98ad3f7db0571a18adf2c5511b1e74fc6fbb"}],"withStack":[{"type":"Twig.expression.type.variable","value":"label","match":["label"]}],"position":{"start":180,"end":248}},"position":{"start":180,"end":248}},{"type":"raw","value":"\n  ","position":{"start":249,"end":252}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"msgPre","match":["msgPre"]}],"position":{"start":252,"end":267},"output":[{"type":"raw","value":"    ","position":{"start":268,"end":272}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8bd7afb3733ea56ab9a5b9f179ba78628ea676d41c1d2c4c7ec1596d7d00c6cabc1198ae98b0fe0294827bd25f9055cb69c86d6dc7f847a599b6e1f52ca6289b"}],"withStack":[{"type":"Twig.expression.type.variable","value":"msgPre","match":["msgPre"]}],"position":{"start":272,"end":339}},"position":{"start":272,"end":339}},{"type":"raw","value":"  ","position":{"start":340,"end":342}}]},"position":{"open":{"start":252,"end":267},"close":{"start":342,"end":353}}},{"type":"raw","value":"\n  ","position":{"start":354,"end":357}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"]},{"type":"Twig.expression.type.key.period","key":"validationStatus"},{"type":"Twig.expression.type.string","value":"error"},{"type":"Twig.expression.type.operator.binary","value":"==","precidence":9,"associativity":"leftToRight","operator":"=="}],"position":{"start":357,"end":402},"output":[{"type":"raw","value":"  <span class=\"usa-error-message\" id=\"input-error-message\">Helpful error message</span>\n  ","position":{"start":403,"end":493}}]},"position":{"open":{"start":357,"end":402},"close":{"start":493,"end":504}}},{"type":"raw","value":"\n  ","position":{"start":505,"end":508}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"d847c9fae78e3f5115f09e9d0391484a71ef1cc2a877337142a4b84d6f12357df2342913c2c2fe2b3dbca05f16b762e776ff7df41f87d6b1061cb3e165bd8378"}],"withStack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"]}],"position":{"start":508,"end":578}},"position":{"start":508,"end":578}},{"type":"raw","value":"\n  ","position":{"start":579,"end":582}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"msgPost","match":["msgPost"]}],"position":{"start":582,"end":598},"output":[{"type":"raw","value":"    ","position":{"start":599,"end":603}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":false,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"8bd7afb3733ea56ab9a5b9f179ba78628ea676d41c1d2c4c7ec1596d7d00c6cabc1198ae98b0fe0294827bd25f9055cb69c86d6dc7f847a599b6e1f52ca6289b"}],"withStack":[{"type":"Twig.expression.type.variable","value":"msgPost","match":["msgPost"]}],"position":{"start":603,"end":671}},"position":{"start":603,"end":671}},{"type":"raw","value":"  ","position":{"start":672,"end":674}}]},"position":{"open":{"start":582,"end":598},"close":{"start":674,"end":685}}},{"type":"raw","value":"</div>\n","position":{"start":686,"end":693}},{"type":"output","position":{"start":693,"end":727},"stack":[{"type":"Twig.expression.type.variable","value":"inputBox","match":["inputBox"],"position":{"start":693,"end":727}},{"type":"Twig.expression.type.key.period","position":{"start":693,"end":727},"key":"maxLength"},{"type":"Twig.expression.type.string","value":"</div>","position":{"start":693,"end":727}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":693,"end":727},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":727,"end":727}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-forms-text-input-text-input-stories.5e36b728.iframe.bundle.js.map