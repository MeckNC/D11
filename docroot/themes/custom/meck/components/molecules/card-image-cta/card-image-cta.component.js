const image = require('../../atoms/image/image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/button-link/button-link.component').requiredTitleAndURL;

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'card-image-cta',
    template: '@molecules/card-image-cta/card-image-cta.twig',
  },
  schema: {
    title: 'Image CTA',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
      details: details,
      image: image.schema.properties.srcref,
      button: link.schema,
    },
  },
  uiSchema: {
    details: text.uiSchema.text,
    image: image.uiSchema.srcref,
    button: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      }
    }
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: '444x296',
        },
      },
    },
    button: {
      link: link.renderPreprocess.link,
    }
  },
};
