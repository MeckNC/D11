const link = require('../../atoms/link/link.component').requiredUrl;
const highlight = require('../../atoms/highlight/highlight.component');
const text = require('../../atoms/text/text.component').simpleOnly;

const linkUiSchema = JSON.parse(JSON.stringify(link.uiSchema));
linkUiSchema.link.title = {'ui:widget': 'hidden'};

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Summary';

module.exports = {
  datum: {
    id: 'card-title-with-text',
    template: '@molecules/card-title-with-text/card-title-with-text.twig',
  },
  schema: {
    title: 'Title with text',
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
      title: {
        title: 'Title',
        type: 'string',
      },
      details: details,
      highlight: {
        title: 'Highlight',
        type: ['string', 'null'],
        enum: highlight.schema.properties.color.enum,
        enumNames: highlight.schema.properties.color.enumNames,
        default: highlight.schema.properties.color.enum[0],
      },
      link: link.schema.properties.link,
    },
  },
  uiSchema: {
    link: linkUiSchema.link,
    details: text.uiSchema.text,
    highlight: highlight.uiSchema.color,
  },
  renderPreprocess: {
    link: link.renderPreprocess.link,
    details: text.renderPreprocess.text,
  },
};
