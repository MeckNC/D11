module.exports = {
  datum: {
    id: 'alert',
    template: '@molecules/alert/alert.twig',
  },
  schema: {
    title: 'Alert',
    description: 'An alert keeps users informed of important and sometimes time-sensitive changes.',
    type: 'object',
    required: [
      'text'
    ],
    properties: {
      text: {
        title: 'Alert Text',
        description: 'Alert Text',
        type: 'string'
      },
      heading: {
        title: 'Alert Heading',
        description: 'Alert Heading',
        type: 'string'
      },
      type: {
        title: 'Type',
        type: 'string',
        description: 'Type of the alert.',
        default: 'info',
        enum: [
          'info',
          'warning',
          'error',
          'success',
        ],
        enumNames: [
          'Info',
          'Warning',
          'Error',
          'Success',
        ]
      },
      slim: {
        title: 'Slim',
        description: 'Slim',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      noIcon: {
        title: 'No icon',
        description: 'No icon',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
    }
  },
  uiSchema: {
    text: {
      "ui:autofocus": true,
    }
  }
};
