const color = require("../../../00-base/colors/colors.component");
const restrictions = require("../restriction-defaults");

module.exports = {
  datum: {
    id: 'full-width',
    template: '@templates/section/full-width/_full-width.twig',
    section: {
      label: 'Full width one column',
      category: 'Datum Layouts',
      template: '@templates/section/full-width/full-width.html.twig',
      default_region: 'column_one',
      icon_map: [
        ['1'],
      ],
      regions: {
        column_one: {
          label: 'Column one',
        },
      },
      restrictions: {
        restricted_categories: {
          column_one: restrictions.restricted_categories,
        },
        whitelisted_blocks: {
          column_one: restrictions.full_width_whitelisted_blocks,
        },
      },
    }
  },
  schema: {
    title: 'Full width one column',
    type: 'object',
    required: [],
    properties: {
      bgColor: {
        title: 'Background',
        type: ['string', 'null'],
        description: 'Sets the background color.',
        enum: [...color.allBgColor.enum, null],
        enumNames: color.allBgColor.enumNames,
      },
      outerSpacing: {
        title: 'Outer spacing',
        type: 'string',
        default: 'remove',
        enum: [
          'remove',
          'xs',
          'sm',
          'md',
          'lg',
          'xl',
        ],
        enumNames: [
          'None',
          'Extra small (24px/16px)',
          'Small (30px/24px)',
          'Medium (36px/32px)',
          'Large (46px/32px)',
          'Extra large (60px/36px)',
        ],
      },
      innerSpacing: {
        title: 'Inner spacing',
        type: 'string',
        default: 'remove',
        enum: [
          'remove',
          'xs',
          'sm',
          'md',
          'lg',
          'xl',
        ],
        enumNames: [
          'None',
          'Extra small (48px/32px)',
          'Small (60px/48px)',
          'Medium (72px/64px)',
          'Large (92px/64px)',
          'Extra large (120px/72px)',
        ],
      }
    }
  },
  uiSchema: {
    bgColor: color.allBgColor.uiSchema,
  }
};
