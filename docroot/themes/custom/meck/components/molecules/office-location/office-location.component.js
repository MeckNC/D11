const states = [
  'AL',
  'AK',
  'AZ',
  'AR',
  'CA',
  'CO',
  'CT',
  'DE',
  'FL',
  'GA',
  'HI',
  'ID',
  'IL',
  'IN',
  'IA',
  'KS',
  'KY',
  'LA',
  'ME',
  'MD',
  'MA',
  'MI',
  'MN',
  'MS',
  'MO',
  'MT',
  'NE',
  'NV',
  'NH',
  'NJ',
  'NM',
  'NY',
  'NC',
  'ND',
  'OH',
  'OK',
  'OR',
  'PA',
  'RI',
  'SC',
  'SD',
  'TN',
  'TX',
  'UT',
  'VT',
  'VA',
  'WA',
  'WV',
  'WI',
  'WY',
];

module.exports = {
  datum: {
    id: 'office-location',
    template: '@molecules/office-location/office-location.twig',
  },
  schema: {
    title: 'Office location',
    description: 'A component to generate a block to display address, hours, phone number.',
    type: 'object',
    required: ['locationLabel', 'hoursLabel', 'contactLabel'],
    properties: {
      title: {
        title: 'Header',
        type: 'string',
        default: 'About Us',
      },
      locationLabel: {
        title: 'Location label',
        type: 'string',
        default: 'Business Office',
      },
      officeLocation: {
        title: 'Office location',
        type: 'object',
        required: [
          'address1',
          'city',
          'state',
          'zipcode',
        ],
        properties: {
          address1: {
            title: 'Address 1',
            type: 'string',
          },
          address2: {
            title: 'Address 2',
            type: 'string',
          },
          city: {
            title: 'City',
            type: 'string',
          },
          state: {
            title: 'State',
            type: 'string',
            enum: states,
          },
          zipcode: {
            title: 'Zipcode',
            type: 'string',
          },
          url: {
            title: 'url',
            type: 'string',
            format: 'uri'
          },
        },
      },
      hoursLabel: {
        title: 'Hours label',
        type: 'string',
        default: 'Business Hours',
      },
      officeHours: {
        title: 'Office hours',
        type: 'string',
      },
      contactLabel: {
        title: 'Contact label',
        type: 'string',
        default: 'Contact Info',
      },
      phone: {
        title: 'Phone number',
        type: 'string',
      },
      email: {
        title: 'Email',
        type: 'string',
      },
    }
  },
  uiSchema: {
    officeLocation: {
      email: {"ui:widget": "email"}
    }
  }
};
