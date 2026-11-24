import demo from './_demo.twig';

/**
 * Storybook Definition.
 */
export default {
  title: 'Design system/Typography',
  component: 'Typography',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Typography component

Source: https://designsystem.digital.gov/components/typography/
`,
      },
    },
  },
};

export const Typography = (args) => demo({...args});
