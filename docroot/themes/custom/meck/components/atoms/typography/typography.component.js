module.exports = {
  datum: {
    id: 'typography',
  },
  schema: {
    title: 'Typography',
    description: 'Government websites need clear and consistent headings, highly legible body paragraphs, clear labels, and easy-to-use input fields. Our default typefaces are designed for legibility and can adapt to a variety of visual tones.',
    type: 'object',
    required: [],
    properties: {
      text: {
        title: 'Text',
        description: 'Text',
        type: 'string'
      },
      font_family: {
        title: 'Font family',
        type: 'string',
        description: 'Font family',
        enum: [
          '',
          'lead',
          'meta'
        ],
        enumNames: [
          'None',
          'Lead',
          'Meta'
        ]
      },
      font_size: {
        title: 'Font family',
        type: 'string',
        description: 'Font family',
        enum: [
          '',
          'lead',
          'meta'
        ],
        enumNames: [
          'None',
          'Lead',
          'Meta'
        ]
      },
      font_weight: {
        title: 'Font family',
        type: 'string',
        description: 'Font family',
        enum: [
          '',
          'lead',
          'meta'
        ],
        enumNames: [
          'None',
          'Lead',
          'Meta'
        ]
      },
      letterspacing: {
        title: 'Font family',
        type: 'string',
        description: 'Font family',
        enum: [
          '',
          'lead',
          'meta'
        ],
        enumNames: [
          'None',
          'Lead',
          'Meta'
        ]
      },
      line_height: {
        title: 'Font family',
        type: 'string',
        description: 'Font family',
        enum: [
          '',
          'lead',
          'meta'
        ],
        enumNames: [
          'None',
          'Lead',
          'Meta'
        ]
      },
      line_length: {
        title: 'Font family',
        type: 'string',
        description: 'Font family',
        enum: [
          '',
          'lead',
          'meta'
        ],
        enumNames: [
          'None',
          'Lead',
          'Meta'
        ]
      },
    }
  },
};
