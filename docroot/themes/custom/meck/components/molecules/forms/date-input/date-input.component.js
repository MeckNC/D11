const textinput = require('../../../atoms/forms/text-input/text-input.component');
const legend = require('../../../atoms/forms/form-element/form-legend.component');
const msg = require('../../../atoms/forms/form-element/form-msg.component');

module.exports = {
  datum: {
    id: 'date-input',
    template: '@molecules/forms/date-input/date-input.twig',
  },
  schema: {
    title: 'Date Input',
    description: 'Three text fields are the easiest way for users to enter most dates.',
    type: 'object',
    required: [],
    properties: {
      legend: legend.schema.properties,
      msg: msg.schema.properties,
      month: textinput.schema.properties,
      day: textinput.schema.properties,
      year: textinput.schema.properties,
    },
  },
};
