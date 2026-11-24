const inputbox = require('../form-element/input-box.component');
const label = require('../form-element/form-label.component');
const msg = require('../form-element/form-msg.component');

module.exports = {
  datum: {
    id: 'text-input',
    template: '@atoms/forms/date-picker/date-picker.twig',
  },
  schema: {
    title: 'Date picker',
    description: 'A date picker helps users select a single date.',
    type: 'object',
    required: ['inputBox'],
    properties: {
      inputBox: inputbox.schema.properties,
      label: label.schema.properties,
      msgPre: msg.schema.properties,
      msgPost: msg.schema.properties,
      formGroupClass: {
        title: 'Form group class names',
        description: 'Additional classes applied to form group',
        type: 'string',
      },
    }
  },
};
