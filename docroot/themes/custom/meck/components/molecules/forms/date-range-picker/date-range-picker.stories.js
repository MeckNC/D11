import dateRangePicker from './date-range-picker.twig';
import component from './date-range-picker.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('./date-range-picker');

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Forms/Date ranger picker',
  component: 'Date-range-picker',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Date range picker component

Source: https://designsystem.digital.gov/components/date-range-picker/
`,
      },
    },
  },
};

export const DateRangePicker = (args) => dateRangePicker({...args});
DateRangePicker.args = {
  startDate: {
    label:{text:'Event start date',id:'event-date-start'},
    inputBox:{name:'event-date-start',id:'event-date-start',type: 'text',},
    msgPre:{id:'event-date-start-hint',text:'mm/dd/yyyy',hint:true},
  },
  endDate: {
    label:{text:'Event end date',id:'event-date-end'},
    inputBox:{name:'event-date-end',id:'event-date-end',type: 'text',},
    msgPre:{id:'event-date-end-hint',text:'mm/dd/yyyy',hint:true},
  },
};
