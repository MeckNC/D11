const icon = require('../../atoms/icon/icon-fa/icon-fa.component');
const link = require('../../atoms/link/link.component').requiredTitleAndURL;
const highlight = require('../../atoms/highlight/highlight.component');

module.exports = {
  datum: {
    id: 'card-icon-with-list',
    template: '@molecules/card-icon-with-list/card-icon-with-list.twig',
  },
  schema: {
    title: 'Icon with list',
    type: 'object',
    required: ['title'],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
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
        }
      },
      links: {
        title: 'Links',
        type: 'array',
        items: {
          type: 'object',
          properties: {
            link: link.schema,
          },
        },
      },
    },
  },
  uiSchema: {
    links: {
      items: {
        link: {
          link: link.uiSchema.link,
        }
      },
    },
    highlight: highlight.uiSchema.color,
    icon: icon.uiSchema,
  },
  renderPreprocess: {
    links: {
      items: {
        link: {
          link: link.renderPreprocess.link,
        }
      },
    },
  },
};
