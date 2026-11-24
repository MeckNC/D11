import demo from './_demo.twig';
import component from './two.section';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Templates/Section/Two column',
  component: 'Two column',
  argTypes: controlArgs,
};

export const TwoColumn = (args) => demo({...args});
TwoColumn.args = {
  layout: '50/50',
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
};
