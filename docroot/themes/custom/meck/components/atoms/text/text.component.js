module.exports = {
  datum: {
    id: 'text',
    template: '@atoms/text/text.twig',
  },
  schema: {
    title: 'Text',
    type: 'object',
    required: [],
    properties: {
      text: {
        title: 'Text',
        description: '',
        type: 'object',
        properties: {
          format: {
            type: 'string'
          },
          value: {
            type: 'string'
          }
        },
        $filters: {
          $func: 'rich_text',
          $vars: {
            default_format: 'simple',
            allowed_formats: [
              'plain_text',
              'simple',
              'filtered_html',
              'full_html'
            ],
          }
        }
      },
    },
  },
  uiSchema: {
    text: {
      'ui:field': 'rich_text'
    },
  },
  renderPreprocess: {
    text: {
      $plugins: {
        $plugin: 'rich_text'
      }
    }
  }
};

const simpleOnly = JSON.parse(JSON.stringify(module.exports));
simpleOnly.schema.properties.text.$filters.$vars.default_format = 'simple';
simpleOnly.schema.properties.text.$filters.$vars.allowed_formats = ['simple'];
module.exports.simpleOnly = simpleOnly;
