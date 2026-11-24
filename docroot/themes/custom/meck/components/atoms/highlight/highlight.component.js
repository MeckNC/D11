const colors = require('../../00-base/colors/colors.component');

module.exports = {
  datum: {
    id: 'highlight',
    template: '@atoms/highlight/highlight.twig',
  },
  schema: {
    title: 'Highlight',
    type: 'object',
    required: ['color'],
    properties: {
      color: {
        title: 'Color',
        type: ['string', 'null'],
        enum: colors.highlight.enum,
        enumNames: colors.highlight.enumNames,
      }
    }
  },
  uiSchema: {
    color: colors.highlight.uiSchema,
  },
  renderPreprocess: {},
};
