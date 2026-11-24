const colors = require('../../../00-base/colors/colors.component');

module.exports = {
  datum: {
    id: 'icon-fa',
    template: '@atoms/icon/icon-fa/icon-fa.twig',
  },
  schema: {
    title: 'Fontawesome Icon',
    type: 'object',
    required: ['faIcon', 'faStyle', 'color'],
    properties: {
      faIcon: {
        title: 'Fontawesome icon',
        description: 'Look up the available icons at https://fontawesome.com/search',
        type: 'string',
      },
      color: {
        title: 'Color',
        type: 'string',
        default: colors.highlight.enum[0],
        enum: colors.highlight.enum,
        enumNames: colors.highlight.enumNames,
      },
      faSize: {
        title: 'Size',
        description: 'Icon size',
        type: 'string',
        default: '',
        enum: [
          '2xs',
          'xs',
          'sm',
          'lg',
          '2xl',
        ],
      },
      faStyle: {
        title: 'Fontawesome icon style',
        type: 'string',
        default: 'solid',
        enum: [
          'solid',
          'regular',
          'light',
          'thin',
          'duotone',
          'brands',
        ],
        enumNames: [
          'Solid',
          'Regular',
          'Light',
          'Thin',
          'Duotone',
          'Brands',
        ],
      },
      classNames: {
        title: 'Additional class names',
        type: 'string',
      }
    }
  },
  uiSchema: {
    color: colors.highlight.uiSchema,
    faIcon: {
      'ui:help': 'Use Font Awesome icon names without the "fa-" or "fa-solid-" prefix',
    }
  }
};
