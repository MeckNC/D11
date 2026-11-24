import card from './card-image-text.twig';
import extLinkDemo from './_demo-extlink.twig';
import component from './card-image-text.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/328x184.png';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Image text',
  component: 'Image text',
  argTypes: controlArgs,
};

export const Card = (args) => card({...args});
Card.args = {
  cardName: 'Aquatics',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  details: '<p>Activities and Facilities.</p>',
  link: {
    link: {
      url: '#',
    },
    target: '_blank',
  },
};

export const ExternalLinkCard = (args) => extLinkDemo({...args});
ExternalLinkCard.args = {
  cardName: 'Aquatics',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  details: '<p>Activities and Facilities.</p>',
  link: {
    link: {
      url: '#',
    },
    target: '_blank',
  },
};
