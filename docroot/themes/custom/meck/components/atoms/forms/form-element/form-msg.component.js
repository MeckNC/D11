module.exports = {
  datum: {
    id: 'form-msg',
    template: '@atoms/forms/form-element/form-msg.twig',
  },
  schema: {
    title: 'Form message',
    description: 'Additional message for form control',
    type: 'object',
    required: ['id'],
    properties: {
      id: {
        title: 'ID',
        description: 'ID',
        type: 'string',
      },
      text: {
        title: 'Text',
        description: 'Message text',
        type: 'string'
      },
      error: {
        title: 'Error',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      hint: {
        title: 'Hint',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      maxLength: {
        title: 'Max character count',
        type: 'number',
      },
      classNames: {
        title: 'Class names',
        description: 'Additional class names for the message',
        type: 'string',
      },
    }
  },
};
