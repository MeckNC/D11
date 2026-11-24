const image = require('../../atoms/image/image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/link.component').requiredUrl;

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

const linkUiSchema = JSON.parse(JSON.stringify(link.uiSchema));
linkUiSchema.link.title = {'ui:widget': 'hidden'};

module.exports = {
  datum: {
    id: 'card-image-text',
    template: '@molecules/card-image-text/card-image-text.twig',
  },
  schema: {
    title: 'Image text',
    type: 'object',
    required: [],
    properties: {
      cardName: {
        title: 'Card name',
        type: 'string',
      },
      details: details,
      image: image.schema.properties.srcref,
      link: link.schema,
    },
  },
  uiSchema: {
    details: text.uiSchema.text,
    image: image.uiSchema.srcref,
    link: linkUiSchema,
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: '328x184',
        },
      }
    },
    link: {
      link: link.renderPreprocess.link,
    }
  },
};
