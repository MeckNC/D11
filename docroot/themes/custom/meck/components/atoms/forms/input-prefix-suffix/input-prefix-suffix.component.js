const prefixSuffix = require('./prefix-suffix.component');
const inputBox = require('../form-element/input-box.component');
const label = require('../form-element/form-label.component');

module.exports = {
  datum: {
    id: 'input-prefix-suffix',
    template: '@atoms/forms/input-prefix-suffix/input-prefix-suffix.twig',
  },
  schema: {
    title: 'Input with prefix or suffix',
    description: 'Input with prefix or suffix',
    type: 'object',
    required: [],
    properties: {
      label: {
        title: 'Label',
        type: 'object',
        properties: label.schema.properties,
      },
      prefix: {
        title: 'Prefix',
        type: 'object',
        properties: prefixSuffix.schema.properties,
      },
      suffix: {
        title: 'Suffix',
        type: 'object',
        properties: prefixSuffix.schema.properties,
      },
      error: {
        title: 'Error',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      inputBox: {
        title: 'Input box',
        type: 'object',
        properties: inputBox.schema.properties,
      }
    }
  },
};
