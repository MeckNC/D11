import highlight from './demo.twig';
import component from './highlight.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Building blocks/Atoms/Highlight',
  component: 'Highlight',
  argTypes: controlArgs
};

export const Default = (args) => highlight({...args});
Default.args = {color: 'secondary-color-green'};
