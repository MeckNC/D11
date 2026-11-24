import largerImageText from './card-larger-image-text.twig';
import extLinkDemo from './_demo-extlink.twig';
import component from './card-larger-image-text.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/277x191.png';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Larger image text',
  component: 'Larger image text',
  argTypes: controlArgs,
};

export const Card = (args) => largerImageText({ ...args });
Card.args = {
  title: 'Mecklenburg County Mandates',
  image: {
    src: image,
    alt: 'Some example alt text',
  },
  highlight: 'primary-color-poppy-red',
  details: '<p>Current Mecklenburg County Public Health Rule</p>',
  link: {
    link: {
      url: '#',
    }
  },
};

export const ExternalLinkCard = (args) => extLinkDemo({ ...args });
ExternalLinkCard.args = {
  title: 'Mecklenburg County Mandates',
  image: {
    src: image,
    alt: 'Some example alt text',
  },
  highlight: 'primary-color-poppy-red',
  details: '<p>Current Mecklenburg County Public Health Rule</p>',
  link: {
    link: {
      url: '#',
    }
  },
};
