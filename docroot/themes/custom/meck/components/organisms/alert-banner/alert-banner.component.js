const text = require('../../atoms/text/text.component').simpleOnly;

const textProps = JSON.parse(JSON.stringify(text)).schema.properties.text;
textProps.title = 'Text';

module.exports = {
  datum: {
    id: 'alert-banner',
    template: '@organisms/alert-banner/alert-banner.twig',
  },
  schema: {
    title: 'Alert banner',
    description:
      'An alert keeps users informed of important and sometimes time-sensitive changes.',
    type: 'object',
    required: [],
    properties: {
      heading: {
        title: 'Alert Heading',
        description: 'Alert Heading',
        type: 'string',
      },
      text: textProps,
      type: {
        title: 'Type',
        type: 'string',
        description: 'Type of the alert.',
        default: 'info',
        enum: ['info', 'warning', 'error', 'success'],
        enumNames: ['Info', 'Warning', 'Error', 'Success'],
      },
    },
  },
  uiSchema: {
    text: text.uiSchema.text,
  },
  renderPreprocess: {
    text: text.renderPreprocess.text,
  }
};
