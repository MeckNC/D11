(self["webpackChunkdatum_meck"] = self["webpackChunkdatum_meck"] || []).push([[3775],{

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

/***/ "./components/molecules/card-title-with-text/card-title-with-text-grid.stories.mdx":
/***/ (function(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var react__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__("./node_modules/react/index.js");
/* harmony import */ var _home_ide_project_docroot_themes_custom_meck_node_modules_storybook_addon_docs_dist_shims_mdx_react_shim__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__("./node_modules/@mdx-js/react/lib/index.js");
/* harmony import */ var _storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__("./node_modules/@storybook/addon-docs/dist/index.mjs");
/* harmony import */ var _demo_twig__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__("./components/molecules/card-title-with-text/_demo.twig");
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
      title: "Cards/Title with text",
      component: "Grid",
      argTypes: controlArgs
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.h1, {
      id: "example",
      children: "Example"
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: "A card container with Title with text cards in it."
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Canvas */ .Hl, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_storybook_addon_docs__WEBPACK_IMPORTED_MODULE_2__/* .Story */ .gG, {
        name: "Grid",
        args: {
          header: 'center',
          bgColor: 'none',
          outerSpacing: 'sm',
          mainContainer: {
            width: '12',
            outerSpacing: 'remove',
            innerSpacing: 'remove'
          },
          desktopDisplay: {
            displayType: 'grid',
            numberOfColumns: 3,
            cardSpacing: '16',
            cardAlignment: 'left'
          },
          mobileDisplay: {
            displayType: 'collapsible',
            numberOfColumns: 1,
            cardSpacing: '16',
            collapsibleShowItems: 3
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
            children: "12 columns"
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
            children: "3"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Card spacing"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Title with text"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Card alignment"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Left"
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
            children: "1"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Card spacing"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "Title with text"
          })]
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.tr, {
          children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {}), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "collapsibleShowItems"
          }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.td, {
            children: "3"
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
        children: "None"
      }), "\n"]
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.p, {
      children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.strong, {
        children: "Body Region"
      })
    }), "\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsxs)(_components.ul, {
      children: ["\n", /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_6__.jsx)(_components.li, {
        children: "1-21 Title with text cards"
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
    width: "12",
    outerSpacing: "remove",
    innerSpacing: "remove"
  },
  desktopDisplay: {
    displayType: "grid",
    numberOfColumns: 3,
    cardSpacing: "16",
    cardAlignment: "left"
  },
  mobileDisplay: {
    displayType: "collapsible",
    numberOfColumns: 1,
    cardSpacing: "16",
    collapsibleShowItems: 3
  }
};
grid.parameters = {
  storySource: {
    source: 'args => demo({\n  ...args\n})'
  }
};
const componentMeta = {
  title: 'Cards/Title with text',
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

/***/ "./components/molecules/card-title-with-text/_demo.twig":
/***/ (function(module, __unused_webpack_exports, __webpack_require__) {

__webpack_require__("./components/molecules/card-title-with-text/card-title-with-text.twig");

__webpack_require__("./components/templates/section/card-container/card-container.html.twig");

var twig = (__webpack_require__("./node_modules/twig/src/twig.js").twig),
    template = twig({"namespaces":{"base":"/home/ide/project/docroot/themes/custom/meck/components/00-base","atoms":"/home/ide/project/docroot/themes/custom/meck/components/atoms","molecules":"/home/ide/project/docroot/themes/custom/meck/components/molecules","organisms":"/home/ide/project/docroot/themes/custom/meck/components/organisms","templates":"/home/ide/project/docroot/themes/custom/meck/components/templates"},"id":"a01f63351b481ee349ef1707eec02e8df13e53fd96bf31883b4094c8f2bca50458889e8f208c2c239805a2d65964712bcaa1cf35d003e33b5b545ba38d237b0c","data":[{"type":"logic","token":{"type":"Twig.logic.type.extends","stack":[{"type":"Twig.expression.type.string","value":"dbca6cc94a9146c1286ef0ee2a74efc4143c6e053d1b634ffb68fd3817681509fecf1f20d0dc0e60678562c6537ad845e41a6b17552b7ad203ab081ad5d95724"}],"position":{"start":0,"end":74}},"position":{"start":0,"end":74}},{"type":"raw","value":"\n","position":{"start":75,"end":76}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":76,"end":98}},"position":{"start":76,"end":98}},{"type":"logic","token":{"type":"Twig.logic.type.for","keyVar":null,"valueVar":"i","expression":[{"type":"Twig.expression.type.number","value":1,"match":["1",null]},{"type":"Twig.expression.type.number","value":4,"match":["4",null]},{"type":"Twig.expression.type.operator.binary","value":"..","precidence":20,"associativity":"leftToRight","operator":".."}],"position":{"start":99,"end":118},"output":[{"type":"raw","value":"  ","position":{"start":119,"end":121}},{"type":"logic","token":{"type":"Twig.logic.type.setcapture","key":"c","position":{"start":121,"end":132},"output":[{"type":"raw","value":"    ","position":{"start":133,"end":137}},{"type":"logic","token":{"type":"Twig.logic.type.include","only":4,"ignoreMissing":false,"stack":[{"type":"Twig.expression.type.string","value":"724de806db7e20eb11dffed833f88ca78c2c9822f603962824cdb822d4f0b1cea66c4068bee8f2fdc091d68fb0dd01fd4fd8601b98ca03d6ac02648ec9f3eb3f"}],"withStack":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"highlight"},{"type":"Twig.expression.type.string","value":"secondary-color-blue"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"title"},{"type":"Twig.expression.type.string","value":"Homeless Services"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"details"},{"type":"Twig.expression.type.string","value":"<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>"},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"link"},{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"url"},{"type":"Twig.expression.type.string","value":"#"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":137,"end":425}},"position":{"start":137,"end":425}},{"type":"raw","value":"  ","position":{"start":426,"end":428}}]},"position":{"open":{"start":121,"end":132},"close":{"start":428,"end":440}}},{"type":"raw","value":"  ","position":{"start":441,"end":443}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_two","expression":[{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.filter","value":"merge","match":["|merge","merge"],"params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.variable","value":"c","match":["c"]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]}],"position":{"start":443,"end":481}},"position":{"start":443,"end":481}}]},"position":{"open":{"start":99,"end":118},"close":{"start":482,"end":494}}},{"type":"raw","value":"\n","position":{"start":495,"end":496}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"row_three","expression":[{"type":"Twig.expression.type.array.start","value":"[","match":["["]},{"type":"Twig.expression.type.array.end","value":"]","match":["]"]}],"position":{"start":496,"end":520}},"position":{"start":496,"end":520}},{"type":"raw","value":"\n","position":{"start":521,"end":522}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"region_attributes","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type._function","fn":"create_attribute","params":[{"type":"Twig.expression.type.parameter.start","value":"(","match":["("]},{"type":"Twig.expression.type.parameter.end","value":")","match":[")"],"expression":false}]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":522,"end":656}},"position":{"start":522,"end":656}},{"type":"raw","value":"\n","position":{"start":657,"end":658}},{"type":"logic","token":{"type":"Twig.logic.type.set","key":"content","expression":[{"type":"Twig.expression.type.object.start","value":"{","match":["{"]},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_one"},{"type":"Twig.expression.type.variable","value":"row_one","match":["row_one"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_two"},{"type":"Twig.expression.type.variable","value":"row_two","match":["row_two"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.operator.binary","value":":","precidence":16,"associativity":"rightToLeft","operator":":","key":"row_three"},{"type":"Twig.expression.type.variable","value":"row_three","match":["row_three"]},{"type":"Twig.expression.type.comma"},{"type":"Twig.expression.type.object.end","value":"}","match":["}"]}],"position":{"start":658,"end":751}},"position":{"start":658,"end":751}}],"allowInlineIncludes":true,"rethrow":true});

module.exports = function(context) { return template.render(context); }

/***/ })

}]);
//# sourceMappingURL=molecules-card-title-with-text-card-title-with-text-grid-stories-mdx.221a91f3.iframe.bundle.js.map