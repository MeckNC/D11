const text = require('../../atoms/text/text.component');

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Details';

module.exports = {
  datum: {
    id: 'text-with-readmore',
    template: '@molecules/text-with-readmore/text-with-readmore.twig',
  },
  schema: {
    title: 'Text with read more',
    type: 'object',
    required: ['textAlignment'],
    properties: {
      textAlignment: {
        title: 'Text alignment',
        type: 'string',
        default: 'left',
        enum: [
          'left',
          'center',
        ],
        enumNames: [
          'Left',
          'Center'
        ]
      },
      heading:{
        title: 'Title tag',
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
        title: 'Title tag style',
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
      title: {
        title: 'Title',
        type: 'string',
      },
      subText: details,
      displayShorterTextMobile: {
        title: 'Display read more button on mobile',
        type: 'boolean',
        default: true,
        format: 'checkbox',
      },
      mobileLineDisplay: {
        title: 'Number of lines to display on mobile',
        type: 'integer',
        default: 3,
      }
    },
  },
  uiSchema: {
    mobileLineDisplay: {
      'ui:widget': 'updown',
    },
    subText: text.uiSchema.text,
  },
  renderPreprocess: {
    subText: text.renderPreprocess.text,
  },
};
