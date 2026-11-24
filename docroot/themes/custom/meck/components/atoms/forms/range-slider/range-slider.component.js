const inputbox = require('../form-element/input-box.component');
const label = require('../form-element/form-label.component');

module.exports = {
  datum: {
    id: 'range-slider',
    template: '@atoms/forms/range-slider/range-slider.twig',
  },
  schema: {
    title: 'Range slider',
    description: 'A range slider allows users to choose an approximate number from a range.',
    type: 'object',
    required: ['inputBox'],
    properties: {
      inputBox: inputbox.schema.properties,
      label: label.schema.properties,
    }
  },
};
