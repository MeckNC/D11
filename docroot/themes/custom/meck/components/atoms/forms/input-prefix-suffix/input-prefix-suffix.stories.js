import inputPrefixSuffix from './input-prefix-suffix.twig';
import component from './input-prefix-suffix.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('./input-prefix-suffix');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Input prefix or suffix',
  component: 'Input-prefix-suffix',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Input prefix or suffix component

Source: https://designsystem.digital.gov/components/input-prefix-suffix/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const InputPrefix = (args) => inputPrefixSuffix({...args});
InputPrefix.args = {
  label: {id:'example-input-prefix', text:'Credit card number'},
  prefix:{type:'prefix', icon:{faIcon:'credit-card', faStyle: 'regular'}},
  inputBox: {id:'example-input-prefix', name:'example-input-prefix', type:'text', pattern:'[0-9]*', inputMode:'numeric'},
};

export const InputPrefixError = (args) => inputPrefixSuffix({...args});
InputPrefixError.args = {
  label: {id:'example-input-prefix-error', text:'Credit card number (Error)'},
  prefix:{type:'prefix', icon:{faIcon:'credit-card', faStyle: 'regular'}},
  inputBox: {id:'example-input-prefix-error', name:'example-input-prefix-error', type:'text', pattern:'[0-9]*', inputMode:'numeric'},
  error: true,
};

export const InputSuffix = (args) => inputPrefixSuffix({...args});
InputSuffix.args = {
  label: {id:'example-input-suffix', text:'Weight, in pounds'},
  suffix:{type:'suffix', text:'lbs.'},
  inputBox: {id:'example-input-suffix', name:'example-input-suffix', type:'text', pattern:'[0-9]*', inputMode:'numeric'},
};


