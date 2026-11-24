import card from './card-icon-text.twig';
import extLinkDemo from './_demo-extlink.twig';
import component from './card-icon-text.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Icon text',
  component: 'Icon text',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const Card = (args) => card({...args});
Card.args = {
  highlight: 'secondary-color-blue',
  icon: {
    faIcon: 'phone',
    faStyle: 'light',
    color: 'primary-color-poppy-red',
  },
  link: {
    link: {
      title: 'Contact Us',
      url: '#'
    },
    target: '_blank',
  },
};

export const ExternalLinkCard = (args) => extLinkDemo({...args});
ExternalLinkCard.args = {
  highlight: 'secondary-color-blue',
  icon: {
    faIcon: 'phone',
    faStyle: 'light',
    color: 'primary-color-poppy-red',
  },
  link: {
    link: {
      title: 'Contact Us',
      url: '#'
    },
    target: '_blank',
  },
};
