const inputBox = require('../form-element/input-box.component');
const label = require('../form-element/form-label.component');
const msg = require('../form-element/form-msg.component');

module.exports = {
  datum: {
    id: 'file-input',
    template: '@atoms/forms/file-input/text-input.twig',
  },
  schema: {
    title: 'File Input',
    description: 'A text input allows users to enter any combination of letters, numbers, or symbols. Text input boxes can span single or multiple lines.',
    type: 'object',
    required: ['inputBox'],
    properties: {
      inputBox: inputBox.schema.properties,
      label: label.schema.properties,
      msg: msg.schema.properties,
      errMsg: msg.schema.properties,
      formGroupClass: {
        title: 'Form group class names',
        description: 'Additional classes applied to form group',
        type: 'string',
      },
    }
  },
};
