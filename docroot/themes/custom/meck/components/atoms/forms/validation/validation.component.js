const inputbox = require('../form-element/input-box.component');
const legend = require('../form-element/form-legend.component');
const label = require('../form-element/form-label.component');

module.exports = {
  datum: {
    id: 'validation',
    template: '@atoms/forms/validation/validation.twig',
  },
  schema: {
    title: 'Validation',
    description: 'Stating validation requirements up front, with live feedback, means users won’t be left guessing.',
    type: 'object',
    required: ['inputBox'],
    properties: {
      legend: legend.schema,
      inputBox: inputbox.schema,
      label: label.schema,
      checklist: {
        title: 'Checklist',
        type: 'array',
        items: {
          title: 'checklistitem',
          type: 'object',
          required: ['dataValidator', 'text'],
          properties: {
            dataValidator: {
              title: 'Data Validator',
              type: 'string',
            },
            text: {
              title: 'Text',
              type: 'string',
            },
          },
        },
      }
    }
  },
};
