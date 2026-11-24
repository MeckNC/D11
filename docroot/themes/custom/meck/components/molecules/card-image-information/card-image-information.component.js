const image = require('../../atoms/image/image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'card-image-information',
    template: '@molecules/card-image-information/card-image-information.twig',
  },
  schema: {
    title: 'Image information',
    type: 'object',
    required: [],
    properties: {
      cardName: {
        title: 'Card name',
        type: 'string',
      },
      details: details,
      image: image.schema.properties.srcref,
    },
  },
  uiSchema: {
    details: text.uiSchema.text,
    image: image.uiSchema.srcref,
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: '350x179',
        },
      }
    },
  },
};
