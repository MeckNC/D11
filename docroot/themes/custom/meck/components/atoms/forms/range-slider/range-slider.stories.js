import rangeslider from './range-slider.twig';
import component from './range-slider.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Forms/Range slider',
  component: 'Range-slider',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Range slider component

Source: https://designsystem.digital.gov/components/range-slider/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const RangeSlider = (args) => rangeslider({...args});
RangeSlider.args = {
  label:{text:'Range slider',id:'usa-range'},
  inputBox:{name:'usa-range',id:'usa-range',type: 'range', value:'20', rangeSlider:{min:0, max:100, step:10,},}
};
