const text = require('../../atoms/text/text.component').simpleOnly;
const icon = require('../../atoms/icon/icon-fa/icon-fa.component');

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'card-icon-list',
    template: '@molecules/card-icon-list/card-icon-list.twig',
  },
  schema: {
    title: 'Icon list',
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
      iconTitle: {
        title: 'Title',
        type: 'string',
      },
      icons: {
        title: 'Icon list',
        type: 'array',
        minItems: 1,
        maxItems: 3,
        items: {
          type: 'object',
          properties: {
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
            details: details,
          },
        },
      },
    },
  },
  uiSchema: {
    icons: {
      items: {
        details: text.uiSchema.text,
        icon: icon.uiSchema,
      }
    },
  },
  renderPreprocess: {
    icons: {
      items: {
        details: text.renderPreprocess.text,
      }
    },
  },
};
