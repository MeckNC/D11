const image = require('../../atoms/image/responsive-image.component').oneRequired;
const link = require('../../atoms/link/button-link/button-link.component').requiredTitleAndURL;

module.exports = {
  datum: {
    id: 'cta-with-image',
    template: '@organisms/cta-with-image/cta-with-image.twig',
  },
  schema: {
    title: 'CTA with image',
    description: '',
    type: 'object',
    required: ['title'],
    properties: {
      heading:{
        title: 'Text tag',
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
        title: 'Text tag style',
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
        title: 'Text',
        type: 'string',
      },
      image: image.schema.properties.image.properties.srcref,
      button: link.schema,
    }
  },
  uiSchema: {
    title: {
      "ui:widget": "textarea",
    },
    image: image.uiSchema.image.srcref,
    button: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      }
    },
  },
  renderPreprocess: {
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'cta_with_image',
        },
      }
    },
    button: {
      link: link.renderPreprocess.link,
    },
  }
};
