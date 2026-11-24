module.exports = {
  datum: {
    id: 'contact-info',
    template: '@molecules/contact-info/contact-info.twig',
  },
  schema: {
    title: 'Contact info',
    description: 'A component to generate contact info block at secondary footer.',
    type: 'object',
    required: ['name', 'phone', 'email'],
    properties: {
      name: {
        title: 'Office name',
        type: 'string',
      },
      phone: {
        title: 'Phone number',
        type: 'string',
      },
      email: {
        title: 'Email',
        type: 'string',
      },
    }
  },
  uiSchema: {
    email: {"ui:widget": "email"}
  }
};
