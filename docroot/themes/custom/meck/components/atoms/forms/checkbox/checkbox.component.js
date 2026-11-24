module.exports = {
  datum: {
    id: 'checkbox',
    template: '@atoms/forms/checkbox/checkbox.twig',
  },
  schema: {
    title: 'Checkbox',
    description: 'Checkboxes allow users to select one or more options from a list.',
    type: 'object',
    required: [
      'value',
      'name',
      'id',
    ],
    properties: {
      name: {
        title: 'Name',
        description: 'Name',
        type: 'string'
      },
      id: {
        title: 'ID',
        description: 'ID',
        type: 'string'
      },
      label: {
        title: 'Label Text',
        description: 'Label Text',
        type: 'string'
      },
      label_description: {
        title: 'Label Description',
        type: 'string',
      },
      value: {
        title: 'Value',
        description: 'Value',
        type: 'string'
      },
      checked: {
        title: 'Checked',
        description: 'Checked',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      disabled: {
        title: 'Disabled',
        description: 'Disabled',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      tile: {
        title: 'Tile',
        description: 'Tile',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      }
    }
  },
};
