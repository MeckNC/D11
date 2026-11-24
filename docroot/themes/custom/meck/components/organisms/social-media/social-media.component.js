const socialMediaIcons = require('../../molecules/social-media-icons/social-media-icons.component');

module.exports = {
  datum: {
    id: 'social-media',
    template: '@organisms/social-media/social-media.twig',
  },
  schema: socialMediaIcons.schema,
  uiSchema: {},
  renderPreprocess: {},
};
