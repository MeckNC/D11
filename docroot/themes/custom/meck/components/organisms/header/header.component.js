const logo = require('../../atoms/logo/logo.component');
const link = require("../../atoms/link/link.component");
const promo = require('../../molecules/mega-menu-promo/mega-menu-promo.component');


module.exports = {
  datum: {
    id: 'header',
    template: '@organisms/header/header.twig',
  },
  schema: {
    title: 'Header',
    type: 'object',
    required: [],
    properties: {
      logo: logo.schema.properties,
      menu: {
        type: 'array',
        minItems: 1,
        items: {
            type: 'object',
            properties: {
              title: link.schema.properties.link.title,
              entity: link.schema.properties.link.entity,
              url: link.schema.properties.link.url,
              below: {
                type: 'array',
                items: {
                  type: 'object',
                  properties: {
                    title: link.schema.properties.link.title,
                    entity: link.schema.properties.link.entity,
                    url: link.schema.properties.link.url,
                  },
                }
              },
              promo: promo.schema.properties,
            },
/*          current: {
            type: 'boolean',
            default: false,
            format: 'checkbox',
          },*/
        },
      },
      megaMenu: {
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      search: {
        type: 'boolean',
        format: 'checkbox',
        default: false,
      }
    }
  }
};
