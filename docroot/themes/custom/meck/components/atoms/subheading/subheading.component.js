const link = require('../../atoms/link/link.component');
const highlight = require('../highlight/highlight.component');

const linkUiSchema = JSON.parse(JSON.stringify(link.uiSchema));
linkUiSchema.link.title = {'ui:widget': 'hidden'};

module.exports = {
  datum: {
    id: 'subheading',
    template: '@atoms/subheading/subheading.twig',
  },
  schema: {
    title: 'Subheading',
    type: 'object',
    required: ['heading'],
    properties: {
      heading:{
        title: 'Type',
        type: 'string',
        default: '3',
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
        title: 'Display heading style',
        description: 'Select a heading type if you want to display this heading with a different style from the current heading type',
        type: 'string',
        default: '3',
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
      text: {
        title: 'Text',
        type:'string'
      },
      link: link.schema,
      classNames: {
        title: 'Additional Classes',
        type: 'string'
      },
      highlight: {
        title: 'Highlight',
        type: ['string', 'null'],
        enum: highlight.schema.properties.color.enum,
        enumNames: highlight.schema.properties.color.enumNames,
        default: highlight.schema.properties.color.enum[0],
      },
      textAlignCenter: {
        title: 'Text align center',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      id: {
        title: 'Unique ID',
        type: 'string'
      }
    }
  },
  uiSchema: {
    classNames: {'ui:widget': 'hidden'},
    id: {'ui:widget': 'hidden'},
    link: linkUiSchema,
    highlight: highlight.uiSchema.color,
  },
  renderPreprocess: {
    link: {
      link: link.renderPreprocess.link,
    }
  },
};
