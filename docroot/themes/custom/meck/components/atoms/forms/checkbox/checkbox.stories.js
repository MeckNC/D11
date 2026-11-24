import checkbox from './checkbox.twig';
import component from './checkbox.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Checkbox',
  component: 'Checkbox',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Checkbox component

Source: https://designsystem.digital.gov/components/checkbox/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const Checkbox = (args) => checkbox({...args});
Checkbox.args = {name: 'historical-figures', id: 'check-historical-truth', label:'Sojourner Truth', label_description: '', value: 'sojourner-truth',};
