import timepicker from './time-picker.twig';
import component from './time-picker.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import './time-picker.js';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Time picker',
  component: 'Time-picker',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Time picker component

Source: https://designsystem.digital.gov/components/time-picker/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const TimePicker = (args) => timepicker({...args});
TimePicker.args = {
  label: {text:'Appointment time',id:'appointment-time'},
  inputBox: {name:'appointment-time',id:'appointment-time',type: 'text',},
  msg: {id:'appointment-time-hint', text:'hh:mm', hint:true},
};
