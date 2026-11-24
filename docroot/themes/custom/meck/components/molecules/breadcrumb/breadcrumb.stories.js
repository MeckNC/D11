import breadcrumb from './breadcrumb.twig';
import component from './breadcrumb.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import './breadcrumb';

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Page structure/Breadcrumb',
  component: 'Breadcrumb',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Breadcrumb component

Source: https://designsystem.digital.gov/components/breadcrumb/
`,
      },
    },
  },
};

export const Breadcrumb = (args) => breadcrumb({...args});
Breadcrumb.args = {
  items: [
    {
      text: '<span>Home</span>',
      url: 'javascript:void(0);',
    },
    {
      text: '<span>Federal Contracting</span>',
      url: 'javascript:void(0);',
    },
    {
      text: '<span>Contracting assistance programs</span>',
      url: 'javascript:void(0);',
    },
    {
      text: '<span>Women-owned small business federal contracting program</span>',
    },
  ],
};
