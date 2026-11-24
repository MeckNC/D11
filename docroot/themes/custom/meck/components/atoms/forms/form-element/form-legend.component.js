module.exports = {
  datum: {
    id: 'form-legend',
    template: '@atoms/forms/form-element/form-legend.twig',
  },
  schema: {
    title: 'Form legend',
    description: 'Legend for fieldset',
    type: 'object',
    required: ['text'],
    properties: {
      text: {
        title: 'Text',
        description: 'Legend text',
        type: 'string'
      },
      classNames: {
        title: 'Class names',
        description: 'Additional class names for the label',
        type: 'string',
      },
      size: {
        title: 'Size',
        type: 'string',
        default: '',
        enum: [
          '',
          'large',
        ],
        enumNames: [
          'Default',
          'Large',
        ]
      }
    }
  },
};
