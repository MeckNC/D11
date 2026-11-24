(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[103],{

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

/***/ "./components/molecules/card-icon-text/card-icon-text-grid.stories.mdx":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var react__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/react/index.js");
/* harmony import */ var _home_ide_project_docroot_themes_custom_meck_node_modules_storybook_addon_docs_dist_shims_mdx_react_shim__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./node_modules/@mdx-js/react/lib/index.js");
/* harmony import */ var _storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./node_modules/@storybook/addon-docs/dist/index.mjs");
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./components/molecules/card-icon-text/_demo.twig");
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
      title: "Cards/Icon text",
      component: "Grid",
      argTypes: controlArgs
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h1, {
      id: "example",
      children: "Example"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: "A card container with Icon text cards in it."
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Grid",
        args: {
          header: 'center',
          bgColor: 'none',
          outerSpacing: 'sm',
          mainContainer: {
            width: '8',
            outerSpacing: 'remove',
            innerSpacing: 'remove'
          },
          desktopDisplay: {
            displayType: 'grid',
            numberOfColumns: 5,
            cardSpacing: '3',
            cardAlignment: 'center'
          },
          mobileDisplay: {
            displayType: 'collapsible',
            numberOfColumns: 2,
            cardSpacing: 3,
            collapsibleShowItems: 6
          }
        },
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
            children: "Background"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "none"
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
            children: "8 columns"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
              children: "Tag"
            })
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {})]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "None of these settings are used"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {})]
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
            children: "Grid"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Number of columns in each row"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "5"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Card spacing"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Icon text"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Card alignment"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Center"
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
            children: "Collapsible"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Number of columns in each row"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "2"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Card spacing"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Icon text"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "collapsibleShowItems"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "6"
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
      children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
        children: "Subheader"
      }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
        children: "Type: H2"
      }), "\n"]
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
        children: "Body Region"
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.ul, {
      children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
        children: "1-15 Icon text cards"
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
grid.args = {
  header: "center",
  bgColor: "none",
  outerSpacing: "sm",
  mainContainer: {
    width: "8",
    outerSpacing: "remove",
    innerSpacing: "remove"
  },
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 5,
    cardSpacing: "3",
    cardAlignment: "center"
  },
  mobileDisplay: {
    displayType: "collapsible",
    numberOfColumns: 2,
    cardSpacing: 3,
    collapsibleShowItems: 6
  }
};
grid.parameters = {
  storySource: {
    source: 'args => demo({\n  ...args\n})'
  }
};
const componentMeta = {
  title: 'Cards/Icon text',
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

/***/ "./components/atoms/icon/icon-fa/icon-fa.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc","data":[{"type":"output","position":{"start":0,"end":36},"stack":[{"type":"Twig.expression.type._function","position":{"start":0,"end":36},"fn":"attach_library","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("],"position":{"start":0,"end":36}},{"type":"Twig.expression.type.string","value":"meck/icon-fa","position":{"start":0,"end":36}},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"position":{"start":0,"end":36},"expression":false}]}]},{"type":"raw","value":"\n\n<i\n  class=\"meckco-fa-icon fa-","position":{"start":36,"end":68}},{"type":"output","position":{"start":68,"end":81},"stack":[{"type":"Twig.expression.type.variable","value":"faStyle","match":["faStyle"],"position":{"start":68,"end":81}}]},{"type":"raw","value":" fa-","position":{"start":81,"end":85}},{"type":"output","position":{"start":85,"end":97},"stack":[{"type":"Twig.expression.type.variable","value":"faIcon","match":["faIcon"],"position":{"start":85,"end":97}}]},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"]}],"position":{"start":97,"end":112},"output":[{"type":"raw","value":" fa-","position":{"start":112,"end":116}},{"type":"output","position":{"start":116,"end":128},"stack":[{"type":"Twig.expression.type.variable","value":"faSize","match":["faSize"],"position":{"start":116,"end":128}}]}]},"position":{"open":{"start":97,"end":112},"close":{"start":128,"end":139}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"]}],"position":{"start":139,"end":153},"output":[{"type":"raw","value":" meckco-","position":{"start":153,"end":161}},{"type":"output","position":{"start":161,"end":172},"stack":[{"type":"Twig.expression.type.variable","value":"color","match":["color"],"position":{"start":161,"end":172}}]}]},"position":{"open":{"start":139,"end":153},"close":{"start":172,"end":183}}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"]}],"position":{"start":183,"end":202},"output":[{"type":"raw","value":" ","position":{"start":202,"end":203}},{"type":"output","position":{"start":203,"end":219},"stack":[{"type":"Twig.expression.type.variable","value":"classNames","match":["classNames"],"position":{"start":203,"end":219}}]}]},"position":{"open":{"start":183,"end":202},"close":{"start":219,"end":230}}},{"type":"raw","value":"\"\n  aria-hidden=\"true\"\n  ","position":{"start":230,"end":255}},{"type":"logic","token":{"type":"Twig.logic.type.if","stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"]}],"position":{"start":255,"end":269},"output":[{"type":"raw","value":"title=\"","position":{"start":269,"end":276}},{"type":"output","position":{"start":276,"end":287},"stack":[{"type":"Twig.expression.type.variable","value":"title","match":["title"],"position":{"start":276,"end":287}}]},{"type":"raw","value":"\"","position":{"start":287,"end":288}}]},"position":{"open":{"start":255,"end":269},"close":{"start":288,"end":299}}},{"type":"raw","value":"></i>\n","position":{"start":300,"end":306}},{"type":"raw","value":"\n<svg class=\"meckco-fa-extlink-guard\" aria-hidden=\"true\" focusable=\"false\" width=\"0\" height=\"0\" style=\"display:none\"></svg>\n","position":{"start":588,"end":588}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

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

/***/ "./components/molecules/card-icon-text/_demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/molecules/card-icon-text/card-icon-text.twig");

__webpack_require__("./components/atoms/subheading/subheading.twig");

__webpack_require__("./components/templates/section/card-container/card-container.html.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"f045adc73962baad2a72dac75620365f2bb946719dfa615317a0c7675a279db97865b5ef7bf88979e0e940f17762f49f5536b6f14947bfd00591c29fd0f9bba0","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"dbca6cc94a9146c1286ef0ee2a74efc4143c6e053d1b634ffb68fd3817681509fecf1f20d0dc0e60678562c6537ad845e41a6b17552b7ad203ab081ad5d95724"}],"position":{"start":0,"end":74}},"position":{"start":0,"end":74}},{"type":"raw","value":"\n","position":{"start":75,"end":76}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"row_one","position":{"start":76,"end":93},"output":[{"type":"raw","value":"  ","position":{"start":94,"end":96}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"3044cd4205f08b8f30c00f42e4ea9b776ea3ed0ccffbf8986e64a3d6f9cb583502c96bfaa06000f41af3ff4f4649a207eebe0bf96260f81f2ca3c9811c0c1d33"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"heading"},{"type":"Twig.expression.type.number","value":2,"match":["2",null]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"text"},{"type":"Twig.expression.type.string","value":"Quick Links"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":96,"end":188}},"position":{"start":96,"end":188}}]},"position":{"open":{"start":76,"end":93},"close":{"start":189,"end":201}}},{"type":"raw","value":"\n","position":{"start":202,"end":203}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":203,"end":225}},"position":{"start":203,"end":225}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"i","expression":[{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.number","value":5,"match":["5",null]},{"type":"Twig.expression.type.operator.binary","value":"..","precidence":20,"associativity":"leftToRight","operator":".."}],"position":{"start":226,"end":245},"output":[{"type":"raw","value":"  ","position":{"start":246,"end":248}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"c","position":{"start":248,"end":259},"output":[{"type":"raw","value":"    ","position":{"start":260,"end":264}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"651537e40e74e0b45f04d4671fcb2973b971721140ae5560a2edff6a848e1e4edcbcb305f6a2af3c1e46ee9e3b4868b8fbc4b6345593d3c5055020062dba3531"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.string","value":"secondary-color-blue"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"icon"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faIcon"},{"type":"Twig.expression.type.string","value":"phone"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faStyle"},{"type":"Twig.expression.type.string","value":"light"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"color"},{"type":"Twig.expression.type.string","value":"primary-color-poppy-red"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.string","value":"Contact Us"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.string","value":"#"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.string","value":"_blank"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":264,"end":610}},"position":{"start":264,"end":610}},{"type":"raw","value":"  ","position":{"start":611,"end":613}}]},"position":{"open":{"start":248,"end":259},"close":{"start":613,"end":625}}},{"type":"raw","value":"  ","position":{"start":626,"end":628}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.variable","value":"c","match":["c"]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":628,"end":666}},"position":{"start":628,"end":666}}]},"position":{"open":{"start":226,"end":245},"close":{"start":667,"end":679}}},{"type":"raw","value":"\n","position":{"start":680,"end":681}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"c","position":{"start":681,"end":692},"output":[{"type":"raw","value":"  ","position":{"start":693,"end":695}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"651537e40e74e0b45f04d4671fcb2973b971721140ae5560a2edff6a848e1e4edcbcb305f6a2af3c1e46ee9e3b4868b8fbc4b6345593d3c5055020062dba3531"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.string","value":"secondary-color-blue"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"icon"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faIcon"},{"type":"Twig.expression.type.string","value":"phone"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faStyle"},{"type":"Twig.expression.type.string","value":"light"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"color"},{"type":"Twig.expression.type.string","value":"primary-color-poppy-red"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.string","value":"Learn more about this item"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.string","value":"#"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.string","value":"_blank"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":695,"end":1031}},"position":{"start":695,"end":1031}}]},"position":{"open":{"start":681,"end":692},"close":{"start":1032,"end":1044}}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.variable","value":"c","match":["c"]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":1045,"end":1083}},"position":{"start":1045,"end":1083}},{"type":"raw","value":"\n","position":{"start":1084,"end":1085}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"i","expression":[{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.number","value":6,"match":["6",null]},{"type":"Twig.expression.type.operator.binary","value":"..","precidence":20,"associativity":"leftToRight","operator":".."}],"position":{"start":1085,"end":1104},"output":[{"type":"raw","value":"  ","position":{"start":1105,"end":1107}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"c","position":{"start":1107,"end":1118},"output":[{"type":"raw","value":"    ","position":{"start":1119,"end":1123}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"651537e40e74e0b45f04d4671fcb2973b971721140ae5560a2edff6a848e1e4edcbcb305f6a2af3c1e46ee9e3b4868b8fbc4b6345593d3c5055020062dba3531"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.string","value":"secondary-color-blue"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"icon"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faIcon"},{"type":"Twig.expression.type.string","value":"phone"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"faStyle"},{"type":"Twig.expression.type.string","value":"light"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"color"},{"type":"Twig.expression.type.string","value":"primary-color-poppy-red"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.string","value":"Contact Us"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.string","value":"#"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"target"},{"type":"Twig.expression.type.string","value":"_blank"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1123,"end":1469}},"position":{"start":1123,"end":1469}},{"type":"raw","value":"  ","position":{"start":1470,"end":1472}}]},"position":{"open":{"start":1107,"end":1118},"close":{"start":1472,"end":1484}}},{"type":"raw","value":"  ","position":{"start":1485,"end":1487}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.variable","value":"c","match":["c"]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":1487,"end":1525}},"position":{"start":1487,"end":1525}}]},"position":{"open":{"start":1085,"end":1104},"close":{"start":1526,"end":1538}}},{"type":"raw","value":"\n","position":{"start":1539,"end":1540}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_three","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":1540,"end":1564}},"position":{"start":1540,"end":1564}},{"type":"raw","value":"\n","position":{"start":1565,"end":1566}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"region_attributes","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1566,"end":1700}},"position":{"start":1566,"end":1700}},{"type":"raw","value":"\n","position":{"start":1701,"end":1702}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"content","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type.variable","value":"row_one","match":["row_one"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type.variable","value":"row_three","match":["row_three"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":1702,"end":1795}},"position":{"start":1702,"end":1795}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ }),

/***/ "./components/molecules/card-icon-text/card-icon-text.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/atoms/icon/icon-fa/icon-fa.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"651537e40e74e0b45f04d4671fcb2973b971721140ae5560a2edff6a848e1e4edcbcb305f6a2af3c1e46ee9e3b4868b8fbc4b6345593d3c5055020062dba3531","data":[{"type":"raw","value":"<div class=\"icon-text\">\n  <div class=\"icon-text--content\">\n    <a href=\"","position":{"start":0,"end":72}},{"type":"output","position":{"start":72,"end":89},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":72,"end":89}},{"type":"Twig.expression.type.key.period","position":{"start":72,"end":89},"key":"link"},{"type":"Twig.expression.type.key.period","position":{"start":72,"end":89},"key":"url"}]},{"type":"raw","value":"\" ","position":{"start":89,"end":91}},{"type":"output","position":{"start":91,"end":131},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":91,"end":131}},{"type":"Twig.expression.type.key.period","position":{"start":91,"end":131},"key":"target"},{"type":"Twig.expression.type.string","value":"target=","position":{"start":91,"end":131}},{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":91,"end":131}},{"type":"Twig.expression.type.key.period","position":{"start":91,"end":131},"key":"target"},{"type":"Twig.expression.type.operator.binary","value":"~","position":{"start":91,"end":131},"precidence":6,"associativity":"leftToRight","operator":"~"},{"type":"Twig.expression.type.operator.binary","value":"?","position":{"start":91,"end":131},"precidence":16,"associativity":"rightToLeft","operator":"?"}]},{"type":"raw","value":">\n      <div class=\"icon-text__card bg-meckco-color-white\">\n        <div class=\"icon-text__card-icon\">\n          ","position":{"start":131,"end":244}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"aff05fdaa551799663de35ea22131099ffa29faa204665cf041cde22a824f7693877e090cac0f53dfb1cacce3143c9a7359d9e200bbfd170dcbb279c60663abc"}],"withStack":[{"type":"Twig.expression.type.variable","value":"icon","match":["icon"]}],"position":{"start":244,"end":307}},"position":{"start":244,"end":307}},{"type":"raw","value":"        </div>\n        <div class=\"icon-text__card-body meckco-highlight ","position":{"start":308,"end":381}},{"type":"output","position":{"start":381,"end":396},"stack":[{"type":"Twig.expression.type.variable","value":"highlight","match":["highlight"],"position":{"start":381,"end":396}}]},{"type":"raw","value":"\">\n          ","position":{"start":396,"end":409}},{"type":"output","position":{"start":409,"end":428},"stack":[{"type":"Twig.expression.type.variable","value":"link","match":["link"],"position":{"start":409,"end":428}},{"type":"Twig.expression.type.key.period","position":{"start":409,"end":428},"key":"link"},{"type":"Twig.expression.type.key.period","position":{"start":409,"end":428},"key":"title"}]},{"type":"raw","value":"\n        </div>\n      </div>\n    </a>\n  </div>\n</div>\n","position":{"start":428,"end":428}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-card-icon-text-card-icon-text-grid-stories-mdx.edda4703.iframe.bundle.js.map