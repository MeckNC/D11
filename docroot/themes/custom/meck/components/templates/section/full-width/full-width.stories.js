import demo from './_demo.twig';
import component from './full-width.section';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Templates/Section/Full width',
  component: 'Full width',
  argTypes: controlArgs,
};

export const Fullwidth = (args) => demo({...args});
Fullwidth.args = {
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
};
