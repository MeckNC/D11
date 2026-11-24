import demo from './_demo.twig';
import component from './one.section';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Templates/Section/One column',
  component: 'One column',
  argTypes: controlArgs,
};

export const OneColumn = (args) => demo({...args});
OneColumn.args = {
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
};

