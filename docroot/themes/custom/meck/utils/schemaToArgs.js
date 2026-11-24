export default function schemaToArgs(schema) {
  const args = {};

  for (const [key, property] of Object.entries(schema.properties)) {
    const required = schema.required.includes(key);

    const control = property.type;

    args[key] = {
      name: property.title,
      type: {
        name: property.type,
        required,
      },
      table: {
        type: {
          summary: property.type,
          detail: property.type,
        },
        defaultValue: {
          summary: property.default,
          detail: property.default,
        },
      },
      description: property.description,
    };

    if (Array.isArray(property.type)) {
      property.type = property.type[0];
    }

    if (property.type !== 'string') {
      args[key] = {
        type: property.type,
      };
    } else if (property.enum === undefined) {
      args[key] = {
        type: 'text',
      };
    } else {
      const labelMapping = {};
      if (
        property.hasOwnProperty('enumNames') &&
        property.enumNames.length > 0
      ) {
        property.enumNames.forEach((opt, index) => {
          labelMapping[property.enum[index]] = opt;
        });
      }

      args[key] = {
        options: property.enum,
        control: {
          type: 'select',
          labels: labelMapping,
        },
      };
    }

    if (property.type === 'array') {
      args[key] = {
        type: 'object',
      };
    }
  }

  return args;
}
