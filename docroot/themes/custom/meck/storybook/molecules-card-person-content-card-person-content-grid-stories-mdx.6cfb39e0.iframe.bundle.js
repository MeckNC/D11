(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[4561],{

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

/***/ "./components/molecules/card-person-content/card-person-content-grid.stories.mdx":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var react__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/react/index.js");
/* harmony import */ var _home_ide_project_docroot_themes_custom_meck_node_modules_storybook_addon_docs_dist_shims_mdx_react_shim__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./node_modules/@mdx-js/react/lib/index.js");
/* harmony import */ var _storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./node_modules/@storybook/addon-docs/dist/index.mjs");
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./components/molecules/card-person-content/_demo.twig");
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_3___default = /*#__PURE__*/__webpack_require__.n(_demo_twig__WEBPACK_IMPORTED_MODULE_3__);
/* harmony import */ var _templates_section_card_container_card_container_section__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__("./components/templates/section/card-container/card-container.section.js");
/* harmony import */ var _utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_5__ = __webpack_require__("./utils/schemaToArgs.js");
/* harmony import */ var react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__ = __webpack_require__("./node_modules/react/jsx-runtime.js");











const controlArgs = (0,_utils_schemaToArgs__WEBPACK_IMPORTED_MODULE_5__/* ["default"] */ .A)(_templates_section_card_container_card_container_section__WEBPACK_IMPORTED_MODULE_4__/* .schema */ .wQ);
const Template = args => _demo_twig__WEBPACK_IMPORTED_MODULE_3___default()({
  ...args
});
function _createMdxContent(props) {
  const _components = Object.assign({
    h1: "h1",
    p: "p",
    h2: "h2",
    table: "table",
    thead: "thead",
    tr: "tr",
    th: "th",
    tbody: "tbody",
    td: "td",
    strong: "strong",
    ul: "ul",
    li: "li"
  }, (0,_home_ide_project_docroot_themes_custom_meck_node_modules_storybook_addon_docs_dist_shims_mdx_react_shim__WEBPACK_IMPORTED_MODULE_1__/* .useMDXComponents */ .RP)(), props.components);
  return /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.Fragment, {
    children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Meta */ .W8, {
      title: "Cards/Person content",
      component: "Grid",
      argTypes: controlArgs
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h1, {
      id: "example",
      children: "Example"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: "A card container with Person content component Grid in it."
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Grid",
        args: {
          header: 'center',
          bgColor: 'color-faded-purple',
          mainContainer: {
            width: '12',
            outerSpacing: 'lg',
            innerSpacing: 'remove'
          },
          desktopDisplay: {
            displayType: 'slider',
            slideShowItems: 4
          },
          mobileDisplay: {
            displayType: 'slider',
            slideWidth: 'full'
          }
        },
        argTypes: controlArgs,
        children: Template.bind({})
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .ArgsTable */ .uY, {
      story: "Grid"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h2, {
      id: "recommended-settings",
      children: "Recommended settings"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.table, {
      children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.thead, {
        children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.th, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.th, {
            children: "Field"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.th, {
            children: "Value"
          })]
        })
      }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tbody, {
        children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
              children: "Card container"
            })
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {})]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Background color"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Faded purple or overlay gray"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
              children: "Main content area"
            })
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {})]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Content container width"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "12 columns"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Outer spacing"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Large"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Inner spacing"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "None"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
              children: "Desktop display for body region"
            })
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {})]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Display type"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Slider"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Number of slides to show"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "4"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
              children: "Mobile display for body region"
            })
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {})]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Display type"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Slider"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Slide width"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Full width"
          })]
        })]
      })]
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h2, {
      id: "recommended-content",
      children: "Recommended content"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: "Recommended content for each region."
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
        children: "Header Region"
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.ul, {
      children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.li, {
        children: ["Subheader", "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.ul, {
          children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
            children: "Type: H2"
          }), "\n"]
        }), "\n"]
      }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.li, {
        children: ["Image", "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.ul, {
          children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
            children: "Type: Image"
          }), "\n"]
        }), "\n"]
      }), "\n"]
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
        children: "Body Region"
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.ul, {
      children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
        children: "1-20 Person content card slider"
      }), "\n"]
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
        children: "Footer Region"
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.ul, {
      children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
        children: "None"
      }), "\n"]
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
const grid = Template.bind({});
grid.storyName = 'Grid';
grid.argTypes = controlArgs;
grid.args = {
  header: "center",
  bgColor: "color-faded-purple",
  mainContainer: {
    width: "12",
    outerSpacing: "lg",
    innerSpacing: "remove"
  },
  desktopDisplay: {
    displayType: "slider",
    slideShowItems: 4
  },
  mobileDisplay: {
    displayType: "slider",
    slideWidth: "full"
  }
};
grid.parameters = {
  storySource: {
    source: 'args => demo({\n  ...args\n})'
  }
};
const componentMeta = {
  title: 'Cards/Person content',
  argTypes: controlArgs,
  tags: ['stories-mdx'],
  includeStories: ["grid"]
};
componentMeta.parameters = componentMeta.parameters || {};
componentMeta.parameters.docs = {
  ...(componentMeta.parameters.docs || {}),
  page: MDXContent
};
/* harmony default export */ __webpack_exports__["default"] = (componentMeta);;const __namedExportsOrder = ["controlArgs","Template","grid"];
/* harmony export */ __webpack_require__.d(__webpack_exports__, [
/* harmony export */   "Template", 0, /* binding */ Template,
/* harmony export */   "__namedExportsOrder", 0, /* binding */ __namedExportsOrder,
/* harmony export */   "controlArgs", 0, /* binding */ controlArgs,
/* harmony export */   "grid", 0, /* binding */ grid
/* harmony export */ ]);


/***/ }),

/***/ "./components/00-base/colors/colors.component.js":
/***/ (function(module) {

module.exports={datum:{id:"colors"},schema:{title:"Colors",type:"object",required:[],properties:{primaryColor:{title:"Primary color",type:"string",default:"purple",enum:["teal","poppy-red","poppy-red-adjusted","purple"],enumNames:["Teal","Poppy red","Poppy red adjusted","Purple"]},textColor:{title:"Text color",type:"string",default:"black",enum:["black","adjusted-cool-gray","white"],enumNames:["Black","Adjusted cool gray","White"]},secondaryColor:{title:"Secondary color",type:"string",enum:["cool-gray","gold","blue","green","logo-blue"],enumNames:["Cool gray","Gold","Blue","Green","Logo blue"]},gradientColor:{title:"Gradient color",type:"string",enum:["teal","gray","purple","red","gold","green","blue"],enumNames:["Teal","Gray","Purple","Red","Gold","Green","Blue"]},bgColor:{title:"Background color",type:"string",enum:["overlay-gray","faded-purple"],enumNames:["Overlay gray","Faded purple"]},bgColorLightText:{title:"Background color for light text",type:"string",enum:["primary-color-teal","primary-color-poppy-red-adjusted","primary-color-purple","secondary-color-logo-blue","gradient-color-purple"],enumNames:["Teal","Poppy red","Purple","Logo blue","Gradient purple"]}}},uiSchema:{primaryColors:{"ui:widget":"color_picker"}}};const colors=JSON.parse(JSON.stringify(module.exports)),gradientColors={enum:[...colors.schema.properties.gradientColor.enum.map(a=>"gradient-color-"+a)],enumNames:[...colors.schema.properties.gradientColor.enumNames.map(a=>"Gradient "+a)],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"gradient-color-teal":{style:"background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)",group:["Gradient"]},"gradient-color-gray":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)",group:["Gradient"]},"gradient-color-purple":{style:"background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)",group:["Gradient"]},"gradient-color-red":{style:"background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)",group:["Gradient"]},"gradient-color-gold":{style:"background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)",group:["Gradient"]},"gradient-color-green":{style:"background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)",group:["Gradient"]},"gradient-color-blue":{style:"background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)",group:["Gradient"]}}}};module.exports.gradient=gradientColors;const bgColors={enum:[...colors.schema.properties.bgColor.enum.map(a=>"color-"+a)],enumNames:[...colors.schema.properties.bgColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"color-overlay-gray":{style:"background-color: #f5f5f6",group:["Background"]},"color-faded-purple":{style:"background-color: #f5f5fa",group:["Background"]}}}};module.exports.bgColor=bgColors;const primaryColors={enum:[...colors.schema.properties.primaryColor.enum.map(a=>"primary-color-"+a)],enumNames:[...colors.schema.properties.primaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"primary-color-teal":{style:"background-color: #00768a",group:["Primary"]},"primary-color-poppy-red":{style:"background-color: #ef3e3d",group:["Primary"]},"primary-color-poppy-red-adjusted":{style:"background-color: #d93838",group:["Primary"]},"primary-color-purple":{style:"background-color: #211746",group:["Primary"]}}}};module.exports.primaryColor=primaryColors;const secondaryColors={enum:[...colors.schema.properties.secondaryColor.enum.map(a=>"secondary-color-"+a)],enumNames:[...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:displayGroups":!1,"ui:colorProps":{"secondary-color-cool-gray":{style:"background-color: #a1a1a4",group:["Secondary"]},"secondary-color-gold":{style:"background-color: #c1962e",group:["Secondary"]},"secondary-color-blue":{style:"background-color: #5aa3d2",group:["Secondary"]},"secondary-color-green":{style:"background-color: #b0d239",group:["Secondary"]},"secondary-color-logo-blue":{style:"background-color: #001e62",group:["Secondary"]}}}};module.exports.secondaryColor=secondaryColors;const allBgColors={enum:[...bgColors.enum,...primaryColors.enum,...secondaryColors.enum,...gradientColors.enum],enumNames:[...bgColors.enumNames,...primaryColors.enumNames,...secondaryColors.enumNames,...gradientColors.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...bgColors.uiSchema["ui:colorProps"],...primaryColors.uiSchema["ui:colorProps"],...secondaryColors.uiSchema["ui:colorProps"],...gradientColors.uiSchema["ui:colorProps"]}}};module.exports.allBgColor=allBgColors;const highlight={enum:[...primaryColors.enum,...colors.schema.properties.textColor.enum.map(a=>"text-color-"+a),...secondaryColors.enum,null],enumNames:[...colors.schema.properties.primaryColor.enumNames,...colors.schema.properties.textColor.enumNames,...colors.schema.properties.secondaryColor.enumNames],uiSchema:{"ui:widget":"color_picker","ui:colorProps":{...primaryColors.uiSchema["ui:colorProps"],"text-color-black":{style:"background-color: #333",group:["Text"]},"text-color-adjusted-cool-gray":{style:"background-color: #5d594d",group:["Text"]},"text-color-white":{style:"background-color: #fff",group:["Text"]},...secondaryColors.uiSchema["ui:colorProps"]}}};module.exports.highlight=highlight;

/***/ }),

/***/ "./components/atoms/tag/tag.component.js":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

const color=__webpack_require__("./components/00-base/colors/colors.component.js");module.exports={datum:{id:"tag",template:"@atoms/tag/tag.twig"},schema:{title:"Tag",description:"A tag draws attention to new or categorized content elements.",type:"object",required:["color"],properties:{text:{title:"Tag Text",description:"Text inside the tag.",type:"string"},color:{title:"Tag color",type:"string",default:"primary-color-teal",enum:color.allBgColor.enum,enumNames:color.allBgColor.enumNames},big:{title:"Big Tag",type:"boolean",format:"checkbox",description:"Big Tag",default:!1},ariaHidden:{title:"Hidden from screen reader",type:"boolean"}}},uiSchema:{text:{"ui:autofocus":!0},ariaHidden:{"ui:widget":"hidden"},color:color.allBgColor.uiSchema}};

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

/***/ "./components/molecules/card-person-content/_demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/molecules/card-person-content/card-person-content.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/atoms/image/image.twig");

__webpack_require__("./components/templates/section/card-container/card-container.html.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"bd31c8b7bea6a67eb769027fa7462ff3b2b2cf0f20a0ed05a792a74f02a5d13a6e0c3e63f41c0580bf3cb657048e5711f41131de8b7eb3fdcc2964ca5bc56cc8","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"dbca6cc94a9146c1286ef0ee2a74efc4143c6e053d1b634ffb68fd3817681509fecf1f20d0dc0e60678562c6537ad845e41a6b17552b7ad203ab081ad5d95724"}],"position":{"start":0,"end":74}},"position":{"start":0,"end":74}},{"type":"raw","value":"\n","position":{"start":75,"end":76}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"row_one","position":{"start":76,"end":93},"output":[{"type":"raw","value":"  ","position":{"start":94,"end":96}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.string","value":"images/storybook/image-styles/142x142.png"}],"position":{"start":96,"end":157}},"position":{"start":96,"end":157}},{"type":"raw","value":"  ","position":{"start":158,"end":160}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"097621720e5dbcf2f9a310cabe84a680e496b973aa37c05847d3be9303c35a7bf2050daa2d23073d47c3a0839a27cf405ebc8819b214e926e3df3ff1c4776e0f"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"image"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"src"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"alt"},{"type":"Twig.expression.type.string","value":"Some example alt text"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":160,"end":284}},"position":{"start":160,"end":284}},{"type":"raw","value":"  ","position":{"start":285,"end":287}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.number","value":2,"match":["2",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.string","value":"Meet the County Leadership Team<br> & the County Commissioners"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":287,"end":430}},"position":{"start":287,"end":430}}]},"position":{"open":{"start":76,"end":93},"close":{"start":431,"end":443}}},{"type":"raw","value":"\n","position":{"start":444,"end":445}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":445,"end":467}},"position":{"start":445,"end":467}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"image","expression":[{"type":"Twig.expression.type.string","value":"images/storybook/image-styles/142x142.png"}],"position":{"start":468,"end":529}},"position":{"start":468,"end":529}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"i","expression":[{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.number","value":8,"match":["8",null]},{"type":"Twig.expression.type.operator.binary","value":"..","precidence":20,"associativity":"leftToRight","operator":".."}],"position":{"start":530,"end":549},"output":[{"type":"raw","value":"  ","position":{"start":550,"end":552}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"c","position":{"start":552,"end":563},"output":[{"type":"raw","value":"    ","position":{"start":564,"end":568}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"9e4d74c7b2495c9f3d24e1b55cb8031de24d550bf5c5f965a78548cba9e3bfd287cbc16d2c4b1e2cc386f1e3b81304a863b659e0bbee7d872f47f5e68dd619f5"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"image"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"src"},{"type":"Twig.expression.type.variable","value":"image","match":["image"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"alt"},{"type":"Twig.expression.type.string","value":"Some example alt text"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"name"},{"type":"Twig.expression.type.string","value":"George Dunlap"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"jobTitle"},{"type":"Twig.expression.type.string","value":"Chairman"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.string","value":"#"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":568,"end":837}},"position":{"start":568,"end":837}},{"type":"raw","value":"  ","position":{"start":838,"end":840}}]},"position":{"open":{"start":552,"end":563},"close":{"start":840,"end":852}}},{"type":"raw","value":"  ","position":{"start":853,"end":855}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.variable","value":"c","match":["c"]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":855,"end":893}},"position":{"start":855,"end":893}}]},"position":{"open":{"start":530,"end":549},"close":{"start":894,"end":906}}},{"type":"raw","value":"\n","position":{"start":907,"end":908}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_three","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":908,"end":932}},"position":{"start":908,"end":932}},{"type":"raw","value":"\n","position":{"start":933,"end":934}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"region_attributes","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":934,"end":1068}},"position":{"start":934,"end":1068}},{"type":"raw","value":"\n","position":{"start":1069,"end":1070}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"content","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type.variable","value":"row_one","match":["row_one"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type.variable","value":"row_three","match":["row_three"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1070,"end":1163}},"position":{"start":1070,"end":1163}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-card-person-content-card-person-content-grid-stories-mdx.6cfb39e0.iframe.bundle.js.map