const buttonGroup = require('../button-group/button-group.component');

module.exports = {
  datum: {
    id: 'modal',
    template: '@molecules/modal/modal.twig',
  },
  schema: {
    title: 'Modal',
    description: 'A modal disables page content and focuses the user’s attention on a single task or message.',
    type: 'object',
    required: ['listItems'],
    properties: {
      id: {
        title: 'ID',
        type: 'string',
      },
      large: {
        title: 'Large',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      buttonText: {
        title: 'Button text',
        type: 'string',
      },
      modalContent: {
        title: 'Modal content',
        type: 'object',
        required: [],
        properties: {
          modalHeading: {
            title: 'Modal heading',
            type: 'string',
          },
          modalDescription: {
            title: 'Modal description',
            type: 'string',
          },
          modalFooter: {
            title: 'Modal footer',
            type: 'object',
            properties: buttonGroup.schema.properties,
          },
        },
      },
      forcedAction: {
        title: 'Forced action',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      }
    },
  },
};
