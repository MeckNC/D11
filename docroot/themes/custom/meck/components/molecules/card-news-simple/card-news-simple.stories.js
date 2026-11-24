import card from './card-news-simple.twig';
import component from './card-news-simple.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/News simple',
  component: 'News simple',
  argTypes: controlArgs,
};

export const Card = (args) => card({...args});
Card.args = {
  title: 'Avoid wait times for covid-19 testing',
  date: '2022-01-08',
  url: '#',
};
