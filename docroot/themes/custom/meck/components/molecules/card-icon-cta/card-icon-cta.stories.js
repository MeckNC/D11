import cardWithIcon from './card-icon-cta.twig';
import component from './card-icon-cta.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Icon CTA',
  component: 'Icon CTA',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const Card = (args) => cardWithIcon({...args});
Card.args = {
  icon: {
    faIcon: 'drafting-compass',
    faStyle: 'light',
    color: 'primary-color-purple',
  },
  cardText: 'Log in to your <br> Electronic Plan Management',
  button: {
    link: {
      title: 'LOGIN',
      url: '#',
    }
  },
};
