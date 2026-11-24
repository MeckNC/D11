module.exports = {
  datum: {
    title: 'Link',
    id: 'link',
    template: '@atoms/link/link.twig',
  },
  schema: {
    title: 'Link',
    type: 'object',
    required: [
      'link',
    ],
    properties: {
      link: {
        title: "Link",
        type: "object",
        properties: {
          url: {
            type: "string"
          },
          entity: {
            type: "object"
          },
          title: {
            type: "string"
          }
        },
        $filters: {
          $func: "link",
          $vars: {
            target_type: "node",
            handler: "default",
            handler_settings: {
              target_bundles: null,
              sort: {
                field: "_none",
                direction: "ASC"
              }
            }
          }
        }
      },
      target: {
        title: 'Target',
        type: 'string',
        enum: [
          '_blank',
          '_self',
          '_top',
          '_parent',
        ],
        enumNames: [
          'New window',
          'Same window',
          'Top window',
          'Parent window'
        ],
        default: '_self',
      },
    },
  },
  uiSchema: {
    link: {
      "ui:field": "link"
    },
  },
  renderPreprocess: {
    link: {
      $plugins: {
        $plugin: "link"
      }
    }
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
