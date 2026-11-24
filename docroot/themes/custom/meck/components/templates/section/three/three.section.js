const restrictions = require("../restriction-defaults");
const fullWidth = require("../full-width/full-width.section");

module.exports = {
  datum: {
    id: 'three_column',
    template: '@templates/section/three/_three.twig',
    section: {
      label: 'Three column',
      category: 'Datum Layouts',
      template: '@templates/section/three/three-column.html.twig',
      default_region: 'column_one',
      icon_map: [
        ['1','2','3']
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
        }
      },
      restrictions: {
        restricted_categories: {
          column_one: restrictions.restricted_categories,
          column_two: restrictions.restricted_categories,
          column_three: restrictions.restricted_categories,
        },
        whitelisted_blocks: {
          column_one: restrictions.whitelisted_blocks,
          column_two: restrictions.whitelisted_blocks,
          column_three: restrictions.whitelisted_blocks,
        },
      },
    },
  },
  schema: {
    title: 'Three Column',
    type: 'object',
    required: [],
    properties: {
      bgColor: fullWidth.schema.properties.bgColor,
      outerSpacing: fullWidth.schema.properties.outerSpacing,
      innerSpacing: fullWidth.schema.properties.innerSpacing,
      layout: {
        title: 'Layout',
        type: 'string',
        description: 'The two column layout',
        default: '33/33/33',
        enum: [
          '33/33/33',
          '50/25/25',
          '25/50/25',
          '25/25/50',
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
