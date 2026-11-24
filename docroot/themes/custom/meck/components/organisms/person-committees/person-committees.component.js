const cardIcon = require('../../molecules/card-icon-text/card-icon-text.component');

module.exports = {
  datum: {
    id: 'person-committees',
    template: '@organisms/person-committees/person-committees.twig',
  },
  schema: {
    title: 'Committees',
    type: 'object',
    required: [],
    properties: {
      committees: {
        title: '',
        type: 'array',
        items: {
          type: 'object',
          properties: cardIcon.schema.properties,
        }
      },
    },
  },
  uiSchema: {
    committees: {
      items: cardIcon.uiSchema,
    }
  },
  renderPreprocess: {
    committees: {
      items: cardIcon.renderPreprocess,
    }
  },
};
