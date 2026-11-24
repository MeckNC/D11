import list from './list.twig';
import component from './list.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/List',
  component: 'List',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 List component

Source: https://designsystem.digital.gov/components/list/
`,
      },
    },
  },
};

export const List = (args) => list({...args});
List.args = {
  listItems: [
    {
      text:'Unordered list item',
    },
    {
      text:'Unordered list item',
    },
    {
      text:'Unordered list item',
    },
  ],
  style: 'unordered',
};
