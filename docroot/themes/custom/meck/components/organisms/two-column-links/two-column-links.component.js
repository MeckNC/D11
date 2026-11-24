const image = require('../../atoms/image/image.component').oneOptional;
const link = require('../../atoms/link/link.component');

module.exports = {
  datum: {
    id: 'two-column-links',
    template: '@organisms/two-column-links/two-column-links.twig',
  },
  schema: {
    title: 'Two column links',
    description: '',
    type: 'object',
    required: [],
    properties: {
      image: image.schema.properties.srcref,
      left: {
        title: 'Left column',
        type: 'object',
        required: ['title'],
        properties: {
          heading:{
            title: 'Title tag',
            type: 'string',
            default: '2',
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
          links: {
            title: 'Links',
            type: 'array',
            minItems: 1,
            maxItem: 5,
            items: {
              type: 'object',
              properties: {
                link: link.schema,
              },
            },
          }
        }
      },
      right: {
        title: 'Right column',
        type: 'object',
        required: ['title'],
        properties: {
          heading:{
            title: 'Title tag',
            type: 'string',
            default: '2',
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
          links: {
            title: 'Links',
            type: 'array',
            minItems: 1,
            maxItem: 5,
            items: {
              type: 'object',
              properties: {
                link: link.schema,
              },
            },
          }
        }
      },
    },
  },
  uiSchema: {
    image: image.uiSchema.srcref,
    left: {
      links: {
        items: {
          link: {
            link: link.uiSchema.link,
          }
        }
      }
    },
    right: {
      links: {
        items: {
          link: {
            link: link.uiSchema.link,
          }
        }
      }
    },
  },
  renderPreprocess: {
    image: image.renderPreprocess.srcref,
    left: {
      links: {
        items: {
          link: {
            link: link.renderPreprocess.link,
          }
        }
      }
    },
    right: {
      links: {
        items: {
          link: {
            link: link.renderPreprocess.link,
          }
        }
      }
    },
  },
};
