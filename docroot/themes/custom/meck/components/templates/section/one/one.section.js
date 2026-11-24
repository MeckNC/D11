const fullWidth = require('../full-width/full-width.section');
const restrictions = require("../restriction-defaults");

module.exports = {
  datum: {
    id: 'one_column',
    template: '@templates/section/one/_one.twig',
    section: {
      label: 'One column',
      category: 'Datum Layouts',
      template: '@templates/section/one/one-column.html.twig',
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
          column_one: restrictions.whitelisted_blocks,
        },
      },
    },
  },
  schema: {
    title: 'One column',
    type: 'object',
    required: [],
    properties: {
      bgColor: fullWidth.schema.properties.bgColor,
      outerSpacing: fullWidth.schema.properties.outerSpacing,
      innerSpacing: fullWidth.schema.properties.innerSpacing,
    }
  },
  uiSchema: {
    bgColor: fullWidth.uiSchema.bgColor
  },
};
