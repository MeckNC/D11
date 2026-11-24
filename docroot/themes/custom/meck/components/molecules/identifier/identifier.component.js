module.exports = {
  datum: {
    id: 'identifier',
    template: '@molecules/identifier/identifier.twig',
  },
  schema: {
    title: 'Identifier',
    description: 'The identifier communicates a site’s parent agency and displays agency links required by federal laws and policies.',
    type: 'object',
    required: ['domain'],
    properties: {
      domain: {
        title: 'Domain',
        type: 'string',
      },
      parentAgencies: {
        title: 'Parent agency',
        type: 'array',
        minItems: 1,
        items: {
          title: 'Parent agency',
          type: 'object',
          properties: {
            name: {
              title: 'Title',
              type: 'string',
            },
            link: {
              title: 'Title',
              type: 'string',
            },
            logo: {
              title: 'Logo',
              type: 'string',
            },
          },
        },
      },
      taxpayerDisclaimer: {
        title: 'Taxpayer disclaimer',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      links: {
        title: 'Links',
        type: 'object',
        required: [],
        properties: {
          about:{
            title: 'About',
            type: 'string',
          },
          accessibility: {
            title: 'Accessibility',
            type: 'string',
          },
          foiaRequests:{
            title: 'FOIA Requests',
            type: 'string',
          },
          noFearActData: {
            title: 'No Fear Act Data',
            type: 'string',
          },
          officeOfInspector:{
            title: 'Office of Inspector',
            type: 'string',
          },
          performanceReport: {
            title: 'Performance Report',
            type: 'string',
          },
          privacyPolicy: {
            title: 'Privacy Policy',
            type: 'string',
          },
        },
      },
    }
  },
};
