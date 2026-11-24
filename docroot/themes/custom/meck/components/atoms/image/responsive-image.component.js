const image = require('./image.component');

const imageProps = image.schema.properties;
delete imageProps.sizes;
delete imageProps.srcset;

module.exports = {
  datum: {
    id: 'responsive-image',
    template: '@atoms/image/responsive-image.twig',
  },
  schema: {
    title: 'Responsive image',
    description: 'Responsive image atom.',
    type: 'object',
    required: [],
    properties: {
      image: {
        type: 'object',
        properties: image.schema.properties
      },
      sources: {
        type: 'array',
        title: 'Sources',
        items: {
          srcref: image.schema.properties.srcref,
          src: image.schema.properties.src,
          media: {
            type: 'string'
          }
        }
      }
    }
  },
  uiSchema: {
    image: image.uiSchema,
    sources: {
      items: {
        srcref: image.uiSchema.srcref
      }
    },
  },
  renderPreprocess: {
    image: image.renderPreprocess,
    sources: {
      items: image.renderPreprocess.srcref
    },
  }
};

const required = JSON.parse(JSON.stringify(module.exports));
required.schema.properties.image.properties.srcref.minItems = 1;
module.exports.required = required;

const oneRequired = JSON.parse(JSON.stringify(module.exports));
oneRequired.schema.properties.image.properties.srcref.minItems = 1;
oneRequired.schema.properties.image.properties.srcref.maxItems = 1;
module.exports.oneRequired = oneRequired;

const oneOptional = JSON.parse(JSON.stringify(module.exports));
oneOptional.schema.properties.image.properties.srcref.maxItems = 1;
module.exports.oneOptional = oneOptional;
