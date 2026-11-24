module.exports = {
  datum: {
    id: 'image',
    template: '@atoms/image/image.twig',
  },
  schema: {
    title: 'Image',
    description: 'Image atom.',
    type: 'object',
    required: [],
    properties: {
      srcref: {
        type: 'array',
        format: 'entity_reference',
        items: {
          type: "object"
        },
        title: 'Image',
        description: 'Select image to display',
        $filters: {
          "$func": "entity_type",
          "$vars": {
            "target_type": 'media',
            "bundles": ['acquia_dam_image']
          }
        }
      },
      src: {
        type: 'string',
        title: 'src',
      },
      title: {
        type: 'string',
        title: 'Title',
        description: 'Title tag for image.'
      },
      alt: {
        type: 'string',
        title: 'alt',
        description: 'Alt tag for image.'
      },
      background: {
        type: 'boolean',
        title: 'Background',
        description: 'Display image as a background image.',
        format: 'checkbox',
        default: false
      },
      classNames: {
        type: 'string',
        title: 'additional class',
      },
      sizes: {
        type: 'string',
        title: 'Sizes'
      },
      srcset: {
        type: 'string',
        title: 'Srcset'
      },
      loading: {
        type: 'string',
        title: 'Loading'
      }
    }
  },
  uiSchema: {
    srcref: {
      'ui:field': 'entity_browser',
      'ui:options': {
        browser: 'rjsf_dam_image_browser',
        preview: 'grid',
        thumbnail: 'media_library'
      }
    },
    src: {
      'ui:widget': 'hidden'
    },
    sizes: {
      'ui:widget': 'hidden'
    },
    srcset: {
      'ui:widget': 'hidden'
    },
    loading: {
      'ui:widget': 'hidden'
    }
  },
  renderPreprocess: {
    srcref: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'full',
        },
      }
    }
  }
};

const required = JSON.parse(JSON.stringify(module.exports));
required.schema.properties.srcref.minItems = 1;
module.exports.required = required;

const oneRequired = JSON.parse(JSON.stringify(module.exports));
oneRequired.schema.properties.srcref.minItems = 1;
oneRequired.schema.properties.srcref.maxItems = 1;
module.exports.oneRequired = oneRequired;

const oneOptional = JSON.parse(JSON.stringify(module.exports));
oneOptional.schema.properties.srcref.maxItems = 1;
module.exports.oneOptional = oneOptional;
