const button = require('../../atoms/button/button.component');

module.exports = {
  datum: {
    id: 'button-group',
    template: '@molecules/button-group/button-group.twig',
  },
  schema: {
    title: 'Button group',
    description: 'A button group collects similar or related actions.',
    type: 'object',
    required: [],
    properties: {
      items: {
        title: 'Button group item',
        type: 'array',
        minItems: 1,
        items: button.schema,
      },
      segmented: {
        title: 'Segmented',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      }
    },
  },
};
