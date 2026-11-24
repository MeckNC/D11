module.exports = {
  datum: {
    id: 'select-option',
    template: '@atoms/forms/form-element/select-option.twig',
  },
  schema: {
    title: 'Select option',
    description: 'Select option',
    type: 'object',
    required: ['text'],
    properties: {
      text: {
        title: 'Text',
        description: 'Option text',
        type: 'string'
      },
      value: {
        title: 'Value',
        description: 'Option value',
        type: 'string'
      },
    }
  },
};
