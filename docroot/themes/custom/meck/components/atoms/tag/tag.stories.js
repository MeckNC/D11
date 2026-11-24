import tag from './tag.twig';
import component from './tag.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Atoms/Tag',
  component: 'Tag',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Tag component

Source: https://designsystem.digital.gov/components/tag/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const Tag = (args) => tag({...args});
Tag.args = {text: 'New', color: 'primary-color-purple'};

export const BigTag = (args) => tag({...args});
BigTag.args = {text: 'BIG TAG', big: true, color: 'primary-color-purple'};
