import card from './card-blogs-simple.twig';
import component from './card-blogs-simple.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Blogs simple',
  component: 'Blogs simple',
  argTypes: controlArgs,
};

export const Card = (args) => card({...args});
Card.args = {
  title: 'Avoid wait times for covid-19 testing',
  date: '2022-01-08',
  url: '#',
};
