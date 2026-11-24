const text = require('../../atoms/text/text.component');
const highlight = require('../../atoms/highlight/highlight.component');
const link = require('../../atoms/link/button-link/button-link.component').requiredTitleAndURL;
const button = require('../../atoms/link/button-link/button-link.component').twoButtonStyles;

link.schema.properties.buttonStyle.enum = button.schema.properties.buttonStyle.enum;
link.schema.properties.buttonStyle.enumNames = button.schema.properties.buttonStyle.enumNames;

const leftText = JSON.parse(JSON.stringify(text)).schema.properties.text;
leftText.title = 'Left text';

const rightText = JSON.parse(JSON.stringify(text)).schema.properties.text;
rightText.title = 'Right text';

module.exports = {
  datum: {
    id: 'text-cta',
    template: '@organisms/text-cta/text-cta.twig',
  },
  schema: {
    title: 'Text CTA',
    description: '',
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
      left: {
        title: 'Left column',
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
            default: '4',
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
          leftText: leftText,
          button: link.schema,
        },
      },
      right: {
        title: 'Right column',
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
            default: '4',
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
          rightText: rightText,
          button: link.schema,
        },
      },
    },
  },
  uiSchema: {
    highlight: highlight.uiSchema.color,
    left: {
      leftText: text.uiSchema.text,
      button: {
        link: link.uiSchema.link,
      }
    },
    right: {
      rightText: text.uiSchema.text,
      button: {
        link: link.uiSchema.link,
      }
    },
  },
  renderPreprocess: {
    left: {
      leftText: text.renderPreprocess.text,
      button: {
        link: link.renderPreprocess.link,
      }
    },
    right: {
      rightText: text.renderPreprocess.text,
      button: {
        link: link.renderPreprocess.link,
      }
    }
  },
};
