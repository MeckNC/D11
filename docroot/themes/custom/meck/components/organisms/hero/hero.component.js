const image = require('../../atoms/image/responsive-image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/button-link/button-link.component');

const textProps = JSON.parse(JSON.stringify(text)).schema.properties.text;
textProps.title = 'Text';

const primaryLink = {...link.schema};
primaryLink.title = 'Primary CTA';

const secondaryLink = {...link.schema};
secondaryLink.title = 'Secondary CTA';

module.exports = {
  datum: {
    id: 'hero',
    template: '@organisms/hero/hero.twig',
  },
  schema: {
    title: 'Hero',
    type: 'object',
    required: [],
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
      text: textProps,
      image: image.schema.properties.image.properties.srcref,
      primaryLink: primaryLink,
      secondaryLink: secondaryLink,
    }
  },
  uiSchema: {
    primaryLink: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      },
    },
    secondaryLink: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      },
    },
    text: text.uiSchema.text,
    image: image.uiSchema.image.srcref,
  },
  renderPreprocess: {
    primaryLink: {
      link: link.renderPreprocess.link,
    },
    secondaryLink: {
      link: link.renderPreprocess.link,
    },
    text: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'hero',
        },
      }
    }
  },
};
