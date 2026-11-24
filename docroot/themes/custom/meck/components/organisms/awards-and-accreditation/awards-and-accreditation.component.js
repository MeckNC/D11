const image = require('../../atoms/image/image.component');
const colors = require('../../00-base/colors/colors.component');

const imageProps = JSON.parse(JSON.stringify(image)).schema.properties.srcref;
imageProps.minItems = 1;
imageProps.maxItems = 5;
imageProps.description = 'Select up to 5 images';

module.exports = {
  datum: {
    id: 'awards-and-accreditation',
    template: '@organisms/awards-and-accreditation/awards-and-accreditation.twig',
  },
  schema: {
    title: 'Awards and accreditation',
    type: 'object',
    required: ['background'],
      properties: {
        heading:{
          title: 'Title tag',
          type: 'string',
          default: '3',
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
          default: '3',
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
          type: 'string',
        },
        images: imageProps,
        background: {
          title: 'Background',
          description: '',
          type: 'string',
          enum: colors.bgColor.enum,
          enumNames: colors.bgColor.enumNames,
          default: colors.bgColor.enum[0],
        },
      },
  },
  uiSchema: {
    images: image.uiSchema.srcref,
    background: colors.bgColor.uiSchema,
  },
  renderPreprocess: {
    images: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: '169W',
        },
      },
    },
  },
};
