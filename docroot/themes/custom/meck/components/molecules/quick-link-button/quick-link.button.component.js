const link = require('../../atoms/link/link.component').requiredTitleAndURL;
const icon = require('../../atoms/icon/icon-fa/icon-fa.component');

module.exports = {
  datum: {
    id: 'quick-link-button',
    template: '@molecules/quick-link-button/quick-link-button.twig',
  },
  schema: {
    title: 'Quick link button',
    type: 'object',
    required: [
      'link',
    ],
    properties: {
      link: link.schema,
      text: {
        title: 'Body text',
        type: 'string',
      },
      icon: {
        title: 'Icon',
        type: 'object',
        properties: {
          faIcon: icon.schema.properties.faIcon,
          faStyle: icon.schema.properties.faStyle,
        }
      },
      outline: {
        title: 'Outline',
        type: 'boolean',
        default: true,
        format: 'checkbox',
      }
    },
  },
  uiSchema: {
    link: {
      link: link.uiSchema.link,
    }
  },
  renderPreprocess: {
    link: {
      link: link.renderPreprocess.link,
    }
  }
};
