const icon = require('../../icon/icon-fa/icon-fa.component');

module.exports = {
  datum: {
    id: 'prefix-suffix',
    template: '@atoms/forms/input-prefix-suffix/prefix-suffix.twig',
  },
  schema: {
    title: 'Prefix or suffix',
    description: 'Prefix or suffix for an input',
    type: 'object',
    required: [],
    properties: {
      type: {
        title: 'Type',
        description: 'Type',
        type: 'string',
        default: 'prefix',
        enum: [
          'prefix',
          'suffix',
        ],
        enumNames: [
          'Prefix',
          'Suffix',
        ]
      },
      icon: {
        title: 'Icon',
        type: 'object',
        properties: icon.schema.properties,
      },
      text: {
        title: 'Text',
        type: 'string',
      },
    }
  },
};
