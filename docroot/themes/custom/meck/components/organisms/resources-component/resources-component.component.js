const text = require('../../atoms/text/text.component').simpleOnly;
const link = require('../../atoms/link/link.component');
const icon = require('../../atoms/icon/icon-fa/icon-fa.component');

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'resources-component',
    template: '@organisms/resources-component/resources-component.twig',
  },
  schema: {
    title: 'Resources component',
    type: 'object',
    required: ['title'],
    properties: {
      variant: {
        title: 'Variation',
        type: 'string',
        default: 'left',
        enum: [
          'left',
          'center',
        ],
        enumNames: [
          'Icon left, text left',
          'Icon above, text center'
        ]
      },
      tagline: {
        title: 'Tagline',
        type: 'string',
      },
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
      title: {
        title: 'Title',
        type: 'string',
      },
      subText: details,
      card: {
        title: 'Resource card',
        type: 'array',
        minItems: 1,
        maxItems: 8,
        items: {
          type: 'object',
          properties: {
            icon: {
              title: 'Icon',
              type: 'object',
              required: ['color'],
              properties: {
                faIcon: icon.schema.properties.faIcon,
                faStyle: icon.schema.properties.faStyle,
                color: icon.schema.properties.color,
              }
            },
            details: details,
            link: link.schema,
          },
        },
      }
    },
  },
  uiSchema: {
    subText: text.uiSchema.text,
    card: {
      items: {
        icon: icon.uiSchema,
        details: text.uiSchema.text,
        link: {
          link: link.uiSchema.link,
        }
      },
    },
  },
  renderPreprocess: {
    subText: text.renderPreprocess.text,
    card: {
      items: {
        details: text.renderPreprocess.text,
        link: {
          link: link.renderPreprocess.link,
        }
      },
    },
  },
};
