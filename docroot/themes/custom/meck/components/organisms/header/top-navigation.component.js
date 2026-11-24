const link = require('../../atoms/link/link.component');

module.exports = {
  datum: {
    id: 'top-navigation',
    template: '@organisms/header/partials/_top-menu.twig',
  },
  schema: {
    title: 'Top navigation',
    type: 'object',
    required: ['navListItems'],
    properties: {
      items: {
        title: 'Navigation list items',
        type: 'array',
        minItems: 1,
        items: {
          menuItem: link.schema.properties.link,
          current: {
            type: 'boolean',
            default: false,
            format: 'checkbox',
          },
          below: {
            type: 'array',
            items: {
              subMenuItem: link.schema.properties.link
            }
          },
        },
      },
    },
  },
  uiSchema: {

  },
  renderPreprocess: {},
};
