const icon = require('../../atoms/icon/icon-fa/icon-fa.component');
const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/button-link/button-link.component').requiredTitleAndURL;

const cardText = JSON.parse(JSON.stringify(text)).schema.properties.text;
cardText.title = 'Text';

module.exports = {
  datum: {
    id: 'card-icon-cta',
    template: '@molecules/card-icon-cta/card-icon-cta.twig',
  },
  schema: {
    title: 'Icon CTA',
    type: 'object',
    required: [],
    properties: {
      icon: {
        title: 'Icon',
        type: 'object',
        required: ['color'],
        properties: {
          faIcon: icon.schema.properties.faIcon,
          faStyle: icon.schema.properties.faStyle,
          color: icon.schema.properties.color,
        }
      },
      cardText: cardText,
      button: link.schema,
    },
  },
  uiSchema: {
    cardText: text.uiSchema.text,
    button: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      }
    },
    icon: icon.uiSchema,
  },
  renderPreprocess: {
    cardText: text.renderPreprocess.text,
    button: {
      link: link.renderPreprocess.link,
    }
  },
};
