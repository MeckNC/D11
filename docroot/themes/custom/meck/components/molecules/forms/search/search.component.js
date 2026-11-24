const textInput = require('../../../atoms/forms/text-input/text-input.component');
const button = require('../../../atoms/button/button.component');

module.exports = {
  datum: {
    id: 'search',
    template: '@molecules/forms/search/search.twig',
  },
  schema: {
    title: 'Search',
    description: 'Search allows users to search for specific content if they know what search terms to use or can’t find desired content in the main navigation',
    type: 'object',
    required: [''],
    properties: {
      textInput: textInput.schema,
      button: button.schema,
      size: {
        title: 'Size',
        type: 'string',
        default: '',
        enum: [
          '',
          'small',
          'big',
        ],
        enumNames: [
          'Default',
          'Small',
          'Big',
        ]
      }
    },
  },
};
