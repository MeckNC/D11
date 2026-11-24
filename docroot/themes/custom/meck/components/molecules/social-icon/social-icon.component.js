module.exports = {
  datum: {
    id: 'social-icon',
    template: '@molecules/social-icon/social-icon.twig',
  },
  schema: {
    title: 'Social icon',
    description: 'A list to display social media icons and link to social pages',
    type: 'object',
    required: ['items'],
    properties: {
      items: {
        type: 'array',
        items: {
          type: 'object',
          required: ['icon', 'url'],
          properties: {
            icon: {
              title: 'Icon',
              type: 'string',
              default: 'facebook-f',
              enum: [
                'facebook-f',
                'instagram',
                'x-twitter',
                'youtube',
                'linkedin-in'
              ],
              enumNames: [
                'Facebook',
                'Instagram',
                'Twitter',
                'Youtube',
                'Linkedin',
              ],
            },
            url: {
              title: 'Url',
              type: 'string',
              format: 'uri',
            },
            title: {
              title: 'Title',
              type: 'string',
              description: 'ADA descriptive title.'
            },
          }
        }
      },
    },
  },
  uiSchema: {},
  renderPreprocess: {}
};
