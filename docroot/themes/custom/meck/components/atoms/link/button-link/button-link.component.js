const link = require('../link.component');

module.exports = {
  datum: {
    id: 'button-link',
    template: '@atoms/link/button-link/button-link.twig',
  },
  schema: {
    title: 'Button link',
    type: 'object',
    required: [],
    properties: {
      link: link.schema.properties.link,
      target: link.schema.properties.target,
      buttonStyle: {
        title: 'Button style',
        description: 'Create a link with a button style',
        type: 'string',
        default: 'secondary',
        enum: [
          'secondary',
          'secondary_dark_bg',
          'outline',
        ],
        enumNames: [
          'Primary',
          'Primary against a dark background',
          'Secondary',
        ],
      },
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

const twoButtonStyles = JSON.parse(JSON.stringify(module.exports));
twoButtonStyles.schema.properties.buttonStyle.enum = ['secondary', 'outline'];
twoButtonStyles.schema.properties.buttonStyle.enumNames = ['Primary', 'Secondary'];
module.exports.twoButtonStyles = twoButtonStyles;
