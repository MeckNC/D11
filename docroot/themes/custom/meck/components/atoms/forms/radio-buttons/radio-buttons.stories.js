import radioButtons from './radio-buttons.twig';
import component from './radio-buttons.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Radio buttons',
  component: 'Radio-buttons',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Radio buttons component

Source: https://designsystem.digital.gov/components/radio-buttons/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const RadioButtons = (args) => radioButtons({...args});
RadioButtons.args = {
  legend:{text:'Select one historical figure'},
  radioButtons:[
    {
      label:{id:'historical-truth', text:'Sojourner Truth', classNames:'usa-radio__label'},
      inputBox:{id:'historical-truth', name:'historical-figures', value:'sojourner-truth', type:'radio', checked:true}
    },
    {
      label:{id:'historical-douglass', text:'Frederick Douglass', classNames:'usa-radio__label'},
      inputBox:{id:'historical-douglass', name:'historical-figures', value:'frederick-douglass', type:'radio'},
    },
    {
      label:{id:'historical-washington', text:'Booker T. Washington', classNames:'usa-radio__label'},
      inputBox:{id:'historical-washington', name:'historical-figures', value:'booker-t-washington', type:'radio'},
    },
    {
      label:{id:'historical-carver', text:'George Washington Carver', classNames:'usa-radio__label'},
      inputBox:{id:'historical-carver', name:'historical-figures', value:'george-washington-carver', type:'radio', disabled:true},
    },
  ],
};

export const RadioButtonsTile = (args) => radioButtons({...args});
RadioButtonsTile.args = {
  legend:{text:'Select one historical figure'},
  radioButtons:[
    {
      label:{id:'historical-truth-2', text:'Sojourner Truth', classNames:'usa-radio__label'},
      inputBox:{id:'historical-truth-2', name:'historical-figures-2', value:'sojourner-truth', type:'radio', checked:true, radioButtonTile:true}
    },
    {
      label:{id:'historical-douglass-2', text:'Frederick Douglass', classNames:'usa-radio__label', description:'This is optional text that can be used to describe the label in more detail.'},
      inputBox:{id:'historical-douglass-2', name:'historical-figures-2', value:'frederick-douglass', type:'radio', radioButtonTile:true},
    },
    {
      label:{id:'historical-washington-2', text:'Booker T. Washington', classNames:'usa-radio__label'},
      inputBox:{id:'historical-washington-2', name:'historical-figures-2', value:'booker-t-washington', type:'radio', radioButtonTile:true},
    },
    {
      label:{id:'historical-carver-2', text:'George Washington Carver', classNames:'usa-radio__label'},
      inputBox:{id:'historical-carver-2', name:'historical-figures-2', value:'george-washington-carver', type:'radio', disabled:true, radioButtonTile:true},
    },
  ],
};
