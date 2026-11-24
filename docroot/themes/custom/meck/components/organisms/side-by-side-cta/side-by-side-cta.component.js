const text = require('../../atoms/text/text.component').simpleOnly;
const tag = require('../../atoms/tag/tag.component');
const colors = require('../../00-base/colors/colors.component');
const highlight = require('../../atoms/highlight/highlight.component');
const image = require('../../atoms/image/image.component').oneOptional;
const link = require('../../atoms/link/button-link/button-link.component').requiredTitleAndURL;

const topText = JSON.parse(JSON.stringify(text)).schema.properties.text;
topText.description = '';
topText.title = 'Top text';

const bottomText = JSON.parse(JSON.stringify(text)).schema.properties.text;
bottomText.description = '';
bottomText.title = 'Bottom text';

const leftText = JSON.parse(JSON.stringify(text)).schema.properties.text;
leftText.description = '';
leftText.title = 'Left text';

module.exports = {
  datum: {
    id: 'side-by-side-cta',
    template: '@organisms/side-by-side-cta/side-by-side-cta.twig',
  },
  schema: {
    title: 'Side by side cta',
    description: '',
    type: 'object',
    required: ['background', 'tagBackground'],
    properties: {
      background: {
        title: 'Background',
        description: '',
        type: 'string',
        enum: colors.bgColor.enum,
        enumNames: colors.bgColor.enumNames,
        default: colors.bgColor.enum[0],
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
        default: 'primary-color-purple',
      },
      left: {
        title: 'Left column',
        description: '',
        type: 'object',
        required: [],
        properties: {
          image: image.schema.properties.srcref,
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
          topText: topText,
          bottomText: bottomText,
          highlight: {
            title: 'Highlight',
            type: ['string', 'null'],
            enum: highlight.schema.properties.color.enum,
            enumNames: highlight.schema.properties.color.enumNames,
            default: highlight.schema.properties.color.enum[0],
          },
          button: link.schema,
        },
      },
    },
  },
  uiSchema: {
    left: {
      image: image.uiSchema.srcref,
      leftText: text.uiSchema.text,
      button: {
        link: link.uiSchema.link,
        buttonStyle: {
          'ui:widget': 'hidden'
        }
      }
    },
    right: {
      topText: text.uiSchema.text,
      bottomText: text.uiSchema.text,
      button: {
        link: link.uiSchema.link,
        buttonStyle: {
          'ui:widget': 'hidden'
        }
      },
      highlight: highlight.uiSchema.color,
    },
    background: colors.bgColor.uiSchema,
    tagBackground: tag.uiSchema.color,
  },
  renderPreprocess: {
    left: {
      image: {
        $plugins: {
          $plugin: 'entity_render',
          $vars: {
            view_mode: '150x150',
          },
        }
      },
      leftText: text.renderPreprocess.text,
      button: {
        link: link.renderPreprocess.link,
      }
    },
    right: {
      topText: text.renderPreprocess.text,
      bottomText: text.renderPreprocess.text,
      button: {
        link: link.renderPreprocess.link,
      }
    }
  },
};
