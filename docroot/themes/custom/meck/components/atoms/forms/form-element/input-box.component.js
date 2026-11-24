module.exports = {
  datum: {
    id: 'input-box',
    template: '@atoms/forms/form-element/input-box.twig',
  },
  schema: {
    title: 'Basic input box',
    description: 'A basic input box that is almost always not supposed to be used alone',
    type: 'object',
    required: ['type',],
    properties: {
      id: {
        title: 'ID',
        type: 'string',
      },
      name: {
        title: 'Name',
        type: 'string',
      },
      value: {
        title: 'Value',
        description: 'Value',
        type: 'string'
      },
      type: {
        title: 'Type',
        type: 'string',
        description: 'Type of the input.',
        default: 'text',
        enum: [
          'text',
          'textarea',
          'file',
          'radio',
          'range',
          'search',
          'email',
        ],
        enumNames: [
          'Text input',
          'Textarea',
          'File',
          'Radio Button',
          'Range',
          'Search',
          'Email',
        ]
      },
      width: {
        title: 'Width',
        description: 'Specific width of input',
        type: 'string',
        default: '',
        enum: [
          '',
          '2xs',
          'xs',
          'sm',
          'md',
          'lg',
          'xl',
          '2xl',
        ],
        enumNames: [
          'Default',
          '2xs',
          'xs',
          'sm',
          'md',
          'lg',
          'xl',
          '2xl',
        ]
      },
      focused: {
        title: 'Focused',
        description: 'Focused',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      minLength: {
        title: 'Min Length',
        description: 'Min Length',
        type: 'number',
      },
      maxLength: {
        title: 'Max Length',
        description: 'Max Length',
        type: 'number',
      },
      pattern: {
        title: 'Regular expression pattern',
        type: 'string',
      },
      inputMode: {
        title: 'Data input mode',
        type: 'string',
        default: '',
        enum: [
          '',
          'text',
          'search',
          'tel',
          'url',
          'email',
          'numeric',
          'decimal',
        ],
        enumNames: [
          'none',
          'text',
          'search',
          'tel',
          'url',
          'email',
          'numeric',
          'decimal',
        ]
      },
      classNames: {
        title: 'Class names',
        description: 'Additional class names for the input box',
        type: 'string',
      },
      validationStatus: {
        title: 'Validation status',
        type: 'string',
        default: '',
        enum: [
          '',
          'error',
          'success',
        ],
        enumNames: [
          'None',
          'Error',
          'Success',
        ]
      },
      accepts: {
        title: 'Accepted file types',
        description: 'Accepted file types',
        type: 'string',
      },
      multiple: {
        title: 'Multiple',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      disabled: {
        title: 'Disabled',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      checked: {
        title: 'Checked',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      radioButtonTile: {
        title: 'Radio button tile',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      rangeSlider: {
        title: 'rangeSlider',
        type: 'object',
        required: ['min', 'max', 'step'],
        properties: {
          min: {
            title: 'Min',
            type: 'number',
          },
          max: {
            title: 'Min',
            type: 'number',
          },
          step: {
            title: 'Min',
            type: 'number',
          },
        }
      },
      dataValidate: {
        title: 'Data Validate',
        type: 'object',
        required: ['dataValidateElement'],
        properties: {
          uppercase: {
            title: 'Data Validate Uppercase',
            type: 'string',
          },
          numerical: {
            title: 'Data Validate Numerical',
            type: 'string',
          },
          element: {
            title: 'Data Validate Element',
            type: 'string',
          },
        },
      },
    }
  },
};
