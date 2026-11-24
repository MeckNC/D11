module.exports = {
  datum: {
    id: 'colors',
  },
  schema: {
    title: 'Colors',
    type: 'object',
    required: [],
    properties: {
      primaryColor: {
        title: 'Primary color',
        type: 'string',
        default: 'purple',
        enum: [
          'teal',
          'poppy-red',
          'poppy-red-adjusted',
          'purple',
        ],
        enumNames: [
          'Teal',
          'Poppy red',
          'Poppy red adjusted',
          'Purple',
        ],
      },
      textColor: {
        title: 'Text color',
        type: 'string',
        default: 'black',
        enum: [
          'black',
          'adjusted-cool-gray',
          'white'
        ],
        enumNames: [
          'Black',
          'Adjusted cool gray',
          'White'
        ],
      },
      secondaryColor: {
        title: 'Secondary color',
        type: 'string',
        enum: [
          'cool-gray',
          'gold',
          'blue',
          'green',
          'logo-blue',
        ],
        enumNames: [
          'Cool gray',
          'Gold',
          'Blue',
          'Green',
          'Logo blue',
        ],
      },
      gradientColor: {
        title: 'Gradient color',
        type: 'string',
        enum: [
          'teal',
          'gray',
          'purple',
          'red',
          'gold',
          'green',
          'blue',
        ],
        enumNames: [
          'Teal',
          'Gray',
          'Purple',
          'Red',
          'Gold',
          'Green',
          'Blue',
        ],
      },
      bgColor: {
        title: 'Background color',
        type: 'string',
        enum: [
          'overlay-gray',
          'faded-purple',
        ],
        enumNames: [
          'Overlay gray',
          'Faded purple',
        ],
      },
      bgColorLightText: {
        title: 'Background color for light text',
        type: 'string',
        enum: [
          'primary-color-teal',
          'primary-color-poppy-red-adjusted',
          'primary-color-purple',
          'secondary-color-logo-blue',
          'gradient-color-purple',
        ],
        enumNames: [
          'Teal',
          'Poppy red',
          'Purple',
          'Logo blue',
          'Gradient purple',
        ],
      },
    }
  },
  uiSchema: {
    primaryColors: {
      'ui:widget': 'color_picker',
    }
  }
};

const colors = JSON.parse(JSON.stringify(module.exports));
const gradientColors = {
  enum: [
    ...colors.schema.properties.gradientColor.enum.map(i => 'gradient-color-' + i),
  ],
  enumNames: [
    ...colors.schema.properties.gradientColor.enumNames.map(i => 'Gradient ' + i),
  ],
  uiSchema: {
    'ui:widget': 'color_picker',
    'ui:displayGroups': false,
    'ui:colorProps': {
      'gradient-color-teal': {
        'style': 'background-image: linear-gradient(59deg, #00768a 0%, #53B7d9 100%)',
        'group': ['Gradient']
      },
      'gradient-color-gray': {
        'style': 'background-image: linear-gradient(59deg, #5d594d 0%, #9b9b9d 100%)',
        'group': ['Gradient']
      },
      'gradient-color-purple': {
        'style': 'background-image: linear-gradient(59deg, #211746 0%, #7e4999 100%)',
        'group': ['Gradient']
      },
      'gradient-color-red': {
        'style': 'background-image: linear-gradient(59deg, #ef3e3d 0%, #ed1a85 100%)',
        'group': ['Gradient']
      },
      'gradient-color-gold': {
        'style': 'background-image: linear-gradient(59deg, #5d594d 0%, #bf942f 100%)',
        'group': ['Gradient']
      },
      'gradient-color-green': {
        'style': 'background-image: linear-gradient(59deg, #22582B 0%, #b0d239 100%)',
        'group': ['Gradient']
      },
      'gradient-color-blue': {
        'style': 'background-image: linear-gradient(59deg, #4251A3 0%, #5aa3d2 100%)',
        'group': ['Gradient']
      }
    }
  }
};
module.exports.gradient = gradientColors;

const bgColors = {
  enum: [
    ...colors.schema.properties.bgColor.enum.map(i => 'color-' + i),
  ],
  enumNames: [
    ...colors.schema.properties.bgColor.enumNames,
  ],
  uiSchema: {
    'ui:widget': 'color_picker',
    'ui:displayGroups': false,
    'ui:colorProps': {
      'color-overlay-gray': {
        'style': 'background-color: #f5f5f6',
        'group': ['Background']
      },
      'color-faded-purple': {
        'style': 'background-color: #f5f5fa',
        'group': ['Background']
      },
    },
  },
};
module.exports.bgColor = bgColors;

const primaryColors = {
  enum: [
    ...colors.schema.properties.primaryColor.enum.map(i => 'primary-color-' + i),
  ],
  enumNames: [
    ...colors.schema.properties.primaryColor.enumNames,
  ],
  uiSchema: {
    'ui:widget': 'color_picker',
    'ui:displayGroups': false,
    'ui:colorProps': {
      'primary-color-teal': {
        'style': 'background-color: #00768a',
        'group': ['Primary']
      },
      'primary-color-poppy-red': {
        'style': 'background-color: #ef3e3d',
        'group': ['Primary']
      },
      'primary-color-poppy-red-adjusted': {
        'style': 'background-color: #d93838',
        'group': ['Primary']
      },
      'primary-color-purple': {
        'style': 'background-color: #211746',
        'group': ['Primary']
      },
    },
  }
};
module.exports.primaryColor = primaryColors;

const secondaryColors = {
  enum: [
    ...colors.schema.properties.secondaryColor.enum.map(i => 'secondary-color-' + i),
  ],
  enumNames: [
    ...colors.schema.properties.secondaryColor.enumNames,
  ],
  uiSchema: {
    'ui:widget': 'color_picker',
    'ui:displayGroups': false,
    'ui:colorProps': {
      'secondary-color-cool-gray': {
        'style': 'background-color: #a1a1a4',
        'group': ['Secondary']
      },
      'secondary-color-gold': {
        'style': 'background-color: #c1962e',
        'group': ['Secondary']
      },
      'secondary-color-blue': {
        'style': 'background-color: #5aa3d2',
        'group': ['Secondary']
      },
      'secondary-color-green': {
        'style': 'background-color: #b0d239',
        'group': ['Secondary']
      },
      'secondary-color-logo-blue': {
        'style': 'background-color: #001e62',
        'group': ['Secondary']
      },
    }
  }
};
module.exports.secondaryColor = secondaryColors;

const allBgColors = {
  enum: [
    ...bgColors.enum,
    ...primaryColors.enum,
    ...secondaryColors.enum,
    ...gradientColors.enum,
  ],
  enumNames: [
    ...bgColors.enumNames,
    ...primaryColors.enumNames,
    ...secondaryColors.enumNames,
    ...gradientColors.enumNames,
  ],
  uiSchema: {
    'ui:widget': 'color_picker',
    'ui:colorProps': {
      ...bgColors.uiSchema["ui:colorProps"],
      ...primaryColors.uiSchema["ui:colorProps"],
      ...secondaryColors.uiSchema["ui:colorProps"],
      ...gradientColors.uiSchema["ui:colorProps"],
    },
  }
};
module.exports.allBgColor = allBgColors;

const highlight = {
  enum: [
    ...primaryColors.enum,
    ...colors.schema.properties.textColor.enum.map(i => 'text-color-' + i),
    ...secondaryColors.enum,
    null
  ],
  enumNames: [
    ...colors.schema.properties.primaryColor.enumNames,
    ...colors.schema.properties.textColor.enumNames,
    ...colors.schema.properties.secondaryColor.enumNames,
  ],
  uiSchema: {
    'ui:widget': 'color_picker',
    'ui:colorProps': {
      ...primaryColors.uiSchema["ui:colorProps"],
      'text-color-black': {
        'style': 'background-color: #333',
        'group': ['Text']
      },
      'text-color-adjusted-cool-gray': {
        'style': 'background-color: #5d594d',
        'group': ['Text']
      },
      'text-color-white': {
        'style': 'background-color: #fff',
        'group': ['Text']
      },
      ...secondaryColors.uiSchema["ui:colorProps"]
    },
  }
};
module.exports.highlight = highlight;
