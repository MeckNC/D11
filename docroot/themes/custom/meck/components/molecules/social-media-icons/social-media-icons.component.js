const heading = require('../../atoms/subheading/subheading.component');
const socialIcon = require('../../molecules/social-icon/social-icon.component');

module.exports = {
  datum: {
    id: 'social-media-icons',
    template: '@molecules/social-media-icons/social-media-icons.twig',
  },
  schema: {
    title: 'Social media icons',
    description: '',
    type: 'object',
    properties: {
      title: {
        title: 'Title',
        description: '',
        type: 'string',
        default: 'Follow Us',
      },
      highlight: {
        title: 'Highlight',
        description: '',
        type: 'string',
        enum: heading.schema.properties.highlight.enum,
        enumNames: heading.schema.properties.highlight.enumNames,
        default: heading.schema.properties.highlight.enum[0],
      },
      align: {
        title: 'Align',
        type: 'string',
        default: 'left',
        enum: [
          'left',
          'right',
          'center'
        ],
        enumNames: [
          'Left',
          'Right',
          'Center'
        ],
      },
      social: {
        title: 'Icons',
        type: 'array',
        items: {
          type: 'object',
          properties: {
            icon: socialIcon.schema.properties.items.items.properties.icon,
            url: socialIcon.schema.properties.items.items.properties.url,
          }
        }
      },
    },
  },
  uiSchema: {},
  renderPreprocess: {},
};
