import card from './news-with-image.twig';
import component from './news-with-image.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/277x177.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/News with image',
  component: 'News with image',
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
  itemType: 'news',
  location: '<p>5841 Brookshire Blvd</p>',
};
