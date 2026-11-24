const image = require('../../atoms/image/image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/button-link/button-link.component');
const tag = require('../../atoms/tag/tag.component');
const heading = require('../../atoms/subheading/subheading.component');
const colors = require('../../00-base/colors/colors.component')

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'image-text',
    template: '@organisms/image-text/image-text.twig',
  },
  schema: {
    title: 'Image text',
    description: '',
    type: 'object',
    required: [
      'title',
      'imagePosition',
      'highlight',
      'variant',
    ],
    properties: {
      variant: {
        title: 'Variation',
        type: 'string',
        default: '4_6',
        enum: ['5_5', '4_6'],
        enumNames: [
          '50-50 without text background',
          '40-60 with text background'
        ]
      },
      background: {
        title: 'Background',
        description: '',
        type: ['string', 'null'],
        enum: [...colors.bgColor.enum, null],
        enumNames: colors.bgColor.enumNames,
        default: colors.bgColor.enum[0],
      },
      header: {
        title: 'Header',
        type: 'string',
      },
      title: {
        title: 'Title',
        description: '',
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
        type: ['string', 'null'],
        enum: [...tag.schema.properties.color.enum, null],
        enumNames: tag.schema.properties.color.enumNames,
        default: tag.schema.properties.color.enum[0]
      },
      image: image.schema.properties.srcref,
      imagePosition: {
        title: 'Image position',
        description: '',
        type: 'string',
        default: 'left',
        enum: [
          'left',
          'right',
        ],
        enumNames: [
          'Left',
          'Right',
        ]
      },
      details: details,
      button: link.schema,
      highlight: {
        title: 'Highlight',
        description: '',
        type: 'string',
        enum: heading.schema.properties.highlight.enum,
        enumNames: heading.schema.properties.highlight.enumNames,
        default: heading.schema.properties.highlight.enum[0],
      },
    },
  },
  uiSchema: {
    details: text.uiSchema.text,
    image: image.uiSchema.srcref,
    button: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      }
    },
    background: colors.bgColor.uiSchema,
    tagBackground: tag.uiSchema.color,
    highlight: heading.uiSchema.highlight,
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'image_text_section',
        },
      }
    },
    button: {
      link: link.renderPreprocess.link,
    }
  },
};
