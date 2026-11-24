import card from './card-title-with-text.twig';
import extLinkDemo from './_demo-extlink.twig';
import component from './card-title-with-text.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Title with text',
  component: 'Title with text',
  argTypes: controlArgs,
};

export const Card = (args) => card({...args});
Card.args = {
  heading: '3',
  displayHeading: '3',
  highlight: 'secondary-color-blue',
  title: 'Homeless Services',
  details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
  link: {
    url: '#'
  },
};

export const ExternalLinkCard = (args) => extLinkDemo({...args});
ExternalLinkCard.args = {
  heading: '3',
  displayHeading: '3',
  highlight: 'secondary-color-blue',
  title: 'Homeless Services',
  details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
  link: {
    url: '#'
  },
};
