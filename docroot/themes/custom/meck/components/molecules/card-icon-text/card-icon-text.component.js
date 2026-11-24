const icon = require('../../atoms/icon/icon-fa/icon-fa.component');
const link = require('../../atoms/link/link.component').requiredTitleAndURL;
const highlight = require('../../atoms/highlight/highlight.component');

module.exports = {
  datum: {
    id: 'card-icon-text',
    template: '@molecules/card-icon-text/card-icon-text.twig',
  },
  schema: {
    title: 'Icon text',
    type: 'object',
    required: [],
    properties: {
      highlight: {
        title: 'Highlight',
        type: ['string', 'null'],
        enum: highlight.schema.properties.color.enum,
        enumNames: highlight.schema.properties.color.enumNames,
        default: highlight.schema.properties.color.enum[0],
      },
      icon: {
        title: 'Icon',
        type: 'object',
        required: ['color'],
        properties: {
          faIcon: icon.schema.properties.faIcon,
          faStyle: icon.schema.properties.faStyle,
          color: icon.schema.properties.color,
        },
      },
      link: link.schema,
    },
  },
  uiSchema: {
    link: {
      link: link.uiSchema.link
    },
    highlight: highlight.uiSchema.color,
    icon: icon.uiSchema,
  },
  renderPreprocess: {
    link: {
      link: link.renderPreprocess.link
    },
  },
};
