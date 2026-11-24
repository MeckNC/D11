module.exports = {
  datum: {
    id: 'step-indicator',
    template: '@molecules/step-indicator/step-indicator.twig',
  },
  schema: {
    title: 'Step indicator',
    description: 'A step indicator updates users on their progress through a multi-step process.',
    type: 'object',
    required: ['stepItems'],
    properties: {
      processHeading: {
        title: 'Process heading',
        type: 'string',
      },
      stepItems: {
        title: 'Step item',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          required: ['status', 'label'],
          properties: {
            label:{
              title: 'Label',
              type: 'string',
            },
            status:{
              title: 'Status',
              type: 'string',
              default: 'not-completed',
              enum: [
                'not-completed',
                'current',
                'complete',
              ],
              enumNames: [
                'Not completed',
                'Current',
                'Completed',
              ]
            },
          }
        }
      },
      noLabel:{
        title: 'No label',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      centered:{
        title: 'Centered',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      counters:{
        title: 'Counters',
        type: 'object',
        properties: {
          withCounters:{
            title: 'With counters',
            type: 'boolean',
            format: 'checkbox',
            default: false,
          },
          smallCounters:{
            title: 'Small counters',
            type: 'boolean',
            format: 'checkbox',
            default: false,
          },
        },
      },
    },
  },
};
