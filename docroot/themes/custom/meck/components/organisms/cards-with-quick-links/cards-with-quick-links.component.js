const quickLink = require('../../molecules/quick-link-button/quick-link.button.component');

module.exports = {
  datum: {
    id: 'cards-with-quick-links',
    template: '@organisms/cards-with-quick-links/cards-with-quick-links.twig',
  },
  schema: {
    title: 'Cards with quick links',
    description: '',
    type: 'object',
    required: [],
    properties: {
      heading:{
        title: 'Quick links header tag',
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
        title: 'Quick links header tag style',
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
      quickLinksHeader: {
        title: 'Quick links header',
        type: 'string',
      },
      quickLinks: {
        title: 'Quick links',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          properties: {
            link: quickLink.schema.properties.link,
            icon: quickLink.schema.properties.icon,
          },
        }
      },
    },
  },
  uiSchema: {
    quickLinks: {
      items: quickLink.uiSchema,
    }
  },
  renderPreprocess: {
    quickLinks: {
      items: quickLink.renderPreprocess,
    }
  },
};
