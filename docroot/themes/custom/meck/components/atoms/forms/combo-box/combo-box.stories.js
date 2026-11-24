import combobox from './combo-box.twig';
import component from './combo-box.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('./combo-box');

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Atoms/Forms/Combo Box',
  component: 'ComboBox',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 ComboBox component

Source: https://designsystem.digital.gov/components/combo-box
`,
      },
    },
  },
  argTypes: controlArgs
};

export const ComboBox = (args) => combobox({...args});
ComboBox.args =
  {
    label: {id:'fruit', text:'Select a fruit'},
    selectList: {
      name: 'fruit',
      id: 'fruit',
      options: [
        {text: '-Select-'},
        {value:'apple', text:'Apple'},
        {value:'apricot', text:'Apricot'},
        {value:'banana', text:'Banana'},
        {value:'blackberry', text:'Blackberry'},
        {value:'blueberry', text:'Blueberry'},
        {value:'breadfruit', text:'Breadfruit'},
        {value:'cantaloupe', text:'Cantaloupe'},
        {value:'clementine', text:'Clementine'},
        {value:'coconut', text:'Coconut'},
        {value:'dragonfruit', text:'Dragonfruit'},
        {value:'durian', text:'Durian'},
        {value:'fig', text:'Fig'},
        {value:'grape', text:'Grape'},
        {value:'kiwifruit', text:'Kiwifruit'},
        {value:'lemon', text:'Lemon'},
      ],},
  };
