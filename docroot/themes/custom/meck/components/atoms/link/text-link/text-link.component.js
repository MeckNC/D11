const link = require('../link.component');

module.exports = {
  datum: {
    id: 'text-link',
    template: '@atoms/link/text-link/text-link.twig',
  },
  schema: {
    title: 'Text link',
    description: 'A link connects users to a different page or further information.',
    type: 'object',
    required: [
      'link',
    ],
    properties: {
      link: link.schema.properties.link,
      target: link.schema.properties.target,
      dark_bg: {
        title: 'Dark Background',
        type: 'boolean',
        format: 'checkbox',
        description: 'A link on a dark background',
        default: false,
      },
      external: {
        title: 'External?',
        type: 'boolean',
        format: 'checkbox',
        description: 'External',
        default: false,
      },
      visited: {
        title: 'Visited?',
        type: 'boolean',
        format: 'checkbox',
        description: 'Visited Link',
        default: false,
      },
      isBreadcrumbLink: {
        title: 'Is this a breadcrumb link?',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      rdfaMeta: {
        title: 'Does it use RDFA Meta?',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      identifierLink: {
        title: 'Identifier link?',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      footerPrimaryLink: {
        title: 'Footer primary link?',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      current: {
        title: 'Current',
        type: 'boolean',
        format: 'checkbox',
        default: false,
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
