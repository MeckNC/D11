import dropdown from './dropdown.twig';
import component from './dropdown.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Dropdown',
  component: 'Dropdown',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Dropdown component

Source: https://designsystem.digital.gov/components/dropdown/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const Dropdown = (args) => dropdown({...args});
Dropdown.args = {
  label: {id:'options', text:'Dropdown label'},
  selectList: {
    name: 'options',
    id: 'options',
    options: [
      {text: '-Select-'},
      {text: 'Option A', value:'a'},
      {text: 'Option B', value:'b'},
      {text: 'Option C', value:'c'},
    ],},
};


