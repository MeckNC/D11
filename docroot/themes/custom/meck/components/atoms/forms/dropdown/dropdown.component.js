const label = require('../form-element/form-label.component');
const selectlist = require('../form-element/select-list.component');

module.exports = {
  datum: {
    id: 'dropdown',
    template: '@atoms/forms/dropdown/dropdown.twig',
  },
  schema: {
    title: 'Dropdown',
    description: 'A dropdown allow users to select one option from a temporary modal menu.',
    type: 'object',
    required: ['label', 'selectlist'],
    properties: {
      label: label.schema.properties,
      selectList: selectlist.schema.properties,
    }
  },
};
