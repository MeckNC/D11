const text = require('../../atoms/text/text.component').simpleOnly;
const colors = require('../../00-base/colors/colors.component');
const highlight = require('../../atoms/highlight/highlight.component');
const icon = require('../../atoms/icon/icon-fa/icon-fa.component');

const subText = JSON.parse(JSON.stringify(text)).schema.properties.text;
subText.description = '';
subText.title = 'Sub text';

const colorProps = JSON.parse(JSON.stringify(colors.highlight));
colorProps.enum.shift();
colorProps.enumNames.shift();

module.exports = {
  datum: {
    id: 'unordered-list',
    template: '@organisms/unordered-list/unordered-list.twig',
  },
  schema: {
    title: 'Unordered list',
    description: '',
    type: 'object',
    required: ['background'],
    properties: {
      heading:{
        title: 'Title tag',
        type: 'string',
        default: '2',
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
      title: {
        title: 'Title',
        type: 'string',
      },
      subText: subText,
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
      columns: {
        type: 'array',
        minItems: 1,
        maxItems: 4,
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
              },
            },
            list: {
              type: 'array',
              minItems: 1,
              items: {
                type: 'object',
                properties: {
                  text: {
                    title: 'Text',
                    type: 'string',
                  },
                },
              }
            }
          },
        }
      },
    },
  },
  uiSchema: {
    subText: text.uiSchema.text,
    background: colors.bgColor.uiSchema,
    highlight: highlight.uiSchema.color,
    columns: {
      items: {
        icon: icon.uiSchema,
      }
    }
  },
  renderPreprocess: {
    subText: text.renderPreprocess.text,
  },
};
