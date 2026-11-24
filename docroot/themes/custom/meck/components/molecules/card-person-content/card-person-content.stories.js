import person from './card-person-content.twig';
import component from './card-person-content-demo.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/142x142.png';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Person content',
  component: 'Person content',
  argTypes: controlArgs,
};

export const Card = (args) => person({...args});
Card.args = {
  image: {
    src: image,
    alt: 'Some example alt text',
  },
  name: 'George Dunlap',
  jobTitle: 'Chairman',
  link: {
    url: '#',
  },
};
