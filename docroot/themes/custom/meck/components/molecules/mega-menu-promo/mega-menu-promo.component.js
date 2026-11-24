const image = require('../../atoms/image/image.component').oneOptional;
const text = require('../../atoms/text/text.component');

module.exports = {
  datum: {
    id: 'mega-menu-promo',
    template: '@molecules/mega-menu-promo/mega-menu-promo.twig',
  },
  schema: {
    title: 'Mega menu promo',
    type: 'object',
    required: [],
    properties: {
      image: image.schema.properties.srcref,
      text: {
        title: 'Text',
        properties: text.schema.properties.text.properties,
        $filters: {
          $func: 'rich_text',
          $vars: {
            default_format: 'simple',
            allowed_formats: [
              'simple',
            ],
          }
        },
      },
    }
  },
  uiSchema: {
    text: text.uiSchema.text,
    image: image.uiSchema.srcref,
  },
  renderPreprocess: {
    text: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'full',
        },
      }
    },
  },
};
