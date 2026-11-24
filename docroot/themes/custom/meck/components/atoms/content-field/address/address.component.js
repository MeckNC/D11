module.exports = {
  datum: {
    id: 'node-address',
    template: '@atoms/content-field/address/address.twig',
  },
  schema: {
    title: 'Address',
    type: 'object',
    required: [],
    properties: {
      location: {
        title: 'Location',
        type: 'string',
      },
      streetAddress1: {
        title: 'Street address 1',
        type: 'string',
      },
      streetAddress2: {
        title: 'Street address 2',
        type: 'string',
      },
      city: {
        title: 'City',
        type: 'string',
      },
      state: {
        title: 'State',
        type: 'string',
      },
      zip: {
        title: 'Zip',
        type: 'string',
      },
      addressMultiLine: {
        title: 'Address Multi Line',
        type: 'boolean',
      },                                    
      locationUrl: {
        title: 'Location URL',
        type: 'string',
      },
      locationLabelHidden: {
        title: 'Location label hidden',
        type: 'boolean',
      }
    }
  },
};
