const image = require('../../atoms/image/responsive-image.component').oneRequired;
const text = require('../../atoms/text/text.component');
const link = require('../../atoms/link/button-link/button-link.component');
const colors = require('../../00-base/colors/colors.component');

const primaryLink = link.schema;
primaryLink.title = 'Primary link';

module.exports = {
  datum: {
    id: 'image-with-textbox',
    template: '@organisms/image-with-textbox/image-with-textbox.twig',
  },
  schema: {
    title: 'Image with textbox',
    type: 'object',
    required: ['textboxColor'],
    properties: {
      image: image.schema.properties.image.properties.srcref,
      textboxColor: {
        title: 'Background color',
        type: 'string',
        enum: colors.gradient.enum,
        enumNames: colors.gradient.enumNames,
        default: colors.gradient.enum[0]
      },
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
      text: {
        title: 'Text',
        properties: text.schema.properties.text.properties,
        $filters: {
          $func: 'rich_text',
          $vars: {
            default_format: 'simple',
            allowed_formats: [
              'simple',
            ],
          }
        }
      },
      primaryLink: primaryLink,
    }
  },
  uiSchema: {
    image: image.uiSchema.image.srcref,
    textboxColor: colors.gradient.uiSchema,
    text: text.uiSchema.text,
    primaryLink: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      },
    }
  },
  renderPreprocess: {
    primaryLink: {
      link: link.renderPreprocess.link,
    },
    text: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'image_with_textbox',
        },
      }
    }
  },
};
