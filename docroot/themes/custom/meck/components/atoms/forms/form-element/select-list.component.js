const option = require('./select-option.component');

module.exports = {
  datum: {
    id: 'select-option',
    template: '@atoms/forms/form-element/select-option.twig',
  },
  schema: {
    title: 'Text Input',
    description: 'A text input allows users to enter any combination of letters, numbers, or symbols. Text input boxes can span single or multiple lines.',
    type: 'object',
    required: ['name','id','options'],
    properties: {
      name: {
        title: 'Name',
        type: 'string',
      },
      id: {
        title: 'ID',
        type: 'string',
      },
      options: {
        title: 'Select options',
        description: 'Select options',
        type: 'array',
        minItems: 1,
        items: {
          title: 'option',
          type: 'object',
          properties: option.schema.properties,
        },
        },
      },
    }
};
