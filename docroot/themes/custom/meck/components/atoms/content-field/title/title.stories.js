import title from './title.twig';
import component from './title.component';
import schemaToArgs from '../../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content field/Title',
  component: 'Title',
  argTypes: controlArgs,
};

export const Default = (args) => title({...args});
Default.args = {
  title: 'A Blog Title',
};
