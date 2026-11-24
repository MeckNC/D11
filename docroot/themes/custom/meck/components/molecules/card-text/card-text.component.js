const text = require('../../atoms/text/text.component');

module.exports = {
  datum: {
    id: 'card-text',
    template: '@molecules/card-text/card-text.twig',
  },
  schema: {
    title: 'Card text',
    description: '',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
      details: text.schema.properties.text,
    },
  },
  uiSchema: {
    details: text.uiSchema.text,
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
  },
};
