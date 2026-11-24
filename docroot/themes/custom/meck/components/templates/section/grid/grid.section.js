const restrictions = require("../restriction-defaults");
const fullWidth = require("../full-width/full-width.section");

module.exports = {
  datum: {
    id: 'grid',
    template: '@templates/section/grid/_grid.twig',
    section: {
      label: 'Grid',
      category: 'Datum Layouts',
      template: '@templates/section/grid/grid.html.twig',
      default_region: 'grid_1_1',
      icon_map: [
        ['1', '2', '3', '4', '5', '6'],
        ['7', '8', '9', '10', '11', '12'],
        ['13', '14', '15', '16', '17', '18'],
        ['19', '20', '21', '22', '23', '24'],
      ],
      regions: {
        grid: {
          label: 'Grid',
        },
        grid_1_1: {
          label: 'Grid 1-1'
        },
        grid_1_2: {
          label: 'Grid 1-2'
        },
        grid_1_3: {
          label: 'Grid 1-3'
        },
        grid_1_4: {
          label: 'Grid 1-4'
        },
        grid_1_5: {
          label: 'Grid 1-5'
        },
        grid_1_6: {
          label: 'Grid 1-6'
        },
        grid_2_1: {
          label: 'Grid 2-1'
        },
        grid_2_2: {
          label: 'Grid 2-2'
        },
        grid_2_3: {
          label: 'Grid 2-3'
        },
        grid_2_4: {
          label: 'Grid 2-4'
        },
        grid_2_5: {
          label: 'Grid 2-5'
        },
        grid_2_6: {
          label: 'Grid 2-6'
        },
        grid_3_1: {
          label: 'Grid 3-1'
        },
        grid_3_2: {
          label: 'Grid 3-2'
        },
        grid_3_3: {
          label: 'Grid 3-3'
        },
        grid_3_4: {
          label: 'Grid 3-4'
        },
        grid_3_5: {
          label: 'Grid 3-5'
        },
        grid_3_6: {
          label: 'Grid 3-6'
        },
        grid_4_1: {
          label: 'Grid 4-1'
        },
        grid_4_2: {
          label: 'Grid 4-2'
        },
        grid_4_3: {
          label: 'Grid 4-3'
        },
        grid_4_4: {
          label: 'Grid 4-4'
        },
        grid_4_5: {
          label: 'Grid 4-5'
        },
        grid_4_6: {
          label: 'Grid 4-6'
        },
      },
      restrictions: {
        restricted_categories: {
          grid: restrictions.restricted_categories,
          grid_1_1: restrictions.restricted_categories,
          grid_1_2: restrictions.restricted_categories,
          grid_1_3: restrictions.restricted_categories,
          grid_1_4: restrictions.restricted_categories,
          grid_1_5: restrictions.restricted_categories,
          grid_1_6: restrictions.restricted_categories,
          grid_2_1: restrictions.restricted_categories,
          grid_2_2: restrictions.restricted_categories,
          grid_2_3: restrictions.restricted_categories,
          grid_2_4: restrictions.restricted_categories,
          grid_2_5: restrictions.restricted_categories,
          grid_2_6: restrictions.restricted_categories,
          grid_3_1: restrictions.restricted_categories,
          grid_3_2: restrictions.restricted_categories,
          grid_3_3: restrictions.restricted_categories,
          grid_3_4: restrictions.restricted_categories,
          grid_3_5: restrictions.restricted_categories,
          grid_3_6: restrictions.restricted_categories,
          grid_4_1: restrictions.restricted_categories,
          grid_4_2: restrictions.restricted_categories,
          grid_4_3: restrictions.restricted_categories,
          grid_4_4: restrictions.restricted_categories,
          grid_4_5: restrictions.restricted_categories,
          grid_4_6: restrictions.restricted_categories,
        },
        whitelisted_blocks: {
          grid: restrictions.whitelisted_blocks,
          grid_1_1: restrictions.whitelisted_blocks,
          grid_1_2: restrictions.whitelisted_blocks,
          grid_1_3: restrictions.whitelisted_blocks,
          grid_1_4: restrictions.whitelisted_blocks,
          grid_1_5: restrictions.whitelisted_blocks,
          grid_1_6: restrictions.whitelisted_blocks,
          grid_2_1: restrictions.whitelisted_blocks,
          grid_2_2: restrictions.whitelisted_blocks,
          grid_2_3: restrictions.whitelisted_blocks,
          grid_2_4: restrictions.whitelisted_blocks,
          grid_2_5: restrictions.whitelisted_blocks,
          grid_2_6: restrictions.whitelisted_blocks,
          grid_3_1: restrictions.whitelisted_blocks,
          grid_3_2: restrictions.whitelisted_blocks,
          grid_3_3: restrictions.whitelisted_blocks,
          grid_3_4: restrictions.whitelisted_blocks,
          grid_3_5: restrictions.whitelisted_blocks,
          grid_3_6: restrictions.whitelisted_blocks,
          grid_4_1: restrictions.whitelisted_blocks,
          grid_4_2: restrictions.whitelisted_blocks,
          grid_4_3: restrictions.whitelisted_blocks,
          grid_4_4: restrictions.whitelisted_blocks,
          grid_4_5: restrictions.whitelisted_blocks,
          grid_4_6: restrictions.whitelisted_blocks,
        }
      },
    }
  },
  schema: {
    title: 'Grid',
    type: 'object',
    required: [],
    properties: {
      bgColor: fullWidth.schema.properties.bgColor,
      outerSpacing: fullWidth.schema.properties.outerSpacing,
      innerSpacing: fullWidth.schema.properties.innerSpacing,
      gridRows: {
        title: 'Grid row',
        type: 'array',
        maxItems: 4,
        items: {
          type: 'object',
          properties: {
            gridColumns: {
              title: 'Grid column',
              type: 'array',
              maxItems: 6,
              items: {
                type: 'object',
                properties: {
                  mobileWidth: {
                    title: 'Mobile width',
                    type: 'string',
                    description: 'The number of grid this column is taking on a mobile device (4 grids in total in mobile)',
                    default: '',
                    enum: [
                      '',
                      '-auto',
                      '-fill',
                      '-3',
                      '-6',
                      '-9',
                      '-12',
                    ],
                    enumNames: [
                      '',
                      'Auto fit',
                      'Fill the available space',
                      '1',
                      '2',
                      '3',
                      '4',
                    ],
                  },
                  desktopWidth: {
                    title: 'Desktop width',
                    type: 'string',
                    description: 'The number of grid this column is taking on desktop',
                    default: '',
                    enum: [
                      '',
                      '-auto',
                      '-fill',
                      '-1',
                      '-2',
                      '-3',
                      '-4',
                      '-5',
                      '-6',
                      '-7',
                      '-8',
                      '-9',
                      '-10',
                      '-11',
                      '-12',
                    ],
                    enumNames: [
                      'Default',
                      'Auto fit',
                      'Fill the available space',
                      '1',
                      '2',
                      '3',
                      '4',
                      '5',
                      '6',
                      '7',
                      '8',
                      '9',
                      '10',
                      '11',
                      '12',
                    ],
                  },
                  widescreenWidth: {
                    title: 'Widescreen width',
                    type: 'string',
                    description: 'The number of grid this column is taking on a widescreen',
                    default: '',
                    enum: [
                      '',
                      '-auto',
                      '-fill',
                      '-1',
                      '-2',
                      '-3',
                      '-4',
                      '-5',
                      '-6',
                      '-7',
                      '-8',
                      '-9',
                      '-10',
                      '-11',
                      '-12',
                    ],
                    enumNames: [
                      'Default',
                      'Auto fit',
                      'Fill the available space',
                      '1',
                      '2',
                      '3',
                      '4',
                      '5',
                      '6',
                      '7',
                      '8',
                      '9',
                      '10',
                      '11',
                      '12',
                    ],
                  },
                  // offset: {
                  //   title: 'Offset',
                  //   type: 'number',
                  //   description: 'Offsets an item by the specified number of grid columns',
                  //   default: '',
                  //   max: 11,
                  //   step: 1,
                  // },
                },
              },
            },
/*            gutter: {
              title: 'Gutter',
              type: 'string',
              default: '',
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
            },*/
          },
        }
      },
    }
  },
  uiSchema: {
    bgColor: fullWidth.uiSchema.bgColor
  },
};
