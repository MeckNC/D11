import validation from './validation.twig';
import component from './validation.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import './validation.js';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Validation',
  component: 'Validation',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Validation component

Source: https://designsystem.digital.gov/components/validation/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const Validation = (args) => validation({...args});
Validation.args = {
  legend:{text:'Enter a code', size:'large'},
  label:{text:'Code',id:'code'},
  inputBox:{name:'code',id:'code',type: 'text', dataValidate:{uppercase:'[A-Z]', numerical:'\d', element:'#validate-code'}},
  checklist:[
    {dataValidator:'uppercase', text:'Use at least one uppercase character'},
    {dataValidator:'numerical', text:'Use at least one number'},
  ],
};


