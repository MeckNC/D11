const color = require("../../00-base/colors/colors.component");

module.exports = {
  datum: {
    id: 'page-title',
    template: '@organisms/page-title/page-title.twig',
  },

  schema: {
    title: 'Page title',
    type: 'object',
    required: ['heroBgColor'],
    properties: {
      title: {
        title: 'Page title',
        type: 'string',
      },
      subTitle: {
        title: 'Sub title',
        type: 'string',
      },
      heroBgColor: {
        title: 'Background',
        type: 'string',
        description: 'Sets the background color.',
        default: color.gradient.enum[0],
        enum: color.gradient.enum,
        enumNames: color.gradient.enumNames
      },
      visuallyHidden: {
        title: 'Visually hidden',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      }
    }
  },

  uiSchema: {
    heroBgColor: color.gradient.uiSchema,
  },
  renderPreprocess: {},
};
