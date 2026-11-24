const colors = require("../../00-base/colors/colors.component");
const link = require('../../atoms/link/button-link/button-link.component').requiredTitleAndURL;

module.exports = {
  datum: {
    id: 'cta-banner',
    template: '@organisms/cta-banner/cta-banner.twig',
  },
  schema: {
    title: 'CTA banner',
    type: 'object',
    required: ['title', 'bannerBgColor'],
    properties: {
      heading:{
        title: 'Title tag',
        type: 'string',
        default: '4',
        enum: [
          '1',
          '2',
          '3',
          '4',
          '5',
          '6',
        ],
        enumNames: [
          'H1',
          'H2',
          'H3',
          'H4',
          'H5',
          'H6',
        ]
      },
      displayHeading:{
        title: 'Title tag style',
        description: 'Select a heading type if you want to display this heading with a different style from the current heading type',
        type: 'string',
        default: '4',
        enum: [
          '1',
          '2',
          '3',
          '4',
          '5',
          '6',
        ],
        enumNames: [
          'H1',
          'H2',
          'H3',
          'H4',
          'H5',
          'H6',
        ]
      },
      title: {
        title: 'Title',
        type: 'string',
      },
      bannerBgColor: {
        title: 'Background',
        type: 'string',
        description: 'Sets the background color.',
        default: colors.gradient.enum[0],
        enum: colors.gradient.enum,
        enumNames: colors.gradient.enumNames
      },
      button: link.schema,
    }
  },
  uiSchema: {
    button: {
      link: link.uiSchema.link,
      buttonStyle: {
        'ui:widget': 'hidden'
      }
    },
    bannerBgColor: colors.gradient.uiSchema,
  },
  renderPreprocess: {
    button: {
      link: link.renderPreprocess.link,
    }
  },
};
