const inputBox = require('../form-element/input-box.component');
const label = require('../form-element/form-label.component');

module.exports = {
  datum: {
    id: 'radio-input',
    template: '@atoms/forms/radio-buttons/radio-input.twig',
  },
  schema: {
    title: 'Radio Input',
    description: 'Radio input',
    type: 'object',
    required: ['inputBox'],
    properties: {
      inputBox: inputBox.schema,
      label: label.schema,
    },
  },
};
