const color = require('../../00-base/colors/colors.component');

module.exports = {
  datum: {
    id: 'tag',
    template: '@atoms/tag/tag.twig',
  },
  schema: {
    title: 'Tag',
    description: 'A tag draws attention to new or categorized content elements.',
    type: 'object',
    required: ['color'],
    properties: {
      text: {
        title: 'Tag Text',
        description: 'Text inside the tag.',
        type: 'string'
      },
      color: {
        title: 'Tag color',
        type: 'string',
        default: 'primary-color-teal',
        enum: color.allBgColor.enum,
        enumNames: color.allBgColor.enumNames,
      },
      big: {
        title: 'Big Tag',
        type: 'boolean',
        format: 'checkbox',
        description: 'Big Tag',
        default: false,
      },
      ariaHidden: {
        title: 'Hidden from screen reader',
        type: 'boolean',
      }
    }
  },
  uiSchema: {
    text: {
      "ui:autofocus": true,
    },
    ariaHidden: {
      'ui:widget': 'hidden',
    },
    color: color.allBgColor.uiSchema,
  }
};
