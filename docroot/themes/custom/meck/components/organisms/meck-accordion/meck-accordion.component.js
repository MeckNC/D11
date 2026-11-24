const text = require('../../atoms/text/text.component').simpleOnly;
const highlight = require('../../atoms/highlight/highlight.component');

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'meck-accordion',
    template: '@organisms/meck-accordion/meck-accordion.twig',
  },
  schema: {
    title: 'Accordion',
    description: '',
    type: 'object',
    required: [],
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
      subitems: {
        title: 'Accordion Items',
        description: 'Items to show in the accordion.',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          required: [],
          properties: {
            title: {
              title: 'Title',
              type: 'string',
              description: 'The item title.',
            },
            text: details,
          },
        },
      },
    },
  },
  uiSchema: {
    subitems: {
      items: {
        text: text.uiSchema.text,
      }
    },
    highlight: highlight.uiSchema.color,
  },
  renderPreprocess: {
    subitems: {
      items: {
        text: text.renderPreprocess.text,
      }
    },
  },
};
