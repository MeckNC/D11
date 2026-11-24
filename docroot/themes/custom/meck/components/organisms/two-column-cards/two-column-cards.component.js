const image = require('../../atoms/image/image.component').oneOptional;
const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/button-link/button-link.component').requiredTitleAndURL;

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'two-column-cards',
    template: '@organisms/two-column-cards/two-column-cards.twig',
  },
  schema: {
    title: 'Two column cards',
    type: 'object',
    required: [],
    properties: {
      left: {
        title: 'Left column',
        description: '',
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
          image: image.schema.properties.srcref,
          details: details,
          button: link.schema,
        },
      },
      right: {
        title: 'Right column',
        description: '',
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
          image: image.schema.properties.srcref,
          details: details,
          button: link.schema,
        },
      },
    }
  },
  uiSchema: {
    left: {
      image: image.uiSchema.srcref,
      details: text.uiSchema.text,
      button: {
        link: link.uiSchema.link,
      }
    },
    right: {
      image: image.uiSchema.srcref,
      details: text.uiSchema.text,
      button: {
        link: link.uiSchema.link,
      }
    },
  },
  renderPreprocess: {
    left: {
      image: {
        $plugins: {
          $plugin: 'entity_render',
          $vars: {
            view_mode: '552x305',
          },
        }
      },
      details: text.renderPreprocess.text,
      button: {
        link: link.renderPreprocess.link,
      }
    },
    right: {
      image: {
        $plugins: {
          $plugin: 'entity_render',
          $vars: {
            view_mode: '552x305',
          },
        },
      },
      details: text.renderPreprocess.text,
      button: {
        link: link.renderPreprocess.link,
      }
    }
  }
};
