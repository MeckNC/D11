const image = require('../../atoms/image/image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/link.component').requiredUrl;
const highlight = require('../../atoms/highlight/highlight.component')

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

const linkUiSchema = JSON.parse(JSON.stringify(link.uiSchema));
linkUiSchema.link.title = {'ui:widget': 'hidden'};

module.exports = {
  datum: {
    id: 'card-larger-image-text',
    template: '@molecules/card-larger-image-text/card-larger-image-text.twig',
  },
  schema: {
    title: 'Larger image text',
    type: 'object',
    required: ['title'],
    properties: {
      title: {
        title: 'Card name',
        type: 'string',
      },
      highlight: {
        title: 'Highlight',
        type: ['string', 'null'],
        enum: highlight.schema.properties.color.enum,
        enumNames: highlight.schema.properties.color.enumNames,
        default: highlight.schema.properties.color.enum[0],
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
    highlight: highlight.uiSchema.color,
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: '344x192',
        },
      },
    },
    link: {
      link:link.renderPreprocess.link,
    }
  },
};
