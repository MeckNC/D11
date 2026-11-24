const datePicker = require('../../../atoms/forms/date-picker/date-picker.component');

module.exports = {
  datum: {
    id: 'date-range-picker',
    template: '@molecules/forms/date-range-picker/date-range-picker.twig',
  },
  schema: {
    title: 'Date range picker',
    description: 'A date range picker helps users select a range between two dates.',
    type: 'object',
    required: ['startDate', 'endDate'],
    properties: {
      startDate: datePicker.schema,
      endDate: datePicker.schema,
    },
  },
};
