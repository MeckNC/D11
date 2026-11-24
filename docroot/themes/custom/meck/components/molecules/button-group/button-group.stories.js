import buttongroup from './button-group.twig';
import component from './button-group.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Button group',
  component: 'Button-group',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Button group component

Source: https://designsystem.digital.gov/components/button-group/
`,
      },
    },
  },
};

export const ButtonGroup = (args) => buttongroup({...args});
ButtonGroup.args = {
  items: [
    {
      text:'Back', outline:true,
    },
    {
      text:'Continue'
    },
  ],
};

export const SegmentedButtonGroup = (args) => buttongroup({...args});
SegmentedButtonGroup.args = {
  items: [
    {
      text:'Back',
    },
    {
      text:'Continue', outline:true,
    },
    {
      text:'Continue', outline:true,
    },
  ],
  segmented: true,
};
