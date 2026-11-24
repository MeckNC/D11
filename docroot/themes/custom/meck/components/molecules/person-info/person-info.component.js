const image = require('../../atoms/image/image.component').oneRequired;

module.exports = {
  datum: {
    id: 'person-info',
    template: '@molecules/person-info/person-info.twig',
  },
  schema: {
    title: 'Person info',
    type: 'object',
    required: [],
    properties: {
      office: {
        address1: 'Address line 1',
        address2: 'Address line 2',
        zipcode: '28208',
        city: 'Charlotte',
        state: 'NC',
      },
      email: {
        title: 'email',
        type: 'string',
      },
      phoneNumber: {
        title: 'Phone number',
        type: 'string',
      },
      image: image.schema.properties.srcref,
    }
  },
};
