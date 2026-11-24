import demo from './demo.twig';
import demo2 from './demo2.twig';
import component from './expandable-button.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import './expandable-button';

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Building blocks/Atoms/Expandable button',
  component: 'Expandable button',
  argTypes: controlArgs
};

export const Default = (args) => demo({...args});
Default.args = {
  expandText: 'Expand',
  collapseText: 'Collapse',
};

export const Multiple = (args) => demo2({...args});
Multiple.args = {
  expandText: 'Show More',
  collapseText: 'Show Less',
};
