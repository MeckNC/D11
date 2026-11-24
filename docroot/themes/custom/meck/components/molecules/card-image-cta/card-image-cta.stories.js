import imageCta from './card-image-cta.twig';
import component from './card-image-cta.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/444x296.png';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Image CTA',
  component: 'Image CTA',
  argTypes: controlArgs,
};

export const Card = (args) => imageCta({ ...args });
Card.args = {
  title: 'Architects & Engineers Online Toolbox',
  image: {
    src: image,
    alt: 'Some example alt text',
  },
  details: '<p class="serviceText">This collection of links will help Architects & Engineers navigate some of our most frequently visited pages, and information that is important for you to know.</p>',
  button: {
    link: {
      url: '#',
      title: 'Learn More',
    },
    target: '_blank',
  },
};
