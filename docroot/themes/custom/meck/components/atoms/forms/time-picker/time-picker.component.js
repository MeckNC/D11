const inputbox = require('../form-element/input-box.component');
const label = require('../form-element/form-label.component');
const msg = require('../form-element/form-msg.component');

module.exports = {
  datum: {
    id: 'time-picker',
    template: '@atoms/forms/time-picker/time-picker.twig',
  },
  schema: {
    title: 'Time picker',
    description: 'A time picker helps users select a specific time.',
    type: 'object',
    required: ['inputBox'],
    properties: {
      inputBox: inputbox.schema,
      label: label.schema,
      msg: msg.schema,
    }
  },
};
