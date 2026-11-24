const bgColor = require('../full-width/full-width.section');
const outerSpacing = require('../full-width/full-width.section').schema.properties.outerSpacing;
const innerSpacing = require('../full-width/full-width.section').schema.properties.innerSpacing;
const tag = require('../../../atoms/tag/tag.component');
const restrictions = require("../restriction-defaults");

let wrapperOuter = {...outerSpacing};
wrapperOuter.description = 'The space above and the container. Will make the colored edge to edge background bigger.'

let mainContainerOuter = {...outerSpacing};
mainContainerOuter.description = 'The space above and below content inside the container. Will make the Main content area background bigger.'

innerSpacing.default = 'remove';
innerSpacing.description = 'The space between the header, body, and footer.'

module.exports = {
  datum: {
    id: 'card_container',
    template: '@templates/section/card-container/_card-container.twig',
    section: {
      label: 'Card container',
      category: 'Datum Layouts',
      template: '@templates/section/card-container/card-container.html.twig',
      default_region: 'row_two',
      icon_map: [
        ['1'],
        ['2'],
        ['3'],
      ],
      regions: {
        row_one: {
          label: 'Header',
        },
        row_two: {
          label: 'Body'
        },
        row_three: {
          label: 'Footer'
        },
      },
      restrictions: {
        restricted_categories: {
          row_one_left: restrictions.restricted_categories,
          row_one_right: restrictions.restricted_categories,
          row_one: restrictions.restricted_categories,
          row_two: restrictions.restricted_categories.concat(['Lists (Views)', 'Webform']),
          row_three: restrictions.restricted_categories,
        },
        whitelisted_blocks: {
          row_one_left: restrictions.whitelisted_blocks,
          row_one_right: restrictions.whitelisted_blocks,
          row_one: restrictions.whitelisted_blocks,
          row_two: restrictions.card_container_whitelisted_blocks,
          row_three: restrictions.whitelisted_blocks,
        },
      },
    },
  },
  schema: {
    title: 'Card container',
    type: 'object',
    required: [],
    properties: {
      bgColor: bgColor.schema.properties.bgColor,
      outerSpacing: outerSpacing,
      header: {
        title: 'Header alignment',
        type: 'string',
        default: 'center',
        enum: [
          'left',
          'center',
        ],
        enumNames: [
          'Left',
          'Center',
        ],
      },
      mainContainer: {
        title: 'Main content area',
        type: 'object',
        properties: {
          outerSpacing: outerSpacing,
          innerSpacing: innerSpacing,
          width: {
            title: 'Content container width',
            type: 'string',
            default: '12',
            enum: [
              '12',
              '10',
              '8',
            ],
            enumNames: [
              'Full width (12 columns)',
              '10 columns',
              '8 columns',
            ],
          },
          bgColor: bgColor.schema.properties.bgColor,
          borderRadius: {
            title: 'Main container background has round corners',
            type: 'boolean',
            default: false,
            format: 'checkbox',
          },
          tag: {
            title: 'Tag',
            type: 'object',
            properties: {
              text: tag.schema.properties.text,
            },
            dependencies: {
              text: {
                properties: {
                  color: tag.schema.properties.color,
                  position: {
                    title: 'Tag position',
                    type: 'string',
                    enum: ['left', 'right'],
                    enumNames: ['Left', 'Right'],
                    default: 'left',
                  }
                },
              }
            }
          },
        },
      },
      desktopDisplay: {
        title: 'Desktop display for body region',
        type: 'object',
        required: [],
        properties: {
          displayType: {
            title: 'Display type',
            type: 'string',
            default: 'grid',
            enum: ['grid', 'slider'],
            enumNames: ['Grid', 'Slider'],
          }
        },
        dependencies: {
          displayType: {
            oneOf: [
              {
                properties: {
                  displayType: {
                    enum: ['grid'],
                  },
                  numberOfColumns: {
                    title: 'Number of columns in each row',
                    type: 'integer',
                    default: 4,
                    enum: [1,2,3,4,5,6],
                    enumNames: [1,2,3,4,5,6],
                  },
                  cardSpacing: {
                    title: 'Card spacing',
                    description: 'Choose from the below card types will decide spacings in between cards',
                    enum: [
                      '10',
                      '5',
                      '8',
                      '3',
                      '7',
                      '11',
                      '6',
                      '2',
                      '4',
                      '14',
                      '13',
                      '1',
                      '9',
                      '12',
                      '16',
                    ],
                    enumNames: [
                      'Icon CTA',
                      'Icon information',
                      'Icon list',
                      'Icon text',
                      'Icon with list',
                      'Image CTA',
                      'Image information',
                      'Image text',
                      'Larger image text',
                      'News simple',
                      'News with image',
                      'Person content',
                      'Text',
                      'Text CTA',
                      'Title with text',
                    ],
                  },
                  cardAlignment: {
                    title: 'Cards alignment',
                    type: 'string',
                    default: 'center',
                    enum: ['left', 'center', 'right'],
                    enumNames: ['Left', 'Center', 'Right'],
                  },
                },
                required: ['numberOfColumns','cardSpacing','cardAlignment'],
              },
              {
                properties: {
                  displayType: {
                    enum: ['slider'],
                  },
                  slideShowItems: {
                    title: 'Numbers of slides to be shown by default',
                    type: 'integer',
                    default: 4,
                    enum: [1,2,3,4,5,6],
                    enumNames: [1,2,3,4,5,6],
                  },
                },
                required: [],
              },
            ],
          }
        },
      },
      mobileDisplay: {
        title: 'Mobile display for body region',
        type: 'object',
        required: [],
        properties: {
          displayType: {
            title: 'Display type',
            type: 'string',
            default: 'grid',
            enum: ['grid', 'slider', 'collapsible', 'accordion'],
            enumNames: ['Grid', 'Slider', 'Collapsible', 'Accordion'],
          }
        },
        dependencies: {
          displayType: {
            oneOf: [
              {
                properties: {
                  displayType: {
                    enum: ['grid'],
                  },
                  numberOfColumns: {
                    title: 'Number of columns in each row',
                    type: 'integer',
                    default: 1,
                    enum: [1,2],
                    enumNames: [1,2],
                  },
                  cardSpacing: {
                    title: 'Card spacing',
                    description: 'Choose from the below card types will decide spacings in between cards',
                    enum: [
                      '10',
                      '5',
                      '8',
                      '3',
                      '7',
                      '11',
                      '6',
                      '2',
                      '4',
                      '14',
                      '13',
                      '1',
                      '9',
                      '12',
                      '16',
                    ],
                    enumNames: [
                      'Icon CTA',
                      'Icon information',
                      'Icon list',
                      'Icon text',
                      'Icon with list',
                      'Image CTA',
                      'Image information',
                      'Image text',
                      'Larger image text',
                      'News simple',
                      'News with image',
                      'Person content',
                      'Text',
                      'Text CTA',
                      'Title with text',
                    ],
                  },
                  cardAlignment: {
                    title: 'Cards alignment',
                    type: 'string',
                    default: 'center',
                    enum: ['left', 'center', 'right'],
                    enumNames: ['Left', 'Center', 'Right'],
                  },
                },
                required: ['numberOfColumns','cardSpacing','cardAlignment'],
              },
              {
                properties: {
                  displayType: {
                    enum: ['slider'],
                  },
                  slideWidth: {
                    title: 'Slide width',
                    type: 'string',
                    default: 'full',
                    enum: [
                      'full',
                      '212',
                      '277',
                    ],
                    enumNames: [
                      'Full width',
                      'Fixed width - 212px',
                      'Fixed width - 277px',
                    ],
                  }
                },
                required: [],
              },
              {
                properties: {
                  displayType: {
                    enum: ['collapsible'],
                  },
                  numberOfColumns: {
                    title: 'Number of columns in each row',
                    type: 'integer',
                    default: 1,
                    enum: [1,2],
                    enumNames: [1,2],
                  },
                  cardSpacing: {
                    title: 'Card spacing',
                    description: 'Choose from the below card types will decide spacings in between cards',
                    enum: [
                      '10',
                      '5',
                      '8',
                      '3',
                      '7',
                      '11',
                      '6',
                      '2',
                      '14',
                      '13',
                      '1',
                      '9',
                      '12',
                      '16',
                    ],
                    enumNames: [
                      'Icon CTA',
                      'Icon information',
                      'Icon list',
                      'Icon text',
                      'Icon with list',
                      'Image CTA',
                      'Image information',
                      'Image text',
                      'News simple',
                      'News with image',
                      'Peron content',
                      'Text',
                      'Text CTA',
                      'Title with text',
                    ],
                  },
                  collapsibleShowItems: {
                    title: 'Numbers of items to be shown by default in collapsible display',
                    type: 'integer',
                    default: 2,
                  },
                },
                required: ['numberOfColumns','cardSpacing'],
              },
              {
                properties: {
                  displayType: {
                    enum: ['accordion'],
                  },
                  cardSpacing: {
                    title: 'Card spacing',
                    description: 'Choose from the below card types will decide spacings in between cards',
                    enum: [
                      '10',
                      '5',
                      '8',
                      '3',
                      '7',
                      '11',
                      '6',
                      '2',
                      '4',
                      '14',
                      '13',
                      '1',
                      '9',
                      '12',
                      '16',
                    ],
                    enumNames: [
                      'Icon CTA',
                      'Icon information',
                      'Icon list',
                      'Icon text',
                      'Icon with list',
                      'Image CTA',
                      'Image information',
                      'Image text',
                      'Larger image text',
                      'News simple',
                      'News with image',
                      'Person content',
                      'Text',
                      'Text CTA',
                      'Title with text',
                    ],
                  },
                },
                required: ['cardSpacing'],
              },
            ],
          }
        },
      },
    }
  },
  uiSchema: {
    bgColor: bgColor.uiSchema.bgColor,
    mainContainer: {
      bgColor: bgColor.uiSchema.bgColor,
      tag: {
        text: {
          color: tag.uiSchema.color,
        }
      }
    }
  }
};
