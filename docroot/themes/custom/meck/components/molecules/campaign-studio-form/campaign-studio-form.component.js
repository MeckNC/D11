module.exports = {
  datum: {
    id: 'campaign-studio-form',
    template: '@molecules/campaign-studio-form/campaign-studio-form.twig'
  },
  schema: {
    title: 'Campaign Studio Form',
    description: '',
    type: 'object',
    required: [
      "id"
    ],
    properties: {
      id: {
        title: 'Form ID',
        type: 'string'
      },
    },
  },
  uiSchema: {
    id: {
      "ui:placeholder": "Enter Form ID here.",
      "ui:help": "Used to load form from Campaign Studio."
    }
  }
};