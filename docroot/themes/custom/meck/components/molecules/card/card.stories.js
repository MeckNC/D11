import card from './_demo.twig';
import component from './card.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/277x177.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Molecules/Card',
  component: 'Card',
  argTypes: controlArgs,
};

export const Card = (args) => card({...args});
Card.args = {
  title: 'Women’s Advisory Board',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  date: '2022-01-08',
  link: {
    url: '#',
  },
  category: 'event',
  location: {
    online: true,
  },
};
