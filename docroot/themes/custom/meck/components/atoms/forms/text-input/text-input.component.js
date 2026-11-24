const inputbox = require('../form-element/input-box.component');
const label = require('../form-element/form-label.component');
const msg = require('../form-element/form-msg.component');

module.exports = {
  datum: {
    id: 'text-input',
    template: '@atoms/forms/text-input/text-input.twig',
  },
  schema: {
    title: 'Text Input',
    description: 'A text input allows users to enter any combination of letters, numbers, or symbols. Text input boxes can span single or multiple lines.',
    type: 'object',
    required: ['inputBox'],
    properties: {
      inputBox: inputbox.schema.properties,
      label: label.schema.properties,
      msgPre: msg.schema.properties,
      msgPost: msg.schema.properties,
      characterCount: {
        title: 'Character count hint',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      formGroupClass: {
        title: 'Form group class names',
        description: 'Additional classes applied to form group',
        type: 'string',
      },
    }
  },
};
