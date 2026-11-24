module.exports = {
  datum: {
    id: 'banner',
    template: '@atoms/banner/banner.twig',
  },
  schema: {
    title: 'Banner',
    description: 'The banner identifies official websites of government organizations in the United States. It also helps visitors understand how to tell that a website is both official and secure.',
    type: 'object',
    required: [],
    properties: {
      language: {
        title: 'Language',
        description: 'Language',
        type: 'string',
        default: 'english',
        enum: [
          'english',
          'spanish',
        ],
        enumNames: [
          'English',
          'Spanish',
        ]
      },
      tld: {
        title: 'TLD',
        description: 'Top-level Domain',
        type: 'string',
        default: '.gov',
        enum: [
          '.gov',
          '.mil',
        ],
        enumNames: [
          '.gov',
          '.mil',
        ]
      },
    }
  },
  uiSchema: {
    text: {
      "ui:autofocus": true,
    }
  }
};
