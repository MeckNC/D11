import demo from './_demo.twig';
import component from './four.section';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Templates/Section/Four column',
  component: 'Four column',
  argTypes: controlArgs,
};

export const FourColumn = (args) => demo({...args});
FourColumn.args = {
  layout: '25/25/25/25',
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
};
