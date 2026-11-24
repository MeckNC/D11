module.exports = {
  datum: {
    id: 'button',
    template: '@atoms/button/button.twig',
  },
  schema: {
    title: 'Button',
    description: 'A button draws attention to important actions with a large selectable surface.',
    type: 'object',
    required: ['text','style'],
    properties: {
      text: {
        title: 'Button Text',
        description: 'Text inside the button.',
        type: 'string'
      },
      style: {
        title: 'Style',
        type: 'string',
        description: 'Style of the button.',
        default: 'secondary',
        enum: [
          'secondary',
          'secondary_dark_bg',
          'outline',
          'disabled',
          'secondary_disabled',
        ],
        enumNames: [
          'Primary',
          'Primary against a dark background',
          'Secondary',
          'Disabled',
          'Secondary Disabled',
        ]
      },
/*      outline: {
        title: 'Outline',
        type: 'boolean',
        format: 'checkbox',
        description: 'Outline',
        default: false,
      },
      big: {
        title: 'Big Button',
        type: 'boolean',
        format: 'checkbox',
        description: 'Big Button',
        default: false,
      },
      inverse: {
        title: 'Inverse',
        type: 'boolean',
        format: 'checkbox',
        description: 'Inverse',
        default: false,
      },*/
      unstyled: {
        title: 'Unstyled',
        type: 'boolean',
        format: 'checkbox',
        description: 'Unstyled',
        default: false,
      },
      closeModal: {
        title: 'Close modal',
        description: 'Creates a button specifically to close modal',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      id: {
        title: 'ID',
        type: 'string',
      },
      // image: {
      //   title: 'image',
      //   type: 'object',
      //   required: ['src', 'alt'],
      //   properties: {
      //     src: {
      //       title: 'Src',
      //       type: 'string',
      //     },
      //     classNames: {
      //       title: 'Classnames',
      //       type: 'string',
      //     },
      //     alt: {
      //       title: 'Alt tags',
      //       type: 'string',
      //     },
      //   }
      // },
      type: {
        title: 'Type',
        type: 'string',
        default: '',
        enum: [
          '',
          'submit',
        ],
        enumNames: [
          'None',
          'submit',
        ]
      },
      classNames: {
        title: 'Classnames',
        type: 'string',
      }
    }
  },
  uiSchema: {
    text: {
      "ui:autofocus": true,
    }
  }
};
