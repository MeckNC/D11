import details from './details.twig';
import component from './details.component';
import schemaToArgs from '../../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content field/Details',
  component: 'Details',
  argTypes: controlArgs,
};

export const Default = (args) => details({...args});
Default.args = {
  label_hidden: false,
  label: 'Details',
  text: '<p>Some random details</p>',
};

export const LabelHidden = (args) => details({...args});
LabelHidden.args = {
  label_hidden: true,
  label: 'Details',
  text: '<p>Some random details</p>',
};
