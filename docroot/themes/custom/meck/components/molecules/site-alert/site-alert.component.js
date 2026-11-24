module.exports = {
  datum: {
    id: 'site-alert',
    template: '@molecules/site-alert/site-alert.twig',
  },
  schema: {
    title: 'Site-alert',
    description: 'A site alert communicates urgent sitewide information.',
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
          'emergency'
        ],
        enumNames: [
          'Info',
          'Emergency',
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
};
