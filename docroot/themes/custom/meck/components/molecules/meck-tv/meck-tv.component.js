module.exports = {
  datum: {
    id: 'meck-tv',
    template: '@molecules/meck-tv/meck-tv.twig'
  },
  schema: {
    title: 'Meck TV',
    description: '',
    type: 'object',
    required: [
      "title"
    ],
    properties: {
      title: {
        title: 'Iframe Title',
        type: 'string',
        default: "County services, initiatives, and LIVE BOCC meeting coverage (streaming 24/7 - Muted)"
      },
    },
  },
  uiSchema: {
    title: {
      "ui:placeholder": "Enter Iframe title here.",
      "ui:help": "Used for accessibility and screen readers"
    }
  }
};