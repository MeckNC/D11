const link = require("../../atoms/link/link.component");
const header = require('../../organisms/header/header.component');

module.exports = {
  datum: {
    id: 'side-navigation',
    template: '@organisms/side-bar/side-navigation.twig',
  },
  schema: {
    title: 'Side navigation',
    description: 'Hierarchical, vertical navigation to place at the side of a page.',
    type: 'object',
    required: ['navListItems'],
    properties: {
      navListItems: {
        title: 'Navigation list items',
        type: 'array',
        minItems: 1,
        items: {
          title: link.schema.properties.link.title,
          entity: link.schema.properties.link.entity,
          url: link.schema.properties.link.url,
          below: header.schema.properties.menu.items.properties.below,
          in_active_trail: {
            title: 'In active trail',
            type: 'boolean',
          }
        },
      },
    },
  },
};
