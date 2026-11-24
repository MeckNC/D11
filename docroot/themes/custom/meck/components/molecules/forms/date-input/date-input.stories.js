import dateinput from './date-input.twig';
import component from './date-input.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Molecules/Forms/Date Input',
  component: 'Date-Input',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Date input component

Source: https://designsystem.digital.gov/components/date-input/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const DateInput = (args) => dateinput({...args});
DateInput.args = {
  month: {
    label:{id:'date_of_birth_1', text:'Month',},
    inputBox: {id:'date_of_birth_1', name:'date_of_birth_1', type:'text', value:'', maxLength:'2', pattern:'[0-9]*', inputMode:'numeric'},
    formGroupClass: 'usa-form-group--month',
  },
  day: {
    label:{id: 'date_of_birth_2', text:'Day',},
    inputBox: {id:'date_of_birth_2', name:'date_of_birth_2', type: 'text', value:'', maxLength:'2', pattern:'[0-9]*', inputMode:'numeric'},
    formGroupClass: 'usa-form-group--day',
  },
  year: {
    label:{id: 'date_of_birth_3', text:'Year',},
    inputBox: {id:'date_of_birth_3', name:'date_of_birth_3', type: 'text', value:'', minLength: '4', maxLength:'4', pattern:'[0-9]*', inputMode:'numeric'},
    formGroupClass: 'usa-form-group--year',
  },
  legend: {text:'Date of birth'},
  msg: {id: 'dobHint', text: 'For example: 4 28 1986', hint: true},
};


