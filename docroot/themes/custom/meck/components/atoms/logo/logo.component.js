const image = require('../image/image.component');

module.exports = {
  datum: {
    id: 'logo',
    template: '@atoms/logo/logo.twig',
  },
  schema: {
    title: 'Logo',
    type: 'object',
    required: ['logoImage'],
    properties: {
      logoImage: {
        title: 'Logo image',
        type: 'object',
        properties: {
          srcref: image.schema.properties.srcref,
          src: image.schema.properties.src,
        },
      }
    }
  },
  uiSchema: {
    logoImage: image.uiSchema,
  },
  renderPreprocess: {
    logoImage: {
      srcref: image.renderPreprocess.srcref,
    }
  },
};
