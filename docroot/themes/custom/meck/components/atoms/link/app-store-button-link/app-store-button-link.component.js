const link = require('../link.component');

module.exports = {
  datum: {
    id: 'app-store-button-link',
    template: '@atoms/link/app-store-button-link/app-store-button-link.twig',
  },
  schema: {
    title: 'App store button link',
    type: 'object',
    required: [
      'link',
      'appStoreButton',
    ],
    properties: {
      link: link.schema.properties.link,
      target: link.schema.properties.target,
      appStoreButton: {
        title: 'App store button',
        description: 'Create a link that goes to app store',
        type: 'string',
        format: 'radio',
        enum: [
          'apple',
          'google',
        ],
        enumNames: [
          'Apple app store',
          'Google play',
        ],
      }
    },
  },
  uiSchema: {
    link: link.uiSchema.link,
  },
  renderPreprocess: {
    link: link.renderPreprocess.link,
  }
};
