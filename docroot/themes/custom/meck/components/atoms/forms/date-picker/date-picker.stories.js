import datepicker from './date-picker.twig';
import component from './date-picker.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('./date-picker');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Date Picker',
  component: 'Date-Picker',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Date picker component

Source: https://designsystem.digital.gov/components/date-picker/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const DatePicker = (args) => datepicker({...args});
DatePicker.args = {
  label:{text:'Appointment date',id:'appointment-date'},
  inputBox:{name:'appointment-date',id:'appointment-date',type: 'text',},
  msgPre:{id:'appointment-date-hint',text:'mm/dd/yyyy',hint:true},
};


