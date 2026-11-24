(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4619],{

/***/ "./node_modules/@mdx-js/react/lib/index.js":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   RP: function() { return /* binding */ useMDXComponents; },
/* harmony export */   xA: function() { return /* binding */ MDXProvider; }
/* harmony export */ });
/* unused harmony exports MDXContext, withMDXComponents */
/* unused harmony import specifier */ var React;
/* harmony import */ var react__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/react/index.js");
/**
 * @typedef {import('react').ReactNode} ReactNode
 * @typedef {import('mdx/types.js').MDXComponents} Components
 *
 * @typedef Props
 *   Configuration.
 * @property {Components | MergeComponents | null | undefined} [components]
 *   Mapping of names for JSX components to React components.
 * @property {boolean | null | undefined} [disableParentContext=false]
 *   Turn off outer component context.
 * @property {ReactNode | null | undefined} [children]
 *   Children.
 *
 * @callback MergeComponents
 *   Custom merge function.
 * @param {Components} currentComponents
 *   Current components from the context.
 * @returns {Components}
 *   Merged components.
 */



/**
 * @type {import('react').Context<Components>}
 * @deprecated
 *   This export is marked as a legacy feature.
 *   That means it’s no longer recommended for use as it might be removed
 *   in a future major release.
 *
 *   Please use `useMDXComponents` to get context based components and
 *   `MDXProvider` to set context based components instead.
 */
const MDXContext = react__WEBPACK_IMPORTED_MODULE_0__.createContext({})

/**
 * @param {import('react').ComponentType<any>} Component
 * @deprecated
 *   This export is marked as a legacy feature.
 *   That means it’s no longer recommended for use as it might be removed
 *   in a future major release.
 *
 *   Please use `useMDXComponents` to get context based components instead.
 */
function withMDXComponents(Component) {
  return boundMDXComponent

  /**
   * @param {Record<string, unknown> & {components?: Components | null | undefined}} props
   * @returns {JSX.Element}
   */
  function boundMDXComponent(props) {
    const allComponents = useMDXComponents(props.components)
    return React.createElement(Component, {...props, allComponents})
  }
}

/**
 * Get current components from the MDX Context.
 *
 * @param {Components | MergeComponents | null | undefined} [components]
 *   Additional components to use or a function that takes the current
 *   components and filters/merges/changes them.
 * @returns {Components}
 *   Current components.
 */
function useMDXComponents(components) {
  const contextComponents = react__WEBPACK_IMPORTED_MODULE_0__.useContext(MDXContext)

  // Memoize to avoid unnecessary top-level context changes
  return react__WEBPACK_IMPORTED_MODULE_0__.useMemo(() => {
    // Custom merge via a function prop
    if (typeof components === 'function') {
      return components(contextComponents)
    }

    return {...contextComponents, ...components}
  }, [contextComponents, components])
}

/** @type {Components} */
const emptyObject = {}

/**
 * Provider for MDX context
 *
 * @param {Props} props
 * @returns {JSX.Element}
 */
function MDXProvider({components, children, disableParentContext}) {
  /** @type {Components} */
  let allComponents

  if (disableParentContext) {
    allComponents =
      typeof components === 'function'
        ? components({})
        : components || emptyObject
  } else {
    allComponents = useMDXComponents(components)
  }

  return react__WEBPACK_IMPORTED_MODULE_0__.createElement(
    MDXContext.Provider,
    {value: allComponents},
    children
  )
}


/***/ }),

/***/ "./node_modules/@storybook/addon-docs/dist/index.mjs":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   Hl: function() { return /* reexport safe */ _storybook_blocks__WEBPACK_IMPORTED_MODULE_1__.Hl; },
/* harmony export */   W8: function() { return /* reexport safe */ _storybook_blocks__WEBPACK_IMPORTED_MODULE_1__.W8; },
/* harmony export */   gG: function() { return /* reexport safe */ _storybook_blocks__WEBPACK_IMPORTED_MODULE_1__.gG; },
/* harmony export */   uY: function() { return /* reexport safe */ _storybook_blocks__WEBPACK_IMPORTED_MODULE_1__.uY; }
/* harmony export */ });
/* harmony import */ var _chunk_HLWAVYOI_mjs__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/@storybook/addon-docs/dist/chunk-HLWAVYOI.mjs");
/* harmony import */ var _storybook_blocks__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./node_modules/@storybook/blocks/dist/index.mjs");




/***/ }),

/***/ "./components/atoms/button/button.stories.mdx":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var react__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/react/index.js");
/* harmony import */ var _home_ide_project_docroot_themes_custom_meck_node_modules_storybook_addon_docs_dist_shims_mdx_react_shim__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./node_modules/@mdx-js/react/lib/index.js");
/* harmony import */ var _storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./node_modules/@storybook/addon-docs/dist/index.mjs");
/* harmony import */ var _button_twig__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./components/atoms/button/button.twig");
/* harmony import */ var _button_twig__WEBPACK_IMPORTED_MODULE_3___default = /*#__PURE__*/__webpack_require__.n(_button_twig__WEBPACK_IMPORTED_MODULE_3__);
/* harmony import */ var _button_component__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__("./components/atoms/button/button.component.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_5__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__ = __webpack_require__("./node_modules/react/jsx-runtime.js");











const controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_5__/* ["default"] */ .A)(_button_component__WEBPACK_IMPORTED_MODULE_4__.schema);
const Template = args => _button_twig__WEBPACK_IMPORTED_MODULE_3___default()({
  ...args
});
function _createMdxContent(props) {
  const _components = Object.assign({
    h1: "h1",
    h3: "h3",
    p: "p",
    a: "a",
    blockquote: "blockquote",
    h2: "h2",
    strong: "strong",
    table: "table",
    thead: "thead",
    tr: "tr",
    th: "th",
    tbody: "tbody",
    td: "td"
  }, (0,_home_ide_project_docroot_themes_custom_meck_node_modules_storybook_addon_docs_dist_shims_mdx_react_shim__WEBPACK_IMPORTED_MODULE_1__/* .useMDXComponents */ .RP)(), props.components);
  return /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.Fragment, {
    children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Meta */ .W8, {
      title: "Column content/Button",
      component: "Button",
      argTypes: controlArgs
    }), "\n", "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h1, {
      id: "button",
      children: "Button"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h3, {
      id: "uswds-20-button-component",
      children: "USWDS 2.0 Button component"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.p, {
      children: ["Source: ", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.a, {
        href: "https://designsystem.digital.gov/components/button/",
        target: "_blank",
        rel: "nofollow noopener noreferrer",
        children: "https://designsystem.digital.gov/components/button/"
      })]
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Primary button",
        args: {
          text: 'Button',
          style: 'secondary'
        },
        children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.blockquote, {
          children: "\n"
        }), Template.bind({})]
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .ArgsTable */ .uY, {
      story: "Primary button"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h2, {
      id: "primary-button-against-a-dark-background",
      children: "Primary button against a dark background"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Button dark background",
        args: {
          text: 'Button',
          style: 'secondary_dark_bg'
        },
        children: Template.bind({})
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h2, {
      id: "secondary-button",
      children: "Secondary button"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Secondary button",
        args: {
          text: 'Button',
          style: 'outline'
        },
        children: Template.bind({})
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h2, {
      id: "disabled-button",
      children: "Disabled button"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Disabled button",
        args: {
          text: 'Button',
          style: 'disabled'
        },
        children: Template.bind({})
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h2, {
      id: "secondary-disabled-button",
      children: "Secondary disabled button"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Secondary disabled button",
        args: {
          text: 'Button',
          style: 'secondary_disabled'
        },
        children: Template.bind({})
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h2, {
      id: "unstyled-button",
      children: "Unstyled button"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Unstyled button",
        args: {
          text: 'Button',
          unstyled: true
        },
        children: Template.bind({})
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h1, {
      id: "developer-notes",
      children: "Developer notes"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.p, {
      children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
        children: "Button style values do match their names"
      }), "."]
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: "When applying button styles be sure to check the component definition for\navailable values. The current mappings are"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.table, {
      children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.thead, {
        children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.th, {
            children: "Name"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.th, {
            children: "value"
          })]
        })
      }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tbody, {
        children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Primary"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "secondary"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Primary dark background"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "secondary_dark_bg"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Secondary"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "outline"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Disabled"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "disabled"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Secondary Disabled"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "secondary_disabled"
          })]
        })]
      })]
    })]
  });
}
function MDXContent(props = {}) {
  const {
    wrapper: MDXLayout
  } = Object.assign({}, (0,_home_ide_project_docroot_themes_custom_meck_node_modules_storybook_addon_docs_dist_shims_mdx_react_shim__WEBPACK_IMPORTED_MODULE_1__/* .useMDXComponents */ .RP)(), props.components);
  return MDXLayout ? /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(MDXLayout, {
    ...props,
    children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_createMdxContent, {
      ...props
    })
  }) : _createMdxContent(props);
}
/* ========= */
const primaryButton = () => /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.Fragment, {
  children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)("blockquote", {
    children: "\n"
  }), "Template.bind(", ")"]
});
primaryButton.storyName = 'Primary button';
primaryButton.args = {
  text: "Button",
  style: "secondary"
};
primaryButton.parameters = {
  storySource: {
    source: '<blockquote>{\"\\n\"}</blockquote>\nargs => button({\n  ...args\n})'
  }
};
const buttonDarkBackground = Template.bind({});
buttonDarkBackground.storyName = 'Button dark background';
buttonDarkBackground.args = {
  text: "Button",
  style: "secondary_dark_bg"
};
buttonDarkBackground.parameters = {
  storySource: {
    source: 'args => button({\n  ...args\n})'
  }
};
const secondaryButton = Template.bind({});
secondaryButton.storyName = 'Secondary button';
secondaryButton.args = {
  text: "Button",
  style: "outline"
};
secondaryButton.parameters = {
  storySource: {
    source: 'args => button({\n  ...args\n})'
  }
};
const disabledButton = Template.bind({});
disabledButton.storyName = 'Disabled button';
disabledButton.args = {
  text: "Button",
  style: "disabled"
};
disabledButton.parameters = {
  storySource: {
    source: 'args => button({\n  ...args\n})'
  }
};
const secondaryDisabledButton = Template.bind({});
secondaryDisabledButton.storyName = 'Secondary disabled button';
secondaryDisabledButton.args = {
  text: "Button",
  style: "secondary_disabled"
};
secondaryDisabledButton.parameters = {
  storySource: {
    source: 'args => button({\n  ...args\n})'
  }
};
const unstyledButton = Template.bind({});
unstyledButton.storyName = 'Unstyled button';
unstyledButton.args = {
  text: "Button",
  unstyled: true
};
unstyledButton.parameters = {
  storySource: {
    source: 'args => button({\n  ...args\n})'
  }
};
const componentMeta = {
  title: 'Column content/Button',
  argTypes: controlArgs,
  tags: ['stories-mdx'],
  includeStories: ["primaryButton", "buttonDarkBackground", "secondaryButton", "disabledButton", "secondaryDisabledButton", "unstyledButton"]
};
componentMeta.parameters = componentMeta.parameters || {};
componentMeta.parameters.docs = {
  ...(componentMeta.parameters.docs || {}),
  page: MDXContent
};
/* harmony default export */ __webpack_exports__["default"] = (componentMeta);;const __namedExportsOrder = ["controlArgs","Template","primaryButton","buttonDarkBackground","secondaryButton","disabledButton","secondaryDisabledButton","unstyledButton"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Template", 0, /* binding */ Template,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder,
/* harmony export */   "buttonDarkBackground", 0, /* binding */ buttonDarkBackground,
/* harmony export */   "controlArgs", 0, /* binding */ controlArgs,
/* harmony export */   "disabledButton", 0, /* binding */ disabledButton,
/* harmony export */   "primaryButton", 0, /* binding */ primaryButton,
/* harmony export */   "secondaryButton", 0, /* binding */ secondaryButton,
/* harmony export */   "secondaryDisabledButton", 0, /* binding */ secondaryDisabledButton,
/* harmony export */   "unstyledButton", 0, /* binding */ unstyledButton
/* harmony export */ ]);


/***/ }),

/***/ "./components/atoms/button/button.component.js":
/***/ (function(module) {

module.exports={datum:{id:"button",template:"@atoms/button/button.twig"},schema:{title:"Button",description:"A button draws attention to important actions with a large selectable surface.",type:"object",required:["text","style"],properties:{text:{title:"Button Text",description:"Text inside the button.",type:"string"},style:{title:"Style",type:"string",description:"Style of the button.",default:"secondary",enum:["secondary","secondary_dark_bg","outline","disabled","secondary_disabled"],enumNames:["Primary","Primary against a dark background","Secondary","Disabled","Secondary Disabled"]},unstyled:{title:"Unstyled",type:"boolean",format:"checkbox",description:"Unstyled",default:!1},closeModal:{title:"Close modal",description:"Creates a button specifically to close modal",type:"boolean",format:"checkbox",default:!1},id:{title:"ID",type:"string"},type:{title:"Type",type:"string",default:"",enum:["","submit"],enumNames:["None","submit"]},classNames:{title:"Classnames",type:"string"}}},uiSchema:{text:{"ui:autofocus":!0}}};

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

/***/ "./node_modules/memoizerific sync recursive":
/***/ (function(module) {

function webpackEmptyContext(req) {
	var e = new Error("Cannot find module '" + req + "'");
	e.code = 'MODULE_NOT_FOUND';
	throw e;
}
webpackEmptyContext.keys = function() { return []; };
webpackEmptyContext.resolve = webpackEmptyContext;
webpackEmptyContext.id = "./node_modules/memoizerific sync recursive";
module.exports = webpackEmptyContext;

/***/ }),

/***/ "./node_modules/react/cjs/react-jsx-runtime.production.js":
/***/ (function(__unused_webpack_module, exports) {

"use strict";
/**
 * @license React
 * react-jsx-runtime.production.js
 *
 * Copyright (c) Meta Platforms, Inc. and affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */


var REACT_ELEMENT_TYPE = Symbol.for("react.transitional.element"),
  REACT_FRAGMENT_TYPE = Symbol.for("react.fragment");
function jsxProd(type, config, maybeKey) {
  var key = null;
  void 0 !== maybeKey && (key = "" + maybeKey);
  void 0 !== config.key && (key = "" + config.key);
  if ("key" in config) {
    maybeKey = {};
    for (var propName in config)
      "key" !== propName && (maybeKey[propName] = config[propName]);
  } else maybeKey = config;
  config = maybeKey.ref;
  return {
    $$typeof: REACT_ELEMENT_TYPE,
    type: type,
    key: key,
    ref: void 0 !== config ? config : null,
    props: maybeKey
  };
}
exports.Fragment = REACT_FRAGMENT_TYPE;
exports.jsx = jsxProd;
exports.jsxs = jsxProd;


/***/ }),

/***/ "./node_modules/react/jsx-runtime.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

"use strict";


if (true) {
  module.exports = __webpack_require__("./node_modules/react/cjs/react-jsx-runtime.production.js");
} else // removed by dead control flow
{}


/***/ }),

/***/ "./components/atoms/button/button.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"f52f1ebf2d298c6ee01a87076871bb385722c5f5211664c633fca945d2730efc738fbe3ce638e48291b73d4fa6922d7b487ff2e82b46e1dcbb49bc3df86762a1","data":[{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"inverse","match":["inverse"]}],"position":{"start":0,"end":16},"output":[{"type":"raw","value":"<div class=\"bg-base-darkest padding-1\" style=\"max-width: fit-content\">\n  ","position":{"start":17,"end":90}}]},"position":{"open":{"start":0,"end":16},"close":{"start":90,"end":101}}},{"type":"raw","value":"  <button class=\"usa-button\n","position":{"start":102,"end":130}},{"type":"output","position":{"start":130,"end":166},"stack":[{"type":"Twig.expression.type.variable","value":"unstyled","match":["unstyled"],"position":{"start":130,"end":166}},{"type":"Twig.expression.type.string","value":"usa-button--unstyled","position":{"start":130,"end":166}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":130,"end":166},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":166,"end":167}},{"type":"output","position":{"start":167,"end":193},"stack":[{"type":"Twig.expression.type.variable","value":"big","match":["big"],"position":{"start":167,"end":193}},{"type":"Twig.expression.type.string","value":"usa-button--big","position":{"start":167,"end":193}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":167,"end":193},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":193,"end":194}},{"type":"output","position":{"start":194,"end":294},"stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"],"position":{"start":194,"end":294}},{"type":"Twig.expression.type.string","value":"disabled","position":{"start":194,"end":294}},{"type":"Twig.expression.type.operator.binary","value":"!=","position":{"start":194,"end":294},"precidence":9,"associativity":"leftToRight","operator":"!="},{"type":"Twig.expression.type.variable","value":"style","match":["style"],"position":{"start":194,"end":294}},{"type":"Twig.expression.type.string","value":"secondary_disabled","position":{"start":194,"end":294}},{"type":"Twig.expression.type.operator.binary","value":"!=","position":{"start":194,"end":294},"precidence":9,"associativity":"leftToRight","operator":"!="},{"type":"Twig.expression.type.operator.binary","value":"and","position":{"start":194,"end":294},"precidence":13,"associativity":"leftToRight","operator":"and"},{"type":"Twig.expression.type.variable","value":"unstyled","match":["unstyled"],"position":{"start":194,"end":294}},{"type":"Twig.expression.type.bool","value":true,"position":{"start":194,"end":294}},{"type":"Twig.expression.type.operator.binary","value":"!=","position":{"start":194,"end":294},"precidence":9,"associativity":"leftToRight","operator":"!="},{"type":"Twig.expression.type.operator.binary","value":"and","position":{"start":194,"end":294},"precidence":13,"associativity":"leftToRight","operator":"and"},{"type":"Twig.expression.type.string","value":"usa-button--","position":{"start":194,"end":294}},{"type":"Twig.expression.type.variable","value":"style","match":["style"],"position":{"start":194,"end":294}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":194,"end":294},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":194,"end":294},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":294,"end":295}},{"type":"output","position":{"start":295,"end":354},"stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"],"position":{"start":295,"end":354}},{"type":"Twig.expression.type.string","value":"secondary_disabled","position":{"start":295,"end":354}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":295,"end":354},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.string","value":"usa-button--outline","position":{"start":295,"end":354}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":295,"end":354},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":354,"end":355}},{"type":"output","position":{"start":355,"end":390},"stack":[{"type":"Twig.expression.type.variable","value":"inverse","match":["inverse"],"position":{"start":355,"end":390}},{"type":"Twig.expression.type.string","value":"usa-button--inverse","position":{"start":355,"end":390}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":355,"end":390},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n","position":{"start":390,"end":391}},{"type":"output","position":{"start":391,"end":419},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":391,"end":419}},{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":391,"end":419}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":391,"end":419},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\"\n    ","position":{"start":419,"end":425}},{"type":"output","position":{"start":425,"end":492},"stack":[{"type":"Twig.expression.type.variable","value":"style","match":["style"],"position":{"start":425,"end":492}},{"type":"Twig.expression.type.string","value":"disabled","position":{"start":425,"end":492}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":425,"end":492},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.variable","value":"style","match":["style"],"position":{"start":425,"end":492}},{"type":"Twig.expression.type.string","value":"secondary_disabled","position":{"start":425,"end":492}},{"type":"Twig.expression.type.operator.binary","value":"==","position":{"start":425,"end":492},"precidence":9,"associativity":"leftToRight","operator":"=="},{"type":"Twig.expression.type.operator.binary","value":"or","position":{"start":425,"end":492},"precidence":14,"associativity":"leftToRight","operator":"or"},{"type":"Twig.expression.type.string","value":"disabled","position":{"start":425,"end":492}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":425,"end":492},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n    ","position":{"start":492,"end":497}},{"type":"output","position":{"start":497,"end":531},"stack":[{"type":"Twig.expression.type.variable","value":"closeModal","match":["closeModal"],"position":{"start":497,"end":531}},{"type":"Twig.expression.type.string","value":"data-close-modal","position":{"start":497,"end":531}},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":497,"end":531},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n    ","position":{"start":531,"end":536}},{"type":"output","position":{"start":536,"end":560},"stack":[{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":536,"end":560}},{"type":"Twig.expression.type.string","value":"type=","position":{"start":536,"end":560}},{"type":"Twig.expression.type.variable","value":"type","match":["type"],"position":{"start":536,"end":560}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":536,"end":560},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":536,"end":560},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":"\n    ","position":{"start":560,"end":565}},{"type":"output","position":{"start":565,"end":583},"stack":[{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":565,"end":583}},{"type":"Twig.expression.type.string","value":"id=","position":{"start":565,"end":583}},{"type":"Twig.expression.type.variable","value":"id","match":["id"],"position":{"start":565,"end":583}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":565,"end":583},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":565,"end":583},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n    ","position":{"start":583,"end":589}},{"type":"logic","token":{"type":"Twig.logic.type.block","blockName":"button_content","position":{"start":589,"end":615},"output":[{"type":"raw","value":"      ","position":{"start":616,"end":622}},{"type":"output","position":{"start":622,"end":632},"stack":[{"type":"Twig.expression.type.variable","value":"text","match":["text"],"position":{"start":622,"end":632}}]},{"type":"raw","value":"\n      ","position":{"start":632,"end":639}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"]}],"position":{"start":639,"end":653},"output":[{"type":"raw","value":"        <img src=\"","position":{"start":654,"end":672}},{"type":"output","position":{"start":672,"end":687},"stack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"],"position":{"start":672,"end":687}},{"type":"Twig.expression.type.key.period","position":{"start":672,"end":687},"key":"src"}]},{"type":"raw","value":"\" ","position":{"start":687,"end":689}},{"type":"output","position":{"start":689,"end":743},"stack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"],"position":{"start":689,"end":743}},{"type":"Twig.expression.type.key.period","position":{"start":689,"end":743},"key":"classNames"},{"type":"Twig.expression.type.string","value":"class=\"","position":{"start":689,"end":743}},{"type":"Twig.expression.type.variable","value":"image","match":["image"],"position":{"start":689,"end":743}},{"type":"Twig.expression.type.key.period","position":{"start":689,"end":743},"key":"classNames"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":689,"end":743},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.string","value":"\"","position":{"start":689,"end":743}},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":689,"end":743},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":689,"end":743},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":" alt=\"","position":{"start":743,"end":749}},{"type":"output","position":{"start":749,"end":764},"stack":[{"type":"Twig.expression.type.variable","value":"image","match":["image"],"position":{"start":749,"end":764}},{"type":"Twig.expression.type.key.period","position":{"start":749,"end":764},"key":"alt"}]},{"type":"raw","value":"\"/>\n      ","position":{"start":764,"end":774}}]},"position":{"open":{"start":639,"end":653},"close":{"start":774,"end":785}}},{"type":"raw","value":"    ","position":{"start":786,"end":790}}]},"position":{"open":{"start":589,"end":615},"close":{"start":790,"end":804}}},{"type":"raw","value":"  </button>\n  ","position":{"start":805,"end":819}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"inverse","match":["inverse"]}],"position":{"start":819,"end":835},"output":[{"type":"raw","value":"</div>\n","position":{"start":836,"end":843}}]},"position":{"open":{"start":819,"end":835},"close":{"start":843,"end":854}}},{"type":"raw","value":"\n","position":{"start":855,"end":855}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=atoms-button-button-stories-mdx.2267caa8.iframe.bundle.js.map