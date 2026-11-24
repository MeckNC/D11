import tooltip from './tooltip.twig';
import component from './tooltip.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import './tooltip';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Atoms/Tooltip',
  component: 'Tooltip',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Tooltip component

Source: https://designsystem.digital.gov/components/tooltip/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const DefaultTooltip = (args) => tooltip({...args});
DefaultTooltip.args = {text: 'Show on top', data_position: 'top' };

