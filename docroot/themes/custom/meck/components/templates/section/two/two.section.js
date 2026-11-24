const restrictions = require("../restriction-defaults");
const fullWidth = require("../full-width/full-width.section");

module.exports = {
  datum: {
    id: 'two_column',
    template: '@templates/section/two/_two.twig',
    section: {
      label: 'Two column',
      category: 'Datum Layouts',
      template: '@templates/section/two/two-column.html.twig',
      default_region: 'column_one',
      icon_map: [
        ['1','2']
      ],
      regions: {
        column_one: {
          label: 'Column one'
        },
        column_two: {
          label: 'Column two'
        }
      },
      restrictions: {
        restricted_categories: {
          column_one: restrictions.restricted_categories,
          column_two: restrictions.restricted_categories,
        },
        whitelisted_blocks: {
          column_one: restrictions.whitelisted_blocks,
          column_two: restrictions.whitelisted_blocks,
        },
      },
    },
  },
  schema: {
    title: 'Two column',
    type: 'object',
    required: [
    ],
    properties: {
      bgColor: fullWidth.schema.properties.bgColor,
      outerSpacing: fullWidth.schema.properties.outerSpacing,
      innerSpacing: fullWidth.schema.properties.innerSpacing,
      layout: {
        title: 'Layout',
        type: 'string',
        description: 'The two column layout',
        default: '50/50',
        enum: [
          '25/75',
          '33/67',
          '50/50',
          '67/33',
          '75/25',
        ],
      },
      gutter: {
        title: 'Gutter',
        type: 'string',
        default: 'grid-gap',
        enum: [
          '',
          'grid-gap-sm',
          'grid-gap',
          'grid-gap-lg',
        ],
        enumNames: [
          'None',
          'Small',
          'Medium',
          'Large'
        ],
      },
    }
  },
  uiSchema: {
    bgColor: fullWidth.uiSchema.bgColor
  },
};
