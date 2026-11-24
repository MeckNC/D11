const link = require('../text-link/text-link.component');
const icon = require('../../icon/icon-fa/icon-fa.component');

module.exports = {
  datum: {
    id: 'icon-link',
    template: '@atoms/link/icon-link/icon-link.twig',
  },
  schema: {
    title: 'Icon link',
    type: 'object',
    required: [
      'link', 'icon', 'iconPosition',
    ],
    properties: {
      link: link.schema.properties.link,
      target: link.schema.properties.target,
      icon: {
        title: 'Icon',
        type: 'object',
        properties: icon.schema.properties,
      },
      iconPosition: {
        title: 'Icon position',
        type: 'string',
        default: 'left',
        enum: [
          'left',
          'right',
        ],
        enumNames: [
          'Left',
          'Right',
        ],
      }
    },
  },
  uiSchema: {
    link: link.uiSchema.link,
  },
  renderPreprocess: {
    link: link.renderPreprocess.link,
  }
};

const requiredTitleAndURL = JSON.parse(JSON.stringify(module.exports));
requiredTitleAndURL.schema.properties.link.required = ['title', 'url'];
module.exports.requiredTitleAndURL = requiredTitleAndURL;

const requiredTitle = JSON.parse(JSON.stringify(module.exports));
requiredTitle.schema.properties.link.required = ['title'];
module.exports.requiredTitle = requiredTitle;

const requiredUrl = JSON.parse(JSON.stringify(module.exports));
requiredUrl.schema.properties.link.required = ['url'];
module.exports.requiredUrl = requiredUrl;
