const text = require('../../text/text.component').simpleOnly;

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Text';

module.exports = {
  datum: {
    id: 'node-details',
    template: '@atoms/content-field/details/details.twig',
  },
  schema: {
    title: 'Details',
    type: 'object',
    required: [],
    properties: {
      text: details,
      published_date: {
        title: 'Published date',
        type: 'string',
      },
      label_hidden: {
        title: 'Label hidden',
        type: 'boolean',
        default: true,
      },
      label: {
        title: 'Label',
        type: 'string',
      },
    }
  },
};
