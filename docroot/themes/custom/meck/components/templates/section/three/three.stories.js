import demo from './_demo.twig';
import component from './three.section';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Templates/Section/Three column',
  component: 'Three column',
  argTypes: controlArgs,
};

export const ThreeColumn = (args) => demo({...args});
ThreeColumn.args = {
  layout: '33/33/33',
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
};
