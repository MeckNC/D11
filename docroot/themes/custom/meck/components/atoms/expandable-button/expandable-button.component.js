module.exports = {
  datum: {
    id: 'expandable-button',
    template: '@atoms/expandable-button/expandable-button.twig',
  },
  schema: {
    title: 'Expandable button',
    type: 'object',
    required: [],
    properties: {
      expandText: {
        title: 'Expand Text',
        description: 'Text inside the button to show more items.',
        type: 'string',
        default: 'Show More',
      },
      collapseText: {
        title: 'Collapse Text',
        description: 'Text inside the button to show fewer items.',
        type: 'string',
        default: 'Show Less',
      },
      classNames: {
        title: 'Classnames',
        type: 'string',
      }
    }
  },
};
