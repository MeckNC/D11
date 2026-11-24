const link = require('../../atoms/link/link.component');
const highlight = require("../../atoms/highlight/highlight.component");

module.exports = {
  datum: {
    id: 'link-list-banner',
    template: '@organisms/link-list-banner/link-list-banner.twig',
  },
  schema: {
    title: 'Link list banner',
    description: '',
    type: 'object',
    required: ['header'],
    properties: {
      heading:{
        title: 'Title tag',
        type: 'string',
        default: '3',
        enum: [
          '1',
          '2',
          '3',
          '4',
          '5',
          '6',
        ],
        enumNames: [
          'H1',
          'H2',
          'H3',
          'H4',
          'H5',
          'H6',
        ]
      },
      displayHeading:{
        title: 'Title tag style',
        description: 'Select a heading type if you want to display this heading with a different style from the current heading type',
        type: 'string',
        default: '5',
        enum: [
          '1',
          '2',
          '3',
          '4',
          '5',
          '6',
        ],
        enumNames: [
          'H1',
          'H2',
          'H3',
          'H4',
          'H5',
          'H6',
        ]
      },
      header: {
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
