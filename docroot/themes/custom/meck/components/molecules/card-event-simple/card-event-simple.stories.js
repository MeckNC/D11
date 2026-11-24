import card from './card-event-simple.twig';
import component from './card-event-simple.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Event Simple',
  component: 'Event simple',
  argTypes: controlArgs,
};

export const Card = (args) => card({...args});
Card.args = {
  title: 'Avoid wait times for covid-19 testing',
  date: '2022-01-08',
  url: '#',
};
