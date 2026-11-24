const image = require('../../atoms/image/image.component').oneRequired;
const text = require('../../atoms/text/text.component').simpleOnly;
const heading = require('../../atoms/subheading/subheading.component');
const link = require('../../atoms/link/link.component').requiredTitleAndURL;

const linkProps = JSON.parse(JSON.stringify(link));

linkProps.schema.title = 'Question';

const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Sub text';

const answer = JSON.parse(JSON.stringify(text)).schema.properties.text;
answer.description = '';
answer.title = 'Answer';

module.exports = {
  datum: {
    id: 'image-with-faqs',
    template: '@organisms/image-with-faqs/image-with-faqs.twig',
  },
  schema: {
    title: 'Image with faqs',
    description: '',
    type: 'object',
    required: ['title'],
    properties: {
      heading:{
        title: 'Title tag',
        type: 'string',
        default: '2',
        enum: [
          '1',
          '2',
          '3',
          '4',
          '5',
          '6',
        ],
        enumNames: [
          'H1',
          'H2',
          'H3',
          'H4',
          'H5',
          'H6',
        ]
      },
      displayHeading:{
        title: 'Title tag style',
        description: 'Select a heading type if you want to display this heading with a different style from the current heading type',
        type: 'string',
        default: '4',
        enum: [
          '1',
          '2',
          '3',
          '4',
          '5',
          '6',
        ],
        enumNames: [
          'H1',
          'H2',
          'H3',
          'H4',
          'H5',
          'H6',
        ]
      },
      title: {
        title: 'Title',
        description: '',
        type: 'string',
      },
      highlight: {
        title: 'Highlight',
        description: '',
        type: ['string', 'null'],
        enum: heading.schema.properties.highlight.enum,
        enumNames: heading.schema.properties.highlight.enumNames,
        default: heading.schema.properties.highlight.enum[0],
      },
      image: image.schema.properties.srcref,
      imagePosition: {
        title: 'Image position',
        description: '',
        type: 'string',
        default: 'left',
        enum: [
          'left',
          'right',
        ],
        enumNames: [
          'Left',
          'Right',
        ]
      },
      subText: details,
      faqs: {
        title: 'FAQs',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          required: ['answer'],
          properties: {
            link: linkProps.schema,
            answer: answer,
          },
        },
      }
    },
  },
  uiSchema: {
    image: image.uiSchema.srcref,
    subText: text.uiSchema.text,
    faqs: {
      items: {
        link: {
          link: linkProps.uiSchema.link,
        },
        answer: text.uiSchema.text,
      }
    },
    highlight: heading.uiSchema.highlight
  },
  renderPreprocess: {
    subText: text.renderPreprocess.text,
    faqs: {
      items: {
        link: {
          link: linkProps.renderPreprocess.link,
        },
        answer: text.renderPreprocess.text,
      }
    },
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: '568x414',
        },
      }
    },
  },
};
