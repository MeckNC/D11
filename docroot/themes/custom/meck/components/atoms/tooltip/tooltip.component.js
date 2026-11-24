module.exports = {
  datum: {
    id: 'tooltip',
    template: '@atoms/tooltip/tooltip.twig',
  },
  schema: {
    title: 'Tooltip',
    description: 'A tooltip is a short descriptive message that appears when a user hovers or focuses on an element.',
    type: 'object',
    required: [
      'text',
      'data_position',
    ],
    properties: {
      text: {
        title: 'Tooltip Text',
        description: 'Tooltip Text',
        type: 'string'
      },
      data_position: {
        title: 'Data Position',
        type: 'string',
        description: 'Position of the tooltip',
        default: 'top',
        enum: [
          'top',
          'bottom',
          'left',
          'right',
        ],
        enumNames: [
          'Top',
          'Bottom',
          'Left',
          'Right',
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
