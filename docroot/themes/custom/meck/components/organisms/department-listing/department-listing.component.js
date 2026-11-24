const highlight = require('../../atoms/highlight/highlight.component');
const text = require('../../atoms/text/text.component').simpleOnly;
const image = require('../../atoms/image/responsive-image.component').oneRequired;

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Summary';

module.exports = {
  datum: {
    id: 'department-listing',
    template: '@organisms/department-listing/department-listing.twig',
  },
  schema: {
    title: 'Department listing',
    type: 'object',
    required: ['title'],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
      details: details,
      highlight: {
        title: 'Highlight',
        type: ['string', 'null'],
        enum: highlight.schema.properties.color.enum,
        enumNames: highlight.schema.properties.color.enumNames,
        default: highlight.schema.properties.color.enum[0],
      },
      image: image.schema.properties.image.properties.srcref,
    },
  },
  uiSchema: {
    details: text.uiSchema.text,
    image: image.uiSchema.image.srcref,
    highlight: highlight.uiSchema.color,
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'department_listing',
        },
      }
    }
  },
};
