const text = require('../../atoms/text/text.component').simpleOnly;
const tag = require('../../atoms/tag/tag.component');
const colors = require('../../00-base/colors/colors.component');
const highlight = require('../../atoms/highlight/highlight.component');

const topText = JSON.parse(JSON.stringify(text)).schema.properties.text;
topText.description = '';
topText.title = 'Top text';

const bottomText = JSON.parse(JSON.stringify(text)).schema.properties.text;
bottomText.description = '';
bottomText.title = 'Bottom text';

module.exports = {
  datum: {
    id: 'text-banner',
    template: '@organisms/text-banner/text-banner.twig',
  },
  schema: {
    title: 'Text banner',
    description: '',
    type: 'object',
    required: ['background', 'tagBackground'],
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
      tag: {
        title: 'Tag',
        description: '',
        type: 'string',
      },
      tagBackground: {
        title: 'Tag background color',
        description: '',
        type: 'string',
        enum: tag.schema.properties.color.enum,
        enumNames: tag.schema.properties.color.enumNames,
        default: tag.schema.properties.color.enum[0],
      },
      topText: topText,
      bottomText: bottomText,
      background: {
        title: 'Background',
        description: '',
        type: 'string',
        enum: colors.bgColor.enum,
        enumNames: colors.bgColor.enumNames,
        default: colors.bgColor.enum[0],
      },
      highlight: {
        title: 'Highlight',
        type: ['string', 'null'],
        enum: highlight.schema.properties.color.enum,
        enumNames: highlight.schema.properties.color.enumNames,
        default: highlight.schema.properties.color.enum[0],
      },
    },
  },
  uiSchema: {
    topText: text.uiSchema.text,
    bottomText: text.uiSchema.text,
    background: colors.bgColor.uiSchema,
    tagBackground: tag.uiSchema.color,
    highlight: highlight.uiSchema.color,
  },
  renderPreprocess: {
    topText: text.renderPreprocess.text,
    bottomText: text.renderPreprocess.text,
  },
};
