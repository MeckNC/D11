module.exports = {
  datum: {
    id: 'form-label',
    template: '@atoms/forms/form-element/form-label.twig',
  },
  schema: {
    title: 'Form label',
    description: 'Label for form element',
    type: 'object',
    required: ['id','text'],
    properties: {
      id: {
        title: 'ID',
        description: 'The ID of the form element that this label is for',
        type: 'string',
      },
      text: {
        title: 'Text',
        description: 'Label text',
        type: 'string'
      },
      description: {
        title: 'Description',
        description: 'Description text',
        type: 'string'
      },
      error: {
        title: 'Error',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      classNames: {
        title: 'Class names',
        description: 'Additional class names for the label',
        type: 'string',
      },
    }
  },
};
