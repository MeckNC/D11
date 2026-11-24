const label = require('../form-element/form-label.component');
const selectList = require('../form-element/select-list.component');

module.exports = {
  datum: {
    id: 'combo_box',
    template: '@atoms/forms/combo-box/combo-box.twig',
  },
  schema: {
    title: 'Combo box',
    description: 'A combo box helps users select an item from a large list of options.',
    type: 'object',
    required: ['label', 'selectList'],
    properties: {
      label: label.schema.properties,
      selectList: selectList.schema.properties,
    }

  },
};
