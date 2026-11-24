const image = require('../../atoms/image/responsive-image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;
const colors = require("../../00-base/colors/colors.component");

const textProps = JSON.parse(JSON.stringify(text)).schema.properties.text;
textProps.title = 'Text';

module.exports = {
  datum: {
    id: 'hero-with-textbox',
    template: '@organisms/hero-with-textbox/hero-with-textbox.twig',
  },
  schema: {
    title: 'Hero with textbox',
    type: 'object',
    required: ['image', 'textBg'],
    properties: {
      heading:{
        title: 'Title tag',
        type: 'string',
        default: '1',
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
      title: {
        title: 'Title',
        type: 'string',
      },
      textBg: {
        title: 'Background',
        type: 'string',
        description: '',
        enum: colors.allBgColor.enum,
        enumNames: colors.allBgColor.enumNames,
        default: 'gradient-color-purple',
      },
      text: textProps,
      image: image.schema.properties.image.properties.srcref,
    }
  },
  uiSchema: {
    text: text.uiSchema.text,
    image: image.uiSchema.image.srcref,
    textBg: colors.allBgColor.uiSchema,
  },
  renderPreprocess: {
    text: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'hero_with_textbox',
        },
      }
    }
  },
};
