import icon from './icon-uswds.twig';
import component from './icon-uswds.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Atoms/Icon/USWDS Icon',
  component: 'USWDS-Icon',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Icon component

Source: https://designsystem.digital.gov/components/icon/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const USWDSIcon = (args) => icon({...args});
USWDSIcon.args = {size:3, uswdsIcon: 'accessibility_new'};


