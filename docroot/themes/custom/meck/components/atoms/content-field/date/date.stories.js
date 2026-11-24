import date from './date.twig';
import component from './date.component';
import schemaToArgs from '../../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content field/Date',
  component: 'Date',
  argTypes: controlArgs,
};

export const Default = (args) => date({...args});
Default.args = {
  date: '2022-09-01',
};
