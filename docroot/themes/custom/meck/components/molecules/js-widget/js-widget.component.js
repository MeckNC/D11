module.exports = {
  datum: {
    id: 'js-widget',
    template: '@molecules/js-widget/js-widget.twig'
  },
  schema: {
    title: 'JS Widget',
    description: '',
    type: 'object',
    required: [
    ],
    properties: {
      id: {
        title: 'Div ID',
        type: 'string'
      },
      js_url: {
        title: 'External JS URL',
        type: 'string',
      },
      js_code: {
        title: 'Inline Javascript code',
        type: 'string',
      }
    },
  },
  uiSchema: {
    id: {
      "ui:placeholder": "Enter Div TAG ID here.",
    },
    js_url: {
      "ui:placeholder": "https://example.com/example.js",
      "ui:help": "Add the URL of an external JS file to load"
    },
    js_code: {
      "ui:widget": "textarea",
      "ui:options": {
        "rows": 20
      },
      "ui:help": "Write or paste custom Javascript code to inject"
    }
  }
};