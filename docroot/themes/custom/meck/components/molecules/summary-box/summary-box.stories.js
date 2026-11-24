import summaryBox from './summary-box.twig';
import component from './summary-box.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Summary box',
  component: 'Summary-box',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Summary box component

Source: https://designsystem.digital.gov/components/summary-box/
`,
      },
    },
  },
};

export const SummaryBox = (args) => summaryBox({...args});
SummaryBox.args = {
  summaryHeading: {
    heading: 'h3',
    text:'Key information',
    id: 'key-information'
  },
  listItems: [
    {
      text:'If you are under a winter storm warning, <a class="usa-summary-box__link" href="javascript:void(0);" find shelter</a> right away.',
    },
    {
      text:'Sign up for <a class="usa-summary-box__link" href="javascript:void(0);">your community’s warning system</a>.',
    },
    {
      text:'Learn the signs of, and basic treatments for, <a class="usa-summary-box__link" href="javascript:void(0);">frostbite</a> and <a class="usa-summary-box__link" href="javascript:void(0);">hypothermia</a>',
    },
  ],
};
