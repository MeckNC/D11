const restrictions = require("../restriction-defaults");
const fullWidth = require("../full-width/full-width.section");

module.exports = {
  datum: {
    id: 'four_column',
    template: '@templates/section/four/_four.twig',
    section: {
      label: 'Four column',
      category: 'Datum Layouts',
      template: '@templates/section/four/four-column.html.twig',
      default_region: 'column_one',
      icon_map: [
        ['1','2','3','4']
      ],
      regions: {
        column_one: {
          label: 'Column One'
        },
        column_two: {
          label: 'Column Two'
        },
        column_three: {
          label: 'Column Three'
        },
        column_four: {
          label: 'Column Four'
        }
      },
      restrictions: {
        restricted_categories: {
          column_one: restrictions.restricted_categories,
          column_two: restrictions.restricted_categories,
          column_three: restrictions.restricted_categories,
          column_four: restrictions.restricted_categories,
        },
        whitelisted_blocks: {
          column_one: restrictions.whitelisted_blocks,
          column_two: restrictions.whitelisted_blocks,
          column_three: restrictions.whitelisted_blocks,
          column_four: restrictions.whitelisted_blocks,
        },
      },
    },
  },
  schema: {
    title: 'Four column',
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
        default: '25/25/25/25',
        enum: [
          '25/25/25/25',
          '50/16.6/16.6/16.6',
          '16.6/16.6/16.6/50',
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
