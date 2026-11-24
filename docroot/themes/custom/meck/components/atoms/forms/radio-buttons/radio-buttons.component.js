const legend = require('../form-element/form-legend.component');
const msg = require('../form-element/form-msg.component');
const radioInput = require('./radio-input.component');

module.exports = {
  datum: {
    id: 'radio-buttons',
    template: '@atoms/forms/radio-buttons/radio-buttons.twig',
  },
  schema: {
    title: 'Radio buttons',
    description: 'Radio buttons allow users to select exactly one choice from a group.',
    type: 'object',
    required: ['radioButtons'],
    properties: {
      legend: legend.schema,
      radioButtons: {
        title: 'Radio buttons',
        type: 'array',
        minItems: 1,
        items: {
          radioInput: radioInput.schema,
        }
      },
    }
  },
};
